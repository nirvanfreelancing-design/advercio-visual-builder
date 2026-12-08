/**
 * Editor entry: loads the document, checks for recoverable work, then mounts.
 */
import { createRoot } from 'react-dom/client';
import type { BuilderDocument, PostInfo } from '../shared/types';
import { config, containerTypes, setConfig } from '../shared/config';
import { api, configureApi } from '../shared/api';
import { __, sprintf } from '../shared/i18n';
import { normalizeDocument } from '../engine/document';
import { Store, setStore } from './store';
import { Persistence } from './persistence';
import { setPersistence } from './runtime';
import { App } from './App';
import { applyTokens } from './components/LeftPanel';

interface LoadResponse {
  document: BuilderDocument;
  version: number;
  enabled: boolean;
  autosave: { document: BuilderDocument; time: string; base: number } | null;
  lockedBy: string;
  post: PostInfo;
}

function fatal(root: HTMLElement, message: string): void {
  root.innerHTML = '';
  const box = document.createElement('div');
  box.className = 'avb-fatal';
  box.setAttribute('role', 'alert');
  const h = document.createElement('h1');
  h.textContent = __('The editor could not be loaded');
  const p = document.createElement('p');
  p.textContent = message;
  const a = document.createElement('a');
  a.href = window.avbEditorConfig?.backUrl ?? '/wp-admin/';
  a.textContent = __('Go back');
  box.append(h, p, a);
  root.appendChild(box);
}

async function boot(): Promise<void> {
  const root = document.getElementById('avb-editor-root');
  if (!root) return;
  try {
    const cfg = config();
    setConfig(cfg);
    configureApi({ restUrl: cfg.restUrl, nonce: cfg.nonce, adminUrl: cfg.adminUrl });
    const res = await api<LoadResponse>(`documents/${cfg.postId}`);
    const { doc, warnings } = normalizeDocument(res.document, containerTypes());
    const store = new Store({
      doc,
      selection: [],
      hovered: null,
      device: 'desktop',
      zoom: 1,
      fit: 1,
      leftTab: 'elements',
      leftOpen: true,
      rightTab: 'content',
      styleState: 'normal',
      saveStatus: 'saved',
      savedAt: null,
      version: res.version,
      post: res.post,
      settings: cfg.settings,
      drag: null,
      drop: null,
      inlineEditing: null,
      toasts: [],
      contextMenu: null,
      modal: null,
      preview: false,
      canUndo: false,
      canRedo: false,
      historyTick: 0,
    });
    setStore(store);
    const persistence = new Persistence(store, cfg.postId);
    persistence.baseline(doc);
    persistence.start();
    setPersistence(persistence);
    applyTokens(cfg.settings);

    // Recovery: prefer the newest unsaved copy (local crash copy or server autosave) if it differs.
    const savedJson = JSON.stringify(doc);
    const local = persistence.readLocal();
    const server = res.autosave ? { doc: res.autosave.document, time: Date.parse(res.autosave.time), source: 'server' as const } : null;
    const candidates = [local, server].filter((c): c is NonNullable<typeof c> => !!c && JSON.stringify(normalizeDocument(c.doc, containerTypes()).doc) !== savedJson);
    candidates.sort((a, b) => b.time - a.time);
    if (candidates[0]) store.set({ modal: { kind: 'recovery', data: candidates[0] } });
    else {
      // Stale copies identical to the saved version are cleaned up silently (nothing would be lost).
      if (local) persistence.clearLocal();
      if (server) void persistence.discardServerAutosave();
    }

    createRoot(root).render(<App />);
    if (res.lockedBy) store.toast(sprintf(__('%s is currently editing this page. Saving may overwrite their work; you will be warned before any conflict.'), res.lockedBy), 'error');
    if (warnings.length) store.toast(warnings.join(' '), 'info');
    document.body.classList.add('avb-editor-ready');
  } catch (e) {
    fatal(root, (e as Error).message || __('Unknown error.'));
  }
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => void boot());
else void boot();
