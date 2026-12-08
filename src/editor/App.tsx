/** Editor shell layout. */
import { useEffect } from 'react';
import { __ } from '../shared/i18n';
import { useEditor } from './store';
import { Toolbar } from './components/Toolbar';
import { LeftPanel } from './components/LeftPanel';
import { Canvas } from './components/Canvas';
import { Inspector } from './components/Inspector';
import { ContextMenu, Modals, Toasts } from './components/Overlays';
import { installShortcuts } from './shortcuts';

export function App() {
  const preview = useEditor((s) => s.preview);
  const dragging = useEditor((s) => !!s.drag);
  useEffect(() => installShortcuts(), []);
  return (
    <div className={`avb-editor${preview ? ' is-preview' : ''}${dragging ? ' is-dragging' : ''}`}>
      <a className="avb-skip screen-reader-text" href="#avb-canvas-main">
        {__('Skip to canvas')}
      </a>
      <Toolbar />
      <div className="avb-workspace">
        {!preview && <LeftPanel />}
        <main className="avb-main" id="avb-canvas-main" aria-label={__('Canvas')} tabIndex={-1}>
          <Canvas />
        </main>
        {!preview && <Inspector />}
      </div>
      <ContextMenu />
      <Modals />
      <Toasts />
    </div>
  );
}
