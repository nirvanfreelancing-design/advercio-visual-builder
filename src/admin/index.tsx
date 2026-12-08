/**
 * Theme Builder & template library admin app.
 */
import { createRoot } from 'react-dom/client';
import { useCallback, useEffect, useMemo, useState } from 'react';
import type { Condition, SharedConfig, TemplateSummary } from '../shared/types';
import { api, configureApi } from '../shared/api';
import { __, sprintf } from '../shared/i18n';

type AdminConfig = SharedConfig & { newPageUrl: string };
const cfg = (): AdminConfig => window.avbAdminConfig!;

interface ConflictInfo {
  type: string;
  ids: number[];
  rule: string;
}

interface LookupItem {
  id: number | string;
  label: string;
}

function editUrl(id: number): string {
  return `${cfg().adminUrl}admin.php?page=avb-editor&post=${id}`;
}

function Lookup({ kind, value, onChange, label }: { kind: string; value: number[]; onChange: (v: number[]) => void; label: string }) {
  const [q, setQ] = useState('');
  const [items, setItems] = useState<LookupItem[]>([]);
  const [known, setKnown] = useState<Record<string, string>>({});
  useEffect(() => {
    if (!value.length) return;
    api<LookupItem[]>(`lookup?kind=${kind}&include=${value.join(',')}`)
      .then((r) => setKnown((k) => ({ ...k, ...Object.fromEntries(r.map((i) => [String(i.id), i.label])) })))
      .catch(() => undefined);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [kind]);
  useEffect(() => {
    const h = window.setTimeout(() => {
      api<LookupItem[]>(`lookup?kind=${kind}&search=${encodeURIComponent(q)}`)
        .then((r) => {
          setItems(r);
          setKnown((k) => ({ ...k, ...Object.fromEntries(r.map((i) => [String(i.id), i.label])) }));
        })
        .catch(() => undefined);
    }, 200);
    return () => window.clearTimeout(h);
  }, [kind, q]);
  return (
    <div className="avba-lookup">
      {value.length > 0 && (
        <ul className="avba-chips">
          {value.map((v) => (
            <li key={v}>
              {known[String(v)] ?? `#${v}`}
              <button type="button" aria-label={sprintf(__('Remove %s'), known[String(v)] ?? String(v))} onClick={() => onChange(value.filter((x) => x !== v))}>
                ×
              </button>
            </li>
          ))}
        </ul>
      )}
      <select
        aria-label={label}
        value=""
        onChange={(e) => {
          const id = Number(e.target.value);
          if (id && !value.includes(id)) onChange([...value, id]);
        }}
      >
        <option value="">{sprintf(__('Add %s… (all if empty)'), label.toLowerCase())}</option>
        {items
          .filter((i) => !value.includes(Number(i.id)))
          .map((i) => (
            <option key={i.id} value={i.id}>
              {i.label}
            </option>
          ))}
      </select>
      <input type="search" className="avba-search-small" placeholder={__('Filter…')} aria-label={sprintf(__('Search %s'), label)} value={q} onChange={(e) => setQ(e.target.value)} />
    </div>
  );
}

function ConditionsEditor({ template, onSaved, onClose }: { template: TemplateSummary; onSaved: (t: TemplateSummary) => void; onClose: () => void }) {
  const [conds, setConds] = useState<Condition[]>(template.conditions);
  const [priority, setPriority] = useState(template.priority);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const rules = cfg().conditionRules;
  const groups = Array.from(new Set(Object.values(rules).map((r) => r.group)));
  const update = (i: number, patch: Partial<Condition>) => setConds(conds.map((c, j) => (j === i ? { ...c, ...patch } : c)));
  const save = async () => {
    setBusy(true);
    setError('');
    try {
      const t = await api<TemplateSummary>(`templates/${template.id}`, { method: 'POST', body: { conditions: conds, priority } });
      onSaved(t);
      onClose();
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  };
  return (
    <div className="avba-modal-backdrop" role="presentation" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div className="avba-modal" role="dialog" aria-modal="true" aria-labelledby="avba-cond-title" onKeyDown={(e) => e.key === 'Escape' && onClose()}>
        <h2 id="avba-cond-title">{sprintf(__('Display conditions: %s'), template.title)}</h2>
        <p className="description">{__('Choose where this template is used. Exclusions always win. When several templates match, the most specific condition wins, then the higher priority, then the most recently modified.')}</p>
        {conds.length === 0 && <p className="avba-empty">{__('No conditions: this template is not displayed anywhere yet.')}</p>}
        <ol className="avba-conds">
          {conds.map((c, i) => {
            const rule = rules[c.rule];
            return (
              <li key={i}>
                <select aria-label={__('Include or exclude')} value={c.type} onChange={(e) => update(i, { type: e.target.value as Condition['type'] })}>
                  <option value="include">{__('Include')}</option>
                  <option value="exclude">{__('Exclude')}</option>
                </select>
                <select aria-label={__('Rule')} value={c.rule} onChange={(e) => update(i, { rule: e.target.value, ids: [], postType: '' })}>
                  {groups.map((g) => (
                    <optgroup key={g} label={g}>
                      {Object.entries(rules)
                        .filter(([, r]) => r.group === g)
                        .map(([k, r]) => (
                          <option key={k} value={k}>
                            {r.label}
                          </option>
                        ))}
                    </optgroup>
                  ))}
                </select>
                {rule?.ids === 'post_type' ? <PostTypeSelect value={c.postType} onChange={(v) => update(i, { postType: v })} /> : rule?.ids ? <Lookup kind={rule.ids} value={c.ids} onChange={(ids) => update(i, { ids })} label={rule.label} /> : null}
                <button type="button" className="button-link avba-danger" onClick={() => setConds(conds.filter((_, j) => j !== i))}>
                  {__('Remove')}
                </button>
              </li>
            );
          })}
        </ol>
        <p>
          <button type="button" className="button" onClick={() => setConds([...conds, { type: 'include', rule: 'entire_site', ids: [], postType: '' }])}>
            {__('Add condition')}
          </button>
        </p>
        <p>
          <label>
            {__('Priority')}{' '}
            <input type="number" min={-100} max={100} value={priority} onChange={(e) => setPriority(Number(e.target.value))} className="small-text" />
          </label>{' '}
          <span className="description">{__('Higher wins when two templates are equally specific.')}</span>
        </p>
        {error && (
          <div className="notice notice-error inline">
            <p>{error}</p>
          </div>
        )}
        <div className="avba-modal-actions">
          <button type="button" className="button" onClick={onClose}>
            {__('Cancel')}
          </button>
          <button type="button" className="button button-primary" disabled={busy} onClick={() => void save()}>
            {busy ? __('Saving…') : __('Save conditions')}
          </button>
        </div>
      </div>
    </div>
  );
}

function PostTypeSelect({ value, onChange }: { value: string; onChange: (v: string) => void }) {
  const [items, setItems] = useState<LookupItem[]>([]);
  useEffect(() => {
    api<LookupItem[]>('lookup?kind=post_type').then(setItems).catch(() => undefined);
  }, []);
  return (
    <select aria-label={__('Post type')} value={value} onChange={(e) => onChange(e.target.value)}>
      <option value="">{__('— Post type —')}</option>
      {items.map((i) => (
        <option key={i.id} value={i.id}>
          {i.label}
        </option>
      ))}
    </select>
  );
}

function summarize(conds: Condition[]): string {
  if (!conds.length) return __('Not assigned');
  const rules = cfg().conditionRules;
  return conds.map((c) => `${c.type === 'exclude' ? '− ' : ''}${rules[c.rule]?.label ?? c.rule}${c.ids.length ? ` (${c.ids.length})` : ''}${c.postType ? ` (${c.postType})` : ''}`).join(', ');
}

function App() {
  const [list, setList] = useState<TemplateSummary[] | null>(null);
  const [conflicts, setConflicts] = useState<ConflictInfo[]>([]);
  const [filter, setFilter] = useState<string>('');
  const [search, setSearch] = useState('');
  const [editing, setEditing] = useState<TemplateSummary | null>(null);
  const [selected, setSelected] = useState<number[]>([]);
  const [notice, setNotice] = useState<{ kind: 'success' | 'error' | 'warning'; text: string } | null>(null);
  const [newTitle, setNewTitle] = useState('');
  const [newType, setNewType] = useState('header');
  const types = cfg().templateTypes;
  const locations = cfg().locationTypes;

  const load = useCallback(async () => {
    try {
      const [l, c] = await Promise.all([api<TemplateSummary[]>('templates'), api<ConflictInfo[]>('theme-builder/conflicts').catch(() => [])]);
      setList(l);
      setConflicts(c);
    } catch (e) {
      setNotice({ kind: 'error', text: (e as Error).message });
    }
  }, []);
  useEffect(() => {
    void load();
  }, [load]);

  const shown = useMemo(() => (list ?? []).filter((t) => (!filter || t.type === filter) && (!search || t.title.toLowerCase().includes(search.toLowerCase()))), [list, filter, search]);
  const conflictIds = new Set(conflicts.flatMap((c) => c.ids));

  const create = async () => {
    try {
      const t = await api<TemplateSummary>('templates', { method: 'POST', body: { title: newTitle || types[newType], type: newType } });
      window.location.href = editUrl(t.id);
    } catch (e) {
      setNotice({ kind: 'error', text: (e as Error).message });
    }
  };
  const act = async (fn: () => Promise<unknown>, ok: string) => {
    try {
      await fn();
      setNotice({ kind: 'success', text: ok });
      await load();
    } catch (e) {
      setNotice({ kind: 'error', text: (e as Error).message });
    }
  };
  const exportSelected = async () => {
    const ids = selected.length ? selected : shown.map((t) => t.id);
    if (!ids.length) return;
    try {
      const pkg = await api<unknown>(`templates/export?ids=${ids.join(',')}`);
      const blob = new Blob([JSON.stringify(pkg, null, 2)], { type: 'application/json' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = `advercio-templates-${new Date().toISOString().slice(0, 10)}.json`;
      a.click();
      URL.revokeObjectURL(a.href);
    } catch (e) {
      setNotice({ kind: 'error', text: (e as Error).message });
    }
  };
  const importFile = async (file: File) => {
    if (!/\.json$/i.test(file.name) || file.size > 8 * 1024 * 1024) {
      setNotice({ kind: 'error', text: __('Please choose a .json template package (max 8 MB).') });
      return;
    }
    try {
      const text = await file.text();
      const res = await api<{ created: number[]; errors: string[] }>('templates/import', { method: 'POST', body: { package: text } });
      setNotice({
        kind: res.errors.length ? 'warning' : 'success',
        text: sprintf(__('%d templates imported as drafts. Review them and their conditions before publishing.'), res.created.length) + (res.errors.length ? ` ${res.errors.join(' ')}` : ''),
      });
      await load();
    } catch (e) {
      setNotice({ kind: 'error', text: (e as Error).message });
    }
  };

  return (
    <div className="avba">
      <div className="avba-head">
        <h1 className="wp-heading-inline">{__('Advercio Theme Builder & Templates')}</h1>
        <a className="page-title-action" href={cfg().newPageUrl}>
          {__('New page with Advercio')}
        </a>
      </div>
      {notice && (
        <div className={`notice notice-${notice.kind} is-dismissible`} role={notice.kind === 'error' ? 'alert' : 'status'}>
          <p>{notice.text}</p>
          <button type="button" className="notice-dismiss" onClick={() => setNotice(null)}>
            <span className="screen-reader-text">{__('Dismiss')}</span>
          </button>
        </div>
      )}
      {conflicts.length > 0 && (
        <div className="notice notice-warning">
          <p>
            <strong>{__('Condition overlaps detected.')}</strong> {__('These templates share an identical condition. Only one is shown — the higher priority, then the most recently modified:')}
          </p>
          <ul>
            {conflicts.map((c, i) => (
              <li key={i}>
                {types[c.type] ?? c.type}: {cfg().conditionRules[c.rule]?.label ?? c.rule} — {c.ids.map((id) => (list ?? []).find((t) => t.id === id)?.title ?? `#${id}`).join(', ')}
              </li>
            ))}
          </ul>
        </div>
      )}
      <div className="avba-toolbar">
        <form
          className="avba-create"
          onSubmit={(e) => {
            e.preventDefault();
            void create();
          }}
        >
          <label className="screen-reader-text" htmlFor="avba-new-type">
            {__('Template type')}
          </label>
          <select id="avba-new-type" value={newType} onChange={(e) => setNewType(e.target.value)}>
            {Object.entries(types).map(([k, l]) => (
              <option key={k} value={k}>
                {l}
              </option>
            ))}
          </select>
          <label className="screen-reader-text" htmlFor="avba-new-title">
            {__('Template name')}
          </label>
          <input id="avba-new-title" type="text" placeholder={__('Template name')} value={newTitle} onChange={(e) => setNewTitle(e.target.value)} />
          <button type="submit" className="button button-primary">
            {__('Create template')}
          </button>
        </form>
        <div className="avba-io">
          <button type="button" className="button" onClick={() => void exportSelected()}>
            {selected.length ? sprintf(__('Export %d selected'), selected.length) : __('Export shown')}
          </button>
          <label className="button">
            {__('Import…')}
            <input type="file" accept=".json,application/json" className="screen-reader-text" onChange={(e) => e.target.files?.[0] && void importFile(e.target.files[0])} />
          </label>
        </div>
      </div>
      <div className="avba-filters">
        <ul className="subsubsub">
          <li>
            <button type="button" className={`button-link${!filter ? ' current' : ''}`} onClick={() => setFilter('')}>
              {__('All')} ({list?.length ?? 0})
            </button>
          </li>
          {Object.entries(types).map(([k, l]) => {
            const n = (list ?? []).filter((t) => t.type === k).length;
            return n ? (
              <li key={k}>
                {' | '}
                <button type="button" className={`button-link${filter === k ? ' current' : ''}`} onClick={() => setFilter(k)}>
                  {l} ({n})
                </button>
              </li>
            ) : null;
          })}
        </ul>
        <input type="search" placeholder={__('Search templates')} aria-label={__('Search templates')} value={search} onChange={(e) => setSearch(e.target.value)} />
      </div>
      {list === null ? (
        <p>{__('Loading…')}</p>
      ) : (
        <table className="wp-list-table widefat fixed striped avba-table">
          <thead>
            <tr>
              <td className="check-column">
                <input type="checkbox" aria-label={__('Select all')} checked={shown.length > 0 && shown.every((t) => selected.includes(t.id))} onChange={(e) => setSelected(e.target.checked ? shown.map((t) => t.id) : [])} />
              </td>
              <th scope="col">{__('Title')}</th>
              <th scope="col">{__('Type')}</th>
              <th scope="col">{__('Display conditions')}</th>
              <th scope="col">{__('Priority')}</th>
              <th scope="col">{__('Status')}</th>
              <th scope="col">{__('Modified')}</th>
            </tr>
          </thead>
          <tbody>
            {shown.length === 0 && (
              <tr>
                <td colSpan={7}>{__('No templates found. Create a header, footer or single post template to replace parts of your theme.')}</td>
              </tr>
            )}
            {shown.map((t) => (
              <tr key={t.id}>
                <th scope="row" className="check-column">
                  <input type="checkbox" aria-label={sprintf(__('Select %s'), t.title)} checked={selected.includes(t.id)} onChange={(e) => setSelected(e.target.checked ? [...selected, t.id] : selected.filter((x) => x !== t.id))} />
                </th>
                <td>
                  <strong>
                    <a href={editUrl(t.id)}>{t.title || __('(no title)')}</a>
                  </strong>
                  {conflictIds.has(t.id) && <span className="avba-badge avba-badge--warn">{__('Overlap')}</span>}
                  <div className="row-actions visible">
                    <a href={editUrl(t.id)}>{__('Edit with Advercio')}</a>
                    {' | '}
                    {locations.includes(t.type) && (
                      <>
                        <button type="button" className="button-link" onClick={() => setEditing(t)}>
                          {__('Conditions')}
                        </button>
                        {' | '}
                      </>
                    )}
                    <button type="button" className="button-link" onClick={() => void act(() => api(`templates/${t.id}`, { method: 'POST', body: { status: t.status === 'publish' ? 'draft' : 'publish' } }), t.status === 'publish' ? __('Template unpublished.') : __('Template published.'))}>
                      {t.status === 'publish' ? __('Unpublish') : __('Publish')}
                    </button>
                    {' | '}
                    <button type="button" className="button-link" onClick={() => void act(() => api(`templates/${t.id}/duplicate`, { method: 'POST' }), __('Template duplicated as draft.'))}>
                      {__('Duplicate')}
                    </button>
                    {' | '}
                    <button
                      type="button"
                      className="button-link avba-danger"
                      onClick={() => {
                        if (window.confirm(sprintf(__('Move "%s" to the trash? It can be restored from the WordPress trash.'), t.title))) void act(() => api(`templates/${t.id}`, { method: 'DELETE' }), __('Template moved to trash.'));
                      }}
                    >
                      {__('Trash')}
                    </button>
                  </div>
                </td>
                <td>{types[t.type] ?? t.type}</td>
                <td>{locations.includes(t.type) ? summarize(t.conditions) : t.type === 'component' ? __('Used via component widget or shortcode') : '—'}</td>
                <td>{locations.includes(t.type) ? t.priority : '—'}</td>
                <td>{t.status}</td>
                <td>{new Date(t.modified).toLocaleString()}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
      <p className="description">
        {__('Shortcode for any template:')} <code>[avb_template id="123"]</code>
      </p>
      {editing && <ConditionsEditor template={editing} onClose={() => setEditing(null)} onSaved={(t) => setList((l) => (l ?? []).map((x) => (x.id === t.id ? t : x)))} />}
    </div>
  );
}

const root = document.getElementById('avb-admin-root');
if (root && window.avbAdminConfig) {
  configureApi({ restUrl: cfg().restUrl, nonce: cfg().nonce, adminUrl: cfg().adminUrl });
  createRoot(root).render(<App />);
}
