/**
 * Live canvas: renders the document, handles selection, hover, drag-and-drop,
 * inline text editing and the selection overlay. Responsive previews use CSS
 * container queries, so the canvas width drives breakpoints without an iframe.
 */
import { memo, useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState, type DragEvent as RDragEvent, type MouseEvent as RMouseEvent } from 'react';
import type { ElementNode } from '../../shared/types';
import { compilerConfig, config, widgetSchema } from '../../shared/config';
import { compileStyles } from '../../engine/style-compiler';
import * as tree from '../../engine/tree';
import { createElement, defaultProps } from '../../engine/document';
import { renderers } from '../renderers';
import { cached, onComponents, requestPreview, setPreviewContext } from '../server-preview';
import { sanitizeHtml, textOf } from '../sanitize-html';
import { store, useEditor, rememberRecent, type DropTarget } from '../store';
import { __, sprintf } from '../../shared/i18n';
import { Icon } from './ui';
import { LAYOUT_PRESETS, buildPreset } from '../presets';
import { api } from '../../shared/api';

export const DEVICE_WIDTHS = { desktop: 0, laptop: 1280, tablet: 768, mobile: 390 } as const;

const propsKeys = new WeakMap<object, number>();
let propsCounter = 0;
function propsKey(props: object): number {
  let k = propsKeys.get(props);
  if (k === undefined) {
    k = ++propsCounter;
    propsKeys.set(props, k);
  }
  return k;
}

/* ----------------------------------------------------------------- elements */

function ServerWidget({ node }: { node: ElementNode }) {
  const [html, setHtml] = useState<string | undefined>(() => cached(node));
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    let alive = true;
    const hit = cached(node);
    if (hit !== undefined) setHtml(hit);
    else void requestPreview(node).then((h) => alive && setHtml(h));
    return () => {
      alive = false;
    };
  }, [node.props, node.dynamic, node.type]); // eslint-disable-line react-hooks/exhaustive-deps
  useEffect(() => {
    if (html && ref.current) window.AVBFrontend?.init(ref.current);
  }, [html]);
  if (html === undefined) return <div className="avb-loading-preview" aria-busy="true"><span /></div>;
  return <div ref={ref} className="avb-server-preview" dangerouslySetInnerHTML={{ __html: html || `<div class="avb-placeholder">${widgetSchema(node.type)?.title ?? node.type}</div>` }} />;
}

const CanvasElement = memo(function CanvasElement({ node }: { node: ElementNode }) {
  const schema = widgetSchema(node.type);
  const selected = useEditor((s) => s.selection.includes(node.id));
  const props = useMemo(() => {
    const defaults: Record<string, unknown> = {};
    if (schema) for (const c of schema.controls) if (!c.css && c.default !== undefined) defaults[c.key] = c.default;
    return { ...defaults, ...node.props };
  }, [node.props, schema]);

  const cls = ['avb-el', `avb-el-${node.id}`, `avb-w-${node.type}`];
  if (node.advanced?.cssClasses) cls.push(node.advanced.cssClasses);
  if (node.advanced?.hoverEffect) cls.push(`avb-hover-${node.advanced.hoverEffect}`);
  if (selected) cls.push('is-selected');
  if (node.hidden) cls.push('is-hidden-el');
  if (node.locked) cls.push('is-locked');

  let inner;
  if (!schema) inner = <div className="avb-placeholder avb-placeholder--error">{sprintf(__('Unknown element: %s'), node.type)}</div>;
  else if (schema.isContainer) {
    const media = props.background as { url?: string } | undefined;
    const kids = node.children?.length ? node.children.map((c) => <CanvasElement key={c.id} node={c} />) : <EmptyContainer id={node.id} />;
    inner = (
      <>
        {media?.url && (
          <>
            <div className="avb-bg" aria-hidden="true">
              <img src={media.url} alt="" />
            </div>
            <div className="avb-overlay" aria-hidden="true" />
          </>
        )}
        {props.contentWidth === 'boxed' ? <div className="avb-container-inner">{kids}</div> : kids}
      </>
    );
  } else if (schema.preview === 'client' && renderers[node.type]) {
    inner = <InnerKey k={propsKey(node.props)}>{renderers[node.type](props, node)}</InnerKey>;
  } else inner = <ServerWidget node={node} />;

  return (
    <div className={cls.join(' ')} data-avb-id={node.id} data-avb-type={node.type} id={node.advanced?.cssId}>
      {inner}
    </div>
  );
});

/** Remounts static content after inline edits (DOM was edited outside React). */
function InnerKey({ k, children }: { k: number; children: React.ReactNode }) {
  return <WithKey key={k}>{children}</WithKey>;
}
function WithKey({ children }: { children: React.ReactNode }) {
  return <>{children}</>;
}

function EmptyContainer({ id }: { id: string }) {
  return (
    <div className="avb-empty-container" data-avb-empty={id}>
      <button
        type="button"
        className="avb-empty-add"
        onClick={(e) => {
          e.stopPropagation();
          store().select(id);
          store().set({ leftTab: 'elements', leftOpen: true });
        }}
        aria-label={__('Add element to this container')}
      >
        <Icon name="plus" />
      </button>
      <span>{__('Drop elements here')}</span>
    </div>
  );
}

/* ------------------------------------------------------------- drop logic */

function axisOf(container: HTMLElement | null): 'x' | 'y' {
  if (!container) return 'y';
  const cs = getComputedStyle(container);
  if (cs.display.includes('flex')) return cs.flexDirection.startsWith('row') ? 'x' : 'y';
  if (cs.display.includes('grid')) return cs.gridTemplateColumns.split(' ').length > 1 ? 'x' : 'y';
  return 'y';
}

/** Element hosting a container's children (inner wrapper for boxed containers). */
function childHost(wrapper: HTMLElement): HTMLElement {
  const inner = wrapper.querySelector(':scope > .avb-container-inner');
  return (inner as HTMLElement) ?? wrapper;
}

function computeDrop(e: RDragEvent | DragEvent, root: HTMLElement, dragIds: string[]): DropTarget | null {
  const doc = store().get().doc;
  const target = (e.target as HTMLElement).closest<HTMLElement>('[data-avb-id]');
  if (!target || !root.contains(target)) {
    return { parentId: null, index: -1, refId: doc.elements.length ? doc.elements[doc.elements.length - 1].id : null, position: 'after', axis: 'y' };
  }
  const id = target.dataset.avbId!;
  if (dragIds.some((d) => tree.isInside(doc.elements, id, d))) return null;
  const el = tree.findElement(doc.elements, id);
  if (!el) return null;
  const isContainer = !!widgetSchema(el.type)?.isContainer;
  const parentEl = target.parentElement?.closest<HTMLElement>('[data-avb-id]') ?? null;
  const parentId = parentEl && root.contains(parentEl) ? parentEl.dataset.avbId! : null;
  const host = parentEl ? childHost(parentEl) : null;
  const axis = parentId ? axisOf(host) : 'y';
  const rect = target.getBoundingClientRect();
  const pos = axis === 'x' ? (e.clientX - rect.left) / rect.width : (e.clientY - rect.top) / rect.height;
  const siblings = parentId ? tree.findElement(doc.elements, parentId)?.children ?? [] : doc.elements;
  const idx = siblings.findIndex((s) => s.id === id);

  if (isContainer && !el.locked) {
    const edge = Math.min(14, (axis === 'x' ? rect.width : rect.height) * 0.2);
    const px = axis === 'x' ? e.clientX - rect.left : e.clientY - rect.top;
    const size = axis === 'x' ? rect.width : rect.height;
    if (px > edge && px < size - edge) {
      // Inside: find index among children by midpoints.
      const kids = el.children ?? [];
      const innerAxis = axisOf(childHost(target));
      let index = kids.length;
      for (let i = 0; i < kids.length; i++) {
        const kEl = target.querySelector<HTMLElement>(`[data-avb-id="${kids[i].id}"]`);
        if (!kEl) continue;
        const r = kEl.getBoundingClientRect();
        const mid = innerAxis === 'x' ? r.left + r.width / 2 : r.top + r.height / 2;
        if ((innerAxis === 'x' ? e.clientX : e.clientY) < mid) {
          index = i;
          break;
        }
      }
      const refId = kids[index]?.id ?? kids[kids.length - 1]?.id ?? id;
      const position = kids.length === 0 ? 'inside' : index < kids.length ? 'before' : 'after';
      return { parentId: id, index, refId, position, axis: innerAxis };
    }
  }
  const before = pos < 0.5;
  return { parentId, index: before ? idx : idx + 1, refId: id, position: before ? 'before' : 'after', axis };
}

/* --------------------------------------------------------------- overlay */

interface Box {
  id: string;
  top: number;
  left: number;
  width: number;
  height: number;
}

function measure(scroller: HTMLElement, id: string): Box | null {
  const el = scroller.querySelector<HTMLElement>(`[data-avb-id="${id}"]`);
  if (!el) return null;
  const r = el.getBoundingClientRect();
  const s = scroller.getBoundingClientRect();
  return { id, top: r.top - s.top + scroller.scrollTop, left: r.left - s.left + scroller.scrollLeft, width: r.width, height: r.height };
}

function Overlay({ scroller }: { scroller: HTMLElement | null }) {
  const selection = useEditor((s) => s.selection);
  const hovered = useEditor((s) => s.hovered);
  const drop = useEditor((s) => s.drop);
  const doc = useEditor((s) => s.doc);
  const device = useEditor((s) => s.device);
  const zoom = useEditor((s) => s.zoom);
  const inline = useEditor((s) => s.inlineEditing);
  const [boxes, setBoxes] = useState<{ sel: Box[]; hover: Box | null; drop: Box | null }>({ sel: [], hover: null, drop: null });

  useEffect(() => {
    if (!scroller) return;
    let raf = 0;
    let last = '';
    const tick = () => {
      const sel = selection.map((id) => measure(scroller, id)).filter((b): b is Box => !!b);
      const hover = hovered && !selection.includes(hovered) ? measure(scroller, hovered) : null;
      const dropBox = drop?.refId ? measure(scroller, drop.refId) : null;
      const sig = JSON.stringify([sel, hover, dropBox]);
      if (sig !== last) {
        last = sig;
        setBoxes({ sel, hover, drop: dropBox });
      }
      raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [scroller, selection, hovered, drop, doc, device, zoom]);

  const rtl = !!scroller && getComputedStyle(scroller).direction === 'rtl';
  const primaryId = selection[selection.length - 1];
  const primary = primaryId ? tree.findElement(doc.elements, primaryId) : null;
  const primaryBox = boxes.sel.find((b) => b.id === primaryId);
  const parent = primary ? tree.findParent(doc.elements, primary.id) : null;
  const s = store();

  return (
    <div className="avb-overlay-layer" aria-hidden={false}>
      {boxes.hover && <div className="avb-box avb-box--hover" style={boxStyle(boxes.hover)} />}
      {boxes.sel.map((b) => (
        <div key={b.id} className={`avb-box avb-box--selected${b.id === primaryId ? ' is-primary' : ''}`} style={boxStyle(b)} />
      ))}
      {primary && primaryBox && !inline && (
        <div
          className="avb-el-toolbar"
          // Anchored to the element's inline start: its right edge in right-to-left.
          style={rtl ? { top: Math.max(0, primaryBox.top - 30), left: primaryBox.left + primaryBox.width, transform: 'translateX(-100%)' } : { top: Math.max(0, primaryBox.top - 30), left: primaryBox.left }}
          role="toolbar"
          aria-label={__('Element actions')}
        >
          <span className="avb-el-toolbar-label" draggable={!primary.locked} onDragStart={(e) => startMoveDrag(e, [primary.id])} title={__('Drag to move')}>
            <Icon name="move" /> {primary.name || widgetSchema(primary.type)?.title || primary.type}
          </span>
          {parent && (
            <button type="button" onClick={() => s.select(parent.id)} title={__('Select parent')} aria-label={__('Select parent')}>
              <Icon name="arrow-up" />
            </button>
          )}
          <button type="button" onClick={() => s.duplicate([primary.id])} title={__('Duplicate (Ctrl+D)')} aria-label={__('Duplicate')}>
            <Icon name="copy" />
          </button>
          <button type="button" onClick={() => s.remove([primary.id])} title={__('Delete (Del)')} aria-label={__('Delete')} disabled={primary.locked}>
            <Icon name="trash" />
          </button>
        </div>
      )}
      {drop && boxes.drop && <div className={`avb-drop-indicator avb-drop-indicator--${drop.position} avb-axis-${drop.axis}`} style={dropStyle(boxes.drop, drop)} />}
      {inline && primaryBox && <InlineToolbar top={Math.max(0, primaryBox.top - 34)} left={primaryBox.left} />}
    </div>
  );
}

function boxStyle(b: Box) {
  return { top: b.top, left: b.left, width: b.width, height: b.height };
}

function dropStyle(b: Box, d: DropTarget) {
  if (d.position === 'inside') return { top: b.top + 2, left: b.left + 2, width: b.width - 4, height: b.height - 4 };
  if (d.axis === 'x') return { top: b.top, left: d.position === 'before' ? b.left - 2 : b.left + b.width - 1, width: 3, height: b.height };
  return { top: d.position === 'before' ? b.top - 2 : b.top + b.height - 1, left: b.left, width: b.width, height: 3 };
}

function InlineToolbar({ top, left }: { top: number; left: number }) {
  const editing = useEditor((s) => s.inlineEditing);
  const el = editing ? tree.findElement(store().get().doc.elements, editing) : null;
  if (!el || el.type !== 'text') return null;
  const cmd = (name: string, value?: string) => (e: RMouseEvent) => {
    e.preventDefault();
    document.execCommand(name, false, value);
  };
  return (
    <div className="avb-inline-toolbar" style={{ top, left }} role="toolbar" aria-label={__('Text formatting')}>
      <button type="button" onMouseDown={cmd('bold')} aria-label={__('Bold')}><strong>B</strong></button>
      <button type="button" onMouseDown={cmd('italic')} aria-label={__('Italic')}><em>I</em></button>
      <button type="button" onMouseDown={cmd('underline')} aria-label={__('Underline')}><u>U</u></button>
      <button type="button" onMouseDown={cmd('insertUnorderedList')} aria-label={__('Bulleted list')}>•</button>
      <button type="button" onMouseDown={cmd('insertOrderedList')} aria-label={__('Numbered list')}>1.</button>
      <button
        type="button"
        onMouseDown={(e) => {
          e.preventDefault();
          const url = window.prompt(__('Link URL'), 'https://');
          if (url && /^(https?:|mailto:|tel:|#|\/)/i.test(url)) document.execCommand('createLink', false, url);
        }}
        aria-label={__('Link')}
      >
        <Icon name="link" />
      </button>
    </div>
  );
}

/* ------------------------------------------------------------ drag helpers */

export function startMoveDrag(e: RDragEvent, ids: string[]): void {
  e.stopPropagation();
  e.dataTransfer.effectAllowed = 'move';
  e.dataTransfer.setData('text/plain', 'avb-move');
  store().set({ drag: { kind: 'move', ids } });
}

export function startNewDrag(e: RDragEvent, widget: string): void {
  e.dataTransfer.effectAllowed = 'copy';
  e.dataTransfer.setData('text/plain', 'avb-new');
  store().set({ drag: { kind: 'new', widget } });
}

export function startTemplateDrag(e: RDragEvent, templateId: number): void {
  e.dataTransfer.effectAllowed = 'copy';
  e.dataTransfer.setData('text/plain', 'avb-template');
  store().set({ drag: { kind: 'template', templateId } });
}

export async function insertTemplate(templateId: number, parentId: string | null, index: number): Promise<void> {
  try {
    const t = await api<{ document: { elements: ElementNode[] }; title: string }>(`templates/${templateId}`);
    const nodes = (t.document.elements ?? []).map((n) => tree.cloneWithNewIds(n));
    if (nodes.length) store().insert(nodes, parentId, index, sprintf(__('Insert template "%s"'), t.title));
  } catch (err) {
    store().toast((err as Error).message, 'error');
  }
}

function performDrop(target: DropTarget): void {
  const s = store();
  const drag = s.get().drag;
  if (!drag) return;
  if (drag.kind === 'move' && drag.ids) s.move(drag.ids, target.parentId, target.index);
  else if (drag.kind === 'template' && drag.templateId) void insertTemplate(drag.templateId, target.parentId, target.index);
  else if (drag.kind === 'new' && drag.widget) {
    const schema = widgetSchema(drag.widget);
    if (!schema) return;
    const el = createElement(schema, { props: defaultProps(schema) });
    let nodes = [el];
    if (target.parentId === null) {
      const c = widgetSchema('container');
      if (schema.isContainer) el.props = { ...el.props, contentWidth: 'boxed' };
      else if (c) nodes = [createElement(c, { props: { contentWidth: 'boxed' }, children: [el] })];
    }
    s.insert(nodes, target.parentId, target.index);
    s.set({ selection: [el.id] });
    rememberRecent(drag.widget);
  }
}

/* ----------------------------------------------------------------- canvas */

function EmptyCanvas() {
  return (
    <div className="avb-canvas-empty" data-avb-empty="root">
      <h2>{__('Start designing')}</h2>
      <p>{__('Drag widgets from the left panel, or pick a layout to begin.')}</p>
      <div className="avb-preset-grid">
        {LAYOUT_PRESETS.slice(0, 6).map((p) => (
          <button key={p.id} type="button" className="avb-preset" onClick={() => store().insert([buildPreset(p.id)], null, -1, __('Add layout'))} title={p.label}>
            <span className="avb-preset-preview" aria-hidden="true">
              {p.columns.map((w, i) => (
                <i key={i} style={{ flexBasis: `${w}%` }} />
              ))}
            </span>
            <span>{p.label}</span>
          </button>
        ))}
      </div>
    </div>
  );
}

export function Canvas() {
  const doc = useEditor((s) => s.doc);
  const device = useEditor((s) => s.device);
  const zoom = useEditor((s) => s.zoom);
  const postId = useEditor((s) => s.post.id);
  const preview = useEditor((s) => s.preview);
  const breakpoints = useEditor((s) => s.settings.breakpoints);
  const [scroller, setScroller] = useState<HTMLDivElement | null>(null);
  const rootRef = useRef<HTMLDivElement>(null);
  const [components, setComponents] = useState<ElementNode[][]>([]);
  const hoverRaf = useRef(0);

  useEffect(() => {
    setPreviewContext(postId, doc.settings.previewPostId ?? (config().post.type === 'avb_template' ? 0 : postId));
  }, [postId, doc.settings.previewPostId]);
  useEffect(() => onComponents(setComponents), []);

  const css = useMemo(
    () =>
      compileStyles(doc.elements, compilerConfig(breakpoints), {
        mode: 'device',
        device,
        hiddenDeclaration: preview ? 'display:none!important' : 'opacity:.35;outline:1px dashed #94a3b8',
        pageStyle: doc.settings.pageStyle,
        pageSelector: `.avb-doc-${postId}`,
      }),
    [doc.elements, doc.settings.pageStyle, breakpoints, postId, preview, device],
  );

  // Linked components: same device-mode compilation as the document.
  const componentCss = useMemo(
    () =>
      components
        .map((tree) =>
          compileStyles(tree, compilerConfig(breakpoints), {
            mode: 'device',
            device,
            hiddenDeclaration: preview ? 'display:none!important' : 'opacity:.35;outline:1px dashed #94a3b8',
          }),
        )
        .join(''),
    [components, breakpoints, preview, device],
  );

  const width = device === 'desktop' ? undefined : DEVICE_WIDTHS[device];

  // Fit tablet/mobile canvases into the space left by the side panels: a scaled frame
  // inside a wrapper of the scaled size, so no sideways scrollbar remains. When no
  // scaling is needed the wrapper is display:contents and the layout is unchanged.
  const frameRef = useRef<HTMLDivElement>(null);
  const [space, setSpace] = useState({ w: 0, h: 0, rtl: false });
  const [frameHeight, setFrameHeight] = useState(0);
  useEffect(() => {
    if (!scroller) return;
    const update = () => {
      const cs = getComputedStyle(scroller);
      setSpace({
        w: scroller.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight),
        h: scroller.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom),
        rtl: cs.direction === 'rtl',
      });
    };
    update();
    const ro = new ResizeObserver(update);
    ro.observe(scroller);
    return () => ro.disconnect();
  }, [scroller, device]);
  const fit = width && space.w > 0 ? Math.min(1, Math.floor((space.w / width) * 100) / 100) : 1;
  const scale = zoom * fit;
  const scaled = !!width && scale !== 1;
  useEffect(() => {
    if (store().get().fit !== fit) store().set({ fit });
  }, [fit]);
  useEffect(() => {
    const frame = frameRef.current;
    if (!frame || !scaled) return;
    const ro = new ResizeObserver(() => setFrameHeight(frame.offsetHeight));
    ro.observe(frame);
    setFrameHeight(frame.offsetHeight);
    return () => ro.disconnect();
  }, [scaled]);

  const onClick = useCallback((e: RMouseEvent) => {
    const s = store();
    if (s.get().preview) return;
    const target = (e.target as HTMLElement).closest<HTMLElement>('[data-avb-id]');
    if ((e.target as HTMLElement).closest('a')) e.preventDefault();
    if (s.get().inlineEditing && target?.dataset.avbId === s.get().inlineEditing) return;
    s.set({ contextMenu: null });
    if (!target) return s.select(null);
    s.select(target.dataset.avbId!, e.shiftKey || e.metaKey || e.ctrlKey);
  }, []);

  const onDoubleClick = useCallback((e: RMouseEvent) => {
    const s = store();
    if (s.get().preview) return;
    const target = (e.target as HTMLElement).closest<HTMLElement>('[data-avb-id]');
    if (!target) return;
    const id = target.dataset.avbId!;
    const el = tree.findElement(s.get().doc.elements, id);
    if (!el || el.locked || el.dynamic) return;
    const editable = target.querySelector<HTMLElement>(':scope > [data-avb-inline], :scope [data-avb-inline]');
    if (!editable || editable.closest('[data-avb-id]') !== target) return;
    beginInlineEdit(id, editable);
  }, []);

  const onContextMenu = useCallback((e: RMouseEvent) => {
    const target = (e.target as HTMLElement).closest<HTMLElement>('[data-avb-id]');
    if (!target || store().get().preview || store().get().inlineEditing) return;
    e.preventDefault();
    const id = target.dataset.avbId!;
    if (!store().get().selection.includes(id)) store().select(id);
    store().set({ contextMenu: { x: e.clientX, y: e.clientY, id } });
  }, []);

  const onMouseOver = useCallback((e: RMouseEvent) => {
    const target = (e.target as HTMLElement).closest<HTMLElement>('[data-avb-id]');
    const id = target?.dataset.avbId ?? null;
    cancelAnimationFrame(hoverRaf.current);
    hoverRaf.current = requestAnimationFrame(() => {
      if (store().get().hovered !== id) store().set({ hovered: id });
    });
  }, []);

  const onDragStart = useCallback((e: RDragEvent) => {
    const target = (e.target as HTMLElement).closest<HTMLElement>('[data-avb-id]');
    if (!target || store().get().inlineEditing) return;
    const id = target.dataset.avbId!;
    const el = tree.findElement(store().get().doc.elements, id);
    if (!el || el.locked) {
      e.preventDefault();
      return;
    }
    const sel = store().get().selection;
    startMoveDrag(e, sel.includes(id) ? sel : [id]);
  }, []);

  const onDragOver = useCallback((e: RDragEvent) => {
    const s = store();
    const drag = s.get().drag;
    if (!drag || !rootRef.current) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = drag.kind === 'move' ? 'move' : 'copy';
    const target = computeDrop(e, rootRef.current, drag.ids ?? []);
    const cur = s.get().drop;
    if (JSON.stringify(cur) !== JSON.stringify(target)) s.set({ drop: target });
  }, []);

  const onDrop = useCallback((e: RDragEvent) => {
    e.preventDefault();
    const s = store();
    const target = s.get().drop ?? (rootRef.current && s.get().drag ? computeDrop(e, rootRef.current, s.get().drag?.ids ?? []) : null);
    if (target) performDrop(target);
    s.set({ drag: null, drop: null });
  }, []);

  useEffect(() => {
    const end = () => store().set({ drag: null, drop: null });
    window.addEventListener('dragend', end);
    return () => window.removeEventListener('dragend', end);
  }, []);

  // Make dropping anywhere in the scroll area land at the root end.
  useLayoutEffect(() => {
    if (!scroller) return;
    const over = (e: DragEvent) => {
      if (!store().get().drag || (e.target as HTMLElement).closest('.avb-canvas-viewport')) return;
      e.preventDefault();
      const els = store().get().doc.elements;
      store().set({ drop: { parentId: null, index: -1, refId: els[els.length - 1]?.id ?? null, position: 'after', axis: 'y' } });
    };
    const drop = (e: DragEvent) => {
      if ((e.target as HTMLElement).closest('.avb-canvas-viewport')) return;
      e.preventDefault();
      const t = store().get().drop;
      if (t) performDrop(t);
      store().set({ drag: null, drop: null });
    };
    scroller.addEventListener('dragover', over);
    scroller.addEventListener('drop', drop);
    return () => {
      scroller.removeEventListener('dragover', over);
      scroller.removeEventListener('drop', drop);
    };
  }, [scroller]);

  return (
    <div className={`avb-canvas-scroll${preview ? ' is-preview' : ''}`} ref={setScroller} data-device={device}>
      <div
        className="avb-canvas-fit"
        style={scaled ? { display: 'block', width: width! * scale, height: frameHeight * scale, marginInline: 'auto' } : undefined}
      >
      <div
        className="avb-canvas-frame"
        ref={frameRef}
        style={
          scaled
            ? { width, transform: `scale(${scale})`, transformOrigin: space.rtl ? 'top right' : 'top left', minBlockSize: Math.max(0, space.h - 4) / scale }
            : { width: width ? width : '100%', transform: zoom !== 1 ? `scale(${zoom})` : undefined }
        }
      >
        <div className="avb-canvas-viewport">
          <style>{css + componentCss}</style>
          <div
            ref={rootRef}
            className={`avb-root avb-doc avb-doc-${postId} avb-type-${doc.type}`}
            onClick={onClick}
            onDoubleClick={onDoubleClick}
            onContextMenu={onContextMenu}
            onMouseOver={onMouseOver}
            onMouseLeave={() => store().set({ hovered: null })}
            onDragStart={onDragStart}
            onDragOver={onDragOver}
            onDrop={onDrop}
            data-testid="avb-canvas-root"
          >
            {doc.elements.length ? doc.elements.map((n) => <DraggableRoot key={n.id} node={n} />) : <EmptyCanvas />}
          </div>
        </div>
      </div>
      </div>
      {!preview && <Overlay scroller={scroller} />}
    </div>
  );
}

/** Root-level element (draggable attribute set through effect to keep CanvasElement pure). */
function DraggableRoot({ node }: { node: ElementNode }) {
  return <CanvasElement node={node} />;
}

/* ----------------------------------------------------------- inline editing */

function beginInlineEdit(id: string, editable: HTMLElement): void {
  const s = store();
  const el = tree.findElement(s.get().doc.elements, id);
  if (!el) return;
  const field = editable.dataset.avbInline!;
  const original = editable.innerHTML;
  // Where keyboard focus goes back to when editing ends with Escape or Enter.
  const returnTo = document.activeElement instanceof HTMLElement && document.activeElement !== document.body ? document.activeElement : null;
  const restoreFocus = () =>
    requestAnimationFrame(() => {
      const target = returnTo?.isConnected ? returnTo : document.querySelector<HTMLElement>(`.avb-nav-label[data-nav-id="${id}"]`);
      target?.focus();
    });
  s.select(id);
  s.set({ inlineEditing: id });
  editable.contentEditable = 'true';
  editable.classList.add('is-inline-editing');
  editable.focus();
  const range = document.createRange();
  range.selectNodeContents(editable);
  const sel = window.getSelection();
  sel?.removeAllRanges();
  sel?.addRange(range);

  const finish = (commit: boolean) => {
    editable.removeEventListener('blur', onBlur);
    editable.removeEventListener('keydown', onKey);
    editable.contentEditable = 'false';
    editable.classList.remove('is-inline-editing');
    s.set({ inlineEditing: null });
    if (!commit) {
      editable.innerHTML = original;
      return;
    }
    const value = field === 'content' ? sanitizeHtml(editable.innerHTML) : textOf(editable);
    if (value !== el.props[field]) s.setProp(id, field, value);
    s.history.seal();
  };
  const onBlur = () => finish(true);
  const onKey = (e: KeyboardEvent) => {
    e.stopPropagation();
    if (e.key === 'Escape') {
      e.preventDefault();
      finish(false);
      editable.blur();
      restoreFocus();
    } else if (e.key === 'Enter' && field !== 'content' && !e.shiftKey) {
      e.preventDefault();
      editable.blur();
      restoreFocus();
    }
  };
  editable.addEventListener('blur', onBlur);
  editable.addEventListener('keydown', onKey);
}
