import { beforeEach, describe, expect, it } from 'vitest';
import { makeStore } from './helpers';
import { findElement, findParent } from '../../src/engine/tree';
import type { ElementNode } from '../../src/shared/types';

const el = (id: string, type = 'text', extra: Partial<ElementNode> = {}): ElementNode => ({ id, type, props: {}, style: {}, ...extra });

beforeEach(() => localStorage.clear());

describe('Store', () => {
  it('click-to-add wraps root widgets in a boxed container and adds into a selected container', () => {
    const s = makeStore();
    const h = s.addWidget('heading')!;
    const root = s.get().doc.elements[0];
    expect(root.type).toBe('container');
    expect(root.props.contentWidth).toBe('boxed');
    expect(root.children?.[0].id).toBe(h.id);
    expect(h.props.text).toBe('Heading');
    s.select(root.id);
    const t = s.addWidget('text')!;
    expect(findParent(s.get().doc.elements, t.id)?.id).toBe(root.id);
    expect(s.get().saveStatus).toBe('dirty');
  });

  it('style edits target the active device or hover, empty removes, undo restores', () => {
    const s = makeStore({ elements: [el('aaaa')] });
    s.setStyle('aaaa', 'color', '#111');
    s.set({ device: 'mobile' });
    s.setStyle('aaaa', 'color', '#222');
    s.set({ styleState: 'hover' });
    s.setStyle('aaaa', 'color', '#333');
    expect(findElement(s.get().doc.elements, 'aaaa')?.style).toEqual({ desktop: { color: '#111' }, mobile: { color: '#222' }, hover: { color: '#333' } });
    s.history.seal(); // a separate user action (otherwise same-key edits coalesce)
    s.setStyle('aaaa', 'color', '');
    expect(findElement(s.get().doc.elements, 'aaaa')?.style.hover).toBeUndefined();
    s.undo();
    expect(findElement(s.get().doc.elements, 'aaaa')?.style.hover).toEqual({ color: '#333' });
  });

  it('typing coalesces into one undo step; selection change seals it', () => {
    const s = makeStore({ elements: [el('aaaa'), el('bbbb')] });
    s.setProp('aaaa', 'content', 'H');
    s.setProp('aaaa', 'content', 'He');
    s.setProp('aaaa', 'content', 'Hey');
    s.select('bbbb');
    s.setProp('aaaa', 'content', 'Hey!');
    s.undo();
    expect(findElement(s.get().doc.elements, 'aaaa')?.props.content).toBe('Hey');
    s.undo();
    expect(findElement(s.get().doc.elements, 'aaaa')?.props.content).toBeUndefined();
    expect(s.get().canUndo).toBe(false);
    s.redo();
    expect(findElement(s.get().doc.elements, 'aaaa')?.props.content).toBe('Hey');
  });

  it('locked elements cannot be removed or moved', () => {
    const s = makeStore({ elements: [el('aaaa', 'text', { locked: true }), el('bbbb')] });
    const before = s.get().doc;
    s.remove(['aaaa']);
    s.move(['aaaa'], null, 2);
    expect(s.get().doc).toBe(before);
    expect(s.get().toasts.length).toBe(2);
  });

  it('groups siblings, duplicates and nudges', () => {
    const s = makeStore({ elements: [el('aaaa'), el('bbbb'), el('cccc')] });
    s.group(['bbbb', 'aaaa']);
    const wrap = s.get().doc.elements[0];
    expect(wrap.type).toBe('container');
    expect(wrap.children?.map((c) => c.id)).toEqual(['aaaa', 'bbbb']);
    s.nudge('cccc', -1);
    expect(s.get().doc.elements.map((e) => e.id)).toEqual(['cccc', wrap.id]);
    s.duplicate(['cccc']);
    expect(s.get().doc.elements).toHaveLength(3);
    expect(s.get().selection[0]).not.toBe('cccc');
  });

  it('replaceDoc can be undone (recovery restore never discards the current doc)', () => {
    const s = makeStore({ elements: [el('aaaa')] });
    s.replaceDoc({ schemaVersion: 1, type: 'page', settings: {}, elements: [el('zzzz')] }, 'Restore');
    expect(s.get().doc.elements[0].id).toBe('zzzz');
    s.undo();
    expect(s.get().doc.elements[0].id).toBe('aaaa');
  });
});
