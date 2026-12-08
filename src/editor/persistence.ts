/**
 * Save, autosave and crash recovery.
 *
 * - Every change is mirrored to localStorage within ~0.5s (survives tab crashes and network loss).
 * - A per-user server autosave runs every 30s while there are unsaved changes.
 * - Manual save sends the base version; the server rejects stale writes (409) so
 *   concurrent edits are never silently overwritten.
 * - Network failures keep the local copy and retry with backoff.
 */
import type { BuilderDocument, PostInfo } from '../shared/types';
import { api, ApiError } from '../shared/api';
import { __ } from '../shared/i18n';
import type { Store } from './store';

const LOCAL_DELAY = 500;
const AUTOSAVE_DELAY = 30000;
const RETRY_STEPS = [2000, 5000, 10000, 30000, 60000];

export interface RecoveryCopy {
  doc: BuilderDocument;
  version: number;
  time: number;
  source: 'local' | 'server';
}

interface SaveResponse {
  version: number;
  savedAt: string;
  warnings: string[];
  document: BuilderDocument;
  post: PostInfo;
}

export class Persistence {
  private localTimer = 0;
  private autoTimer = 0;
  private retryTimer = 0;
  private retryStep = 0;
  private savedJson = '';
  private saving = false;
  private pendingStatus: string | undefined;
  private readonly key: string;

  constructor(private store: Store, private postId: number) {
    this.key = `avb-recovery-${postId}`;
  }

  /** Mark the current document as the saved baseline. */
  baseline(doc: BuilderDocument): void {
    this.savedJson = JSON.stringify(doc);
  }

  isDirty(): boolean {
    return JSON.stringify(this.store.get().doc) !== this.savedJson;
  }

  start(): void {
    this.store.onDocChange = () => this.changed();
    window.addEventListener('beforeunload', this.beforeUnload);
    window.addEventListener('online', this.online);
  }

  stop(): void {
    window.removeEventListener('beforeunload', this.beforeUnload);
    window.removeEventListener('online', this.online);
    window.clearTimeout(this.localTimer);
    window.clearTimeout(this.autoTimer);
    window.clearTimeout(this.retryTimer);
  }

  private beforeUnload = (e: BeforeUnloadEvent): void => {
    if (this.isDirty()) {
      this.writeLocal();
      e.preventDefault();
      e.returnValue = '';
    }
  };

  private online = (): void => {
    if (this.store.get().saveStatus === 'offline') void this.autosave();
  };

  private changed(): void {
    window.clearTimeout(this.localTimer);
    this.localTimer = window.setTimeout(() => this.writeLocal(), LOCAL_DELAY);
    if (!this.autoTimer) this.autoTimer = window.setTimeout(() => void this.autosave(), AUTOSAVE_DELAY);
    if (!this.isDirty()) {
      this.store.set({ saveStatus: 'saved' });
      this.clearLocal();
    }
  }

  writeLocal(): void {
    if (!this.isDirty()) return;
    const copy: RecoveryCopy = { doc: this.store.get().doc, version: this.store.get().version, time: Date.now(), source: 'local' };
    try {
      localStorage.setItem(this.key, JSON.stringify(copy));
    } catch {
      /* storage full or unavailable: server autosave still protects the work */
    }
  }

  readLocal(): RecoveryCopy | null {
    try {
      const raw = localStorage.getItem(this.key);
      if (!raw) return null;
      const v = JSON.parse(raw) as RecoveryCopy;
      return v && v.doc && typeof v.time === 'number' ? { ...v, source: 'local' } : null;
    } catch {
      return null;
    }
  }

  clearLocal(): void {
    try {
      localStorage.removeItem(this.key);
    } catch {
      /* ignore */
    }
  }

  async autosave(): Promise<void> {
    window.clearTimeout(this.autoTimer);
    this.autoTimer = 0;
    if (!this.isDirty() || this.saving) return;
    try {
      await api(`documents/${this.postId}/autosave`, { method: 'POST', body: { document: this.store.get().doc, baseVersion: this.store.get().version } });
      if (this.store.get().saveStatus === 'offline') this.store.set({ saveStatus: 'dirty' });
    } catch (e) {
      if (e instanceof ApiError && e.isNetwork) this.store.set({ saveStatus: 'offline' });
    }
  }

  /** Save (and optionally change status). `force` overwrites a newer server version. */
  async save(status?: string, force = false): Promise<boolean> {
    if (this.saving) {
      this.pendingStatus = status;
      return false;
    }
    this.saving = true;
    window.clearTimeout(this.retryTimer);
    const { doc, version, post } = this.store.get();
    this.store.set({ saveStatus: 'saving' });
    try {
      const res = await api<SaveResponse>(`documents/${this.postId}`, {
        method: 'POST',
        body: { document: doc, baseVersion: version, force, status, title: post.title },
      });
      this.retryStep = 0;
      const stillSame = JSON.stringify(this.store.get().doc) === JSON.stringify(doc);
      // Adopt the server-sanitised document so the canvas matches the live site exactly.
      const serverDoc = res.document ?? doc;
      this.savedJson = JSON.stringify(stillSame ? serverDoc : doc);
      this.store.set({ version: res.version, savedAt: res.savedAt, post: res.post, saveStatus: stillSame ? 'saved' : 'dirty', ...(stillSame ? { doc: serverDoc } : {}) });
      if (stillSame) this.clearLocal();
      if (res.warnings?.length) this.store.toast(res.warnings.join(' '), 'info');
      else this.store.toast(status === 'publish' && post.status !== 'publish' ? __('Published') : __('Saved'), 'success');
      return true;
    } catch (e) {
      const err = e as ApiError;
      if (err.code === 'avb_conflict') {
        this.store.set({ saveStatus: 'conflict', modal: { kind: 'conflict', data: { serverVersion: err.data.version } } });
      } else if (err.isNetwork) {
        this.writeLocal();
        this.store.set({ saveStatus: 'offline' });
        const delay = RETRY_STEPS[Math.min(this.retryStep++, RETRY_STEPS.length - 1)];
        this.retryTimer = window.setTimeout(() => void this.save(status), delay);
        this.store.toast(__('You appear to be offline. Your changes are kept on this device and will be saved automatically.'), 'error');
      } else {
        this.store.set({ saveStatus: 'error' });
        this.store.toast(err.message || __('Saving failed.'), 'error', { label: __('Retry'), run: () => void this.save(status) });
      }
      return false;
    } finally {
      this.saving = false;
      if (this.pendingStatus !== undefined) {
        const s = this.pendingStatus;
        this.pendingStatus = undefined;
        void this.save(s);
      }
    }
  }

  async discardServerAutosave(): Promise<void> {
    try {
      await api(`documents/${this.postId}/autosave`, { method: 'DELETE' });
    } catch {
      /* non critical */
    }
  }
}
