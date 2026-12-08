/**
 * Batched server rendering for widgets without a client renderer (dynamic,
 * WordPress-data and interactive widgets). Results are cached by element content.
 */
import { api } from '../shared/api';
import type { ElementNode } from '../shared/types';

interface RenderResponse {
  html: Record<string, string>;
  /** Element trees of linked components rendered in this batch, keyed by template id. */
  components?: Record<string, ElementNode[]>;
  features: string[];
}

type Resolver = (html: string) => void;

const cache = new Map<string, string>();
const queue: { el: ElementNode; key: string; resolve: Resolver[] }[] = [];
let timer = 0;
let context = { documentId: 0, postId: 0 };
const components = new Map<string, ElementNode[]>();
let componentListener: ((trees: ElementNode[][]) => void) | null = null;

export function setPreviewContext(documentId: number, postId: number): void {
  if (context.documentId !== documentId || context.postId !== postId) cache.clear();
  context = { documentId, postId };
}

/**
 * Subscribe to linked-component element trees. The canvas compiles their styles
 * in device mode, like the document's own, so they follow the selected device.
 */
export function onComponents(fn: (trees: ElementNode[][]) => void): void {
  componentListener = fn;
}

export function cacheKey(el: ElementNode): string {
  return JSON.stringify([el.type, el.props, el.dynamic ?? null, context.postId]);
}

export function cached(el: ElementNode): string | undefined {
  return cache.get(cacheKey(el));
}

/** Extract the inner HTML of the server-rendered wrapper. */
function inner(html: string): string {
  if (typeof document === 'undefined') return html;
  const t = document.createElement('template');
  t.innerHTML = html;
  const first = t.content.firstElementChild;
  return first ? first.innerHTML : '';
}

async function flush(): Promise<void> {
  timer = 0;
  const batch = queue.splice(0, 25);
  if (!batch.length) return;
  const elements = batch.map((b) => ({ ...b.el, id: b.el.id, children: undefined }));
  try {
    const res = await api<RenderResponse>('render', { method: 'POST', body: { elements, documentId: context.documentId, postId: context.postId } });
    let changed = false;
    for (const [id, tree] of Object.entries(res.components ?? {})) {
      if (JSON.stringify(components.get(id)) !== JSON.stringify(tree)) {
        components.set(id, tree);
        changed = true;
      }
    }
    if (changed) componentListener?.(Array.from(components.values()));
    for (const b of batch) {
      const html = inner(res.html[b.el.id] ?? '');
      cache.set(b.key, html);
      b.resolve.forEach((r) => r(html));
    }
  } catch {
    for (const b of batch) b.resolve.forEach((r) => r('<div class="avb-placeholder avb-placeholder--error">Preview unavailable</div>'));
  }
  if (queue.length) timer = window.setTimeout(() => void flush(), 30);
}

export function requestPreview(el: ElementNode): Promise<string> {
  const key = cacheKey(el);
  const hit = cache.get(key);
  if (hit !== undefined) return Promise.resolve(hit);
  return new Promise((resolve) => {
    const existing = queue.find((q) => q.key === key);
    if (existing) existing.resolve.push(resolve);
    else queue.push({ el, key, resolve: [resolve] });
    if (!timer) timer = window.setTimeout(() => void flush(), 250);
  });
}
