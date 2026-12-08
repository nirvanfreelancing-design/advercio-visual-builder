import { describe, expect, it } from 'vitest';
import * as T from '../../src/engine/tree';
import type { ElementNode } from '../../src/shared/types';

const el = (id: string, children?: ElementNode[]): ElementNode => ({ id, type: children ? 'container' : 'text', props: {}, style: {}, ...(children ? { children } : {}) });
const ids = (list: ElementNode[]): unknown => list.map((n) => (n.children ? { [n.id]: ids(n.children) } : n.id));
const tree = () => [el('root1', [el('aaaa', []), el('bbbb'), el('cccc')]), el('root2', [el('dddd')]), el('eeee')];

describe('tree', () => {
  it('finds paths, parents and ancestors', () => {
    const t = tree();
    expect(T.findPath(t, 'cccc')).toEqual([0, 2]);
    expect(T.findParent(t, 'dddd')?.id).toBe('root2');
    expect(T.findParent(t, 'eeee')).toBeNull();
    expect(T.ancestors(t, 'bbbb').map((a) => a.id)).toEqual(['root1']);
    expect(T.countElements(t)).toBe(7);
    expect(T.depthOf(t, 'dddd')).toBe(1);
  });

  it('updates immutably with structural sharing', () => {
    const t = tree();
    const next = T.updateElement(t, 'dddd', (n) => ({ ...n, name: 'x' }));
    expect(next).not.toBe(t);
    expect(next[0]).toBe(t[0]);
    expect(next[2]).toBe(t[2]);
    expect(T.findElement(next, 'dddd')?.name).toBe('x');
    expect(T.findElement(t, 'dddd')?.name).toBeUndefined();
  });

  it('removes nested nodes and returns same list when nothing changed', () => {
    const t = tree();
    expect(ids(T.removeElements(t, ['bbbb', 'root2']))).toEqual([{ root1: [{ aaaa: [] }, 'cccc'] }, 'eeee']);
    expect(T.removeElements(t, ['zzzz'])).toBe(t);
  });

  it('inserts at index, end, and into a parent', () => {
    const t = tree();
    expect(ids(T.insertElements(t, null, 1, [el('new1')]))).toEqual([{ root1: [{ aaaa: [] }, 'bbbb', 'cccc'] }, 'new1', { root2: ['dddd'] }, 'eeee']);
    expect(T.findElement(T.insertElements(t, 'aaaa', -1, [el('new2')]), 'aaaa')?.children?.map((c) => c.id)).toEqual(['new2']);
    expect(T.insertElements(t, 'missing', 0, [el('x')])).toBe(t);
  });

  it('moves within the same parent with index adjustment', () => {
    const t = tree();
    const moved = T.moveElements(t, ['bbbb'], 'root1', 3); // to the end
    expect(T.findElement(moved, 'root1')?.children?.map((c) => c.id)).toEqual(['aaaa', 'cccc', 'bbbb']);
    const up = T.moveElements(t, ['cccc'], 'root1', 0);
    expect(T.findElement(up, 'root1')?.children?.map((c) => c.id)).toEqual(['cccc', 'aaaa', 'bbbb']);
  });

  it('moves across parents and refuses moving into itself', () => {
    const t = tree();
    const moved = T.moveElements(t, ['dddd'], 'aaaa', 0);
    expect(T.findParent(moved, 'dddd')?.id).toBe('aaaa');
    expect(T.findElement(moved, 'root2')?.children).toEqual([]);
    expect(T.moveElements(t, ['root1'], 'aaaa', 0)).toBe(t);
    expect(T.isInside(t, 'aaaa', 'root1')).toBe(true);
  });

  it('duplicates with fresh unique IDs right after the original', () => {
    const t = tree();
    const { list, newIds } = T.duplicateElements(t, ['root1']);
    expect(list.length).toBe(4);
    expect(list[1].id).toBe(newIds[0]);
    const all = new Set<string>();
    T.walk(list, (n) => {
      expect(all.has(n.id)).toBe(false);
      all.add(n.id);
      expect(n.id).toMatch(T.ID_PATTERN);
    });
    expect(all.size).toBe(11);
  });
});
