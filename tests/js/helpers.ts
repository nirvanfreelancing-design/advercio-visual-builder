import { setConfig } from '../../src/shared/config';
import { Store, setStore, type EditorState } from '../../src/editor/store';
import type { BuilderDocument, EditorConfig, WidgetSchema } from '../../src/shared/types';

const w = (type: string, isContainer = false, controls: WidgetSchema['controls'] = []): WidgetSchema => ({
  type, title: type, category: 'basic', icon: 'box', keywords: [], isContainer, controls, defaultStyle: {}, preview: 'client',
});

/** Minimal editor config for unit tests (no WordPress involved). */
export function testConfig(): void {
  setConfig({
    widgets: [w('container', true), w('heading', false, [{ key: 'text', type: 'text', label: 'Text', default: 'Heading' } as never]), w('text'), w('button')],
    styleProps: {}, patterns: {}, layoutKeys: [], breakpoints: { laptop: 1366, tablet: 1024, mobile: 767 },
  } as unknown as EditorConfig);
}

export function makeStore(doc: Partial<BuilderDocument> = {}): Store {
  testConfig();
  const state: EditorState = {
    doc: { schemaVersion: 1, type: 'page', settings: {}, elements: [], ...doc },
    selection: [], hovered: null, device: 'desktop', zoom: 1, fit: 1, leftTab: 'elements', leftOpen: true, rightTab: 'content', styleState: 'normal',
    saveStatus: 'saved', savedAt: null, version: 1, post: {} as EditorState['post'], settings: {} as EditorState['settings'],
    drag: null, drop: null, inlineEditing: null, toasts: [], contextMenu: null, modal: null, preview: false, canUndo: false, canRedo: false, historyTick: 0,
  };
  const s = new Store(state);
  setStore(s);
  return s;
}
