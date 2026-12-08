/**
 * Responsive style compiler. Mirrors includes/Style/StyleCompiler.php;
 * both are tested against tests/fixtures/style-parity.json.
 */
import type { ElementNode, StyleMap, StylePropDef, Device, ControlCss } from '../shared/types';

export interface CompilerConfig {
  styleProps: Record<string, StylePropDef>;
  patterns: Record<string, string>;
  layoutKeys: string[];
  breakpoints: Record<'laptop' | 'tablet' | 'mobile', number>;
  /** type => controlKey => css mapping */
  widgetCss: Record<string, Record<string, ControlCss>>;
  /** type => isContainer */
  containers: Record<string, boolean>;
}

/**
 * media: frontend (viewport media queries).
 * container: container queries on a named container.
 * device: the editor canvas; emits exactly the cascade of one device
 *   (desktop -> laptop -> tablet -> mobile) without any query, so the canvas
 *   shows the selected device regardless of how wide the editor window is.
 */
export type QueryMode = 'media' | 'container' | 'device';

const BLOCK = /[;{}<>\\`]|\/\*|expression|javascript:|@import|behavior/i;
const regexCache = new Map<string, RegExp>();

function rx(pattern: string): RegExp {
  let r = regexCache.get(pattern);
  if (!r) {
    r = new RegExp(pattern, 'i');
    regexCache.set(pattern, r);
  }
  return r;
}

/** Validate a CSS value (mirror of Properties::validate). Returns null when invalid. */
export function validateValue(value: unknown, type: string, enumValues: string[], patterns: Record<string, string>): string | null {
  if (typeof value === 'number') value = String(value);
  if (typeof value !== 'string') return null;
  const v = value.replace(/\s+/g, ' ').trim();
  if (v === '' || v.length > 300 || BLOCK.test(v)) return null;
  if (type === 'enum') return enumValues.includes(v) ? v : null;
  if (type === 'spacing') {
    const parts = v.split(' ');
    if (parts.length > 4) return null;
    return parts.every((p) => validateValue(p, 'length', [], patterns) !== null) ? v : null;
  }
  if (type === 'image') {
    const m = /^url\(\s*["']?([^"'()\s]+)["']?\s*\)$/i.exec(v);
    if (m) return /^https?:\/\//i.test(m[1]) ? `url("${m[1]}")` : null;
    return validateValue(v, 'gradient', [], patterns);
  }
  const pattern = patterns[type];
  if (!pattern) return null;
  if (/url\(/i.test(v) || /var\((?!--avb-)/i.test(v)) return null;
  return rx(pattern).test(v) ? v : null;
}

export function deviceQuery(device: Exclude<Device, 'desktop'>, bps: CompilerConfig['breakpoints']): string {
  return `(max-width: ${bps[device]}px)`;
}

export function rangeQuery(device: Device, bps: CompilerConfig['breakpoints']): string {
  switch (device) {
    case 'desktop':
      return `(min-width: ${bps.laptop + 1}px)`;
    case 'laptop':
      return `(min-width: ${bps.tablet + 1}px) and (max-width: ${bps.laptop}px)`;
    case 'tablet':
      return `(min-width: ${bps.mobile + 1}px) and (max-width: ${bps.tablet}px)`;
    default:
      return `(max-width: ${bps.mobile}px)`;
  }
}

type Rule = [string, string[]];

export interface CompileOptions {
  mode?: QueryMode;
  containerName?: string;
  /** Target device for mode 'device'. */
  device?: Device;
  /** Declaration used for elements hidden on a device (editor shows them faded). */
  hiddenDeclaration?: string;
  pageStyle?: StyleMap;
  pageSelector?: string;
}

export function compileStyles(elements: ElementNode[], cfg: CompilerConfig, opts: CompileOptions = {}): string {
  const rules: Partial<Record<string, Rule[]>> = {};
  const hidden: Partial<Record<Device, string[]>> = {};
  const layout = new Set(cfg.layoutKeys);

  const collectStyle = (selector: string, style: StyleMap, controls: Record<string, ControlCss>, boxed: boolean) => {
    for (const state of ['desktop', 'laptop', 'tablet', 'mobile', 'hover'] as const) {
      const values = style[state];
      if (!values) continue;
      const hover = state === 'hover';
      const grouped = new Map<string, string[]>();
      for (const [key, raw] of Object.entries(values)) {
        const prop = cfg.styleProps[key];
        let sel: string;
        let decl: string;
        if (prop) {
          const v = validateValue(raw, prop.type, prop.enum, cfg.patterns);
          if (v === null) continue;
          sel = selector;
          if (boxed && layout.has(key)) sel += (hover ? ':hover' : '') + '>.avb-container-inner';
          else if (hover) sel += ':hover';
          decl = `${prop.css}:${v}`;
        } else if (controls[key]) {
          const css = controls[key];
          const v = validateValue(raw, css.type, css.enum ?? [], cfg.patterns);
          if (v === null) continue;
          if (!css.selector) sel = selector + (hover ? ':hover' : '');
          else sel = css.selector.split(',').map((p) => `${selector} ${p.trim()}${hover ? ':hover' : ''}`).join(',');
          decl = `${css.property}:${v}`;
        } else continue;
        const list = grouped.get(sel) ?? [];
        list.push(decl);
        grouped.set(sel, list);
      }
      for (const [sel, decls] of grouped) (rules[state] ??= []).push([sel, decls]);
    }
  };

  const collect = (list: ElementNode[]) => {
    for (const el of list) {
      const selector = `.avb-el-${el.id}`;
      const controls = cfg.widgetCss[el.type] ?? {};
      const boxed = !!cfg.containers[el.type] && el.props?.contentWidth === 'boxed';
      collectStyle(selector, el.style ?? {}, controls, boxed);
      for (const d of el.advanced?.hideOn ?? []) (hidden[d] ??= []).push(selector);
      if (el.children) collect(el.children);
    }
  };

  if (opts.pageSelector && opts.pageStyle) collectStyle(opts.pageSelector, opts.pageStyle, {}, false);
  collect(elements);

  const print = (list: Rule[] = []) => list.map(([s, d]) => `${s}{${d.join(';')}}`).join('');
  const hiddenDecl = opts.hiddenDeclaration ?? 'display:none!important';
  if (opts.mode === 'device') {
    const target = opts.device ?? 'desktop';
    const order: Device[] = ['desktop', 'laptop', 'tablet', 'mobile'];
    let out = print(rules.desktop) + print(rules.hover);
    for (const d of order.slice(1, order.indexOf(target) + 1)) out += print(rules[d]);
    if (hidden[target]?.length) out += `${hidden[target]!.join(',')}{${hiddenDecl}}`;
    return out;
  }
  const at = opts.mode === 'container' ? `@container ${opts.containerName ?? 'avb-canvas'} ` : '@media ';
  let css = print(rules.desktop) + print(rules.hover);
  for (const d of ['laptop', 'tablet', 'mobile'] as const) {
    if (rules[d]?.length) css += `${at}${deviceQuery(d, cfg.breakpoints)}{${print(rules[d])}}`;
  }
  for (const d of ['desktop', 'laptop', 'tablet', 'mobile'] as const) {
    if (hidden[d]?.length) css += `${at}${rangeQuery(d, cfg.breakpoints)}{${hidden[d]!.join(',')}{${hiddenDecl}}}`;
  }
  return css;
}
