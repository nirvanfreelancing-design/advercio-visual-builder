# Architecture

```
advercio-visual-builder.php        bootstrap: constants, PHP check, autoloader, Plugin::instance()
includes/
  Plugin.php                       wires services on plugins_loaded / init
  Autoloader.php                   PSR-4: Advercio\VisualBuilder\ → includes/
  Core/        PostTypes (avb_template, avb_submission), Settings (global tokens), Installer
  Document/    Document (encode/decode, IDs), Migrator, Sanitizer (validation), Repository (meta, versions, autosave, revisions)
  Style/       Properties (style props + value patterns), Breakpoints, StyleCompiler (JSON → CSS), WidgetCss (built-in widget rules at the configured breakpoints), Parity (test fixture)
  Widgets/     Widget (base), Registry, Controls (prop validation), Icons, Library (config-driven widgets), Basic/ Advanced/ News/ Theme/
  Render/      Renderer (document → HTML + CSS), RenderContext, Conditions (element visibility), Frontend (the_content, layouts, assets)
  ThemeBuilder/ Conditions (display rules + resolution), Integration (template_include, header/footer, popups)
  Dynamic/     DynamicContent (tags, safe meta)
  Forms/       FormHandler (REST submit, validation, anti-spam, storage, mail)
  Templates/   Library (create, list, duplicate, import/export)
  Rest/        RestApi (avb/v1 routes, permission callbacks)
  Admin/       Admin (menus, "Edit with Advercio", editor screen, config handed to JS)
  Updates/     Updater (Plugin Update Checker, optional)
src/
  shared/      types, config, api (REST client, nonce refresh), i18n (wp.i18n)
  engine/      tree (immutable ops), document (normalise, migrate), history (undo/redo), style-compiler (mirror of PHP)
  editor/      React app: store, persistence, clipboard, shortcuts, renderers, server-preview, components/
  admin/       Theme Builder admin app
  frontend/    progressive-enhancement runtime (no framework)
  css/         editor.css, admin.css, frontend.css
assets/        build output (esbuild); not committed
```

## Data flow

1. **Load.** `GET avb/v1/documents/{id}` returns the document, `version`, post info, any newer autosave and the post lock. The editor normalises the document (same rules as the PHP sanitiser). It then compares three copies — the saved one, the per-user server autosave and the localStorage mirror — and offers recovery only when a newer copy actually differs.
2. **Edit.** All changes go through the `Store` (`useSyncExternalStore`).
   - Each command produces a new immutable tree (structural sharing), and the previous one is pushed to `History`.
   - Rapid edits to the same field within 600 ms coalesce into one undo step; a selection change starts a new step.
3. **Persist.** `Persistence` handles saving in three ways:
   - It mirrors every change to localStorage, debounced (crash recovery).
   - It autosaves to `…/autosave` every 30 s while the document is dirty. That copy is per user and never touches the published document.
   - On save or publish it sends `baseVersion`; a stale version gets **409** and opens the conflict dialog. Offline and server errors retry with backoff, and the local copy is kept.
4. **Save.** `Sanitizer` validates the whole document. `Repository` stores it, increments `_avb_version`, writes the HTML fallback into `post_content` and creates a revision.
5. **Render.**
   - `Frontend` replaces `the_content` for enabled posts and applies the page layout.
   - `Renderer` walks the tree:
     - It checks visibility conditions (`Render/Conditions`).
     - It resolves dynamic tags.
     - It calls `Widget::render()`, then wraps the output in `div.avb-el.avb-el-{id}.avb-w-{type}`.
     - It records which frontend features are needed.
   - `StyleCompiler` produces one `<style>` per document.
   - `frontend.js` is enqueued only when an interactive feature is present.
6. **Theme Builder.** `Integration` builds a context (page type, IDs, terms, author) for each request. `Conditions::resolve()` picks one template per location, deterministically (see [TEMPLATE_FORMAT.md](TEMPLATE_FORMAT.md)). Headers and footers replace the theme's parts; block themes are handled through `template_include` and template parts. Popups and announcements are printed in the footer.

## Editor rendering

- **Client widgets** (heading, text, button, container, …) have React renderers in `src/editor/renderers.tsx` that mirror the PHP markup. They update instantly and support inline editing.
- **Server widgets** (news, menus, dynamic, forms, …) render through `POST avb/v1/render`. Requests are batched (up to 25 per call) and cached by element content (type, props and dynamic bindings) and preview post. The returned HTML goes through the same `AVBFrontend.init()` as the frontend. For linked components (the `template` widget), the endpoint also returns the components' element trees; the canvas compiles their styles itself in `device` mode, like the document's own.
- **Canvas CSS** comes from the same compiler as the frontend, in `device` mode: it emits exactly the cascade of the selected device, with no media or container queries. The canvas therefore always shows the selected device, whatever the window width.
- **Built-in widget CSS** (news grids, form fields, menu collapse, CTA) is written in `src/css/frontend.css` with `@media (max-width: 1024px | 767px | 480px)`. The build (`scripts/canvas-css.mjs`) moves those blocks out of `assets/frontend.css`:
  - on the frontend, `Style\WidgetCss` rewrites `assets/frontend-responsive.css` to the configured tablet and mobile breakpoints and adds it inline after `frontend.css`;
  - in the editor, the blocks are not loaded at all; `editor.css` carries copies scoped to `.avb-canvas-scroll[data-device=…]`, so a narrow editor window never triggers phone rules in Desktop mode.
- The canvas lives in the editor document (not an iframe), so a theme stylesheet loaded as-is would restyle the editor UI. `Admin\CanvasThemeStyles` therefore loads the theme's **global styles** (`wp_get_global_stylesheet()`, from theme.json) and, for a classic theme, its `style.css` (parent, then child) inside `@scope (.avb-canvas-viewport) to (<editor-only controls>)`, with `:root`, `html` and `body` pointed at the scope root, and prints the theme's font faces. `@font-face`, `@keyframes` and `@property` cannot appear inside `@scope`, so they are placed before it; `@import` is dropped and relative `url()`s are made absolute. Other stylesheets a theme enqueues are not loaded, and a theme's `@media` rules follow the editor window, not the device mode. Browsers without `@scope` ignore the block and show the canvas without theme styles. Filter: `avb/editor/theme_styles`.
- **Fit to window.** A tablet or mobile canvas keeps its real width for layout and, when the window is too narrow, is scaled into a wrapper of the scaled size, so nothing scrolls sideways. The selection overlay measures with `getBoundingClientRect()`, so it follows the scale.

## PHP ↔ TypeScript parity

These pieces exist in both languages and must agree:

- the document normaliser and migrator;
- value validation (`Properties::validate` ↔ `validateValue`);
- the style compiler.

`tests/fixtures/style-parity.json` is generated from the PHP compiler inside real WordPress (`scripts/generate-style-parity.php`). PHPUnit and Vitest both assert byte-identical CSS against it.

## Extension points

| Hook | Type | Purpose |
| --- | --- | --- |
| `avb/register_widgets` | action | Register widgets (`$registry->register( new MyWidget() )`) |
| `avb/loaded` | action | Plugin booted |
| `avb/document/saved` | action | After a document save (`$post_id, $doc, $version`) |
| `avb/form/submitted` | action | After a valid form submission |
| `avb/supported_post_types` | filter | Post types that can use the builder |
| `avb/render/element` | filter | Final HTML of an element |
| `avb/frontend/should_render` | filter | Opt out of builder rendering for a request |
| `avb/theme_builder/context` | filter | Adjust the condition-matching context |
| `avb/posts/query_args` | filter | Adjust news/post widget queries |
| `avb/news/views_meta_key` | filter | Meta key used for "most read" ordering (for example from an analytics or news plugin) |
| `avb/dynamic/tags`, `avb/dynamic/resolve`, `avb/dynamic/meta_allowed` | filters | Add tags, resolve values, allow specific meta keys |
| `avb/updates/enabled`, `avb/updates/repository` | filters | Update checker |
| `avb/map/require_consent` | filter | Return `false` once a consent manager has the visitor's consent, to load Google Maps without the click-to-load step |

## VSK News Core

The integration is optional and has **not** been implemented against VSK News Core's own API: that API was not available to verify, and the requirement is to use only verified APIs. The news widgets work on core WordPress posts and taxonomies.

A news plugin can connect without code changes here through two filters:

- `avb/news/views_meta_key`, for view counts;
- `avb/posts/query_args`, for custom ordering or filtering.
