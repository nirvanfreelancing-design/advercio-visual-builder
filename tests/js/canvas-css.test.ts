import { describe, expect, it } from 'vitest';
// @ts-expect-error -- plain ESM build helper without type declarations
import { canvasResponsiveCss } from '../../scripts/canvas-css.mjs';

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
