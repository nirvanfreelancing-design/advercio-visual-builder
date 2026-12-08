/** Context menu, toasts and modal dialogs. */
import { useEffect, useRef, useState } from 'react';
import type { BuilderDocument } from '../../shared/types';
import { config, containerTypes } from '../../shared/config';
import { api } from '../../shared/api';
import { __, sprintf } from '../../shared/i18n';
import * as tree from '../../engine/tree';
import { normalizeDocument } from '../../engine/document';
import { store, useEditor } from '../store';
import { persistence } from '../runtime';
import { copy, cut, paste, pasteStyle, hasClipboard } from '../clipboard';
import { Modal } from './ui';
import { SHORTCUTS } from '../shortcuts';

export function ContextMenu() {
  const menu = useEditor((s) => s.contextMenu);
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    if (!menu) return;
    ref.current?.querySelector<HTMLButtonElement>('button')?.focus();
    const close = (e: MouseEvent) => {
      if (!ref.current?.contains(e.target as Node)) store().set({ contextMenu: null });
    };
    window.addEventListener('mousedown', close);
    return () => window.removeEventListener('mousedown', close);
  }, [menu]);
  if (!menu) return null;
  const s = store();
  const el = tree.findElement(s.get().doc.elements, menu.id);
  if (!el) return null;
  const parent = tree.findParent(s.get().doc.elements, el.id);
  const sel = s.get().selection;
  const run = (fn: () => void) => () => {
    s.set({ contextMenu: null });
    fn();
  };
  const items: ([string, () => void, boolean?, string?] | null)[] = [
    [__('Edit'), () => s.set({ rightTab: 'content' })],
    [__('Duplicate'), () => s.duplicate(), false, 'Ctrl+D'],
    [__('Copy'), () => copy(), false, 'Ctrl+C'],
    [__('Cut'), () => cut(), !!el.locked, 'Ctrl+X'],
    [__('Paste'), () => void paste(), !hasClipboard(), 'Ctrl+V'],
    [__('Paste style'), () => pasteStyle(), !hasClipboard(), 'Ctrl+Shift+V'],
    null,
    [__('Select parent'), () => parent && s.select(parent.id), !parent],
    [sel.length > 1 ? __('Group selection into container') : __('Wrap in container'), () => s.group(), false, 'Ctrl+G'],
    [__('Move up'), () => s.nudge(el.id, -1), !!el.locked, 'Alt+↑'],
    [__('Move down'), () => s.nudge(el.id, 1), !!el.locked, 'Alt+↓'],
    null,
    [el.hidden ? __('Show') : __('Hide'), () => s.patchElement(el.id, { hidden: el.hidden ? undefined : true }, __('Visibility'))],
    [el.locked ? __('Unlock') : __('Lock'), () => s.patchElement(el.id, { locked: el.locked ? undefined : true }, el.locked ? __('Unlock') : __('Lock'))],
    [__('Save as template'), () => s.set({ modal: { kind: 'save-template' } })],
    [__('Reset style'), () => s.patchElement(el.id, { style: {} }, __('Reset style'))],
    null,
    [__('Delete'), () => s.remove(), !!el.locked, 'Del'],
  ];
  const x = Math.min(menu.x, window.innerWidth - 240);
  const y = Math.min(menu.y, window.innerHeight - items.length * 30 - 20);
  return (
    <div
      className="avb-context-menu"
      role="menu"
      aria-label={__('Element actions')}
      ref={ref}
      style={{ left: x, top: Math.max(8, y) }}
      onKeyDown={(e) => {
        const btns = Array.from(ref.current?.querySelectorAll<HTMLButtonElement>('button:not([disabled])') ?? []);
        const i = btns.indexOf(document.activeElement as HTMLButtonElement);
        if (e.key === 'ArrowDown') btns[(i + 1) % btns.length]?.focus();
        else if (e.key === 'ArrowUp') btns[(i - 1 + btns.length) % btns.length]?.focus();
        else if (e.key === 'Escape') s.set({ contextMenu: null });
        else return;
        e.preventDefault();
        e.stopPropagation();
      }}
    >
      {items.map((it, i) =>
        it === null ? (
          <hr key={i} />
        ) : (
          <button key={it[0]} type="button" role="menuitem" onClick={run(it[1])} disabled={it[2]} className={it[0] === __('Delete') ? 'is-danger' : ''}>
            <span>{it[0]}</span>
            {it[3] && <kbd>{it[3]}</kbd>}
          </button>
        ),
      )}
    </div>
  );
}

export function Toasts() {
  const toasts = useEditor((s) => s.toasts);
  return (
    <div className="avb-toasts" aria-live="polite" aria-relevant="additions">
      {toasts.map((t) => (
        <div key={t.id} className={`avb-toast is-${t.kind}`} role={t.kind === 'error' ? 'alert' : 'status'}>
          <span>{t.message}</span>
          {t.action && (
            <button
              type="button"
              onClick={() => {
                t.action!.run();
                store().set({ toasts: store().get().toasts.filter((x) => x.id !== t.id) });
              }}
            >
              {t.action.label}
            </button>
          )}
          <button type="button" aria-label={__('Dismiss')} onClick={() => store().set({ toasts: store().get().toasts.filter((x) => x.id !== t.id) })}>
            ×
          </button>
        </div>
      ))}
    </div>
  );
}

/* ----------------------------------------------------------------- modals */

export interface RecoveryData {
  doc: BuilderDocument;
  time: number;
  source: 'local' | 'server';
}

function RecoveryModal({ data }: { data: RecoveryData }) {
  const s = store();
  const close = () => s.set({ modal: null });
  return (
    <Modal
      title={__('Recover unsaved changes?')}
      onClose={close}
      dismissible={false}
      footer={
        <>
          <button
            type="button"
            className="avb-btn"
            onClick={() => {
              // Keep the recovery copy available until the user saves; discard only server autosave on explicit choice.
              persistence().clearLocal();
              if (data.source === 'server') void persistence().discardServerAutosave();
              close();
              s.toast(__('Recovered changes discarded. The saved version is open.'), 'info');
            }}
          >
            {__('Discard recovered changes')}
          </button>
          <button
            type="button"
            className="avb-btn avb-btn--primary"
            onClick={() => {
              const { doc } = normalizeDocument(data.doc, containerTypes());
              s.replaceDoc(doc, __('Restore unsaved changes'));
              close();
              s.toast(__('Unsaved changes restored. Click Save to keep them.'), 'success', { label: __('Undo'), run: () => s.undo() });
            }}
          >
            {__('Restore changes')}
          </button>
        </>
      }
    >
      <p>
        {data.source === 'local'
          ? sprintf(__('This browser kept a copy of changes made on %s that were never saved (for example after a crash or lost connection).'), new Date(data.time).toLocaleString())
          : sprintf(__('An autosave from %s is newer than the saved version.'), new Date(data.time).toLocaleString())}
      </p>
      <p>
        {sprintf(__('Recovered copy: %d elements. Saved version: %d elements.'), tree.countElements(data.doc.elements ?? []), tree.countElements(s.get().doc.elements))}
      </p>
      <p className="avb-help">{__('Restoring is undoable. Nothing is saved until you click Save or Publish.')}</p>
    </Modal>
  );
}

function ConflictModal({ data }: { data: { serverVersion?: number } }) {
  const s = store();
  const [busy, setBusy] = useState(false);
  const close = () => s.set({ modal: null });
  return (
    <Modal
      title={__('This page was changed elsewhere')}
      onClose={close}
      footer={
        <>
          <button
            type="button"
            className="avb-btn"
            disabled={busy}
            onClick={async () => {
              setBusy(true);
              try {
                // Keep a recovery copy of the local version before loading the server version.
                persistence().writeLocal();
                const res = await api<{ document: BuilderDocument; version: number }>(`documents/${s.get().post.id}`);
                const { doc } = normalizeDocument(res.document, containerTypes());
                s.replaceDoc(doc, __('Load latest version'));
                s.set({ version: res.version, saveStatus: 'dirty' });
                persistence().baseline(doc);
                s.set({ saveStatus: 'saved' });
                s.toast(__('Latest version loaded. Your version is still in Undo history.'), 'info', { label: __('Undo'), run: () => s.undo() });
                close();
              } catch (e) {
                s.toast((e as Error).message, 'error');
              } finally {
                setBusy(false);
              }
            }}
          >
            {__('Load their version')}
          </button>
          <button
            type="button"
            className="avb-btn avb-btn--danger"
            disabled={busy}
            onClick={() => {
              close();
              void persistence().save(undefined, true);
            }}
          >
            {__('Overwrite with my version')}
          </button>
        </>
      }
    >
      <p>{__('Someone (or another tab) saved a newer version of this document after you opened it. Saving now would overwrite their changes.')}</p>
      <p>{__('Choose which version to keep. A revision of the overwritten version remains available in History → Saved revisions.')}</p>
      {data.serverVersion !== undefined && <p className="avb-muted">{sprintf(__('Server version: %d. Your base version: %d.'), data.serverVersion, s.get().version)}</p>}
    </Modal>
  );
}

function SaveTemplateModal() {
  const s = store();
  const sel = s.get().selection;
  const [title, setTitle] = useState('');
  const [scope, setScope] = useState<'selection' | 'page'>(sel.length ? 'selection' : 'page');
  const [type, setType] = useState<'section' | 'component' | 'page'>(sel.length ? 'section' : 'page');
  const [busy, setBusy] = useState(false);
  const close = () => s.set({ modal: null });
  const submit = async () => {
    setBusy(true);
    const els = s.get().doc.elements;
    const elements = scope === 'page' ? els : sel.map((id) => tree.findElement(els, id)).filter(Boolean);
    try {
      const t = await api<{ id: number; title: string }>('templates', { method: 'POST', body: { title: title || __('Untitled template'), type, status: 'publish', document: { schemaVersion: 1, type, settings: {}, elements } } });
      s.toast(sprintf(__('Template "%s" saved.'), t.title), 'success');
      close();
    } catch (e) {
      s.toast((e as Error).message, 'error');
    } finally {
      setBusy(false);
    }
  };
  return (
    <Modal
      title={__('Save as template')}
      onClose={close}
      footer={
        <>
          <button type="button" className="avb-btn" onClick={close}>
            {__('Cancel')}
          </button>
          <button type="button" className="avb-btn avb-btn--primary" disabled={busy} onClick={() => void submit()}>
            {busy ? __('Saving…') : __('Save template')}
          </button>
        </>
      }
    >
      <form
        onSubmit={(e) => {
          e.preventDefault();
          void submit();
        }}
      >
        <div className="avb-field">
          <label htmlFor="avb-tpl-title">{__('Name')}</label>
          <input id="avb-tpl-title" className="avb-input" value={title} onChange={(e) => setTitle(e.target.value)} required />
        </div>
        <fieldset className="avb-fieldset">
          <legend>{__('Content')}</legend>
          <label className="avb-check">
            <input type="radio" name="avb-scope" checked={scope === 'selection'} disabled={!sel.length} onChange={() => setScope('selection')} /> {sprintf(__('Selected elements (%d)'), sel.length)}
          </label>
          <label className="avb-check">
            <input type="radio" name="avb-scope" checked={scope === 'page'} onChange={() => setScope('page')} /> {__('Whole page')}
          </label>
        </fieldset>
        <div className="avb-field">
          <label htmlFor="avb-tpl-type">{__('Type')}</label>
          <select id="avb-tpl-type" className="avb-input" value={type} onChange={(e) => setType(e.target.value as typeof type)}>
            <option value="section">{config().templateTypes.section}</option>
            <option value="component">{config().templateTypes.component}</option>
            <option value="page">{config().templateTypes.page}</option>
          </select>
          <p className="avb-help">{__('Sections are inserted as independent copies. Components can be inserted linked, so editing the component updates every page that uses it.')}</p>
        </div>
      </form>
    </Modal>
  );
}

function ShortcutsModal() {
  return (
    <Modal title={__('Keyboard shortcuts')} onClose={() => store().set({ modal: null })} wide>
      <table className="avb-shortcuts">
        <tbody>
          {SHORTCUTS.map(([keys, label]) => (
            <tr key={keys}>
              <td>
                {keys.split(' / ').map((k) => (
                  <kbd key={k}>{k}</kbd>
                ))}
              </td>
              <td>{label}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </Modal>
  );
}

export function Modals() {
  const modal = useEditor((s) => s.modal);
  if (!modal) return null;
  switch (modal.kind) {
    case 'recovery':
      return <RecoveryModal data={modal.data as RecoveryData} />;
    case 'conflict':
      return <ConflictModal data={(modal.data ?? {}) as { serverVersion?: number }} />;
    case 'save-template':
      return <SaveTemplateModal />;
    case 'shortcuts':
      return <ShortcutsModal />;
    default:
      return null;
  }
}
