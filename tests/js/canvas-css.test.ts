import { describe, expect, it } from 'vitest';
// @ts-expect-error -- plain ESM build helper without type declarations
import { canvasResponsiveCss, splitResponsive } from '../../scripts/canvas-css.mjs';

describe('canvasResponsiveCss', () => {
  it('re-scopes max-width media blocks to the canvas devices that fit', () => {
    const css = `.a{color:red}
@media (max-width: 1024px) { .x, .y .z { display: none; } }
@media (max-width: 767px) { .m { grid-template-columns: 1fr; } }
@media (prefers-reduced-motion: reduce) { .r { animation: none; } }`;
    const out = (canvasResponsiveCss(css) as string).trim().split('\n');
    expect(out).toEqual([
      '.avb-canvas-scroll[data-device="tablet"] .x,.avb-canvas-scroll[data-device="mobile"] .x,.avb-canvas-scroll[data-device="tablet"] .y .z,.avb-canvas-scroll[data-device="mobile"] .y .z{display: none;}',
      '.avb-canvas-scroll[data-device="mobile"] .m{grid-template-columns: 1fr;}',
    ]);
  });
});

describe('splitResponsive', () => {
  it('moves only the widget breakpoint blocks out of the base stylesheet', () => {
    const css =
      '.a{color:red}@media(max-width:1024px){.x{display:none}}@media(max-width:782px){.adm{top:46px}}' +
      '@media (max-width: 767px){.m{a:b}.n{c:d}}@media(max-width:480px){.s{e:f}}@media print{.p{display:none}}.z{color:blue}';
    const { base, responsive } = splitResponsive(css) as { base: string; responsive: string };
    expect(base).toBe('.a{color:red}@media(max-width:782px){.adm{top:46px}}@media print{.p{display:none}}.z{color:blue}');
    expect(responsive.trim().split('\n')).toEqual([
      '@media(max-width:1024px){.x{display:none}}',
      '@media (max-width: 767px){.m{a:b}.n{c:d}}',
      '@media(max-width:480px){.s{e:f}}',
    ]);
  });
});
