/**
 * Right panel: Content / Layout / Style / Advanced (with Responsive and
 * Interactions sections). With nothing selected it shows page settings.
 */
import { useMemo, type ReactNode } from 'react';
import type { Advanced, Control, Device, ElementNode } from '../../shared/types';
import { DEVICES } from '../../shared/types';
import { config, widgetSchema } from '../../shared/config';
import { __, sprintf } from '../../shared/i18n';
import * as tree from '../../engine/tree';
import { store, useEditor, type RightTab } from '../store';
import { ContentControl, MultiLookup, StyleField, WidgetStyleControl } from './controls';
import { Field, Icon, Section, Segmented } from './ui';
import { PageSettings } from './PageSettings';

const SECTION_LABELS: Record<string, string> = {
  content: __('Content'),
  layout: __('Layout'),
  style: __('Style'),
  typography: __('Typography'),
  background: __('Background'),
  border: __('Border'),
  advanced: __('Advanced'),
  items: __('Items'),
  query: __('Query'),
  settings: __('Settings'),
  image: __('Image'),
  icon: __('Icon'),
  button: __('Button'),
  title: __('Title'),
  meta: __('Meta'),
};

function tabOf(c: Control): RightTab {
  if (c.css && c.section === 'layout') return 'layout';
  return c.tab ?? (c.css ? 'style' : 'content');
}

function groupBySection(controls: Control[]): [string, Control[]][] {
  const map = new Map<string, Control[]>();
  for (const c of controls) {
    const s = c.section ?? 'content';
    if (!map.has(s)) map.set(s, []);
    map.get(s)!.push(c);
  }
  return Array.from(map.entries());
}

function sp(key: string) {
  return config().styleProps[key];
}

/** Wrapper style field driven by the shared property table. */
function WS({ el, k, label }: { el: ElementNode; k: string; label: string }) {
  const def = sp(k);
  if (!def) return null;
  return <StyleField el={el} prop={k} label={label} type={def.type} enumValues={def.enum} />;
}

function cur(el: ElementNode, key: string, device: Device): string {
  for (const d of DEVICES.slice(0, DEVICES.indexOf(device) + 1).reverse()) {
    const v = el.style[d]?.[key];
    if (v) return v;
  }
  return '';
}

function LayoutTab({ el, controls }: { el: ElementNode; controls: Control[] }) {
  const device = useEditor((s) => s.device);
  const schema = widgetSchema(el.type);
  const display = cur(el, 'display', device) || (schema?.isContainer ? 'flex' : '');
  const position = cur(el, 'position', device);
  const parent = tree.findParent(store().get().doc.elements, el.id);
  const parentDisplay = parent ? cur(parent, 'display', device) || 'flex' : '';
  return (
    <>
      {schema?.isContainer && (
        <Section title={__('Container')}>
          {controls.map((c) => (c.css ? <WidgetStyleControl key={c.key} el={el} c={c} /> : <ContentControl key={c.key} c={c} el={el} props={el.props} onChange={(k, v) => store().setProp(el.id, k, v)} />))}
          <WS el={el} k="display" label={__('Display')} />
          {display.includes('flex') && (
            <>
              <WS el={el} k="flexDirection" label={__('Direction')} />
              <WS el={el} k="justifyContent" label={__('Justify content')} />
              <WS el={el} k="alignItems" label={__('Align items')} />
              <WS el={el} k="flexWrap" label={__('Wrap')} />
              {cur(el, 'flexWrap', device) === 'wrap' && <WS el={el} k="alignContent" label={__('Align content')} />}
            </>
          )}
          {display.includes('grid') && (
            <>
              <WS el={el} k="gridTemplateColumns" label={__('Grid columns')} />
              <GridPresets el={el} />
              <WS el={el} k="gridTemplateRows" label={__('Grid rows')} />
              <WS el={el} k="gridAutoFlow" label={__('Auto flow')} />
              <WS el={el} k="justifyContent" label={__('Justify content')} />
              <WS el={el} k="alignItems" label={__('Align items')} />
            </>
          )}
          {(display.includes('flex') || display.includes('grid')) && (
            <>
              <WS el={el} k="gap" label={__('Gap')} />
            </>
          )}
        </Section>
      )}
      {!schema?.isContainer && controls.length > 0 && (
        <Section title={__('Widget layout')}>
          {controls.map((c) => (c.css ? <WidgetStyleControl key={c.key} el={el} c={c} /> : <ContentControl key={c.key} c={c} el={el} props={el.props} onChange={(k, v) => store().setProp(el.id, k, v)} />))}
        </Section>
      )}
      <Section title={__('Size')}>
        <WS el={el} k="width" label={__('Width')} />
        <WS el={el} k="maxWidth" label={__('Max width')} />
        <WS el={el} k="minHeight" label={__('Min height')} />
        <WS el={el} k="height" label={__('Height')} />
        <WS el={el} k="aspectRatio" label={__('Aspect ratio')} />
        <WS el={el} k="overflow" label={__('Overflow')} />
      </Section>
      <Section title={__('Spacing')}>
        <WS el={el} k="margin" label={__('Margin')} />
        <WS el={el} k="padding" label={__('Padding')} />
      </Section>
      {parent && (
        <Section title={parentDisplay.includes('grid') ? __('Grid item') : __('Flex item')} defaultOpen={false}>
          <WS el={el} k="alignSelf" label={__('Align self')} />
          <WS el={el} k="order" label={__('Order')} />
          {parentDisplay.includes('grid') ? (
            <>
              <WS el={el} k="gridColumn" label={__('Grid column')} />
              <WS el={el} k="gridRow" label={__('Grid row')} />
              <WS el={el} k="justifySelf" label={__('Justify self')} />
            </>
          ) : (
            <>
              <WS el={el} k="flexGrow" label={__('Grow')} />
              <WS el={el} k="flexShrink" label={__('Shrink')} />
              <WS el={el} k="flexBasis" label={__('Basis')} />
            </>
          )}
        </Section>
      )}
      <Section title={__('Position')} defaultOpen={false}>
        <WS el={el} k="position" label={__('Position')} />
        {position && position !== 'static' && (
          <>
            <WS el={el} k="top" label={__('Top')} />
            <WS el={el} k="right" label={__('Right')} />
            <WS el={el} k="bottom" label={__('Bottom')} />
            <WS el={el} k="left" label={__('Left')} />
          </>
        )}
        <WS el={el} k="zIndex" label={__('Z-index')} />
      </Section>
    </>
  );
}

function GridPresets({ el }: { el: ElementNode }) {
  const presets = ['1fr', 'repeat(2, minmax(0, 1fr))', 'repeat(3, minmax(0, 1fr))', 'repeat(4, minmax(0, 1fr))', '1fr 2fr', '2fr 1fr'];
  return (
    <div className="avb-grid-presets" role="group" aria-label={__('Column presets')}>
      {presets.map((p, i) => (
        <button key={p} type="button" onClick={() => store().setStyle(el.id, 'gridTemplateColumns', p)} title={p}>
          {['1', '2', '3', '4', '1:2', '2:1'][i]}
        </button>
      ))}
    </div>
  );
}

function StyleTab({ el, controls }: { el: ElementNode; controls: Control[] }) {
  const state = useEditor((s) => s.styleState);
  const groups = groupBySection(controls);
  const bg = cur(el, 'backgroundImage', 'desktop');
  return (
    <>
      <div className="avb-state-switch">
        <Segmented
          label={__('Style state')}
          value={state}
          onChange={(v) => store().set({ styleState: v })}
          options={[
            { value: 'normal', label: __('Normal') },
            { value: 'hover', label: __('Hover') },
          ]}
        />
      </div>
      {groups.map(([section, list]) => (
        <Section key={section} title={SECTION_LABELS[section] ?? section}>
          {list.map((c) => (c.css ? <WidgetStyleControl key={c.key} el={el} c={c} /> : <ContentControl key={c.key} c={c} el={el} props={el.props} onChange={(k, v) => store().setProp(el.id, k, v)} />))}
        </Section>
      ))}
      <Section title={__('Typography')} defaultOpen={groups.length === 0}>
        <FontPresetPicker el={el} />
        <WS el={el} k="fontFamily" label={__('Font family')} />
        <WS el={el} k="fontSize" label={__('Font size')} />
        <WS el={el} k="fontWeight" label={__('Weight')} />
        <WS el={el} k="lineHeight" label={__('Line height')} />
        <WS el={el} k="letterSpacing" label={__('Letter spacing')} />
        <WS el={el} k="textAlign" label={__('Alignment')} />
        <WS el={el} k="textTransform" label={__('Transform')} />
        <WS el={el} k="fontStyle" label={__('Style')} />
        <WS el={el} k="textDecoration" label={__('Decoration')} />
        <WS el={el} k="color" label={__('Text colour')} />
      </Section>
      <Section title={__('Background')} defaultOpen={false}>
        <WS el={el} k="backgroundColor" label={__('Background colour')} />
        <WS el={el} k="backgroundImage" label={__('Image or gradient')} />
        {bg && (
          <>
            <WS el={el} k="backgroundSize" label={__('Size')} />
            <WS el={el} k="backgroundPosition" label={__('Position')} />
            <WS el={el} k="backgroundRepeat" label={__('Repeat')} />
            <WS el={el} k="backgroundAttachment" label={__('Attachment')} />
          </>
        )}
      </Section>
      <Section title={__('Border')} defaultOpen={false}>
        <WS el={el} k="borderStyle" label={__('Border style')} />
        <WS el={el} k="borderWidth" label={__('Border width')} />
        <WS el={el} k="borderColor" label={__('Border colour')} />
        <WS el={el} k="borderRadius" label={__('Radius')} />
        <WS el={el} k="boxShadow" label={__('Box shadow')} />
      </Section>
      <Section title={__('Effects')} defaultOpen={false}>
        <WS el={el} k="opacity" label={__('Opacity')} />
        <WS el={el} k="transform" label={__('Transform')} />
        <WS el={el} k="transition" label={__('Transition')} />
        <WS el={el} k="filter" label={__('Filter')} />
        <WS el={el} k="backdropFilter" label={__('Backdrop filter')} />
        <WS el={el} k="mixBlendMode" label={__('Blend mode')} />
        <WS el={el} k="cursor" label={__('Cursor')} />
      </Section>
    </>
  );
}

/** Apply a global font preset (sets font variables on the element). */
function FontPresetPicker({ el }: { el: ElementNode }) {
  const fonts = useEditor((s) => s.settings.fonts);
  if (!fonts.length) return null;
  return (
    <Field label={__('Global typography')}>
      {(id) => (
        <select
          id={id}
          className="avb-input"
          value=""
          onChange={(e) => {
            const slug = e.target.value;
            if (!slug) return;
            const s = store();
            for (const [k, part] of [
              ['fontFamily', 'family'],
              ['fontSize', 'size'],
              ['lineHeight', 'line-height'],
            ] as const) {
              s.setStyle(el.id, k, `var(--avb-font-${slug}-${part})`);
            }
            s.history.seal();
          }}
        >
          <option value="">{__('Apply preset…')}</option>
          {fonts.map((f) => (
            <option key={f.slug} value={f.slug}>
              {f.name}
            </option>
          ))}
        </select>
      )}
    </Field>
  );
}

function AdvancedTab({ el, controls }: { el: ElementNode; controls: Control[] }) {
  const adv = el.advanced ?? {};
  const set = (patch: Partial<Advanced>, label = __('Advanced settings')) => {
    const next: Advanced = { ...adv, ...patch };
    for (const k of Object.keys(next) as (keyof Advanced)[]) if (next[k] === undefined || next[k] === '') delete next[k];
    store().patchElement(el.id, { advanced: Object.keys(next).length ? next : undefined }, label, `adv:${el.id}`);
  };
  const s = store();
  return (
    <>
      <Section title={__('Identity')}>
        <Field label={__('Navigator name')}>{(id) => <input id={id} className="avb-input" defaultValue={el.name ?? ''} key={`n${el.id}`} onBlur={(e) => s.patchElement(el.id, { name: e.target.value.slice(0, 80) || undefined }, __('Rename'))} />}</Field>
        <Field label={__('CSS ID')} help={__('Letters, numbers, hyphens and underscores. Used for anchor links (#id).')}>
          {(id) => <input id={id} className="avb-input" defaultValue={adv.cssId ?? ''} key={`i${el.id}`} pattern="[A-Za-z][A-Za-z0-9_-]*" onBlur={(e) => set({ cssId: e.target.value.trim().replace(/[^A-Za-z0-9_-]/g, '') || undefined })} />}
        </Field>
        <Field label={__('CSS classes')}>{(id) => <input id={id} className="avb-input" defaultValue={adv.cssClasses ?? ''} key={`c${el.id}`} onBlur={(e) => set({ cssClasses: e.target.value.replace(/[^A-Za-z0-9_\s-]/g, '').trim() || undefined })} />}</Field>
        <Field label={__('Accessible label (aria-label)')}>{(id) => <input id={id} className="avb-input" defaultValue={adv.ariaLabel ?? ''} key={`a${el.id}`} onBlur={(e) => set({ ariaLabel: e.target.value || undefined })} />}</Field>
        {controls.map((c) => (
          <ContentControl key={c.key} c={c} el={el} props={el.props} onChange={(k, v) => s.setProp(el.id, k, v)} />
        ))}
      </Section>
      <Section title={__('Responsive')}>
        <fieldset className="avb-fieldset">
          <legend>{__('Hide on')}</legend>
          {DEVICES.map((d) => (
            <label key={d} className="avb-check">
              <input
                type="checkbox"
                checked={adv.hideOn?.includes(d) ?? false}
                onChange={(e) => {
                  const list = new Set(adv.hideOn ?? []);
                  if (e.target.checked) list.add(d);
                  else list.delete(d);
                  set({ hideOn: list.size ? DEVICES.filter((x) => list.has(x)) : undefined }, __('Responsive visibility'));
                }}
              />{' '}
              {d}
            </label>
          ))}
        </fieldset>
        <p className="avb-help">{__('Breakpoints are configured in Global styles. Switch device in the toolbar to edit per-device values (fields show a device badge).')}</p>
      </Section>
      <Section title={__('Interactions')}>
        <Field label={__('Entrance animation')}>
          {(id) => (
            <select id={id} className="avb-input" value={adv.animation?.type ?? 'none'} onChange={(e) => set({ animation: e.target.value === 'none' ? undefined : { type: e.target.value, duration: adv.animation?.duration ?? 600, delay: adv.animation?.delay ?? 0 } }, __('Animation'))}>
              {['none', 'fade-in', 'fade-up', 'fade-down', 'fade-left', 'fade-right', 'zoom-in', 'zoom-out'].map((a) => (
                <option key={a} value={a}>
                  {a}
                </option>
              ))}
            </select>
          )}
        </Field>
        {adv.animation && (
          <div className="avb-row">
            <Field label={__('Duration (ms)')}>{(id) => <input id={id} className="avb-input" type="number" min={100} max={5000} step={50} value={adv.animation!.duration} onChange={(e) => set({ animation: { ...adv.animation!, duration: Number(e.target.value) } }, __('Animation'))} />}</Field>
            <Field label={__('Delay (ms)')}>{(id) => <input id={id} className="avb-input" type="number" min={0} max={5000} step={50} value={adv.animation!.delay} onChange={(e) => set({ animation: { ...adv.animation!, delay: Number(e.target.value) } }, __('Animation'))} />}</Field>
          </div>
        )}
        <p className="avb-help">{__('Animations are skipped for visitors who prefer reduced motion.')}</p>
        <Field label={__('Hover effect')}>
          {(id) => (
            <select id={id} className="avb-input" value={adv.hoverEffect ?? 'none'} onChange={(e) => set({ hoverEffect: e.target.value === 'none' ? undefined : e.target.value })}>
              {['none', 'grow', 'shrink', 'float', 'shadow'].map((a) => (
                <option key={a} value={a}>
                  {a}
                </option>
              ))}
            </select>
          )}
        </Field>
        <Field label={__('On click')}>
          {(id) => (
            <select id={id} className="avb-input" value={adv.click?.action ?? ''} onChange={(e) => set({ click: e.target.value ? { action: e.target.value as 'popup', target: adv.click?.target ?? '' } : undefined }, __('Click action'))}>
              <option value="">{__('Nothing')}</option>
              <option value="popup">{__('Open popup')}</option>
              <option value="scroll">{__('Scroll to element')}</option>
              <option value="toggle">{__('Toggle element visibility')}</option>
            </select>
          )}
        </Field>
        {adv.click && (
          <Field label={adv.click.action === 'popup' ? __('Popup template ID') : __('Target CSS ID')}>
            {(id) => <input id={id} className="avb-input" defaultValue={adv.click!.target} key={`t${el.id}${adv.click!.action}`} onBlur={(e) => set({ click: { ...adv.click!, target: e.target.value.replace(/[^A-Za-z0-9_-]/g, '') } }, __('Click action'))} />}
          </Field>
        )}
      </Section>
      <Section title={__('Display conditions')} defaultOpen={false}>
        <Field label={__('Visitors')}>
          {(id) => (
            <select id={id} className="avb-input" value={adv.conditions?.login ?? ''} onChange={(e) => set({ conditions: { ...adv.conditions, login: (e.target.value || undefined) as 'in' } }, __('Conditions'))}>
              <option value="">{__('Everyone')}</option>
              <option value="in">{__('Logged-in users')}</option>
              <option value="out">{__('Logged-out visitors')}</option>
            </select>
          )}
        </Field>
        {adv.conditions?.login === 'in' && <Field label={__('Only these roles')}>{(id) => <MultiLookup id={id} kind="role" value={adv.conditions?.roles ?? []} onChange={(roles) => set({ conditions: { ...adv.conditions, roles: roles.map(String) } }, __('Conditions'))} />}</Field>}
        <div className="avb-row">
          <Field label={__('Show from')}>{(id) => <input id={id} className="avb-input" type="datetime-local" value={adv.conditions?.from ?? ''} onChange={(e) => set({ conditions: { ...adv.conditions, from: e.target.value || undefined } }, __('Conditions'))} />}</Field>
          <Field label={__('Show until')}>{(id) => <input id={id} className="avb-input" type="datetime-local" value={adv.conditions?.to ?? ''} onChange={(e) => set({ conditions: { ...adv.conditions, to: e.target.value || undefined } }, __('Conditions'))} />}</Field>
        </div>
        <p className="avb-help">{__('Conditions apply on the live site; the editor always shows the element.')}</p>
      </Section>
      <Section title={__('Editing')} defaultOpen={false}>
        <label className="avb-check">
          <input type="checkbox" checked={!!el.locked} onChange={(e) => s.patchElement(el.id, { locked: e.target.checked || undefined }, e.target.checked ? __('Lock') : __('Unlock'))} /> {__('Lock (prevent moving and deleting)')}
        </label>
        <label className="avb-check">
          <input type="checkbox" checked={!!el.hidden} onChange={(e) => s.patchElement(el.id, { hidden: e.target.checked || undefined }, __('Visibility'))} /> {__('Hide everywhere (draft element)')}
        </label>
      </Section>
    </>
  );
}

export function Inspector() {
  const selection = useEditor((s) => s.selection);
  const doc = useEditor((s) => s.doc);
  const tab = useEditor((s) => s.rightTab);
  const id = selection[selection.length - 1];
  const el = id ? tree.findElement(doc.elements, id) : null;
  const schema = el ? widgetSchema(el.type) : undefined;
  const byTab = useMemo(() => {
    const out: Record<RightTab, Control[]> = { content: [], layout: [], style: [], advanced: [] };
    for (const c of schema?.controls ?? []) out[tabOf(c)].push(c);
    return out;
  }, [schema]);

  if (!el) {
    return (
      <aside className="avb-inspector" aria-label={__('Settings')}>
        <PageSettings />
      </aside>
    );
  }

  const tabs: { id: RightTab; label: string }[] = [
    { id: 'content', label: __('Content') },
    { id: 'layout', label: __('Layout') },
    { id: 'style', label: __('Style') },
    { id: 'advanced', label: __('Advanced') },
  ];
  let body: ReactNode;
  if (tab === 'content') {
    body = byTab.content.length ? (
      groupBySection(byTab.content).map(([section, list]) => (
        <Section key={section} title={SECTION_LABELS[section] ?? section}>
          {list.map((c) => (
            <ContentControl key={c.key} c={c} el={el} props={el.props} onChange={(k, v) => store().setProp(el.id, k, v)} />
          ))}
        </Section>
      ))
    ) : (
      <p className="avb-empty-note">{__('This element has no content settings. Use the Layout and Style tabs.')}</p>
    );
  } else if (tab === 'layout') body = <LayoutTab el={el} controls={byTab.layout} />;
  else if (tab === 'style') body = <StyleTab el={el} controls={byTab.style} />;
  else body = <AdvancedTab el={el} controls={byTab.advanced} />;

  return (
    <aside className="avb-inspector" aria-label={__('Element settings')}>
      <header className="avb-inspector-head">
        <div className="avb-inspector-title">
          <strong>{el.name || schema?.title || el.type}</strong>
          {selection.length > 1 && <span className="avb-badge">{sprintf(__('%d selected'), selection.length)}</span>}
          {el.locked && <Icon name="lock" size={12} />}
        </div>
        <div className="avb-ui-tabs" role="tablist" aria-label={__('Settings tabs')}>
          {tabs.map((t) => (
            <button key={t.id} type="button" role="tab" id={`avb-rtab-${t.id}`} aria-selected={tab === t.id} aria-controls="avb-rpanel" className={tab === t.id ? 'is-active' : ''} onClick={() => store().set({ rightTab: t.id })}>
              {t.label}
            </button>
          ))}
        </div>
      </header>
      <div className="avb-inspector-body" role="tabpanel" id="avb-rpanel" aria-labelledby={`avb-rtab-${tab}`} key={`${el.id}-${tab}`}>
        {body}
      </div>
    </aside>
  );
}
