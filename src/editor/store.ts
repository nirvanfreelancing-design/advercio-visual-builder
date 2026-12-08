/**
 * Editor state store (external store + selector hooks to minimise re-renders)
 * and document commands with undo/redo history.
 */
import { useSyncExternalStore, useRef, useCallback } from 'react';
import type { BuilderDocument, Device, ElementNode, PostInfo, Settings, StyleMap } from '../shared/types';
import { History } from '../engine/history';
import * as tree from '../engine/tree';
import { createElement, defaultProps } from '../engine/document';
import { widgetSchema } from '../shared/config';
import { __ } from '../shared/i18n';

export type SaveStatus = 'saved' | 'dirty' | 'saving' | 'offline' | 'error' | 'conflict';
export type LeftTab = 'elements' | 'layout' | 'navigator' | 'templates' | 'globals' | 'media' | 'history' | 'settings';
export type RightTab = 'content' | 'layout' | 'style' | 'advanced';

export interface Toast {
  id: number;
  message: string;
  kind: 'info' | 'success' | 'error';
  action?: { label: string; run: () => void };
}

export interface DragState {
  kind: 'new' | 'move' | 'template';
  widget?: string;
  ids?: string[];
  templateId?: number;
}

export interface DropTarget {
  parentId: string | null;
  index: number;
  /** Element the indicator is drawn against and where. */
  refId: string | null;
  position: 'before' | 'after' | 'inside';
  axis: 'x' | 'y';
}

export interface EditorState {
  doc: BuilderDocument;
  selection: string[];
  hovered: string | null;
  device: Device;
  zoom: number;
  /** Scale applied on top of `zoom` so a tablet/mobile canvas fits the window (1 = fits). */
  fit: number;
  leftTab: LeftTab;
  leftOpen: boolean;
  rightTab: RightTab;
  styleState: 'normal' | 'hover';
  saveStatus: SaveStatus;
  savedAt: string | null;
  version: number;
  post: PostInfo;
  settings: Settings;
  drag: DragState | null;
  drop: DropTarget | null;
  inlineEditing: string | null;
  toasts: Toast[];
  contextMenu: { x: number; y: number; id: string } | null;
  modal: null | { kind: string; data?: unknown };
  preview: boolean;
  canUndo: boolean;
  canRedo: boolean;
  historyTick: number;
}

type Listener = () => void;

export class Store {
  private state: EditorState;
  private listeners = new Set<Listener>();
  readonly history = new History<BuilderDocument>(150);
  /** Called after every document change (persistence hooks in). */
  onDocChange: ((doc: BuilderDocument) => void) | null = null;

  constructor(initial: EditorState) {
    this.state = initial;
  }

  get = (): EditorState => this.state;

  subscribe = (l: Listener): (() => void) => {
    this.listeners.add(l);
    return () => this.listeners.delete(l);
  };

  set(patch: Partial<EditorState> | ((s: EditorState) => Partial<EditorState>)): void {
    const p = typeof patch === 'function' ? patch(this.state) : patch;
    this.state = { ...this.state, ...p };
    this.listeners.forEach((l) => l());
  }

  /* ------------------------------------------------------------ documents */

  /** Apply a document change with an undo step. */
  commit(label: string, fn: (doc: BuilderDocument) => BuilderDocument, coalesceKey = ''): void {
    const prev = this.state.doc;
    const next = fn(prev);
    if (next === prev) return;
    this.history.push(prev, label, coalesceKey);
    this.set({ doc: next, saveStatus: this.state.saveStatus === 'conflict' ? 'conflict' : 'dirty', canUndo: true, canRedo: false, historyTick: this.state.historyTick + 1 });
    this.onDocChange?.(next);
  }

  /** Replace the document entirely (load/restore). Undoable unless reset. */
  replaceDoc(doc: BuilderDocument, label: string, undoable = true): void {
    if (undoable) this.history.push(this.state.doc, label);
    else this.history.clear();
    const ids = new Set<string>();
    tree.walk(doc.elements, (el) => ids.add(el.id));
    this.set({
      doc,
      selection: this.state.selection.filter((id) => ids.has(id)),
      canUndo: this.history.canUndo,
      canRedo: this.history.canRedo,
      historyTick: this.state.historyTick + 1,
    });
    if (undoable) {
      this.set({ saveStatus: 'dirty' });
      this.onDocChange?.(doc);
    }
  }

  updateElements(list: (els: ElementNode[]) => ElementNode[], label: string, coalesceKey = ''): void {
    this.commit(label, (doc) => {
      const elements = list(doc.elements);
      return elements === doc.elements ? doc : { ...doc, elements };
    }, coalesceKey);
  }

  undo(): void {
    const e = this.history.undo(this.state.doc);
    if (!e) return;
    this.replaceAfterHistory(e.state);
    this.toast(`${__('Undo')}: ${e.label}`, 'info');
  }

  redo(): void {
    const e = this.history.redo(this.state.doc);
    if (!e) return;
    this.replaceAfterHistory(e.state);
  }

  jumpHistory(index: number): void {
    const state = this.history.jumpTo(index, this.state.doc);
    if (state) this.replaceAfterHistory(state);
  }

  private replaceAfterHistory(doc: BuilderDocument): void {
    const ids = new Set<string>();
    tree.walk(doc.elements, (el) => ids.add(el.id));
    this.set({ doc, selection: this.state.selection.filter((id) => ids.has(id)), saveStatus: 'dirty', canUndo: this.history.canUndo, canRedo: this.history.canRedo, historyTick: this.state.historyTick + 1 });
    this.onDocChange?.(doc);
  }

  /* ------------------------------------------------------------ selection */

  select(id: string | null, additive = false): void {
    if (!id) return this.set({ selection: [], contextMenu: null });
    if (additive) {
      const has = this.state.selection.includes(id);
      this.set({ selection: has ? this.state.selection.filter((s) => s !== id) : [...this.state.selection, id] });
    } else if (this.state.selection.length !== 1 || this.state.selection[0] !== id) {
      this.set({ selection: [id] });
    }
    this.history.seal();
  }

  primary(): ElementNode | null {
    const id = this.state.selection[this.state.selection.length - 1];
    return id ? tree.findElement(this.state.doc.elements, id) : null;
  }

  /* ------------------------------------------------------------ element commands */

  setProp(id: string, key: string, value: unknown): void {
    this.updateElements((els) => tree.updateElement(els, id, (el) => ({ ...el, props: { ...el.props, [key]: value } })), __('Edit content'), `prop:${id}:${key}`);
  }

  /** Set a style value for the current device/state; empty value removes it. */
  setStyle(id: string, key: string, value: string, state?: keyof StyleMap): void {
    const target = state ?? (this.state.styleState === 'hover' ? 'hover' : this.state.device);
    this.updateElements(
      (els) =>
        tree.updateElement(els, id, (el) => {
          const current = { ...(el.style[target] ?? {}) };
          if (value === '' || value === undefined) delete current[key];
          else current[key] = value;
          const style = { ...el.style };
          if (Object.keys(current).length) style[target] = current;
          else delete style[target];
          return { ...el, style };
        }),
      __('Edit style'),
      `style:${id}:${target}:${key}`,
    );
  }

  patchElement(id: string, patch: Partial<ElementNode>, label: string, coalesceKey = ''): void {
    this.updateElements((els) => tree.updateElement(els, id, (el) => ({ ...el, ...patch })), label, coalesceKey);
  }

  insert(nodes: ElementNode[], parentId: string | null, index: number, label = __('Add element')): void {
    this.updateElements((els) => tree.insertElements(els, parentId, index, nodes), label);
    this.set({ selection: [nodes[nodes.length - 1].id] });
  }

  /** Insert a widget near the current selection (click-to-add). */
  addWidget(type: string): ElementNode | null {
    const schema = widgetSchema(type);
    if (!schema) return null;
    const el = createElement(schema, { props: defaultProps(schema) });
    const { parentId, index } = this.insertionPoint();
    let nodes = [el];
    // Widgets dropped at the root are wrapped in a boxed container for sensible defaults.
    if (parentId === null && !schema.isContainer) {
      const c = widgetSchema('container');
      if (c) nodes = [createElement(c, { props: { contentWidth: 'boxed' }, children: [el] })];
    } else if (parentId === null && type === 'container') {
      el.props = { ...el.props, contentWidth: 'boxed' };
    }
    this.insert(nodes, parentId, index);
    this.set({ selection: [el.id] });
    rememberRecent(type);
    return el;
  }

  /** Where click-to-add inserts: inside a selected container, after a selected widget, else root end. */
  insertionPoint(): { parentId: string | null; index: number } {
    const sel = this.primary();
    if (!sel) return { parentId: null, index: -1 };
    if (widgetSchema(sel.type)?.isContainer && !sel.locked) return { parentId: sel.id, index: -1 };
    const parent = tree.findParent(this.state.doc.elements, sel.id);
    const siblings = parent ? parent.children ?? [] : this.state.doc.elements;
    return { parentId: parent?.id ?? null, index: siblings.findIndex((s) => s.id === sel.id) + 1 };
  }

  remove(ids = this.state.selection): void {
    const els = this.state.doc.elements;
    const removable = ids.filter((id) => !tree.findElement(els, id)?.locked);
    if (!removable.length) {
      this.toast(__('Locked elements cannot be deleted.'), 'info');
      return;
    }
    // Select a sensible neighbour afterwards.
    const parent = tree.findParent(els, removable[0]);
    this.updateElements((list) => tree.removeElements(list, removable), removable.length > 1 ? __('Delete elements') : __('Delete element'));
    this.set({ selection: parent ? [parent.id] : [] });
  }

  duplicate(ids = this.state.selection): void {
    let newIds: string[] = [];
    this.updateElements((els) => {
      const r = tree.duplicateElements(els, ids);
      newIds = r.newIds;
      return r.list;
    }, __('Duplicate'));
    if (newIds.length) this.set({ selection: newIds });
  }

  move(ids: string[], parentId: string | null, index: number): void {
    const els = this.state.doc.elements;
    if (ids.some((id) => tree.findElement(els, id)?.locked)) {
      this.toast(__('Locked elements cannot be moved.'), 'info');
      return;
    }
    this.updateElements((list) => tree.moveElements(list, ids, parentId, index), __('Move element'));
  }

  /** Move an element up/down among its siblings. */
  nudge(id: string, delta: -1 | 1): void {
    const els = this.state.doc.elements;
    const parent = tree.findParent(els, id);
    const siblings = parent ? parent.children ?? [] : els;
    const i = siblings.findIndex((s) => s.id === id);
    const j = i + delta;
    if (i < 0 || j < 0 || j >= siblings.length) return;
    this.move([id], parent?.id ?? null, delta > 0 ? j + 1 : j);
  }

  /** Wrap selected siblings in a new container. */
  group(ids = this.state.selection): void {
    const els = this.state.doc.elements;
    if (!ids.length) return;
    const parent = tree.findParent(els, ids[0]);
    if (ids.some((id) => tree.findParent(els, id)?.id !== parent?.id)) {
      this.toast(__('Only elements with the same parent can be grouped.'), 'info');
      return;
    }
    const siblings = parent ? parent.children ?? [] : els;
    const ordered = siblings.filter((s) => ids.includes(s.id));
    const index = siblings.findIndex((s) => s.id === ordered[0].id);
    const schema = widgetSchema('container');
    if (!schema) return;
    const wrapper = createElement(schema, { children: ordered });
    this.updateElements((list) => tree.insertElements(tree.removeElements(list, ids), parent?.id ?? null, index, [wrapper]), __('Group into container'));
    this.set({ selection: [wrapper.id] });
  }

  toast(message: string, kind: Toast['kind'] = 'info', action?: Toast['action']): void {
    const id = Date.now() + Math.random();
    this.set({ toasts: [...this.state.toasts.slice(-3), { id, message, kind, action }] });
    window.setTimeout(() => this.set({ toasts: this.state.toasts.filter((t) => t.id !== id) }), kind === 'error' ? 8000 : 4000);
  }
}

/* -------------------------------------------------------------- favourites / recent */

const RECENT_KEY = 'avb-recent-widgets';
const FAV_KEY = 'avb-favorite-widgets';

function readList(key: string): string[] {
  try {
    const v = JSON.parse(localStorage.getItem(key) ?? '[]');
    return Array.isArray(v) ? v.filter((x) => typeof x === 'string') : [];
  } catch {
    return [];
  }
}

export function recentWidgets(): string[] {
  return readList(RECENT_KEY);
}

export function rememberRecent(type: string): void {
  try {
    localStorage.setItem(RECENT_KEY, JSON.stringify([type, ...readList(RECENT_KEY).filter((t) => t !== type)].slice(0, 8)));
  } catch {
    /* storage unavailable */
  }
}

export function favoriteWidgets(): string[] {
  return readList(FAV_KEY);
}

export function toggleFavorite(type: string): string[] {
  const list = readList(FAV_KEY);
  const next = list.includes(type) ? list.filter((t) => t !== type) : [...list, type];
  try {
    localStorage.setItem(FAV_KEY, JSON.stringify(next));
  } catch {
    /* storage unavailable */
  }
  return next;
}

/* -------------------------------------------------------------- React bindings */

let storeRef: Store | null = null;

export function setStore(s: Store): void {
  storeRef = s;
}

export function store(): Store {
  if (!storeRef) throw new Error('Store not initialised');
  return storeRef;
}

/** Subscribe to a slice of state; re-renders only when the selected value changes (Object.is). */
export function useEditor<T>(selector: (s: EditorState) => T): T {
  const s = store();
  const sel = useRef(selector);
  sel.current = selector;
  const get = useCallback(() => sel.current(s.get()), [s]);
  return useSyncExternalStore(s.subscribe, get, get);
}
