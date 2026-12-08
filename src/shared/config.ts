import type { EditorConfig, SharedConfig, WidgetSchema, ControlCss } from './types';
import type { CompilerConfig } from '../engine/style-compiler';

declare global {
  interface Window {
    avbEditorConfig?: EditorConfig;
    avbAdminConfig?: SharedConfig & { newPageUrl: string };
    AVBFrontend?: { init: (root: ParentNode) => void };
  }
}

let cached: EditorConfig | null = null;

export function setConfig(cfg: EditorConfig): void {
  cached = cfg;
  widgetMap = null;
  compilerCfg = null;
}

export function config(): EditorConfig {
  if (!cached) {
    if (!window.avbEditorConfig) throw new Error('Advercio Visual Builder: editor configuration missing.');
    cached = window.avbEditorConfig;
  }
  return cached;
}

let widgetMap: Map<string, WidgetSchema> | null = null;
export function widgetSchema(type: string): WidgetSchema | undefined {
  if (!widgetMap) widgetMap = new Map(config().widgets.map((w) => [w.type, w]));
  return widgetMap.get(type);
}

export function containerTypes(): Record<string, boolean> {
  const out: Record<string, boolean> = {};
  for (const w of config().widgets) out[w.type] = w.isContainer;
  return out;
}

let compilerCfg: CompilerConfig | null = null;
export function compilerConfig(breakpoints?: CompilerConfig['breakpoints']): CompilerConfig {
  if (!compilerCfg) {
    const c = config();
    const widgetCss: Record<string, Record<string, ControlCss>> = {};
    for (const w of c.widgets) {
      const m: Record<string, ControlCss> = {};
      for (const ctl of w.controls) if (ctl.css) m[ctl.key] = ctl.css;
      widgetCss[w.type] = m;
    }
    compilerCfg = { styleProps: c.styleProps, patterns: c.patterns, layoutKeys: c.layoutKeys, breakpoints: c.breakpoints, widgetCss, containers: containerTypes() };
  }
  return breakpoints ? { ...compilerCfg, breakpoints } : compilerCfg;
}
