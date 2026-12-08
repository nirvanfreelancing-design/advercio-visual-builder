/**
 * Left sidebar: Elements, Layout, Navigator, Templates, Global styles, Media,
 * History (+ revisions) and Page settings.
 */
import { useEffect, useMemo, useRef, useState, type KeyboardEvent as RKeyboardEvent } from 'react';
import type { ElementNode, Settings, TemplateSummary, BuilderDocument } from '../../shared/types';
import { config, widgetSchema } from '../../shared/config';
import { api } from '../../shared/api';
import { __, sprintf } from '../../shared/i18n';
import * as tree from '../../engine/tree';
import { createElement, defaultProps, normalizeDocument } from '../../engine/document';
import { containerTypes } from '../../shared/config';
import { store, useEditor, recentWidgets, favoriteWidgets, toggleFavorite, rememberRecent, type LeftTab } from '../store';
import { Icon, IconButton, Field } from './ui';
import { Svg } from '../renderers';
import { LAYOUT_PRESETS, buildPreset } from '../presets';
import { startNewDrag, startTemplateDrag, insertTemplate, startMoveDrag } from './Canvas';
import { openMedia, ColorInput, LengthInput } from './controls';
import { PageSettings } from './PageSettings';

const CATEGORY_LABELS: Record<string, string> = {
  layout: __('Layout'),
  basic: __('Basic'),
  advanced: __('Advanced'),
  form: __('Forms'),
  news: __('News'),
  theme: __('Site & theme'),
};

export const LEFT_TABS: { id: LeftTab; label: string; icon: string }[] = [
  { id: 'elements', label: __('Elements'), icon: 'elements' },
  { id: 'layout', label: __('Layout'), icon: 'layout' },
  { id: 'navigator', label: __('Navigator'), icon: 'navigator' },
  { id: 'templates', label: __('Templates'), icon: 'templates' },
  { id: 'globals', label: __('Global styles'), icon: 'globals' },
  { id: 'media', label: __('Media'), icon: 'media' },
  { id: 'history', label: __('History'), icon: 'history' },
  { id: 'settings', label: __('Page settings'), icon: 'settings' },
];

/* --------------------------------------------------------------- elements */

function WidgetTile({ type, favs, onFav }: { type: string; favs: string[]; onFav: (t: string) => void }) {
  const w = widgetSchema(type);
  if (!w) return null;
  const fav = favs.includes(type);
  return (
    <li className="avb-widget-tile">
      <button
        type="button"
        draggable
        onDragStart={(e) => startNewDrag(e, type)}
        onClick={() => store().addWidget(type)}
        title={sprintf(__('Add %s (click) or drag onto the canvas'), w.title)}
        data-widget={type}
      >
        <span className="avb-widget-icon" aria-hidden="true">
          {config().icons[w.icon] ? <Svg name={w.icon} /> : <Icon name="elements" />}
        </span>
        <span className="avb-widget-name">{w.title}</span>
      </button>
      <button type="button" className={`avb-fav${fav ? ' is-active' : ''}`} aria-pressed={fav} aria-label={fav ? sprintf(__('Remove %s from favourites'), w.title) : sprintf(__('Add %s to favourites'), w.title)} onClick={() => onFav(type)}>
        <Icon name="star" size={12} />
      </button>
    </li>
  );
}

function ElementsTab() {
  const [q, setQ] = useState('');
  const [favs, setFavs] = useState(favoriteWidgets);
  const recent = useMemo(() => recentWidgets(), []);
  const docType = useEditor((s) => s.doc.type);
  const widgets = config().widgets;
  const query = q.trim().toLowerCase();
  // Every word must match the title, type or a keyword ("icon list" finds the List widget, type icon-list).
  const words = query.split(/\s+/).filter(Boolean);
  const matches = words.length
    ? widgets.filter((w) => {
        const hay = [w.title.toLowerCase(), w.type, ...w.keywords.map((k) => k.toLowerCase())];
        return words.every((q) => hay.some((h) => h.includes(q)));
      })
    : widgets;
  const cats = Array.from(new Set(widgets.map((w) => w.category)));
  // Theme widgets are most relevant when editing theme templates; keep them last on pages.
  if (docType === 'page' || docType === 'section') cats.sort((a, b) => (a === 'theme' ? 1 : b === 'theme' ? -1 : 0));
  const onFav = (t: string) => setFavs(toggleFavorite(t));
  return (
    <div className="avb-elements">
      <div className="avb-search">
        <Icon name="search" />
        <input type="search" placeholder={__('Search widgets')} aria-label={__('Search widgets')} value={q} onChange={(e) => setQ(e.target.value)} />
      </div>
      {query ? (
        matches.length ? (
          <ul className="avb-widget-grid">
            {matches.map((w) => (
              <WidgetTile key={w.type} type={w.type} favs={favs} onFav={onFav} />
            ))}
          </ul>
        ) : (
          <p className="avb-empty-note">{__('No widgets match your search.')}</p>
        )
      ) : (
        <>
          {favs.length > 0 && (
            <details open className="avb-cat">
              <summary>{__('Favourites')}</summary>
              <ul className="avb-widget-grid">
                {favs.map((t) => (
                  <WidgetTile key={t} type={t} favs={favs} onFav={onFav} />
                ))}
              </ul>
            </details>
          )}
          {recent.length > 0 && (
            <details open className="avb-cat">
              <summary>{__('Recently used')}</summary>
              <ul className="avb-widget-grid">
                {recent.slice(0, 6).map((t) => (
                  <WidgetTile key={t} type={t} favs={favs} onFav={onFav} />
                ))}
              </ul>
            </details>
          )}
          {cats.map((c) => (
            <details key={c} open={c !== 'theme' || docType !== 'page'} className="avb-cat">
              <summary>{CATEGORY_LABELS[c] ?? c}</summary>
              <ul className="avb-widget-grid">
                {widgets
                  .filter((w) => w.category === c)
                  .map((w) => (
                    <WidgetTile key={w.type} type={w.type} favs={favs} onFav={onFav} />
                  ))}
              </ul>
            </details>
          ))}
        </>
      )}
    </div>
  );
}

/* ----------------------------------------------------------------- layout */

function LayoutTab() {
  return (
    <div className="avb-layouts">
      <p className="avb-help">{__('Click to insert after the selection, or drag onto the canvas. Columns stack on mobile.')}</p>
      <div className="avb-preset-grid">
        {LAYOUT_PRESETS.map((p) => (
          <button
            key={p.id}
            type="button"
            className="avb-preset"
            onClick={() => {
              const s = store();
              const sel = s.primary();
              const parent = sel ? tree.findParent(s.get().doc.elements, sel.id) : null;
              // Insert at root after the selected top-level section.
              const top = sel ? tree.ancestors(s.get().doc.elements, sel.id)[0] ?? sel : null;
              const idx = top ? s.get().doc.elements.findIndex((e) => e.id === top.id) + 1 : -1;
              void parent;
              s.insert([buildPreset(p.id)], null, idx, __('Add layout'));
            }}
          >
            <span className="avb-preset-preview" aria-hidden="true">
              {p.columns.map((w, i) => (
                <i key={i} style={{ flexBasis: `${p.grid ? 100 / (p.columns.length / 2) - 4 : w}%` }} />
              ))}
            </span>
            <span>{p.label}</span>
          </button>
        ))}
      </div>
      <h3 className="avb-subhead">{__('Building blocks')}</h3>
      <ul className="avb-widget-grid">
        {['container', 'spacer', 'divider'].map((t) => (
          <WidgetTile key={t} type={t} favs={[]} onFav={() => undefined} />
        ))}
      </ul>
    </div>
  );
}

/* -------------------------------------------------------------- navigator */

function NavItem({ node, depth, expanded, toggle }: { node: ElementNode; depth: number; expanded: Set<string>; toggle: (id: string) => void }) {
  const selected = useEditor((s) => s.selection.includes(node.id));
  const hovered = useEditor((s) => s.hovered === node.id);
  const [renaming, setRenaming] = useState(false);
  const [dropPos, setDropPos] = useState<'before' | 'after' | 'inside' | null>(null);
  const schema = widgetSchema(node.type);
  const hasKids = !!node.children?.length;
  const open = expanded.has(node.id);
  const s = store();
  const label = node.name || schema?.title || node.type;
  return (
    <li role="treeitem" aria-expanded={schema?.isContainer ? open : undefined} aria-selected={selected} aria-level={depth + 1} className="avb-nav-li">
      <div
        className={`avb-nav-row${selected ? ' is-selected' : ''}${hovered ? ' is-hovered' : ''}${node.hidden ? ' is-hidden' : ''}${dropPos ? ` drop-${dropPos}` : ''}`}
        style={{ paddingInlineStart: 6 + depth * 14 }}
        draggable={!node.locked && !renaming}
        onDragStart={(e) => startMoveDrag(e, s.get().selection.includes(node.id) ? s.get().selection : [node.id])}
        onDragOver={(e) => {
          const drag = s.get().drag;
          if (!drag) return;
          if (drag.ids?.some((d) => d === node.id || tree.isInside(s.get().doc.elements, node.id, d))) return;
          e.preventDefault();
          const r = e.currentTarget.getBoundingClientRect();
          const y = (e.clientY - r.top) / r.height;
          setDropPos(schema?.isContainer && y > 0.25 && y < 0.75 ? 'inside' : y < 0.5 ? 'before' : 'after');
        }}
        onDragLeave={() => setDropPos(null)}
        onDrop={(e) => {
          e.preventDefault();
          e.stopPropagation();
          const pos = dropPos;
          setDropPos(null);
          const drag = s.get().drag;
          s.set({ drag: null, drop: null });
          if (!drag || !pos) return;
          const parent = tree.findParent(s.get().doc.elements, node.id);
          const siblings = parent ? parent.children ?? [] : s.get().doc.elements;
          const idx = siblings.findIndex((x) => x.id === node.id);
          const target = pos === 'inside' ? { parentId: node.id, index: -1 } : { parentId: parent?.id ?? null, index: pos === 'before' ? idx : idx + 1 };
          if (drag.kind === 'move' && drag.ids) s.move(drag.ids, target.parentId, target.index);
          else if (drag.kind === 'new' && drag.widget) {
            const w = widgetSchema(drag.widget);
            if (w) {
              s.insert([createElement(w, { props: defaultProps(w) })], target.parentId, target.index);
              rememberRecent(drag.widget);
            }
          } else if (drag.kind === 'template' && drag.templateId) void insertTemplate(drag.templateId, target.parentId, target.index);
        }}
        onMouseEnter={() => s.set({ hovered: node.id })}
        onMouseLeave={() => s.set({ hovered: null })}
      >
        {schema?.isContainer ? (
          <button type="button" className="avb-nav-caret" aria-label={open ? __('Collapse') : __('Expand')} onClick={() => toggle(node.id)} tabIndex={-1} disabled={!hasKids}>
            <Icon name={open ? 'chevron-down' : 'chevron'} size={12} />
          </button>
        ) : (
          <span className="avb-nav-caret" />
        )}
        {renaming ? (
          <input
            className="avb-input avb-nav-rename"
            autoFocus
            defaultValue={node.name ?? ''}
            placeholder={schema?.title}
            aria-label={__('Element name')}
            onBlur={(e) => {
              setRenaming(false);
              if ((e.target.value || undefined) !== node.name) s.patchElement(node.id, { name: e.target.value.slice(0, 80) || undefined }, __('Rename'));
            }}
            onKeyDown={(e) => {
              if (e.key === 'Enter') (e.target as HTMLInputElement).blur();
              if (e.key === 'Escape') setRenaming(false);
              e.stopPropagation();
            }}
          />
        ) : (
          <button
            type="button"
            className="avb-nav-label"
            data-nav-id={node.id}
            tabIndex={selected ? 0 : -1}
            onClick={(e) => {
              s.select(node.id, e.shiftKey || e.metaKey || e.ctrlKey);
              document.querySelector(`[data-avb-id="${node.id}"]`)?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }}
            onDoubleClick={() => setRenaming(true)}
            onKeyDown={(e) => {
              if (e.key === 'F2') {
                e.preventDefault();
                setRenaming(true);
              }
            }}
          >
            <span className="avb-nav-icon" aria-hidden="true">
              {schema && config().icons[schema.icon] ? <Svg name={schema.icon} /> : <Icon name="elements" size={12} />}
            </span>
            {label}
          </button>
        )}
        <span className="avb-nav-actions">
          <IconButton icon={node.hidden ? 'eye-off' : 'eye'} label={node.hidden ? __('Show') : __('Hide')} active={!!node.hidden} onClick={() => s.patchElement(node.id, { hidden: node.hidden ? undefined : true }, __('Visibility'))} />
          <IconButton icon={node.locked ? 'lock' : 'unlock'} label={node.locked ? __('Unlock') : __('Lock')} active={!!node.locked} onClick={() => s.patchElement(node.id, { locked: node.locked ? undefined : true }, node.locked ? __('Unlock') : __('Lock'))} />
        </span>
      </div>
      {hasKids && open && (
        <ul role="group">
          {node.children!.map((c) => (
            <NavItem key={c.id} node={c} depth={depth + 1} expanded={expanded} toggle={toggle} />
          ))}
        </ul>
      )}
    </li>
  );
}

function NavigatorTab() {
  const elements = useEditor((s) => s.doc.elements);
  const selection = useEditor((s) => s.selection);
  const [expanded, setExpanded] = useState<Set<string>>(() => {
    const set = new Set<string>();
    tree.walk(elements, (el) => {
      if (el.children?.length) set.add(el.id);
    });
    return set;
  });
  // Reveal the selection.
  useEffect(() => {
    const id = selection[selection.length - 1];
    if (!id) return;
    const anc = tree.ancestors(elements, id);
    if (anc.some((a) => !expanded.has(a.id))) setExpanded((e) => new Set([...e, ...anc.map((a) => a.id)]));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [selection]);
  const toggle = (id: string) => setExpanded((e) => (e.has(id) ? new Set([...e].filter((x) => x !== id)) : new Set([...e, id])));
  const ref = useRef<HTMLUListElement>(null);
  const onKey = (e: RKeyboardEvent) => {
    const items = Array.from(ref.current?.querySelectorAll<HTMLButtonElement>('.avb-nav-label') ?? []);
    const i = items.indexOf(document.activeElement as HTMLButtonElement);
    if (i < 0) return;
    const id = items[i].dataset.navId!;
    const focus = (j: number) => {
      const b = items[Math.max(0, Math.min(items.length - 1, j))];
      b?.focus();
      if (b) store().select(b.dataset.navId!);
    };
    if (e.key === 'ArrowDown') focus(i + 1);
    else if (e.key === 'ArrowUp') focus(i - 1);
    else if (e.key === 'ArrowRight') setExpanded((x) => new Set([...x, id]));
    else if (e.key === 'ArrowLeft') {
      if (expanded.has(id)) toggle(id);
      else {
        const p = tree.findParent(elements, id);
        if (p) {
          store().select(p.id);
          window.setTimeout(() => ref.current?.querySelector<HTMLButtonElement>(`[data-nav-id="${p.id}"]`)?.focus());
        }
      }
    } else if (e.key === 'Home') focus(0);
    else if (e.key === 'End') focus(items.length - 1);
    else return;
    e.preventDefault();
    e.stopPropagation();
  };
  if (!elements.length) return <p className="avb-empty-note">{__('The page is empty. Add elements to see them here.')}</p>;
  return (
    <div className="avb-navigator">
      <div className="avb-row avb-row--end">
        <button type="button" className="avb-link-btn" onClick={() => setExpanded(new Set(tree.countElements(elements) ? collectContainers(elements) : []))}>
          {__('Expand all')}
        </button>
        <button type="button" className="avb-link-btn" onClick={() => setExpanded(new Set())}>
          {__('Collapse all')}
        </button>
      </div>
      <ul role="tree" aria-label={__('Page structure')} aria-multiselectable="true" ref={ref} onKeyDown={onKey}>
        {elements.map((n) => (
          <NavItem key={n.id} node={n} depth={0} expanded={expanded} toggle={toggle} />
        ))}
      </ul>
      <p className="avb-help">{__('Drag to reorder. Double-click or F2 to rename. Arrow keys move through the tree.')}</p>
    </div>
  );
}

function collectContainers(els: ElementNode[]): string[] {
  const out: string[] = [];
  tree.walk(els, (el) => {
    if (el.children?.length) out.push(el.id);
  });
  return out;
}

/* -------------------------------------------------------------- templates */

function TemplatesTab() {
  const [list, setList] = useState<TemplateSummary[] | null>(null);
  const [error, setError] = useState('');
  const [filter, setFilter] = useState<'section' | 'component' | 'page' | 'all'>('all');
  const postId = useEditor((s) => s.post.id);
  const load = () =>
    api<TemplateSummary[]>('templates')
      .then(setList)
      .catch((e: Error) => setError(e.message));
  useEffect(() => {
    void load();
  }, []);
  const shown = (list ?? []).filter((t) => t.id !== postId && (filter === 'all' ? ['section', 'component', 'page'].includes(t.type) : t.type === filter));
  return (
    <div className="avb-templates">
      <div className="avb-row">
        <select className="avb-input" aria-label={__('Filter templates')} value={filter} onChange={(e) => setFilter(e.target.value as typeof filter)}>
          <option value="all">{__('Sections, components and pages')}</option>
          <option value="section">{__('Saved sections')}</option>
          <option value="component">{__('Reusable components')}</option>
          <option value="page">{__('Page templates')}</option>
        </select>
        <IconButton icon="reset" label={__('Refresh')} onClick={() => void load()} />
      </div>
      <button type="button" className="avb-btn avb-btn--ghost avb-btn--block" onClick={() => store().set({ modal: { kind: 'save-template' } })}>
        <Icon name="save" /> {__('Save selection or page as template')}
      </button>
      {error && <p className="avb-error">{error}</p>}
      {list === null ? (
        <p className="avb-loading">{__('Loading…')}</p>
      ) : shown.length === 0 ? (
        <p className="avb-empty-note">{__('No templates yet. Select a section and save it to reuse it on other pages.')}</p>
      ) : (
        <ul className="avb-template-list">
          {shown.map((t) => (
            <li key={t.id} draggable={t.type !== 'component'} onDragStart={(e) => startTemplateDrag(e, t.id)}>
              <div>
                <strong>{t.title || __('(no title)')}</strong>
                <span className="avb-muted">
                  {config().templateTypes[t.type] ?? t.type} · {t.status}
                </span>
              </div>
              <div className="avb-row">
                {t.type === 'component' ? (
                  <button
                    type="button"
                    className="avb-btn avb-btn--small"
                    title={__('Inserts a linked copy: editing the component updates every page using it.')}
                    onClick={() => {
                      const w = widgetSchema('template');
                      if (!w) return;
                      const el = createElement(w, { props: { ...defaultProps(w), templateId: t.id } });
                      const { parentId, index } = store().insertionPoint();
                      store().insert([el], parentId, index, __('Insert component'));
                    }}
                  >
                    {__('Insert linked')}
                  </button>
                ) : null}
                <button
                  type="button"
                  className="avb-btn avb-btn--small"
                  onClick={() => {
                    const { parentId, index } = store().insertionPoint();
                    void insertTemplate(t.id, parentId, index);
                  }}
                >
                  {t.type === 'component' ? __('Insert copy') : __('Insert')}
                </button>
                <a className="avb-link-btn" href={t.editUrl} target="_blank" rel="noreferrer">
                  {__('Edit')}
                </a>
              </div>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

/* --------------------------------------------------------------- globals */

function GlobalsTab() {
  const settings = useEditor((s) => s.settings);
  const [draft, setDraft] = useState<Settings>(settings);
  const [busy, setBusy] = useState(false);
  const can = config().caps.manageDesign;
  useEffect(() => setDraft(settings), [settings]);
  const dirty = JSON.stringify(draft) !== JSON.stringify(settings);
  const save = async () => {
    setBusy(true);
    try {
      const next = await api<Settings>('settings', { method: 'POST', body: { settings: draft } });
      store().set({ settings: next });
      applyTokens(next);
      store().toast(__('Global styles saved. They apply to every page built with Advercio.'), 'success');
    } catch (e) {
      store().toast((e as Error).message, 'error');
    } finally {
      setBusy(false);
    }
  };
  if (!can) return <p className="avb-empty-note">{__('You do not have permission to change global styles.')}</p>;
  const setColor = (i: number, patch: Partial<Settings['colors'][number]>) => setDraft({ ...draft, colors: draft.colors.map((c, j) => (j === i ? { ...c, ...patch } : c)) });
  const setFont = (i: number, patch: Partial<Settings['fonts'][number]>) => setDraft({ ...draft, fonts: draft.fonts.map((c, j) => (j === i ? { ...c, ...patch } : c)) });
  return (
    <div className="avb-globals">
      <details open className="avb-cat">
        <summary>{__('Colours')}</summary>
        {draft.colors.map((c, i) => (
          <div key={i} className="avb-global-row">
            <input className="avb-input" aria-label={__('Colour name')} value={c.name} onChange={(e) => setColor(i, { name: e.target.value, slug: c.slug || slugify(e.target.value) })} />
            <ColorInput id={`gc-${i}`} value={c.value} onChange={(v) => setColor(i, { value: v })} />
            <code className="avb-muted">--avb-color-{c.slug}</code>
            <IconButton icon="trash" label={__('Remove colour')} onClick={() => setDraft({ ...draft, colors: draft.colors.filter((_, j) => j !== i) })} />
          </div>
        ))}
        <button type="button" className="avb-btn avb-btn--ghost" onClick={() => setDraft({ ...draft, colors: [...draft.colors, { slug: `color-${draft.colors.length + 1}`, name: __('New colour'), value: '#64748b' }] })}>
          <Icon name="plus" /> {__('Add colour')}
        </button>
      </details>
      <details className="avb-cat">
        <summary>{__('Typography presets')}</summary>
        {draft.fonts.map((f, i) => (
          <fieldset key={i} className="avb-fieldset">
            <legend>{f.name}</legend>
            <Field label={__('Name')}>{(id) => <input id={id} className="avb-input" value={f.name} onChange={(e) => setFont(i, { name: e.target.value })} />}</Field>
            <Field label={__('Font family')}>{(id) => <input id={id} className="avb-input" value={f.family} onChange={(e) => setFont(i, { family: e.target.value })} placeholder="system-ui, sans-serif" />}</Field>
            <div className="avb-row">
              <Field label={__('Size')}>{(id) => <LengthInput id={id} value={f.size} onChange={(v) => setFont(i, { size: v })} />}</Field>
              <Field label={__('Weight')}>{(id) => <input id={id} className="avb-input" value={f.weight} onChange={(e) => setFont(i, { weight: e.target.value })} />}</Field>
              <Field label={__('Line height')}>{(id) => <input id={id} className="avb-input" value={f.lineHeight} onChange={(e) => setFont(i, { lineHeight: e.target.value })} />}</Field>
            </div>
          </fieldset>
        ))}
      </details>
      <details className="avb-cat">
        <summary>{__('Buttons')}</summary>
        <Field label={__('Background')}>{(id) => <ColorInput id={id} value={draft.button.background} onChange={(v) => setDraft({ ...draft, button: { ...draft.button, background: v } })} />}</Field>
        <Field label={__('Text colour')}>{(id) => <ColorInput id={id} value={draft.button.color} onChange={(v) => setDraft({ ...draft, button: { ...draft.button, color: v } })} />}</Field>
        <Field label={__('Radius')}>{(id) => <LengthInput id={id} value={draft.button.radius} onChange={(v) => setDraft({ ...draft, button: { ...draft.button, radius: v } })} />}</Field>
        <Field label={__('Padding')}>{(id) => <input id={id} className="avb-input" value={draft.button.padding} onChange={(e) => setDraft({ ...draft, button: { ...draft.button, padding: e.target.value } })} />}</Field>
      </details>
      <details className="avb-cat">
        <summary>{__('Layout & breakpoints')}</summary>
        <Field label={__('Boxed content width')}>{(id) => <LengthInput id={id} value={draft.boxedWidth} onChange={(v) => setDraft({ ...draft, boxedWidth: v })} />}</Field>
        {(['laptop', 'tablet', 'mobile'] as const).map((d) => (
          <Field key={d} label={sprintf(__('%s breakpoint (max width, px)'), d)}>
            {(id) => <input id={id} className="avb-input" type="number" min={320} max={2560} value={draft.breakpoints[d]} onChange={(e) => setDraft({ ...draft, breakpoints: { ...draft.breakpoints, [d]: Number(e.target.value) } })} />}
          </Field>
        ))}
        <p className="avb-help">{__('Breakpoints must decrease from laptop to mobile; invalid values are reset to defaults on save.')}</p>
        <label className="avb-check">
          <input type="checkbox" checked={draft.loadFrontendCssGlobally} onChange={(e) => setDraft({ ...draft, loadFrontendCssGlobally: e.target.checked })} /> {__('Load builder CSS on every page')}
        </label>
      </details>
      <div className="avb-sticky-foot">
        <button type="button" className="avb-btn avb-btn--primary" disabled={!dirty || busy} onClick={() => void save()}>
          {busy ? __('Saving…') : __('Save global styles')}
        </button>
        {dirty && (
          <button type="button" className="avb-link-btn" onClick={() => setDraft(settings)}>
            {__('Discard')}
          </button>
        )}
      </div>
    </div>
  );
}

function slugify(s: string): string {
  return s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 30) || 'color';
}

/** Update the token stylesheet in the editor after saving globals. */
export function applyTokens(s: Settings): void {
  const decl: string[] = [`--avb-boxed-width:${s.boxedWidth}`];
  for (const c of s.colors) decl.push(`--avb-color-${c.slug}:${c.value}`);
  for (const f of s.fonts)
    for (const [k, v] of [
      ['family', f.family],
      ['weight', f.weight],
      ['size', f.size],
      ['line-height', f.lineHeight],
    ])
      if (v) decl.push(`--avb-font-${f.slug}-${k}:${v}`);
  decl.push(`--avb-button-bg:${s.button.background}`, `--avb-button-color:${s.button.color}`, `--avb-button-radius:${s.button.radius}`, `--avb-button-padding:${s.button.padding}`);
  let el = document.getElementById('avb-live-tokens');
  if (!el) {
    el = document.createElement('style');
    el.id = 'avb-live-tokens';
    document.head.appendChild(el);
  }
  el.textContent = `:root{${decl.join(';')}}`;
}

/* ------------------------------------------------------------------ media */

function MediaTab() {
  const insert = (kind: 'image' | 'video' | 'audio' | 'gallery') => {
    openMedia({ type: kind === 'gallery' ? 'image' : kind, multiple: kind === 'gallery' }, (items) => {
      if (!items.length) return;
      const s = store();
      const el = s.addWidget(kind);
      if (!el) return;
      if (kind === 'gallery') s.setProp(el.id, 'images', items);
      else if (kind === 'image') s.setProp(el.id, 'image', { id: items[0].id, url: items[0].url, alt: items[0].alt, width: items[0].width, height: items[0].height });
      else if (kind === 'video') s.setProp(el.id, 'url', items[0].url);
      else s.setProp(el.id, 'file', { id: items[0].id, url: items[0].url });
      s.history.seal();
    });
  };
  return (
    <div className="avb-media-tab">
      <p className="avb-help">{__('Insert media from the WordPress Media Library. Uploads respect your site’s file type and size limits.')}</p>
      <div className="avb-stack">
        <button type="button" className="avb-btn" onClick={() => insert('image')}>
          <Icon name="media" /> {__('Insert image')}
        </button>
        <button type="button" className="avb-btn" onClick={() => insert('gallery')}>
          <Icon name="elements" /> {__('Insert gallery')}
        </button>
        <button type="button" className="avb-btn" onClick={() => insert('video')}>
          <Icon name="desktop" /> {__('Insert video file')}
        </button>
        <button type="button" className="avb-btn" onClick={() => insert('audio')}>
          <Icon name="media" /> {__('Insert audio file')}
        </button>
      </div>
    </div>
  );
}

/* ---------------------------------------------------------------- history */

interface Revision {
  id: number;
  date: string;
  author: string;
  autosave: boolean;
}

function HistoryTab() {
  useEditor((s) => s.historyTick);
  const postId = useEditor((s) => s.post.id);
  const s = store();
  const entries = s.history.entries();
  const [revs, setRevs] = useState<Revision[] | null>(null);
  const [busy, setBusy] = useState(0);
  useEffect(() => {
    api<Revision[]>(`documents/${postId}/revisions`)
      .then(setRevs)
      .catch(() => setRevs([]));
  }, [postId]);
  const restore = async (rev: Revision) => {
    if (!window.confirm(__('Load this revision into the editor? Your current version stays in the undo history and nothing is saved until you click Save.'))) return;
    setBusy(rev.id);
    try {
      const r = await api<{ document: BuilderDocument }>(`documents/${postId}/revisions/${rev.id}`);
      const { doc } = normalizeDocument(r.document, containerTypes());
      s.replaceDoc(doc, sprintf(__('Restore revision from %s'), new Date(rev.date).toLocaleString()));
      s.toast(__('Revision loaded. Review it and click Save to keep it, or Undo to go back.'), 'info', { label: __('Undo'), run: () => s.undo() });
    } catch (e) {
      s.toast((e as Error).message, 'error');
    } finally {
      setBusy(0);
    }
  };
  return (
    <div className="avb-history">
      <h3 className="avb-subhead">{__('Actions (this session)')}</h3>
      {entries.length === 0 ? (
        <p className="avb-empty-note">{__('No changes yet.')}</p>
      ) : (
        <ol className="avb-history-list">
          <li className="is-current">{__('Current state')}</li>
          {entries.map((e) => (
            <li key={e.index}>
              <button type="button" onClick={() => s.jumpHistory(e.index)} title={__('Go back to before this action')}>
                {e.label}
                <span className="avb-muted">{new Date(e.time).toLocaleTimeString()}</span>
              </button>
            </li>
          ))}
        </ol>
      )}
      <h3 className="avb-subhead">{__('Saved revisions')}</h3>
      {revs === null ? (
        <p className="avb-loading">{__('Loading…')}</p>
      ) : revs.length === 0 ? (
        <p className="avb-empty-note">{__('No revisions yet. A revision is created every time you save.')}</p>
      ) : (
        <ul className="avb-history-list">
          {revs.map((r) => (
            <li key={r.id}>
              <button type="button" onClick={() => void restore(r)} disabled={busy === r.id}>
                {new Date(r.date).toLocaleString()}
                <span className="avb-muted">
                  {r.author}
                  {r.autosave ? ` · ${__('autosave')}` : ''}
                </span>
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

/* ------------------------------------------------------------------ panel */

export function LeftPanel() {
  const tab = useEditor((s) => s.leftTab);
  const open = useEditor((s) => s.leftOpen);
  const current = LEFT_TABS.find((t) => t.id === tab)!;
  return (
    <>
      <nav className="avb-rail" aria-label={__('Editor panels')}>
        {LEFT_TABS.map((t) => (
          <IconButton
            key={t.id}
            icon={t.icon}
            label={t.label}
            active={tab === t.id && open}
            onClick={() => store().set({ leftTab: t.id, leftOpen: !(tab === t.id && open) })}
          />
        ))}
      </nav>
      {open && (
        <aside className="avb-left" aria-label={current.label}>
          <header className="avb-left-head">
            <h2>{current.label}</h2>
            <IconButton icon="close" label={__('Close panel')} onClick={() => store().set({ leftOpen: false })} />
          </header>
          <div className="avb-left-body">
            {tab === 'elements' && <ElementsTab />}
            {tab === 'layout' && <LayoutTab />}
            {tab === 'navigator' && <NavigatorTab />}
            {tab === 'templates' && <TemplatesTab />}
            {tab === 'globals' && <GlobalsTab />}
            {tab === 'media' && <MediaTab />}
            {tab === 'history' && <HistoryTab />}
            {tab === 'settings' && <PageSettings />}
          </div>
        </aside>
      )}
    </>
  );
}
