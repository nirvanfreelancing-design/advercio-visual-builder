# Testing

There are four layers of tests. Each one says plainly whether it uses **real WordPress** or **stubs/mocks**.

| Suite | Command | Environment | Real or mocked |
| --- | --- | --- | --- |
| PHPUnit **unit** | `vendor/bin/phpunit --testsuite unit` | PHP only | **Stubbed**: `tests/php/stubs.php` defines a handful of WP functions (`__`, `sanitize_key`, `esc_url_raw`, …). It covers pure logic only: style validation, condition resolution, document migration. |
| PHPUnit **integration** | `AVB_WP_LOAD=/path/to/wp-load.php vendor/bin/phpunit --testsuite integration` | Real WordPress + SQLite | **Real.** Loads an actual WordPress install, with real users, roles, REST dispatch, post meta and revisions. Without `AVB_WP_LOAD` every test is **skipped**, never faked. |
| **Vitest** | `npm test` | Node + jsdom | Unit tests of the TS engine and editor store. jsdom stands in for the browser DOM. There is no WordPress; the editor config is a minimal test fixture. |
| **Playwright** e2e + visual | `npx playwright test --trace off` | Real browser against a running real WordPress | **Real.** It logs in, builds pages in the editor, publishes them and checks the frontend as an anonymous visitor. The main editor, theme-builder and widget flows also assert that there were no console errors or page errors (sandbox network failures such as Gravatar are ignored). |

Accessibility: `tests/e2e/a11y.spec.ts` runs **axe-core** (WCAG 2.0/2.1/2.2 A and AA rules) on 22 frontend widget types, on the visual fixture page (contrast) and on the editor toolbar, panels and inspector. `tests/e2e/keyboard.spec.ts` builds, edits and saves a page with the keyboard only and checks that focus is visible and never lost. Automated checks catch only part of WCAG; there has been **no manual screen-reader audit by a person**.

Static checks: `npm run typecheck`, `npm run lint`, `composer lint` (`php -l`) and `composer stan` (PHPStan level 5). `npm run size` checks the gzip size of every built asset against a budget (`scripts/check-size.mjs`).

## Running everything locally

```bash
composer install && npm ci && npm run build
scripts/setup-wp-sqlite.sh /tmp/avb-wp 6.8.2        # fresh WordPress + SQLite, plugin symlinked and active, admin/admin
php -S 127.0.0.1:8889 -t /tmp/avb-wp &               # serve it
vendor/bin/phpunit --testsuite unit
AVB_WP_LOAD=/tmp/avb-wp/wp-load.php vendor/bin/phpunit --testsuite integration
npm run typecheck && npm run lint && npm test
npx playwright test --trace off                      # AVB_E2E_BASE_URL, AVB_E2E_USER, AVB_E2E_PASS to override
```

**Multisite:** `AVB_DB=mysql … AVB_MULTISITE=1 scripts/setup-wp-sqlite.sh <dir>` builds a subdirectory network with the plugin network-activated and a second site at `/site2/`. Run PHPUnit against it with `AVB_HTTP_HOST=<host:port of the site URL>`, so WordPress can find the network from the CLI. `MultisiteTest` runs only there (it is skipped on single sites); the rest of the integration suite runs unchanged.

**Firefox and WebKit:** `AVB_E2E_BROWSERS=firefox,webkit npx playwright test --project=setup --project=firefox --project=webkit` runs the functional specs (not the visual ones) in those browsers. CI does this; locally it needs those Playwright browsers installed.

On machines that cannot reach wordpress.org, pass local copies: `WP_SOURCE_DIR=<extracted wordpress> SQLITE_SOURCE_DIR=<sqlite-database-integration plugin>`.

The e2e tests create pages and record their IDs. A teardown project (`tests/e2e/cleanup.teardown.ts`) deletes them permanently after the run; set `AVB_E2E_KEEP=1` to keep them. The theme-builder test deletes its own header template. The breakpoint test changes the site's breakpoint setting and puts the defaults back afterwards. A run that is killed part-way can still leave content or changed settings behind, so use a throwaway site.

## PHP ↔ TS style parity

`tests/fixtures/style-parity.cases.json` holds hand-written inputs, including hostile values. `tests/fixtures/style-parity.json` is **generated from the PHP compiler** inside real WordPress:

```bash
AVB_WP_LOAD=/tmp/avb-wp/wp-load.php php scripts/generate-style-parity.php
```

`StyleParityTest` (PHP) fails if the PHP output or the compiler config drifts from the committed fixture. `tests/js/style-parity.test.ts` fails if the TS compiler differs from it by a single byte. Regenerate only for an *intended* compiler change, and review the diff of the `expected` strings.

## Visual regression

`tests/e2e/visual.spec.ts` renders one fixture document (`tests/e2e/fixtures/visual-document.json`) with long Hindi and English text, nested flex and grid containers, hover styles and `hideOn`. It renders it on the **frontend** at 1440, 820 and 390 px, and in the **editor canvas** in Desktop, Tablet and Mobile modes. It compares against `tests/e2e/__screenshots__/` with `maxDiffPixelRatio: 0.01`. It also asserts that there is no horizontal overflow and that the mobile-hidden card is hidden.

- The frontend shots hide site chrome (theme or builder header and footer), so the baseline does not depend on the site's header.
- **Rendering flags and base typography.** The visual project launches Chromium with `--font-render-hinting=none --disable-lcd-text`, so glyph advances do not follow the machine's fontconfig hinting. The document root also gets a fixed base size, line height and weight; otherwise text that inherits from the theme would change with the theme version. The first CI run after font pinning still failed for exactly these reasons: body text wrapped differently on the runner. I could see that only through the images the CI log prints (next point).
- **Failing images in the CI log.** On a visual failure, CI prints every `*-actual.png` and `*-diff.png` as one base64 line (`AVB-IMAGE <path> <data>`). This is for reviewers who cannot download artifacts.
- **Fonts are served by the test.** Before each screenshot the spec injects `@font-face` rules for Inter and Noto Sans Devanagari subsets (`tests/e2e/fixtures/fonts/`, SIL OFL; see the README there) and applies them to every element. The baselines therefore do not depend on the fonts a machine has installed. The first CI runs failed by 2–3% / 7–9% of pixels for exactly that reason. I checked locally that the pinning works: with Inter, FreeSans and Unifont hidden from fontconfig, so `sans-serif` falls back to DejaVu Sans and there is no system Devanagari font at all, all six comparisons still pass. With pinning switched off, the same conditions fail by about 3%. The other inputs that change pixels (Chromium version from the locked Playwright, the theme, the WordPress version) are the same in CI and locally.
- Editor shots use a 1600 × 2200 window, so the 768 px tablet canvas fits beside both panels. The spec asserts that the whole document is visible inside the canvas scroller, because an element screenshot of a clipped canvas would capture whatever covers it.
- The visual step in CI is **blocking**. To inspect what a CI runner renders, run the CI workflow manually with *generate_visual_baselines*: it uploads all six images as the `candidate-visual-baselines` artifact and commits nothing.
- **Never update a baseline to make a failing run pass.** Open the `*-diff.png` in `test-results/` first. Update only after confirming that the new rendering is correct, and say why in the commit message.

## Environment matrix

| Component | Version used for the recorded results | Notes |
| --- | --- | --- |
| WordPress | 6.8.2 | SQLite via the `sqlite-database-integration` plugin (not MySQL) |
| Theme | Twenty Twenty-Five | Visual baselines depend on its layout, not its fonts |
| PHP | 8.3.6 (CLI, built-in server) | CI lints with 7.4 and 8.1. It also runs `tests/smoke/runtime-smoke.php` on 7.4 (MySQL 5.7) and 8.1 (MariaDB 10.6): every widget rendered, a document with all of them saved through REST and rendered, the other editor endpoints, and the update checker, failing on any plugin notice or warning. PHPUnit itself needs 8.2+. |
| Node | 22 | |
| Browser | Chromium 158 (Playwright 1.63, headless, Linux) | Locally Chromium only. CI also runs the functional specs in Firefox and WebKit (the `browsers` job); the visual baselines are Chromium's. |
| Database | SQLite; MariaDB 10.11 locally | `AVB_DB=mysql scripts/setup-wp-sqlite.sh` builds the site on MySQL/MariaDB instead. Locally, the integration suite, all Playwright projects and the runtime smoke pass on MariaDB 10.11. CI adds MySQL 5.7, MySQL 8.0 and MariaDB 10.6 (the `compat` job). |
| Multisite | Subdirectory network on MariaDB 10.11 locally; MariaDB 10.11 in CI | Integration suite (including `MultisiteTest`), runtime smoke, and the Chromium e2e and visual suites on the network's main site. Not tested: subdomain networks, the browser suites on a second site (PHP's built-in server has no rewrites for `/site2/`). |
| Right-to-left | `dir="rtl"` on the document | `rtl.spec.ts`: the frontend widgets, and the editor with `dir="rtl"` and `body.rtl` as WordPress sets them for an RTL user locale. No RTL language pack is installed, so WordPress's own `-rtl` admin stylesheets are not part of the test. |
| Translations | A generated `.mo` and script JSON for a test locale | `TranslationTest`. No real translation ships. |
| Other themes / page caches / translation plugins | — | **Not tested.** |

The latest recorded results are in [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md).

## What the suites cover

- **Unit (PHP):** properties and value validation; condition specificity, exclusion veto, tie-breaks and order independence; migrations, newer-schema refusal, ID regeneration, unicode.
- **Integration (real WP):**
  - Sanitizer: XSS, the HTML capability, links, styles, duplicate IDs, unknown widgets kept, depth, dynamic and protected meta.
  - Repository: unicode round trip, 409 conflict, force save, HTML fallback, revisions, per-user autosave.
  - Library: import/export round trip, drafts, no overwrite, no scripts, bad packages rejected.
  - FormHandler: valid submission stored, validation errors, bot traps, rate limit, unpublished pages. The notification email goes through core `wp_mail()` and PHPMailer up to the finished MIME message (only the transport is replaced): recipient, Reply-To, subject, body, no header injection.
  - Render: escaping, hidden elements, visibility conditions, responsive CSS and `hideOn`, boxed routing, recursion guard, `the_content`, widget CSS at custom breakpoints, component trees for the editor preview, map consent.
  - Updater: the bundled Plugin Update Checker with GitHub's API answered by fixed JSON (`pre_http_request`; nothing leaves the machine). It checks that a newer release with our ZIP is offered from that ZIP, that a release without it is **not** offered, and that no token is sent without `AVB_UPDATE_TOKEN`.
  - Multisite (network only): a site created while the plugin is network-active is set up; settings and documents stay per site; a site administrator without `unfiltered_html` cannot store scripts; uninstall cleans a site and removes builder data only when asked.
  - Translations: a `.mo` in `languages/` is loaded by the plugin's own textdomain call, and WordPress finds the editor script's JSON translation under the name `wp i18n make-json` gives it.
  - REST permissions: anonymous, subscriber, author, contributor and editor access, 409 conflicts, over-limit refusal.
  - Style parity.
- **Vitest:** build helpers (canvas re-scoping, widget-breakpoint split, `.pot` extraction); tree operations; history and coalescing; document normalisation and migration; HTML sanitiser; store commands (add, style per device and hover, undo/redo, lock, group, duplicate, nudge, undoable restore); clipboard (top-level copy, new IDs, foreign formats, paste style, cut); REST URL joining; style parity and editor device mode.
- **Playwright e2e:** layout preset, click-to-add, inline editing in Hindi and English, HTML5 drag and drop, search-add, style colour, undo/redo, mobile stacking, publish, frontend render, reload without a false recovery prompt; keyboard copy/paste, duplicate, delete, undo and the shortcuts dialog; header template with server previews and an entire-site condition used on the frontend; news grid, tabs, form, accordion and counter (frontend tab keyboard navigation, accordion, form validation and submission); crash recovery restore plus undo; conflict dialog on a stale save; form fields not stacking in Desktop mode in a 760 px editor window; widget rules at custom breakpoints on the frontend; map loads nothing from Google before the click; right-to-left tabs, carousel and pricing badge; keyboard-only editing; tablet canvas fitted to a 1280 px window with selection still aligned and no toolbar overlap; canvas typography from the theme's global styles (block theme) and from `style.css` (a minimal classic fixture theme in `tests/e2e/fixtures/themes/avb-classic-test`, linked in by the setup script, because WordPress no longer ships a classic theme; the test switches the theme and restores it, and checks that its `@font-face` with a relative URL loads in the canvas) without restyling the editor UI; the editor mirrored in right-to-left; map consent remembered for the tab, not across tabs.
