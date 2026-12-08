import { beforeEach, describe, expect, it } from 'vitest';
import { makeStore } from './helpers';
import { copy, cut, paste, pasteStyle, hasClipboard } from '../../src/editor/clipboard';
import { findElement, walk } from '../../src/engine/tree';
import type { ElementNode } from '../../src/shared/types';

const el = (id: string, type = 'text', extra: Partial<ElementNode> = {}): ElementNode => ({ id, type, props: {}, style: {}, ...extra });

beforeEach(() => localStorage.clear());

describe('clipboard', () => {
  it('copies top-level selection only and pastes with fresh IDs after the selection', async () => {
    const s = makeStore({ elements: [el('cont1', 'container', { children: [el('aaaa', 'text', { props: { content: 'x' } }), el('bbbb')] })] });
    s.set({ selection: ['cont1', 'aaaa'] });
    copy();
    expect(hasClipboard()).toBe(true);
    s.set({ selection: ['cont1'] });
    await paste();
    const els = s.get().doc.elements;
    // Pasted into the selected container (insertion point), as one container copy.
    const ids: string[] = [];
    walk(els, (n) => ids.push(n.id));
    expect(new Set(ids).size).toBe(ids.length);
    expect(ids.filter((i) => i === 'aaaa')).toHaveLength(1);
    expect(ids.length).toBe(6);
  });

  it('wraps nothing at root when pasting non-containers; pastes after the selected root element', async () => {
    const s = makeStore({ elements: [el('cont1', 'container', { children: [] }), el('cont2', 'container', { children: [] })] });
    localStorage.setItem('avb-clipboard', JSON.stringify({ format: 'advercio-visual-builder/elements', elements: [el('tttt')] }));
    s.set({ selection: [] });
    await paste();
    expect(s.get().doc.elements.at(-1)?.type).toBe('text');
  });

  it('ignores foreign clipboard formats and malformed JSON', async () => {
    const s = makeStore({ elements: [] });
    await paste('{"elements":[{"type":"text"}]}');
    await paste('not json');
    expect(s.get().doc.elements).toHaveLength(0);
  });

  it('normalises pasted data (bad IDs regenerated, scripts stay inert data)', async () => {
    const s = makeStore({ elements: [] });
    await paste(JSON.stringify({ format: 'advercio-visual-builder/elements', elements: [{ id: '<img onerror=x>', type: 'container', children: [{ id: 'k', type: 'text' }] }] }));
    walk(s.get().doc.elements, (n) => expect(n.id).toMatch(/^[A-Za-z0-9_-]{4,32}$/));
  });

  it('cut removes, paste style copies style only', () => {
    const s = makeStore({ elements: [el('aaaa', 'text', { style: { desktop: { color: 'red' } } }), el('bbbb', 'text', { props: { content: 'keep' } })] });
    s.set({ selection: ['aaaa'] });
    copy();
    s.set({ selection: ['bbbb'] });
    pasteStyle();
    expect(findElement(s.get().doc.elements, 'bbbb')).toMatchObject({ props: { content: 'keep' }, style: { desktop: { color: 'red' } } });
    s.set({ selection: ['aaaa'] });
    cut();
    expect(findElement(s.get().doc.elements, 'aaaa')).toBeNull();
  });
});
