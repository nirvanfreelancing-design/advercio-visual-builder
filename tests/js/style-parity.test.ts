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

describe('editor device mode', () => {
  const c = fixture.cases.find((x) => x.name === 'responsive cascade')!;
  const hide = fixture.cases.find((x) => x.name === 'hide on devices')!;
  it('emits exactly the cascade of the selected device, without queries', () => {
    expect(compileStyles(c.elements, fixture.config, { mode: 'device', device: 'desktop' })).toBe('.avb-el-bbbb2222{font-size:20px}');
    expect(compileStyles(c.elements, fixture.config, { mode: 'device', device: 'tablet' })).toBe('.avb-el-bbbb2222{font-size:20px}.avb-el-bbbb2222{font-size:18px}.avb-el-bbbb2222{font-size:16px}');
    expect(compileStyles(c.elements, fixture.config, { mode: 'device', device: 'mobile' })).not.toContain('@');
  });
  it('applies hide-on only for the selected device', () => {
    expect(compileStyles(hide.elements, fixture.config, { mode: 'device', device: 'tablet' })).toBe('');
    expect(compileStyles(hide.elements, fixture.config, { mode: 'device', device: 'mobile', hiddenDeclaration: 'opacity:.35' })).toBe('.avb-el-jjjj0000,.avb-el-kkkk1111{opacity:.35}');
  });
});
