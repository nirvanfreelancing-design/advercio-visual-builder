/**
 * The editor canvas is not an iframe, so viewport media queries in
 * frontend.css (widget internals such as news grids or menus) would follow the
 * editor *window*, not the device selected in the toolbar. This re-scopes every
 * top-level `@media (max-width: Npx)` block to the canvas devices whose canvas
 * width is <= N, e.g. `.avb-canvas-scroll[data-device="mobile"] .avb-posts--grid`.
 */
export const CANVAS_WIDTHS = { laptop: 1280, tablet: 768, mobile: 390 };

/** Split a CSS block body into top-level `selector { declarations }` rules. */
function rules(body) {
  const out = [];
  let depth = 0;
  let start = 0;
  let selector = '';
  for (let i = 0; i < body.length; i++) {
    const ch = body[i];
    if (ch === '{') {
      if (depth === 0) {
        selector = body.slice(start, i).trim();
        start = i + 1;
      }
      depth++;
    } else if (ch === '}') {
      depth--;
      if (depth === 0) {
        out.push([selector, body.slice(start, i).trim()]);
        start = i + 1;
      }
    }
  }
  return out;
}

export function canvasResponsiveCss(css) {
  const text = css.replace(/\/\*[\s\S]*?\*\//g, '');
  let out = '';
  const re = /@media\s*\(\s*max-width\s*:\s*(\d+)px\s*\)\s*\{/g;
  let m;
  while ((m = re.exec(text))) {
    // Find the matching close brace of the @media block.
    let depth = 1;
    let i = re.lastIndex;
    for (; i < text.length && depth; i++) {
      if (text[i] === '{') depth++;
      else if (text[i] === '}') depth--;
    }
    const body = text.slice(re.lastIndex, i - 1);
    re.lastIndex = i;
    const max = Number(m[1]);
    const devices = Object.entries(CANVAS_WIDTHS)
      .filter(([, w]) => w <= max)
      .map(([d]) => d);
    if (!devices.length) continue;
    for (const [selector, decls] of rules(body)) {
      if (selector.startsWith('@')) continue; // nested at-rules are not re-scoped
      const scoped = selector
        .split(',')
        .flatMap((s) => devices.map((d) => `.avb-canvas-scroll[data-device="${d}"] ${s.trim()}`))
        .join(',');
      out += `${scoped}{${decls}}\n`;
    }
  }
  return out;
}
