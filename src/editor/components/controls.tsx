/**
 * Inspector controls. Content controls edit element props; style controls edit
 * per-device / hover style values and validate them with the same rules as PHP.
 */
import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import type { Control, Device, ElementNode, StyleMap } from '../../shared/types';
import { DEVICES } from '../../shared/types';
import { config } from '../../shared/config';
import { validateValue } from '../../engine/style-compiler';
import { api } from '../../shared/api';
import { __, sprintf } from '../../shared/i18n';
import { store, useEditor } from '../store';
import { Field, Icon, IconButton } from './ui';
import { Svg } from '../renderers';
import { newId } from '../../engine/tree';

/* ------------------------------------------------------------------ helpers */

/** Value for a device, falling back to larger devices (desktop-first cascade). */
export function inheritedValue(style: StyleMap, key: string, device: Device): { value: string; from: Device | null } {
  const order = DEVICES.slice(0, DEVICES.indexOf(device) + 1).reverse();
  for (const d of order) {
    const v = style[d]?.[key];
    if (v !== undefined && v !== '') return { value: v, from: d === device ? null : d };
  }
  return { value: '', from: null };
}

function useCommitOnBlur(value: string, onCommit: (v: string) => void) {
  const [draft, setDraft] = useState(value);
  const focused = useRef(false);
  useEffect(() => {
    if (!focused.current) setDraft(value);
  }, [value]);
  return {
    value: draft,
    onChange: (e: { target: { value: string } }) => setDraft(e.target.value),
    onFocus: () => (focused.current = true),
    onBlur: () => {
      focused.current = false;
      if (draft !== value) onCommit(draft);
    },
    release: () => {
      focused.current = false;
    },
    onKeyDown: (e: React.KeyboardEvent) => {
      if (e.key === 'Enter' && (e.target as HTMLElement).tagName === 'INPUT') (e.target as HTMLInputElement).blur();
    },
  };
}

/* ------------------------------------------------------------- style inputs */

const UNITS = ['px', '%', 'em', 'rem', 'vw', 'vh', 'fr'];

export function LengthInput({ id, value, placeholder, onChange, units = UNITS }: { id: string; value: string; placeholder?: string; onChange: (v: string) => void; units?: string[] }) {
  const m = /^(-?\d*\.?\d+)([a-z%]*)$/i.exec(value);
  const [unit, setUnit] = useState(m?.[2] || 'px');
  const text = useCommitOnBlur(value, onChange);
  const { release: _rel, ...textProps } = text;
  if (value !== '' && !m) {
    // Free-form values (calc, clamp, auto, tokens).
    return <input id={id} className="avb-input" type="text" {...textProps} placeholder={placeholder} spellCheck={false} />;
  }
  return (
    <div className="avb-length">
      <input
        id={id}
        className="avb-input"
        type="text"
        inputMode="decimal"
        value={text.value}
        onChange={text.onChange}
        onFocus={text.onFocus}
        onBlur={(e) => {
          text.release();
          const v = e.currentTarget.value.trim();
          const norm = /^-?\d*\.?\d+$/.test(v) ? `${v}${unit}` : v;
          if (norm !== value) onChange(norm);
        }}
        onKeyDown={(e) => {
          const n = parseFloat(text.value || placeholder || '0');
          if ((e.key === 'ArrowUp' || e.key === 'ArrowDown') && !Number.isNaN(n)) {
            e.preventDefault();
            const step = e.shiftKey ? 10 : e.altKey ? 0.1 : 1;
            const next = Math.round((n + (e.key === 'ArrowUp' ? step : -step)) * 100) / 100;
            onChange(`${next}${m?.[2] ?? unit}`);
          } else text.onKeyDown(e);
        }}
        placeholder={placeholder}
        spellCheck={false}
      />
      <select
        className="avb-unit"
        aria-label={__('Unit')}
        value={m?.[2] || unit}
        onChange={(e) => {
          setUnit(e.target.value);
          if (m) onChange(`${m[1]}${e.target.value}`);
        }}
      >
        {units.map((u) => (
          <option key={u} value={u}>
            {u}
          </option>
        ))}
      </select>
    </div>
  );
}

export function SpacingInput({ id, value, placeholder, onChange }: { id: string; value: string; placeholder?: string; onChange: (v: string) => void }) {
  const parts = value ? value.split(' ') : [];
  const [t, r, b, l] = [parts[0] ?? '', parts[1] ?? parts[0] ?? '', parts[2] ?? parts[0] ?? '', parts[3] ?? parts[1] ?? parts[0] ?? ''];
  const [linked, setLinked] = useState(parts.length <= 1);
  const ph = placeholder ? placeholder.split(' ') : [];
  const set = (i: number, v: string) => {
    if (linked) return onChange(v);
    const vals = [t, r, b, l];
    vals[i] = v || '0';
    const [a, bb, c, d] = vals;
    onChange(vals.every((x) => x === a) ? a : a === c && bb === d ? `${a} ${bb}` : bb === d ? `${a} ${bb} ${c}` : `${a} ${bb} ${c} ${d}`);
  };
  if (value && parts.some((p) => !/^-?\d*\.?\d+[a-z%]*$/i.test(p))) return <FreeText id={id} value={value} onChange={onChange} placeholder={placeholder} />;
  return (
    <div className="avb-spacing">
      {linked ? (
        <LengthInput id={id} value={t} placeholder={ph[0]} onChange={(v) => set(0, v)} />
      ) : (
        [__('Top'), __('Right'), __('Bottom'), __('Left')].map((lab, i) => (
          <label key={lab} className="avb-spacing-side">
            <span>{lab}</span>
            <LengthInput id={i === 0 ? id : `${id}-${i}`} value={[t, r, b, l][i]} placeholder={ph[i] ?? ph[0]} onChange={(v) => set(i, v)} />
          </label>
        ))
      )}
      <IconButton icon={linked ? 'link' : 'unlock'} label={linked ? __('Edit sides separately') : __('Link sides')} active={linked} onClick={() => setLinked(!linked)} />
    </div>
  );
}

function FreeText({ id, value, onChange, placeholder }: { id: string; value: string; onChange: (v: string) => void; placeholder?: string }) {
  const { release: _r, ...p } = useCommitOnBlur(value, onChange);
  return <input id={id} className="avb-input" type="text" {...p} placeholder={placeholder} spellCheck={false} />;
}

export function ColorInput({ id, value, placeholder, onChange }: { id: string; value: string; placeholder?: string; onChange: (v: string) => void }) {
  const colors = useEditor((s) => s.settings.colors);
  const hex = /^#[0-9a-f]{6}$/i.test(value) ? value : /^#[0-9a-f]{3}$/i.test(value) ? `#${value[1]}${value[1]}${value[2]}${value[2]}${value[3]}${value[3]}` : '#000000';
  const token = /^var\(--avb-color-([a-z0-9-]+)\)$/.exec(value)?.[1];
  return (
    <div className="avb-color">
      <input type="color" aria-label={__('Pick colour')} value={hex} onChange={(e) => onChange(e.target.value)} disabled={!!token} />
      <FreeText id={id} value={value} onChange={onChange} placeholder={placeholder || __('e.g. #1e293b')} />
      <div className="avb-swatches" role="group" aria-label={__('Global colours')}>
        {colors.map((c) => (
          <button key={c.slug} type="button" className={`avb-swatch${token === c.slug ? ' is-active' : ''}`} style={{ background: c.value }} title={c.name} aria-label={sprintf(__('Global colour: %s'), c.name)} onClick={() => onChange(`var(--avb-color-${c.slug})`)} />
        ))}
      </div>
    </div>
  );
}

export function EnumInput({ id, value, options, placeholder, onChange }: { id: string; value: string; options: string[] | Record<string, string>; placeholder?: string; onChange: (v: string) => void }) {
  const entries = Array.isArray(options) ? options.map((o) => [o, o] as const) : Object.entries(options);
  return (
    <select id={id} className="avb-input" value={value} onChange={(e) => onChange(e.target.value)}>
      <option value="">{placeholder ? sprintf(__('Default (%s)'), placeholder) : __('Default')}</option>
      {entries.map(([v, l]) => (
        <option key={v} value={v}>
          {l}
        </option>
      ))}
    </select>
  );
}

/** Style input for a value type, validating with the shared patterns. */
export function StyleValueInput({ id, type, enumValues, value, placeholder, onChange }: { id: string; type: string; enumValues?: string[]; value: string; placeholder?: string; onChange: (v: string) => void }) {
  const [error, setError] = useState('');
  const commit = (v: string) => {
    const t = v.trim();
    if (t === '') {
      setError('');
      return onChange('');
    }
    if (validateValue(t, type, enumValues ?? [], config().patterns) === null) {
      setError(__('This value is not valid for this property.'));
      return;
    }
    setError('');
    onChange(t);
  };
  let input: ReactNode;
  if (type === 'enum') input = <EnumInput id={id} value={value} options={enumValues ?? []} placeholder={placeholder} onChange={commit} />;
  else if (type === 'color') input = <ColorInput id={id} value={value} placeholder={placeholder} onChange={commit} />;
  else if (type === 'length') input = <LengthInput id={id} value={value} placeholder={placeholder} onChange={commit} />;
  else if (type === 'spacing') input = <SpacingInput id={id} value={value} placeholder={placeholder} onChange={commit} />;
  else if (type === 'image') input = <BackgroundImageInput id={id} value={value} onChange={commit} />;
  else input = <FreeText id={id} value={value} onChange={commit} placeholder={placeholder} />;
  return (
    <>
      {input}
      {error && (
        <p className="avb-error" role="alert">
          {error}
        </p>
      )}
    </>
  );
}

function BackgroundImageInput({ id, value, onChange }: { id: string; value: string; onChange: (v: string) => void }) {
  const url = /^url\("?([^")]+)"?\)$/.exec(value)?.[1];
  return (
    <div className="avb-bgimage">
      {url && <img src={url} alt="" className="avb-thumb" />}
      <button type="button" className="avb-btn" onClick={() => openMedia({ type: 'image' }, (m) => m[0] && onChange(`url("${m[0].url}")`))}>
        {url ? __('Replace image') : __('Choose image')}
      </button>
      <FreeText id={id} value={url ? '' : value} onChange={onChange} placeholder={__('or gradient: linear-gradient(...)')} />
      {value && (
        <button type="button" className="avb-link-btn" onClick={() => onChange('')}>
          {__('Remove')}
        </button>
      )}
    </div>
  );
}

/** Responsive device switch shown next to style fields. */
function DeviceBadge() {
  const device = useEditor((s) => s.device);
  const state = useEditor((s) => s.styleState);
  const label = state === 'hover' ? __('Hover') : device;
  return (
    <button
      type="button"
      className="avb-device-badge"
      title={__('Editing values for this device. Click to switch device.')}
      onClick={() => {
        const i = DEVICES.indexOf(device);
        store().set({ device: DEVICES[(i + 1) % DEVICES.length] });
      }}
    >
      <Icon name={state === 'hover' ? 'eye' : device} size={12} />
      <span className="screen-reader-text">{label}</span>
    </button>
  );
}

/** Style field bound to an element's style map for the active device/state. */
export function StyleField({ el, prop, label, type, enumValues, help }: { el: ElementNode; prop: string; label: string; type: string; enumValues?: string[]; help?: string }) {
  const device = useEditor((s) => s.device);
  const state = useEditor((s) => s.styleState);
  const target = state === 'hover' ? 'hover' : device;
  const own = el.style[target]?.[prop] ?? '';
  const inherited = state === 'hover' ? { value: el.style.desktop?.[prop] ?? '', from: 'desktop' as Device } : inheritedValue(el.style, prop, device);
  const placeholder = own ? undefined : inherited.value || undefined;
  return (
    <Field
      label={label}
      help={help}
      actions={
        <span className="avb-field-actions">
          {own !== '' && (
            <button type="button" className="avb-reset" onClick={() => store().setStyle(el.id, prop, '')} title={__('Reset')} aria-label={sprintf(__('Reset %s'), label)}>
              <Icon name="reset" size={12} />
            </button>
          )}
          <DeviceBadge />
        </span>
      }
    >
      {(id) => <StyleValueInput id={id} type={type} enumValues={enumValues} value={own} placeholder={placeholder} onChange={(v) => store().setStyle(el.id, prop, v)} />}
    </Field>
  );
}

/* ------------------------------------------------------------ media picker */

interface MediaItem {
  id: number;
  url: string;
  alt: string;
  width?: number;
  height?: number;
  mime?: string;
}

interface WpMediaFrame {
  on: (ev: string, cb: () => void) => void;
  open: () => void;
  state: () => { get: (k: string) => { toJSON: () => { id: number; url: string; alt: string; width?: number; height?: number; mime?: string }[] } };
}
declare global {
  interface Window {
    wp?: { media?: (o: Record<string, unknown>) => WpMediaFrame; i18n?: unknown };
  }
}

export function openMedia(opts: { type?: string; multiple?: boolean }, cb: (items: MediaItem[]) => void): void {
  if (!window.wp?.media) {
    const url = window.prompt(__('Media library unavailable. Enter an image URL:'));
    if (url && /^https?:\/\//i.test(url)) cb([{ id: 0, url, alt: '' }]);
    return;
  }
  const frame = window.wp.media({ title: __('Select media'), multiple: opts.multiple ? 'add' : false, library: opts.type ? { type: opts.type } : {} });
  frame.on('select', () => {
    const items = frame.state().get('selection').toJSON();
    cb(items.map((i) => ({ id: i.id, url: i.url, alt: i.alt ?? '', width: i.width, height: i.height, mime: i.mime })));
  });
  frame.open();
}

/* ------------------------------------------------------------ content controls */

type Props = Record<string, unknown>;

function asString(v: unknown): string {
  return typeof v === 'string' ? v : typeof v === 'number' ? String(v) : '';
}

function TextControl({ id, c, value, onChange }: { id: string; c: Control; value: unknown; onChange: (v: unknown) => void }) {
  const { release: _r, ...p } = useCommitOnBlur(asString(value), onChange);
  if (c.type === 'textarea' || c.type === 'html' || c.type === 'richtext')
    return <textarea id={id} className={`avb-input${c.type === 'html' ? ' avb-code' : ''}`} rows={c.type === 'textarea' ? 3 : 6} {...p} placeholder={c.placeholder} spellCheck={c.type !== 'html'} />;
  if (c.type === 'date') return <input id={id} className="avb-input" type="datetime-local" {...p} />;
  return <input id={id} className="avb-input" type="text" {...p} placeholder={c.placeholder} />;
}

function NumberControl({ id, c, value, onChange }: { id: string; c: Control; value: unknown; onChange: (v: unknown) => void }) {
  const { release: _r, ...p } = useCommitOnBlur(value === undefined || value === null ? '' : String(value), (v) => onChange(v === '' ? '' : Number(v)));
  return <input id={id} className="avb-input" type="number" min={c.min} max={c.max} {...p} />;
}

function ToggleControl({ id, value, onChange, label }: { id: string; value: unknown; onChange: (v: unknown) => void; label: string }) {
  return (
    <button id={id} type="button" role="switch" aria-checked={!!value} aria-label={label} className={`avb-switch${value ? ' is-on' : ''}`} onClick={() => onChange(!value)}>
      <span />
    </button>
  );
}

function LinkControl({ id, value, onChange }: { id: string; value: unknown; onChange: (v: unknown) => void }) {
  const v = (value && typeof value === 'object' ? value : { url: '' }) as { url: string; newTab?: boolean; nofollow?: boolean };
  const { release: _r, ...p } = useCommitOnBlur(v.url ?? '', (url) => onChange({ ...v, url }));
  return (
    <div className="avb-linkctl">
      <input id={id} className="avb-input" type="text" inputMode="url" {...p} placeholder="https:// or #section" />
      <label className="avb-check">
        <input type="checkbox" checked={!!v.newTab} onChange={(e) => onChange({ ...v, newTab: e.target.checked })} /> {__('Open in new tab')}
      </label>
      <label className="avb-check">
        <input type="checkbox" checked={!!v.nofollow} onChange={(e) => onChange({ ...v, nofollow: e.target.checked })} /> {__('Add nofollow')}
      </label>
    </div>
  );
}

function MediaControl({ id, c, value, onChange }: { id: string; c: Control; value: unknown; onChange: (v: unknown) => void }) {
  if (c.type === 'gallery') {
    const list = Array.isArray(value) ? (value as MediaItem[]) : [];
    return (
      <div className="avb-gallery-ctl">
        <div className="avb-thumbs">
          {list.map((m, i) => (
            <div key={`${m.id}-${i}`} className="avb-thumb-wrap">
              <img src={m.url} alt={m.alt} className="avb-thumb" />
              <button type="button" aria-label={__('Remove image')} onClick={() => onChange(list.filter((_, j) => j !== i))}>
                <Icon name="close" size={12} />
              </button>
            </div>
          ))}
        </div>
        <button id={id} type="button" className="avb-btn" onClick={() => openMedia({ type: 'image', multiple: true }, (items) => onChange([...list, ...items]))}>
          {__('Add images')}
        </button>
      </div>
    );
  }
  const m = (value && typeof value === 'object' ? value : null) as MediaItem | null;
  const type = c.mediaType ?? 'image';
  return (
    <div className="avb-media-ctl">
      {m?.url && (type === 'image' ? <img src={m.url} alt={m.alt} className="avb-thumb avb-thumb--lg" /> : <code className="avb-media-url">{m.url.split('/').pop()}</code>)}
      <div className="avb-row">
        <button id={id} type="button" className="avb-btn" onClick={() => openMedia({ type }, (items) => items[0] && onChange({ id: items[0].id, url: items[0].url, alt: items[0].alt, width: items[0].width, height: items[0].height }))}>
          {m?.url ? __('Replace') : __('Choose')}
        </button>
        {m?.url && (
          <button type="button" className="avb-link-btn" onClick={() => onChange(null)}>
            {__('Remove')}
          </button>
        )}
      </div>
      {m?.url && type === 'image' && (
        <Field label={__('Alternative text')}>{(fid) => <AltInput id={fid} value={m.alt ?? ''} onChange={(alt) => onChange({ ...m, alt })} />}</Field>
      )}
    </div>
  );
}

function AltInput({ id, value, onChange }: { id: string; value: string; onChange: (v: string) => void }) {
  const { release: _r, ...p } = useCommitOnBlur(value, onChange);
  return <input id={id} className="avb-input" type="text" {...p} placeholder={__('Describe the image (leave empty if decorative)')} />;
}

function IconControl({ id, value, onChange }: { id: string; value: unknown; onChange: (v: unknown) => void }) {
  const [q, setQ] = useState('');
  const icons = Object.keys(config().icons).filter((k) => !q || k.includes(q.toLowerCase()));
  return (
    <div className="avb-icon-picker">
      <input id={id} className="avb-input" type="search" placeholder={__('Search icons')} value={q} onChange={(e) => setQ(e.target.value)} />
      <div className="avb-icon-grid" role="listbox" aria-label={__('Icons')}>
        <button type="button" role="option" aria-selected={!value} className={!value ? 'is-active' : ''} onClick={() => onChange('')} title={__('None')}>
          <Icon name="close" />
        </button>
        {icons.map((k) => (
          <button key={k} type="button" role="option" aria-selected={value === k} className={value === k ? 'is-active' : ''} onClick={() => onChange(k)} title={k}>
            <Svg name={k} />
          </button>
        ))}
      </div>
    </div>
  );
}

interface LookupItem {
  id: number | string;
  label: string;
}

function useLookup(kind: string, search = '') {
  const [items, setItems] = useState<LookupItem[]>([]);
  useEffect(() => {
    const ctl = new AbortController();
    const t = window.setTimeout(() => {
      api<LookupItem[]>(`lookup?kind=${encodeURIComponent(kind)}&search=${encodeURIComponent(search)}`, { signal: ctl.signal })
        .then(setItems)
        .catch(() => undefined);
    }, 200);
    return () => {
      ctl.abort();
      window.clearTimeout(t);
    };
  }, [kind, search]);
  return items;
}

function LookupSelect({ id, kind, value, onChange, placeholder }: { id: string; kind: string; value: unknown; onChange: (v: unknown) => void; placeholder?: string }) {
  const items = useLookup(kind);
  return (
    <select id={id} className="avb-input" value={asString(value)} onChange={(e) => onChange(/^\d+$/.test(e.target.value) ? Number(e.target.value) : e.target.value)}>
      <option value="">{placeholder ?? __('— Select —')}</option>
      {items.map((i) => (
        <option key={i.id} value={i.id}>
          {i.label}
        </option>
      ))}
    </select>
  );
}

export function MultiLookup({ id, kind, value, onChange }: { id: string; kind: string; value: (number | string)[]; onChange: (v: (number | string)[]) => void }) {
  const [q, setQ] = useState('');
  const items = useLookup(kind, q);
  const [known, setKnown] = useState<Record<string, string>>({});
  useEffect(() => {
    setKnown((k) => ({ ...k, ...Object.fromEntries(items.map((i) => [String(i.id), i.label])) }));
  }, [items]);
  return (
    <div className="avb-multi">
      <ul className="avb-chips">
        {value.map((v) => (
          <li key={v}>
            {known[String(v)] ?? `#${v}`}
            <button type="button" aria-label={sprintf(__('Remove %s'), known[String(v)] ?? String(v))} onClick={() => onChange(value.filter((x) => x !== v))}>
              <Icon name="close" size={10} />
            </button>
          </li>
        ))}
      </ul>
      <input id={id} className="avb-input" type="search" placeholder={__('Search…')} value={q} onChange={(e) => setQ(e.target.value)} />
      {q && (
        <ul className="avb-suggest" role="listbox">
          {items
            .filter((i) => !value.includes(i.id))
            .map((i) => (
              <li key={i.id}>
                <button
                  type="button"
                  onClick={() => {
                    onChange([...value, i.id]);
                    setQ('');
                  }}
                >
                  {i.label}
                </button>
              </li>
            ))}
        </ul>
      )}
    </div>
  );
}

function QueryControl({ value, onChange }: { value: unknown; onChange: (v: unknown) => void }) {
  const q = (value && typeof value === 'object' ? value : {}) as Record<string, unknown>;
  const set = (k: string, v: unknown) => onChange({ ...q, [k]: v });
  const ids = (k: string) => (Array.isArray(q[k]) ? (q[k] as number[]) : []);
  const source = asString(q.source) || 'latest';
  return (
    <div className="avb-query">
      <Field label={__('Source')}>
        {(id) => (
          <EnumInput
            id={id}
            value={source}
            options={{ latest: __('Latest posts'), category: __('By category'), tag: __('By tag'), author: __('By author'), manual: __('Manual selection'), popular: __('Most commented'), trending: __('Trending (views meta)'), related: __('Related to current post'), current: __('Current query (archives)') }}
            onChange={(v) => set('source', v || 'latest')}
          />
        )}
      </Field>
      {source === 'category' && <Field label={__('Categories')}>{(id) => <MultiLookup id={id} kind="category" value={ids('categories')} onChange={(v) => set('categories', v)} />}</Field>}
      {source === 'tag' && <Field label={__('Tags')}>{(id) => <MultiLookup id={id} kind="post_tag" value={ids('tags')} onChange={(v) => set('tags', v)} />}</Field>}
      {source === 'author' && <Field label={__('Author')}>{(id) => <LookupSelect id={id} kind="author" value={q.author} onChange={(v) => set('author', v)} />}</Field>}
      {source === 'manual' && <Field label={__('Posts')}>{(id) => <MultiLookup id={id} kind="post" value={ids('ids')} onChange={(v) => set('ids', v)} />}</Field>}
      {source !== 'current' && (
        <>
          <Field label={__('Number of posts')}>{(id) => <NumberControl id={id} c={{ key: 'count', type: 'number', label: '', min: 1, max: 50 }} value={q.count ?? 6} onChange={(v) => set('count', v)} />}</Field>
          <Field label={__('Offset')}>{(id) => <NumberControl id={id} c={{ key: 'offset', type: 'number', label: '', min: 0, max: 100 }} value={q.offset ?? 0} onChange={(v) => set('offset', v)} />}</Field>
          <Field label={__('Order by')}>
            {(id) => <EnumInput id={id} value={asString(q.orderby)} options={{ date: __('Date'), modified: __('Last modified'), title: __('Title'), comment_count: __('Comments'), rand: __('Random'), menu_order: __('Menu order') }} onChange={(v) => set('orderby', v)} />}
          </Field>
          <Field label={__('Order')}>{(id) => <EnumInput id={id} value={asString(q.order)} options={{ DESC: __('Descending'), ASC: __('Ascending') }} onChange={(v) => set('order', v)} />}</Field>
          {(source === 'popular' || source === 'trending') && (
            <Field label={__('Within the last N days (0 = all time)')}>{(id) => <NumberControl id={id} c={{ key: 'days', type: 'number', label: '', min: 0, max: 3650 }} value={q.days ?? 0} onChange={(v) => set('days', v)} />}</Field>
          )}
          <Field label={__('Exclude current post')} inline>{(id) => <ToggleControl id={id} label={__('Exclude current post')} value={q.excludeCurrent} onChange={(v) => set('excludeCurrent', v)} />}</Field>
          <Field label={__('Avoid duplicates on page')} inline help={__('Skip posts already shown by earlier news widgets on the same page.')}>
            {(id) => <ToggleControl id={id} label={__('Avoid duplicates on page')} value={q.avoidDuplicates} onChange={(v) => set('avoidDuplicates', v)} />}
          </Field>
        </>
      )}
    </div>
  );
}

function TemplateControl({ id, c, value, onChange }: { id: string; c: Control; value: unknown; onChange: (v: unknown) => void }) {
  const [list, setList] = useState<{ id: number; title: string; type: string }[]>([]);
  useEffect(() => {
    api<{ id: number; title: string; type: string }[]>('templates').then(setList).catch(() => undefined);
  }, []);
  const allowed = c.templateTypes;
  const postId = useEditor((s) => s.post.id);
  return (
    <select id={id} className="avb-input" value={asString(value)} onChange={(e) => onChange(Number(e.target.value) || 0)}>
      <option value="">{__('— Select template —')}</option>
      {list
        .filter((t) => t.id !== postId && (!allowed || allowed.includes(t.type)))
        .map((t) => (
          <option key={t.id} value={t.id}>
            {t.title} ({config().templateTypes[t.type] ?? t.type})
          </option>
        ))}
    </select>
  );
}

function RepeaterControl({ c, value, onChange }: { c: Control; value: unknown; onChange: (v: unknown) => void }) {
  const items = Array.isArray(value) ? (value as Props[]) : [];
  const [open, setOpen] = useState<number | null>(null);
  const fields = c.fields ?? [];
  const title = (it: Props, i: number) => asString(it[c.titleField ?? fields[0]?.key ?? '']).replace(/<[^>]+>/g, '').slice(0, 40) || sprintf(__('Item %d'), i + 1);
  const update = (i: number, k: string, v: unknown) => onChange(items.map((it, j) => (j === i ? { ...it, [k]: v } : it)));
  const move = (i: number, d: number) => {
    const j = i + d;
    if (j < 0 || j >= items.length) return;
    const next = items.slice();
    [next[i], next[j]] = [next[j], next[i]];
    onChange(next);
    setOpen(j);
  };
  return (
    <div className="avb-repeater">
      <ol>
        {items.map((it, i) => (
          <li key={asString(it._id) || i} className={open === i ? 'is-open' : ''}>
            <div className="avb-repeater-head">
              <button type="button" className="avb-repeater-title" aria-expanded={open === i} onClick={() => setOpen(open === i ? null : i)}>
                <Icon name={open === i ? 'chevron-down' : 'chevron'} size={12} /> {title(it, i)}
              </button>
              <IconButton icon="arrow-up" label={__('Move up')} onClick={() => move(i, -1)} disabled={i === 0} />
              <IconButton icon="arrow-down" label={__('Move down')} onClick={() => move(i, 1)} disabled={i === items.length - 1} />
              <IconButton icon="copy" label={__('Duplicate item')} onClick={() => onChange([...items.slice(0, i + 1), { ...it, _id: newId() }, ...items.slice(i + 1)])} />
              <IconButton icon="trash" label={__('Remove item')} onClick={() => onChange(items.filter((_, j) => j !== i))} />
            </div>
            {open === i && (
              <div className="avb-repeater-body">
                {fields.map((f) => (
                  <ContentControl key={f.key} c={f} props={it} onChange={(k, v) => update(i, k, v)} />
                ))}
              </div>
            )}
          </li>
        ))}
      </ol>
      <button
        type="button"
        className="avb-btn avb-btn--ghost"
        onClick={() => {
          const def: Props = { _id: newId() };
          for (const f of fields) if (f.default !== undefined) def[f.key] = f.default;
          onChange([...items, def]);
          setOpen(items.length);
        }}
      >
        <Icon name="plus" /> {__('Add item')}
      </button>
    </div>
  );
}

function conditionMet(c: Control, props: Props): boolean {
  if (!c.condition) return true;
  return Object.entries(c.condition).every(([k, v]) => {
    const cur = props[k];
    return Array.isArray(v) ? v.includes(cur as never) : v === '!empty' ? !!cur : cur === v || (v === false && !cur);
  });
}

/** A content control bound to a props object. */
export function ContentControl({ c, props, onChange, el }: { c: Control; props: Props; onChange: (key: string, v: unknown) => void; el?: ElementNode }) {
  if (!conditionMet(c, props)) return null;
  const value = props[c.key] ?? c.default;
  const set = (v: unknown) => onChange(c.key, v);
  const dyn = el?.dynamic?.[c.key];
  const actions = c.dynamic && el ? <DynamicButton el={el} control={c} /> : undefined;
  if (dyn) {
    const tag = config().dynamicTags[dyn.tag];
    return (
      <Field label={c.label} actions={actions}>
        {() => (
          <div className="avb-dynamic-chip">
            <Icon name="dynamic" /> {tag?.label ?? dyn.tag}
            {dyn.tag === 'custom_field' && <code>{dyn.settings?.key}</code>}
          </div>
        )}
      </Field>
    );
  }
  if (c.type === 'repeater')
    return (
      <div className="avb-field">
        <div className="avb-field-head">
          <span className="avb-label">{c.label}</span>
        </div>
        <RepeaterControl c={c} value={value} onChange={set} />
      </div>
    );
  if (c.type === 'query') return <QueryControl value={value} onChange={set} />;
  if (c.type === 'toggle') return <Field label={c.label} inline help={c.help}>{(id) => <ToggleControl id={id} label={c.label} value={value} onChange={set} />}</Field>;
  return (
    <Field label={c.label} help={c.help} actions={actions}>
      {(id) => {
        switch (c.type) {
          case 'number':
            return <NumberControl id={id} c={c} value={value} onChange={set} />;
          case 'select':
            return (
              <select id={id} className="avb-input" value={asString(value)} onChange={(e) => set(e.target.value)}>
                {Object.entries(c.options ?? {}).map(([k, l]) => (
                  <option key={k} value={k}>
                    {l}
                  </option>
                ))}
              </select>
            );
          case 'link':
            return <LinkControl id={id} value={value} onChange={set} />;
          case 'media':
          case 'gallery':
            return <MediaControl id={id} c={c} value={value} onChange={set} />;
          case 'color':
            return <ColorInput id={id} value={asString(value)} onChange={set} />;
          case 'icon':
            return <IconControl id={id} value={value} onChange={set} />;
          case 'menu':
            return <LookupSelect id={id} kind="menu" value={value} onChange={set} placeholder={__('— Select menu —')} />;
          case 'template':
            return <TemplateControl id={id} c={c} value={value} onChange={set} />;
          default:
            return <TextControl id={id} c={c} value={value} onChange={set} />;
        }
      }}
    </Field>
  );
}

/* ------------------------------------------------------------- dynamic tags */

function DynamicButton({ el, control }: { el: ElementNode; control: Control }) {
  const [open, setOpen] = useState(false);
  const bound = el.dynamic?.[control.key];
  const tags = useMemo(() => Object.entries(config().dynamicTags), []);
  const groups = useMemo(() => Array.from(new Set(tags.map(([, t]) => t.group))), [tags]);
  const wantsUrl = control.type === 'link' || control.type === 'media';
  const set = (tag: string | null, settings?: Record<string, string>) => {
    const dynamic = { ...(el.dynamic ?? {}) };
    if (tag) dynamic[control.key] = { tag, settings: settings ?? {}, fallback: bound?.fallback ?? '' };
    else delete dynamic[control.key];
    store().patchElement(el.id, { dynamic: Object.keys(dynamic).length ? dynamic : undefined }, __('Dynamic content'));
    setOpen(false);
  };
  return (
    <span className="avb-dyn">
      <button type="button" className={`avb-dyn-btn${bound ? ' is-active' : ''}`} aria-expanded={open} aria-label={__('Dynamic content')} title={__('Dynamic content')} onClick={() => setOpen(!open)}>
        <Icon name="dynamic" size={13} />
      </button>
      {open && (
        <div className="avb-popover" role="dialog" aria-label={__('Dynamic content')}>
          {bound && (
            <button type="button" className="avb-link-btn" onClick={() => set(null)}>
              {__('Remove dynamic binding')}
            </button>
          )}
          {groups.map((g) => (
            <div key={g} className="avb-dyn-group">
              <h4>{g}</h4>
              {tags
                .filter(([, t]) => t.group === g && (wantsUrl ? ['url', 'image'].includes(t.returns) : t.returns !== 'image' || control.type === 'media'))
                .map(([k, t]) => (
                  <button
                    key={k}
                    type="button"
                    className={bound?.tag === k ? 'is-active' : ''}
                    onClick={() => {
                      if (k === 'custom_field') {
                        const key = window.prompt(__('Custom field key'), bound?.settings?.key ?? '');
                        if (key && /^[A-Za-z0-9_-]+$/.test(key)) set(k, { key });
                      } else set(k);
                    }}
                  >
                    {t.label}
                  </button>
                ))}
            </div>
          ))}
          {bound && (
            <Field label={__('Fallback')}>
              {(id) => (
                <input
                  id={id}
                  className="avb-input"
                  defaultValue={bound.fallback ?? ''}
                  onBlur={(e) => store().patchElement(el.id, { dynamic: { ...el.dynamic, [control.key]: { ...bound, fallback: e.target.value } } }, __('Dynamic content'))}
                />
              )}
            </Field>
          )}
        </div>
      )}
    </span>
  );
}

/* ------------------------------------------------------------ widget style control */

/** A widget-declared style control (maps to an inner selector). */
export function WidgetStyleControl({ el, c }: { el: ElementNode; c: Control }) {
  if (!c.css) return null;
  return <StyleField el={el} prop={c.key} label={c.label} type={c.css.type} enumValues={c.css.enum} help={c.help} />;
}
