/** Top toolbar: back, title, devices, zoom, undo/redo, preview, save/publish. */
import { useState } from 'react';
import type { Device } from '../../shared/types';
import { config } from '../../shared/config';
import { __, sprintf } from '../../shared/i18n';
import { store, useEditor } from '../store';
import { persistence } from '../runtime';
import { Icon, IconButton } from './ui';

const DEVICE_LABELS: Record<Device, string> = { desktop: __('Desktop'), laptop: __('Laptop'), tablet: __('Tablet'), mobile: __('Mobile') };

function SaveIndicator() {
  const status = useEditor((s) => s.saveStatus);
  const savedAt = useEditor((s) => s.savedAt);
  const text: Record<string, string> = {
    saved: savedAt ? sprintf(__('Saved %s'), new Date(savedAt).toLocaleTimeString()) : __('All changes saved'),
    dirty: __('Unsaved changes'),
    saving: __('Saving…'),
    offline: __('Offline — kept on this device'),
    error: __('Save failed'),
    conflict: __('Conflict — newer version on server'),
  };
  return (
    <span className={`avb-save-status is-${status}`} role="status" aria-live="polite">
      <span className="avb-dot" aria-hidden="true" />
      {text[status]}
    </span>
  );
}

export function Toolbar() {
  const device = useEditor((s) => s.device);
  const zoom = useEditor((s) => s.zoom);
  const fit = useEditor((s) => s.fit);
  const canUndo = useEditor((s) => s.canUndo);
  const canRedo = useEditor((s) => s.canRedo);
  const post = useEditor((s) => s.post);
  const status = useEditor((s) => s.saveStatus);
  const preview = useEditor((s) => s.preview);
  const bps = useEditor((s) => s.settings.breakpoints);
  const [menu, setMenu] = useState(false);
  const s = store();
  const cfg = config();
  const isTemplate = post.type === 'avb_template';
  const published = post.status === 'publish' || post.status === 'private';
  const save = (st?: string) => void persistence().save(st);
  const deviceTitle = (d: Device) => (d === 'desktop' ? `${DEVICE_LABELS[d]} (> ${bps.laptop}px)` : `${DEVICE_LABELS[d]} (≤ ${bps[d]}px)`);

  return (
    <header className="avb-toolbar" role="banner">
      <div className="avb-toolbar-start">
        <a className="avb-icon-btn avb-back" href={cfg.backUrl} aria-label={__('Exit editor')} title={__('Exit editor')}>
          <Icon name="back" />
        </a>
        <span className="avb-brand" aria-hidden="true">
          A
        </span>
        <div className="avb-doc-title">
          <strong title={post.title}>{post.title || __('(no title)')}</strong>
          <span className="avb-muted">{isTemplate ? cfg.templateTypes[post.docType] ?? post.docType : post.status}</span>
        </div>
      </div>
      <div className="avb-toolbar-center">
        <div className="avb-segmented" role="radiogroup" aria-label={__('Preview device')}>
          {(['desktop', 'laptop', 'tablet', 'mobile'] as Device[]).map((d) => (
            <button key={d} type="button" role="radio" aria-checked={device === d} className={device === d ? 'is-active' : ''} onClick={() => s.set({ device: d })} title={deviceTitle(d)}>
              <Icon name={d} />
              <span className="screen-reader-text">{DEVICE_LABELS[d]}</span>
            </button>
          ))}
        </div>
        <div className="avb-zoom" role="group" aria-label={__('Zoom')}>
          <IconButton icon="minus" label={__('Zoom out')} onClick={() => s.set({ zoom: Math.max(0.25, Math.round((zoom - 0.1) * 10) / 10) })} disabled={zoom <= 0.25} />
          <button type="button" className="avb-zoom-value" onClick={() => s.set({ zoom: 1 })} title={fit < 1 ? __('Scaled to fit the window. Click to reset zoom.') : __('Reset zoom')}>
            {Math.round(zoom * fit * 100)}%
          </button>
          <IconButton icon="plus" label={__('Zoom in')} onClick={() => s.set({ zoom: Math.min(2, Math.round((zoom + 0.1) * 10) / 10) })} disabled={zoom >= 2} />
        </div>
      </div>
      <div className="avb-toolbar-end">
        <IconButton icon="undo" label={__('Undo')} shortcut="Ctrl+Z" onClick={() => s.undo()} disabled={!canUndo} />
        <IconButton icon="redo" label={__('Redo')} shortcut="Ctrl+Shift+Z" onClick={() => s.redo()} disabled={!canRedo} />
        <IconButton icon="navigator" label={__('Navigator')} onClick={() => s.set({ leftTab: 'navigator', leftOpen: true })} />
        <IconButton icon="keyboard" label={__('Keyboard shortcuts')} shortcut="?" onClick={() => s.set({ modal: { kind: 'shortcuts' } })} />
        <IconButton icon="eye" label={preview ? __('Exit preview mode') : __('Preview mode (hide editor chrome)')} active={preview} onClick={() => s.set({ preview: !preview, selection: [], inlineEditing: null })} />
        {post.previewUrl && (
          <button
            type="button"
            className="avb-btn"
            onClick={async () => {
              // Autosave first so the preview shows the latest changes.
              await persistence().autosave();
              window.open(post.previewUrl, `avb-preview-${post.id}`);
            }}
          >
            <Icon name="external" /> {__('Preview')}
          </button>
        )}
        <SaveIndicator />
        <div className="avb-save-group">
          {published || !post.canPublish ? (
            <button type="button" className="avb-btn avb-btn--primary" onClick={() => save(published ? undefined : 'pending')} disabled={status === 'saving'}>
              {published ? __('Update') : post.canPublish ? __('Publish') : __('Submit for review')}
            </button>
          ) : (
            <>
              <button type="button" className="avb-btn" onClick={() => save('draft')} disabled={status === 'saving'}>
                {__('Save draft')}
              </button>
              <button type="button" className="avb-btn avb-btn--primary" onClick={() => save('publish')} disabled={status === 'saving'}>
                {__('Publish')}
              </button>
            </>
          )}
          <button type="button" className="avb-btn avb-btn--primary avb-btn--icon" aria-label={__('More save options')} aria-expanded={menu} aria-haspopup="menu" onClick={() => setMenu(!menu)}>
            <Icon name="chevron-down" />
          </button>
          {menu && (
            <div className="avb-ui-menu" role="menu" onMouseLeave={() => setMenu(false)}>
              {published && (
                <button type="button" role="menuitem" onClick={() => (setMenu(false), save('draft'))}>
                  {__('Switch to draft')}
                </button>
              )}
              <button type="button" role="menuitem" onClick={() => (setMenu(false), s.set({ modal: { kind: 'save-template' } }))}>
                {__('Save as template')}
              </button>
              {post.link && (
                <a role="menuitem" href={post.link} target="_blank" rel="noreferrer">
                  {__('View live page')}
                </a>
              )}
              <a role="menuitem" href={cfg.wpEditUrl}>
                {__('Open in WordPress editor')}
              </a>
            </div>
          )}
        </div>
      </div>
    </header>
  );
}
