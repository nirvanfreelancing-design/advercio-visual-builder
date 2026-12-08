/**
 * Copy/paste of elements, including across pages (localStorage) and as
 * JSON on the system clipboard. Pasted data is normalised and re-IDed; it is
 * never executed, and the server sanitises it again on save.
 */
import type { ElementNode, StyleMap } from '../shared/types';
import * as tree from '../engine/tree';
import { normalizeDocument } from '../engine/document';
import { containerTypes, widgetSchema } from '../shared/config';
import { __ } from '../shared/i18n';
import { store } from './store';

const KEY = 'avb-clipboard';
const MARK = 'advercio-visual-builder/elements';

export function copy(ids = store().get().selection): void {
  const els = store().get().doc.elements;
  const nodes = ids.map((id) => tree.findElement(els, id)).filter((n): n is ElementNode => !!n);
  // Drop descendants of other selected nodes.
  const top = nodes.filter((n) => !nodes.some((o) => o !== n && tree.isInside(els, n.id, o.id)));
  if (!top.length) return;
  const payload = JSON.stringify({ format: MARK, elements: top });
  try {
    localStorage.setItem(KEY, payload);
  } catch {
    /* ignore */
  }
  void navigator.clipboard?.writeText(payload).catch(() => undefined);
  store().toast(top.length > 1 ? __('Elements copied') : __('Element copied'), 'info');
}

export function cut(): void {
  copy();
  store().remove();
}

function readLocal(): ElementNode[] | null {
  try {
    return parse(localStorage.getItem(KEY) ?? '');
  } catch {
    return null;
  }
}

function parse(text: string): ElementNode[] | null {
  try {
    const v = JSON.parse(text) as { format?: string; elements?: unknown };
    if (v?.format !== MARK || !Array.isArray(v.elements)) return null;
    const { doc } = normalizeDocument({ schemaVersion: 1, type: 'section', settings: {}, elements: v.elements }, containerTypes());
    return doc.elements.length ? doc.elements : null;
  } catch {
    return null;
  }
}

export async function paste(fromText?: string): Promise<void> {
  let nodes = fromText ? parse(fromText) : null;
  if (!nodes) nodes = readLocal();
  if (!nodes) {
    store().toast(__('Nothing to paste. Copy an element first.'), 'info');
    return;
  }
  const s = store();
  const fresh = nodes.map((n) => tree.cloneWithNewIds(n));
  let { parentId, index } = s.insertionPoint();
  const needsWrap = parentId === null && fresh.some((n) => !widgetSchema(n.type)?.isContainer);
  if (needsWrap) {
    const sel = s.primary();
    if (sel) {
      // Paste after the selected top-level element's position instead.
      const top = tree.ancestors(s.get().doc.elements, sel.id)[0] ?? sel;
      index = s.get().doc.elements.findIndex((e) => e.id === top.id) + 1;
    }
    parentId = null;
  }
  s.insert(fresh, parentId, index, __('Paste'));
  s.set({ selection: fresh.map((n) => n.id) });
}

/** Paste only style of the copied element onto the selection. */
export function pasteStyle(): void {
  const nodes = readLocal();
  const src = nodes?.[0];
  if (!src) return;
  const s = store();
  const ids = s.get().selection;
  s.updateElements((els) => {
    let out = els;
    for (const id of ids) out = tree.updateElement(out, id, (el) => ({ ...el, style: JSON.parse(JSON.stringify(src.style)) as StyleMap }));
    return out;
  }, __('Paste style'));
}

export function hasClipboard(): boolean {
  try {
    return !!localStorage.getItem(KEY);
  } catch {
    return false;
  }
}
