import { describe, expect, it } from 'vitest';
import { MAX_DEPTH, migrate, normalizeDocument } from '../../src/engine/document';
import { ID_PATTERN, walk } from '../../src/engine/tree';

const containers = { container: true };

describe('normalizeDocument', () => {
  it('regenerates invalid and duplicate IDs and drops invalid nodes', () => {
    const { doc, warnings } = normalizeDocument(
      { schemaVersion: 1, type: 'page', elements: [{ id: 'dup1', type: 'text' }, { id: 'dup1', type: 'text' }, { id: 'bad id!', type: 'Heading' }, { nope: true }, 'x'] },
      containers,
    );
    const seen = new Set<string>();
    walk(doc.elements, (n) => {
      expect(n.id).toMatch(ID_PATTERN);
      expect(seen.has(n.id)).toBe(false);
      seen.add(n.id);
    });
    expect(doc.elements).toHaveLength(3);
    expect(doc.elements[0].id).toBe('dup1');
    expect(doc.elements[2].type).toBe('heading');
    expect(warnings.length).toBe(2);
  });

  it('migrates v0 documents (content/settings) and refuses newer schemas', () => {
    const { doc } = normalizeDocument({ content: [{ id: 'abcd', type: 'container', settings: { tag: 'section' }, children: [{ id: 'efgh', type: 'text', settings: { content: 'hi' } }] }] }, containers);
    expect(doc.schemaVersion).toBe(1);
    expect(doc.elements[0].props).toEqual({ tag: 'section' });
    expect(doc.elements[0].children?.[0].props).toEqual({ content: 'hi' });
    expect(migrate({ schemaVersion: 99 })).toBeNull();
    expect(() => normalizeDocument({ schemaVersion: 99, elements: [] }, containers)).toThrow();
  });

  it('keeps only scalar style values, preserves unicode, and enforces depth', () => {
    const { doc } = normalizeDocument({ schemaVersion: 1, elements: [{ id: 'abcd', type: 'heading', props: { text: 'नमस्ते — hello' }, style: { desktop: { color: '#fff', bad: { x: 1 }, n: 3 }, nonsense: { a: 'b' } } }] }, containers);
    expect(doc.elements[0].props.text).toBe('नमस्ते — hello');
    expect(doc.elements[0].style).toEqual({ desktop: { color: '#fff', n: '3' } });

    let deep: Record<string, unknown> = { id: 'leaf', type: 'text' };
    for (let i = 0; i < MAX_DEPTH + 5; i++) deep = { type: 'container', children: [deep] };
    const res = normalizeDocument({ schemaVersion: 1, elements: [deep] }, containers);
    let max = 0;
    walk(res.doc.elements, (_n, d) => (max = Math.max(max, d)));
    expect(max).toBeLessThan(MAX_DEPTH);
    expect(res.warnings.some((w) => w.includes('depth'))).toBe(true);
  });

  it('returns an empty document for garbage', () => {
    expect(normalizeDocument(null, containers).doc.elements).toEqual([]);
  });
});
