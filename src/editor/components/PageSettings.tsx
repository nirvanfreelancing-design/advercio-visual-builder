/** Document-level settings shown when nothing is selected. */
import type { DocumentSettings } from '../../shared/types';
import { config } from '../../shared/config';
import { __ } from '../../shared/i18n';
import { store, useEditor } from '../store';
import { Field, Section } from './ui';
import { StyleValueInput } from './controls';

export function PageSettings() {
  const settings = useEditor((s) => s.doc.settings);
  const docType = useEditor((s) => s.doc.type);
  const post = useEditor((s) => s.post);
  const device = useEditor((s) => s.device);
  const set = (patch: Partial<DocumentSettings>, label = __('Page settings')) =>
    store().commit(label, (doc) => ({ ...doc, settings: { ...doc.settings, ...patch } }), 'page-settings');
  const setPageStyle = (key: string, value: string) => {
    const ps = { ...(settings.pageStyle ?? {}) };
    const cur = { ...(ps[device] ?? {}) };
    if (value) cur[key] = value;
    else delete cur[key];
    if (Object.keys(cur).length) ps[device] = cur;
    else delete ps[device];
    set({ pageStyle: Object.keys(ps).length ? ps : undefined }, __('Page style'));
  };
  const isTemplate = post.type === 'avb_template';
  const popup = settings.popup ?? { trigger: 'delay', delay: 3, scroll: 50, frequency: 'session', days: 7, position: 'center', width: '600px', overlay: true, closeOnOverlay: true, showClose: true, label: '' };
  const setPopup = (patch: Partial<typeof popup>) => set({ popup: { ...popup, ...patch } }, __('Popup settings'));
  const sp = config().styleProps;

  return (
    <div className="avb-page-settings">
      <header className="avb-inspector-head">
        <div className="avb-inspector-title">
          <strong>{isTemplate ? __('Template settings') : __('Page settings')}</strong>
        </div>
      </header>
      <div className="avb-inspector-body">
        <Section title={__('General')}>
          <Field label={__('Title')}>
            {(id) => <input id={id} className="avb-input" defaultValue={post.title} key={post.id} onBlur={(e) => e.target.value !== post.title && store().set({ post: { ...post, title: e.target.value }, saveStatus: 'dirty' })} />}
          </Field>
          {!isTemplate && (
            <>
              <Field label={__('Page layout')} help={__('Canvas removes the theme header and footer; full width keeps them but removes the content container.')}>
                {(id) => (
                  <select id={id} className="avb-input" value={settings.layout ?? 'default'} onChange={(e) => set({ layout: e.target.value as DocumentSettings['layout'] })}>
                    <option value="default">{__('Theme default')}</option>
                    <option value="full-width">{__('Full width (with header and footer)')}</option>
                    <option value="canvas">{__('Canvas (blank)')}</option>
                  </select>
                )}
              </Field>
              <label className="avb-check">
                <input type="checkbox" checked={!!settings.hideTitle} onChange={(e) => set({ hideTitle: e.target.checked || undefined })} /> {__('Hide page title')}
              </label>
            </>
          )}
          <Field label={__('Body CSS classes')}>{(id) => <input id={id} className="avb-input" defaultValue={settings.bodyClass ?? ''} onBlur={(e) => set({ bodyClass: e.target.value.replace(/[^A-Za-z0-9_\s-]/g, '') || undefined })} />}</Field>
          {isTemplate && (
            <Field label={__('Preview with post ID')} help={__('Dynamic content in the editor is resolved against this post.')}>
              {(id) => <input id={id} className="avb-input" type="number" min={0} defaultValue={settings.previewPostId ?? ''} onBlur={(e) => set({ previewPostId: Number(e.target.value) || undefined })} />}
            </Field>
          )}
        </Section>
        {(docType === 'header' || docType === 'announcement') && (
          <Section title={__('Behaviour')}>
            {docType === 'header' && (
              <label className="avb-check">
                <input type="checkbox" checked={!!settings.sticky} onChange={(e) => set({ sticky: e.target.checked || undefined })} /> {__('Sticky header')}
              </label>
            )}
            {docType === 'announcement' && (
              <label className="avb-check">
                <input type="checkbox" checked={!!settings.dismissible} onChange={(e) => set({ dismissible: e.target.checked || undefined })} /> {__('Visitors can dismiss')}
              </label>
            )}
          </Section>
        )}
        {docType === 'popup' && (
          <Section title={__('Popup')}>
            <Field label={__('Accessible name')} help={__('Announced by screen readers when the popup opens.')}>{(id) => <input id={id} className="avb-input" defaultValue={popup.label} onBlur={(e) => setPopup({ label: e.target.value })} />}</Field>
            <Field label={__('Trigger')}>
              {(id) => (
                <select id={id} className="avb-input" value={popup.trigger} onChange={(e) => setPopup({ trigger: e.target.value })}>
                  <option value="load">{__('On page load')}</option>
                  <option value="delay">{__('After a delay')}</option>
                  <option value="scroll">{__('After scrolling')}</option>
                  <option value="exit">{__('Exit intent')}</option>
                  <option value="click">{__('Only on click (element interaction)')}</option>
                </select>
              )}
            </Field>
            {popup.trigger === 'delay' && <Field label={__('Delay (seconds)')}>{(id) => <input id={id} className="avb-input" type="number" min={0} max={600} value={popup.delay} onChange={(e) => setPopup({ delay: Number(e.target.value) })} />}</Field>}
            {popup.trigger === 'scroll' && <Field label={__('Scroll depth (%)')}>{(id) => <input id={id} className="avb-input" type="number" min={0} max={100} value={popup.scroll} onChange={(e) => setPopup({ scroll: Number(e.target.value) })} />}</Field>}
            <Field label={__('Frequency')}>
              {(id) => (
                <select id={id} className="avb-input" value={popup.frequency} onChange={(e) => setPopup({ frequency: e.target.value })}>
                  <option value="always">{__('Every page view')}</option>
                  <option value="session">{__('Once per session')}</option>
                  <option value="once">{__('Only once')}</option>
                  <option value="days">{__('Once every N days')}</option>
                </select>
              )}
            </Field>
            {popup.frequency === 'days' && <Field label={__('Days')}>{(id) => <input id={id} className="avb-input" type="number" min={1} max={365} value={popup.days} onChange={(e) => setPopup({ days: Number(e.target.value) })} />}</Field>}
            <Field label={__('Position')}>
              {(id) => (
                <select id={id} className="avb-input" value={popup.position} onChange={(e) => setPopup({ position: e.target.value })}>
                  {['center', 'top', 'bottom', 'left', 'right'].map((p) => (
                    <option key={p} value={p}>
                      {p}
                    </option>
                  ))}
                </select>
              )}
            </Field>
            <Field label={__('Width')}>{(id) => <StyleValueInput id={id} type="length" value={popup.width} onChange={(v) => setPopup({ width: v || '600px' })} />}</Field>
            <label className="avb-check">
              <input type="checkbox" checked={popup.overlay} onChange={(e) => setPopup({ overlay: e.target.checked })} /> {__('Dim the page behind')}
            </label>
            <label className="avb-check">
              <input type="checkbox" checked={popup.closeOnOverlay} onChange={(e) => setPopup({ closeOnOverlay: e.target.checked })} /> {__('Close when clicking outside')}
            </label>
            <label className="avb-check">
              <input type="checkbox" checked={popup.showClose} onChange={(e) => setPopup({ showClose: e.target.checked })} /> {__('Show close button')}
            </label>
          </Section>
        )}
        <Section title={__('Page style')} defaultOpen={false}>
          <p className="avb-help">{__('Applies to the whole document wrapper for the current device.')}</p>
          {(
            [
              ['backgroundColor', __('Background colour')],
              ['backgroundImage', __('Background image or gradient')],
              ['padding', __('Padding')],
              ['color', __('Text colour')],
              ['fontFamily', __('Font family')],
            ] as const
          ).map(([k, label]) => (
            <Field key={k} label={label}>
              {(id) => <StyleValueInput id={id} type={sp[k]?.type ?? 'length'} enumValues={sp[k]?.enum} value={settings.pageStyle?.[device]?.[k] ?? ''} onChange={(v) => setPageStyle(k, v)} />}
            </Field>
          ))}
        </Section>
      </div>
    </div>
  );
}
