/**
 * Client-side document helpers: creation, structural normalisation (for
 * recovered, pasted or imported data) and schema migrations.
 * The server re-sanitises everything; this keeps the editor robust.
 */
import { SCHEMA_VERSION, STYLE_STATES, type BuilderDocument, type ElementNode, type WidgetSchema, type StyleMap } from '../shared/types';
import { ID_PATTERN, newId } from './tree';

export const MAX_DEPTH = 24;
export const MAX_ELEMENTS = 5000;

export function emptyDocument(type = 'page'): BuilderDocument {
  return { schemaVersion: SCHEMA_VERSION, type, settings: {}, elements: [] };
}

/** Default content props for a widget. */
export function defaultProps(schema: WidgetSchema): Record<string, unknown> {
  const props: Record<string, unknown> = {};
  for (const c of schema.controls) {
    if (!c.css && c.default !== undefined) props[c.key] = structuredClone(c.default);
  }
  return props;
}

/** Create a new element from a widget schema. */
export function createElement(schema: WidgetSchema, overrides: Partial<ElementNode> = {}): ElementNode {
  const style = structuredClone(Array.isArray(schema.defaultStyle) ? {} : schema.defaultStyle ?? {}) as StyleMap;
  const el: ElementNode = { id: newId(), type: schema.type, props: {}, style, ...overrides };
  if (schema.isContainer && !el.children) el.children = [];
  return el;
}

function isObject(v: unknown): v is Record<string, unknown> {
  return typeof v === 'object' && v !== null && !Array.isArray(v);
}

export interface NormalizeResult {
  doc: BuilderDocument;
  warnings: string[];
}

/** Migrate older documents (mirror of includes/Document/Migrator.php). */
export function migrate(raw: Record<string, unknown>): Record<string, unknown> | null {
  const version = Number(raw.schemaVersion ?? 0);
  if (version > SCHEMA_VERSION) return null;
  let doc = { ...raw };
  if (version < 1) {
    if (!('elements' in doc) && Array.isArray(doc.content)) {
      doc.elements = doc.content;
      delete doc.content;
    }
    const fix = (list: unknown): unknown =>
      Array.isArray(list)
        ? list.map((el) => {
            if (!isObject(el)) return el;
            const out: Record<string, unknown> = { ...el };
            if (!('props' in out) && isObject(out.settings)) {
              out.props = out.settings;
              delete out.settings;
            }
            if (Array.isArray(out.children)) out.children = fix(out.children);
            return out;
          })
        : [];
    doc.elements = fix(doc.elements);
    doc.schemaVersion = 1;
  }
  doc = { ...doc, schemaVersion: SCHEMA_VERSION };
  return doc;
}

/** Structural normalisation: unique valid IDs, depth/count limits, well-formed nodes. */
export function normalizeDocument(raw: unknown, containers: Record<string, boolean>): NormalizeResult {
  const warnings: string[] = [];
  if (!isObject(raw)) return { doc: emptyDocument(), warnings: ['Document was not an object; started empty.'] };
  const migrated = migrate(raw);
  if (!migrated) throw new Error('This document was created by a newer version of Advercio Visual Builder.');
  const seen = new Set<string>();
  let count = 0;
  const normList = (list: unknown, depth: number): ElementNode[] => {
    if (!Array.isArray(list)) return [];
    if (depth >= MAX_DEPTH) {
      warnings.push('Maximum nesting depth exceeded; deeper elements were removed.');
      return [];
    }
    const out: ElementNode[] = [];
    for (const item of list) {
      const el = normElement(item, depth);
      if (el) out.push(el);
    }
    return out;
  };
  const normElement = (item: unknown, depth: number): ElementNode | null => {
    if (!isObject(item) || typeof item.type !== 'string' || !item.type) {
      warnings.push('Skipped an invalid element.');
      return null;
    }
    if (++count > MAX_ELEMENTS) return null;
    let id = typeof item.id === 'string' && ID_PATTERN.test(item.id) ? item.id : '';
    if (!id || seen.has(id)) id = newId();
    seen.add(id);
    const style: StyleMap = {};
    if (isObject(item.style)) {
      for (const s of STYLE_STATES) {
        const v = item.style[s];
        if (isObject(v)) {
          const clean: Record<string, string> = {};
          for (const [k, val] of Object.entries(v)) if (typeof val === 'string' || typeof val === 'number') clean[k] = String(val);
          if (Object.keys(clean).length) style[s] = clean;
        }
      }
    }
    const el: ElementNode = {
      id,
      type: item.type.toLowerCase().replace(/[^a-z0-9-]/g, ''),
      props: isObject(item.props) ? (item.props as Record<string, unknown>) : {},
      style,
    };
    if (typeof item.name === 'string' && item.name) el.name = item.name.slice(0, 80);
    if (isObject(item.advanced)) el.advanced = item.advanced as ElementNode['advanced'];
    if (isObject(item.dynamic)) el.dynamic = item.dynamic as ElementNode['dynamic'];
    if (item.locked) el.locked = true;
    if (item.hidden) el.hidden = true;
    if (containers[el.type] || Array.isArray(item.children)) el.children = normList(item.children, depth + 1);
    return el;
  };
  const doc: BuilderDocument = {
    schemaVersion: SCHEMA_VERSION,
    type: typeof migrated.type === 'string' ? migrated.type : 'page',
    settings: isObject(migrated.settings) ? (migrated.settings as BuilderDocument['settings']) : {},
    elements: normList(migrated.elements, 0),
  };
  if (count > MAX_ELEMENTS) warnings.push('Maximum element count exceeded.');
  return { doc, warnings };
}

/** Stable JSON for change detection. */
export function serialize(doc: BuilderDocument): string {
  return JSON.stringify(doc);
}
