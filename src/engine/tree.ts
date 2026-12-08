/**
 * Immutable document tree operations. Untouched subtrees keep their identity,
 * which lets React skip re-rendering them.
 */
import type { ElementNode } from '../shared/types';

const ID_CHARS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
export const ID_PATTERN = /^[A-Za-z0-9_-]{4,32}$/;

export function newId(): string {
  const bytes = new Uint8Array(8);
  globalThis.crypto.getRandomValues(bytes);
  let id = '';
  for (const b of bytes) id += ID_CHARS[b % ID_CHARS.length];
  return id;
}

/** Path of indexes from the root list to an element, or null. */
export function findPath(list: ElementNode[], id: string): number[] | null {
  for (let i = 0; i < list.length; i++) {
    const el = list[i];
    if (el.id === id) return [i];
    if (el.children) {
      const sub = findPath(el.children, id);
      if (sub) return [i, ...sub];
    }
  }
  return null;
}

export function getAt(list: ElementNode[], path: number[]): ElementNode | null {
  let cur: ElementNode | undefined;
  let level: ElementNode[] | undefined = list;
  for (const i of path) {
    cur = level?.[i];
    if (!cur) return null;
    level = cur.children;
  }
  return cur ?? null;
}

export function findElement(list: ElementNode[], id: string): ElementNode | null {
  const path = findPath(list, id);
  return path ? getAt(list, path) : null;
}

export function findParent(list: ElementNode[], id: string): ElementNode | null {
  const path = findPath(list, id);
  if (!path || path.length < 2) return null;
  return getAt(list, path.slice(0, -1));
}

/** Ancestors from the root down to (excluding) the element. */
export function ancestors(list: ElementNode[], id: string): ElementNode[] {
  const path = findPath(list, id);
  if (!path) return [];
  const out: ElementNode[] = [];
  for (let d = 1; d < path.length; d++) {
    const el = getAt(list, path.slice(0, d));
    if (el) out.push(el);
  }
  return out;
}

export function walk(list: ElementNode[], visit: (el: ElementNode, depth: number, parent: ElementNode | null) => void, depth = 0, parent: ElementNode | null = null): void {
  for (const el of list) {
    visit(el, depth, parent);
    if (el.children) walk(el.children, visit, depth + 1, el);
  }
}

export function countElements(list: ElementNode[]): number {
  let n = 0;
  walk(list, () => n++);
  return n;
}

/** Apply fn to the list that contains the node at path (parent's children or root). */
function updateList(list: ElementNode[], parentPath: number[], fn: (siblings: ElementNode[]) => ElementNode[]): ElementNode[] {
  if (parentPath.length === 0) return fn(list);
  const [head, ...rest] = parentPath;
  const node = list[head];
  if (!node) return list;
  const copy = list.slice();
  copy[head] = { ...node, children: updateList(node.children ?? [], rest, fn) };
  return copy;
}

export function updateElement(list: ElementNode[], id: string, fn: (el: ElementNode) => ElementNode): ElementNode[] {
  const path = findPath(list, id);
  if (!path) return list;
  const idx = path[path.length - 1];
  return updateList(list, path.slice(0, -1), (siblings) => {
    const copy = siblings.slice();
    copy[idx] = fn(siblings[idx]);
    return copy;
  });
}

export function removeElements(list: ElementNode[], ids: string[]): ElementNode[] {
  const set = new Set(ids);
  const filter = (items: ElementNode[]): ElementNode[] => {
    let changed = false;
    const out: ElementNode[] = [];
    for (const el of items) {
      if (set.has(el.id)) {
        changed = true;
        continue;
      }
      if (el.children) {
        const kids = filter(el.children);
        if (kids !== el.children) {
          changed = true;
          out.push({ ...el, children: kids });
          continue;
        }
      }
      out.push(el);
    }
    return changed ? out : items;
  };
  return filter(list);
}

/** Insert nodes into parent (null = root) at index (-1 = end). */
export function insertElements(list: ElementNode[], parentId: string | null, index: number, nodes: ElementNode[]): ElementNode[] {
  const insert = (siblings: ElementNode[]) => {
    const copy = siblings.slice();
    const at = index < 0 || index > copy.length ? copy.length : index;
    copy.splice(at, 0, ...nodes);
    return copy;
  };
  if (parentId === null) return insert(list);
  const path = findPath(list, parentId);
  if (!path) return list;
  return updateList(list, path, insert);
}

/** Whether `id` is `ancestorId` or inside it. */
export function isInside(list: ElementNode[], id: string, ancestorId: string): boolean {
  if (id === ancestorId) return true;
  const anc = findElement(list, ancestorId);
  if (!anc?.children) return false;
  return findPath(anc.children, id) !== null;
}

/**
 * Move elements to a new parent/index. Index is relative to the target list
 * before removal; it is adjusted when moving within the same parent.
 */
export function moveElements(list: ElementNode[], ids: string[], parentId: string | null, index: number): ElementNode[] {
  if (parentId && ids.some((id) => isInside(list, parentId, id))) return list; // cannot move into itself
  const nodes = ids.map((id) => findElement(list, id)).filter((n): n is ElementNode => !!n);
  if (!nodes.length) return list;
  const targetSiblings = parentId === null ? list : findElement(list, parentId)?.children ?? [];
  let adjusted = index < 0 ? targetSiblings.length : index;
  for (const n of nodes) {
    const i = targetSiblings.findIndex((s) => s.id === n.id);
    if (i !== -1 && i < adjusted) adjusted--;
  }
  const without = removeElements(list, ids);
  return insertElements(without, parentId, adjusted, nodes);
}

/** Deep clone with fresh IDs. */
export function cloneWithNewIds(node: ElementNode): ElementNode {
  const copy: ElementNode = JSON.parse(JSON.stringify(node));
  const regen = (n: ElementNode) => {
    n.id = newId();
    n.children?.forEach(regen);
  };
  regen(copy);
  return copy;
}

export function duplicateElements(list: ElementNode[], ids: string[]): { list: ElementNode[]; newIds: string[] } {
  let out = list;
  const newIds: string[] = [];
  for (const id of ids) {
    const path = findPath(out, id);
    if (!path) continue;
    const parent = path.length > 1 ? getAt(out, path.slice(0, -1)) : null;
    const node = getAt(out, path);
    if (!node) continue;
    const clone = cloneWithNewIds(node);
    newIds.push(clone.id);
    out = insertElements(out, parent?.id ?? null, path[path.length - 1] + 1, [clone]);
  }
  return { list: out, newIds };
}

export function depthOf(list: ElementNode[], id: string): number {
  return (findPath(list, id)?.length ?? 0) - 1;
}
