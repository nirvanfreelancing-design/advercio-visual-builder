/** Global keyboard shortcuts for the editor. */
import { __ } from '../shared/i18n';
import * as tree from '../engine/tree';
import { store } from './store';
import { persistence } from './runtime';
import { copy, cut, paste, pasteStyle } from './clipboard';

export const SHORTCUTS: [string, string][] = [
  ['Ctrl+S', __('Save')],
  ['Ctrl+Z', __('Undo')],
  ['Ctrl+Shift+Z / Ctrl+Y', __('Redo')],
  ['Ctrl+C', __('Copy')],
  ['Ctrl+X', __('Cut')],
  ['Ctrl+V', __('Paste')],
  ['Ctrl+Shift+V', __('Paste style')],
  ['Ctrl+D', __('Duplicate')],
  ['Ctrl+G', __('Group into container')],
  ['Delete / Backspace', __('Delete selection')],
  ['Esc', __('Select parent / clear selection')],
  ['Alt+↑ / Alt+↓', __('Move element up / down')],
  ['Ctrl+A', __('Select all siblings')],
  ['Ctrl+Shift+L', __('Open navigator')],
  ['Ctrl+Shift+E', __('Open elements panel')],
  ['Ctrl+Shift+P', __('Toggle preview mode')],
  ['Ctrl+Shift+M', __('Cycle device')],
  ['Ctrl+= / Ctrl+-', __('Zoom in / out')],
  ['Ctrl+0', __('Reset zoom')],
  ['Enter', __('Edit text of selected element')],
  ['?', __('Show this list')],
];

function isTyping(t: EventTarget | null): boolean {
  const el = t as HTMLElement | null;
  if (!el) return false;
  return el.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName);
}

/** Once the panel has rendered, focus the match of the first selector (in priority order) that matches. */
function focusAfterRender(...selectors: string[]): void {
  requestAnimationFrame(() =>
    requestAnimationFrame(() => {
      for (const sel of selectors) {
        const el = document.querySelector<HTMLElement>(sel);
        if (el) return el.focus();
      }
    }),
  );
}

export function installShortcuts(): () => void {
  const onKey = (e: KeyboardEvent) => {
    const s = store();
    const st = s.get();
    const mod = e.ctrlKey || e.metaKey;
    const key = e.key.toLowerCase();
    // Save works everywhere, including inside inputs.
    if (mod && key === 's') {
      e.preventDefault();
      (document.activeElement as HTMLElement | null)?.blur?.();
      void persistence().save();
      return;
    }
    if (st.modal || isTyping(e.target) || st.inlineEditing) return;
    const sel = st.selection;
    let handled = true;
    if (mod && key === 'z' && !e.shiftKey) s.undo();
    else if (mod && ((key === 'z' && e.shiftKey) || key === 'y')) s.redo();
    else if (mod && key === 'c' && sel.length) copy();
    else if (mod && key === 'x' && sel.length) cut();
    else if (mod && key === 'v' && e.shiftKey) pasteStyle();
    else if (mod && key === 'v') void paste();
    else if (mod && key === 'd' && sel.length) s.duplicate();
    else if (mod && key === 'g' && sel.length) s.group();
    else if (mod && key === 'a') {
      const p = sel.length ? tree.findParent(st.doc.elements, sel[0]) : null;
      s.set({ selection: (p ? p.children ?? [] : st.doc.elements).map((x) => x.id) });
    } else if (mod && e.shiftKey && key === 'l') {
      s.set({ leftTab: 'navigator', leftOpen: true });
      // Keyboard users land in the tree, on the selected element.
      focusAfterRender('.avb-navigator li[aria-selected="true"] > .avb-nav-row .avb-nav-label', '.avb-navigator .avb-nav-label');
    } else if (mod && e.shiftKey && key === 'e') {
      s.set({ leftTab: 'elements', leftOpen: true });
      focusAfterRender('.avb-left input[type="search"]');
    }
    else if (mod && e.shiftKey && key === 'p') s.set({ preview: !st.preview, selection: [] });
    else if (mod && e.shiftKey && key === 'm') {
      const order = ['desktop', 'laptop', 'tablet', 'mobile'] as const;
      s.set({ device: order[(order.indexOf(st.device) + 1) % order.length] });
    } else if (mod && (key === '=' || key === '+')) s.set({ zoom: Math.min(2, Math.round((st.zoom + 0.1) * 10) / 10) });
    else if (mod && key === '-') s.set({ zoom: Math.max(0.25, Math.round((st.zoom - 0.1) * 10) / 10) });
    else if (mod && key === '0') s.set({ zoom: 1 });
    else if ((key === 'delete' || key === 'backspace') && sel.length) s.remove();
    else if (key === 'escape') {
      if (st.contextMenu) s.set({ contextMenu: null });
      else if (st.preview) s.set({ preview: false });
      else if (sel.length) {
        const p = tree.findParent(st.doc.elements, sel[sel.length - 1]);
        s.select(p ? p.id : null);
      } else handled = false;
    } else if (e.altKey && (key === 'arrowup' || key === 'arrowdown') && sel.length === 1) s.nudge(sel[0], key === 'arrowup' ? -1 : 1);
    else if (key === 'enter' && sel.length === 1) {
      const node = document.querySelector<HTMLElement>(`[data-avb-id="${sel[0]}"]`);
      const editable = node?.querySelector<HTMLElement>('[data-avb-inline]');
      if (editable && editable.closest('[data-avb-id]') === node) editable.dispatchEvent(new MouseEvent('dblclick', { bubbles: true }));
      else handled = false;
    } else if (e.key === '?') s.set({ modal: { kind: 'shortcuts' } });
    else handled = false;
    if (handled) e.preventDefault();
  };
  window.addEventListener('keydown', onKey);
  return () => window.removeEventListener('keydown', onKey);
}
