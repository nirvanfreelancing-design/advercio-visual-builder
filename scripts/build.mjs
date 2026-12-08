/**
 * Builds editor, admin and frontend bundles with esbuild.
 * React is NOT bundled: WordPress core provides the `react` and `react-dom`
 * script handles (window.React / window.ReactDOM).
 */
import * as esbuild from 'esbuild';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import { appendFileSync, readFileSync, writeFileSync } from 'node:fs';
import { canvasResponsiveCss, splitResponsive } from './canvas-css.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const dev = process.argv.includes('--dev');
const watch = process.argv.includes('--watch');

const globals = {
  react: 'module.exports = window.React;',
  'react-dom': 'module.exports = window.ReactDOM;',
  'react-dom/client': 'module.exports = window.ReactDOM;',
  'react/jsx-runtime':
    'var R = window.React; function j(t, p, k) { return R.createElement(t, k === undefined ? p : Object.assign({}, p, { key: k })); } module.exports = { jsx: j, jsxs: j, Fragment: R.Fragment };',
};

const wpGlobals = {
  name: 'wp-globals',
  setup(build) {
    build.onResolve({ filter: /^(react|react-dom|react-dom\/client|react\/jsx-runtime)$/ }, (args) => ({ path: args.path, namespace: 'wp-global' }));
    build.onLoad({ filter: /.*/, namespace: 'wp-global' }, (args) => ({ contents: globals[args.path], loader: 'js' }));
  },
};

const common = {
  bundle: true,
  minify: !dev,
  sourcemap: dev ? 'inline' : false,
  target: ['es2020', 'chrome100', 'firefox100', 'safari15'],
  logLevel: 'info',
  legalComments: 'none',
  define: { 'process.env.NODE_ENV': JSON.stringify(dev ? 'development' : 'production') },
};

const configs = [
  { ...common, entryPoints: { editor: path.join(root, 'src/editor/index.tsx') }, outdir: path.join(root, 'assets'), format: 'iife', plugins: [wpGlobals], jsx: 'automatic' },
  { ...common, entryPoints: { admin: path.join(root, 'src/admin/index.tsx') }, outdir: path.join(root, 'assets'), format: 'iife', plugins: [wpGlobals], jsx: 'automatic' },
  { ...common, entryPoints: { frontend: path.join(root, 'src/frontend/index.ts') }, outdir: path.join(root, 'assets'), format: 'iife' },
  {
    ...common,
    entryPoints: {
      frontend: path.join(root, 'src/css/frontend.css'),
      editor: path.join(root, 'src/css/editor.css'),
      admin: path.join(root, 'src/css/admin.css'),
    },
    outdir: path.join(root, 'assets'),
  },
];

if (watch) {
  for (const c of configs) {
    const ctx = await esbuild.context(c);
    await ctx.watch();
  }
} else {
  await Promise.all(configs.map((c) => esbuild.build(c)));
  // Editor canvas: device-scoped copies of frontend.css's responsive rules (see canvas-css.mjs).
  // Not regenerated in --watch mode; run a full build after changing frontend.css media queries.
  appendFileSync(path.join(root, 'assets/editor.css'), '\n/* canvas device rules (generated) */\n' + canvasResponsiveCss(readFileSync(path.join(root, 'src/css/frontend.css'), 'utf8')));
  // Widget breakpoint rules move to frontend-responsive.css; PHP rewrites them to the
  // configured breakpoints on the frontend and omits them in the editor (see splitResponsive).
  const frontendCss = path.join(root, 'assets/frontend.css');
  const { base, responsive } = splitResponsive(readFileSync(frontendCss, 'utf8'));
  writeFileSync(frontendCss, base);
  writeFileSync(path.join(root, 'assets/frontend-responsive.css'), responsive);
}
