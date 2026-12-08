import { describe, expect, it } from 'vitest';
import fixtureJson from '../fixtures/style-parity.json';
import { compileStyles, type CompilerConfig } from '../../src/engine/style-compiler';
import type { ElementNode, StyleMap } from '../../src/shared/types';

interface Case { name: string; elements: ElementNode[]; page?: StyleMap; pageSelector?: string; expected: string }
const fixture = fixtureJson as unknown as { config: CompilerConfig; cases: Case[] };

describe('style compiler parity with PHP (tests/fixtures/style-parity.json)', () => {
  it.each(fixture.cases.map((c) => [c.name, c] as const))('%s', (_name, c) => {
    expect(compileStyles(c.elements, fixture.config, { pageStyle: c.page, pageSelector: c.pageSelector })).toBe(c.expected);
  });

  it('container mode only swaps the at-rule', () => {
    const c = fixture.cases.find((x) => x.name === 'responsive cascade')!;
    const css = compileStyles(c.elements, fixture.config, { mode: 'container', containerName: 'avb-canvas' });
    expect(css).toBe(c.expected.replaceAll('@media ', '@container avb-canvas '));
  });
});
