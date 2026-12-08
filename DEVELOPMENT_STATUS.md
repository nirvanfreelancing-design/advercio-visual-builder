# Development status

**Version:** 0.3.0, the **first public release** (not published yet; no tag or release exists on GitHub. See Release) · **Branch:** `claude/happy-mayer-a3lomq`, [pull request #1](https://github.com/nirvanfreelancing-design/advercio-visual-builder/pull/1) into `main` · **Last updated:** 2026-12-08

Every result below was produced by actually running the suite. Anything not run is labelled **not run**.

## Test results (0.3.0)

All suites ran on 2026-12-08 on these machines and sites:

- PHP 8.3.6, Node 22, headless Chromium 158 (Playwright 1.63), WordPress 6.8.2, Twenty Twenty-Five.
- Four sites, each created by `scripts/setup-wp-sqlite.sh`:
  - **dev site:** SQLite, long-lived;
  - **fresh site:** SQLite;
  - **MariaDB site:** MariaDB 10.11;
  - **network:** a multisite subdirectory network on MariaDB 10.11, plugin network-activated.

| Suite | Real or mocked | Result |
| --- | --- | --- |
| `php -l` on all plugin PHP (8.3) | — | No errors |
| PHPUnit unit | Stubbed WP functions | **52 tests, 167 assertions: pass** |
| PHPUnit integration | **Real WordPress** | **53 tests**. On the dev, fresh and MariaDB sites: 49 pass, and the 4 multisite tests are skipped (single site). On the **network**: **all 53 pass**. |
| TypeScript `tsc --noEmit` (strict) | — | 0 errors |
| ESLint (src, tests, scripts) | — | 0 problems |
| Vitest | jsdom (Node for the build-script tests), no WordPress | **51 tests in 11 files: pass** |
| Playwright e2e + accessibility (22 tests, 8 spec files) | **Real WordPress, real browser** | **Pass on all four sites, the network included** (Chromium). The teardown deleted every page the run created. The classic-theme test switches the site to the `avb-classic-test` fixture theme and back (on the network it also network-enables the theme and disables it again); afterwards every site was on Twenty Twenty-Five. |
| Playwright visual (6 screenshots) | Real | **Pass on all four sites.** No baseline was changed. |
| New tests: do they catch the bug? | — | Each new test was also run against the code before its change, and **failed** there: right-to-left frontend (3), keyboard-only, toolbar overlap, theme.json styles, new-site multisite setup (0.2.0); right-to-left editor (the toolbar was 521 px off), classic-theme styles, map consent (0.3.0). The first versions of two RTL tests also passed on the old code, so I rewrote them until they failed. |
| Runtime smoke (`tests/smoke/runtime-smoke.php`) | Real WordPress, no PHPUnit | **6 checks pass** on all four sites. |
| Translation template (`make-pot.mjs --check`) | — | Up to date, 950 strings |
| Asset size budget (`npm run size`) | — | All 7 built assets within budget (frontend.js 17.4 KB, about 6 KB gzip). |
| `debug.log` | Real | No PHP notices or warnings from the plugin on any of the four sites during these runs. (The fresh site's log holds two older Spacer warnings that I caused on purpose to check that CI catches plugin warnings.) |
| Release ZIP | — | Built with `scripts/package.mjs`, installed from the ZIP on a new site (not from the source tree): activates, runtime smoke passes, empty `debug.log`. |
| Firefox / WebKit | Real | **Not run locally** (those browsers are not installed in this sandbox). CI runs them; see the CI row. |
| PHPStan (level 5) | — | CI only (it can't be installed locally). |
| GitHub Actions CI | — | 0.2.0: **run 48052194302 (59a211c), all 12 jobs green**, including Firefox (20 tests), WebKit (20) and the multisite network (integration 53 of 53). 0.3.0: see the commit after this one. |

## Defects found and fixed by the tests in this phase

1. **CSS injection through stored documents.** The PHP compiler trusted stored values, so a document that bypassed the save sanitiser could inject CSS. It now validates every value, and the style-parity fixture includes hostile values.
2. **Imported templates kept `<script>` for administrators.** Imports now always strip unfiltered HTML.
3. **404 on menu lookups under plain permalinks.** API URLs produced `?rest_route=/x?kind=` (two `?`). This was the long-standing "unexplained 404". Fixed with `joinRestUrl()`.
4. **Editor showed tablet/mobile styles in Desktop mode** when the side panels left less than 1024 px for the canvas. The canvas now compiles exactly the selected device's cascade.
5. **Widget-internal responsive CSS ignored the device mode** (form fields, menu collapse and so on). It is now re-scoped to the canvas device at build time.
6. **Heading colour and font were overridden** by wp-admin and theme `h1`–`h6` rules. Headings now inherit their typography from the element.
7. **Over-limit documents were saved truncated.** That is silent data loss; such saves are now refused with HTTP 400 and the stored copy is kept.
8. **Accessibility.** The dynamic-content button was below the 24 px target size, and muted UI text had 4.39:1 contrast. Both fixed.
9. **Widget search** now matches every word against the title, type or keywords, so "icon list" finds the List widget.
10. **PHPStan findings:**
    - core's revision hook was re-added even when another plugin had removed it;
    - a non-variable was passed by reference to `wp_get_post_revision`;
    - `'strlen'` was used as an `array_filter` callback;
    - an invalid `container => false` was passed to `wp_nav_menu`.
11. **Small fixes:**
    - missing form timestamp is now treated as a bot;
    - undefined form-field `width` notice;
    - accordion showed a double indicator;
    - theme-text links were underlined;
    - nonce URLs were escaped with `&amp;` when used from JS;
    - `wp_check_post_lock` was missing in REST.

## Fixed after the first 0.1.0 build

These were listed as known issues and are now fixed. Each fix has a test, and where possible I confirmed the test fails without the fix.

1. **Custom breakpoints ignored by built-in widget CSS.** `Style\WidgetCss` serves those rules at the configured tablet and mobile widths. Tests: unit (`WidgetCssTest`), integration (rewritten CSS for custom breakpoints; no fixed widths left in `frontend.css`), e2e (form fields at 700 px stack with the default 767 px and not with a custom 600 px).
2. **Phone rules in Desktop mode in a narrow editor window.** The editor no longer loads the unscoped rules. The e2e test sets a 760 px window in Desktop mode; it **fails with the old CSS** (fields stacked) and passes now.
3. **Linked components followed the window, not the device.** `POST avb/v1/render` returns the component trees, and the canvas compiles them in device mode (integration test on the endpoint).
4. **Google Maps loaded without consent.** It is now click-to-load (integration test for markup and filter; e2e test that no request reaches google.com before the click, and the frame loads after it).
5. **e2e tests left pages behind.** The teardown deletes them. The first version of the teardown built a wrong URL under plain permalinks and treated the 404s as "already deleted". The page-count check caught it; it now accepts only `rest_post_invalid_id`.
6. **Visual baselines tied to installed fonts** (the CI failure). Fonts are now served by the test; see TESTING.md.
7. **The editor tablet baseline captured part of the inspector panel.** At 1440 px the tablet canvas is clipped by its scroller, and an element screenshot includes whatever covers the clipped part. Editor shots now use a 1600 px window, and the spec asserts that the whole canvas is visible.
8. **No `.pot`, no lock file.** Both are generated and committed, and CI checks the `.pot`.
9. **Updates could install a broken plugin.** PUC was set to *prefer* the release ZIP. For a release without it, PUC offered GitHub's source zipball, which has no built `assets/` or `vendor/`. It now *requires* the ZIP. The new `UpdaterTest` found this: it failed before the change and passes after it.
10. **Form email untested.** `FormHandlerTest` now runs core `wp_mail()` and checks the MIME message: recipient, Reply-To, subject and body. It also checks that a newline in the form name or in an email field cannot add a header.
11. **Tablet canvas scrolled sideways at 1440 px.** Its side padding now shrinks before it scrolls.
12. **Visual tests still differed in CI after font pinning.** Images printed to the CI log showed body text wrapping differently on the runner. Visual runs now pin Chromium's hinting flags and the document's base typography. Coverage was also widened: MySQL/MariaDB setup and the PHP 7.4/8.1 runtime smoke.

## Fixed and added in 0.2.0

13. **Multisite.** Network activation set up only the main site, and `uninstall.php` cleaned only the main site. Now every site is set up on network activation, sites created later are set up through `wp_initialize_site`, and uninstall cleans each site. `MultisiteTest` covers new-site setup, per-site settings and documents, `unfiltered_html` for site admins, and uninstall. CI runs the integration suite on a network.
14. **Theme styles in the editor canvas.** The canvas now loads the theme's global styles (theme.json) and its web fonts, scoped with `@scope` so the editor UI is not restyled. On Twenty Twenty-Five, text in the canvas now uses Manrope, as on the frontend, instead of the system font.
15. **Tablet canvas scrolled sideways below about 1440 px.** It is now scaled to fit the space between the panels (76 % at 1280 px with both panels open), while its layout stays 768 px wide. Selection boxes follow the scale.
16. **Toolbar overlap at 1280 px.** The right-hand toolbar buttons were drawn over the zoom controls.
17. **Right-to-left: arrow keys.** In tabs, carousels and the lightbox, Right Arrow always meant "next", which is backwards in a right-to-left document. They now follow the visual order, as the WAI-ARIA APG describes.
18. **Right-to-left: carousel scrolling** was computed from `offsetLeft`, which assumes left-to-right. It now measures each slide from the track's inline start. (Chromium happened to give usable values; the new code does not depend on that.)
19. **Right-to-left: layout.** The pricing badge was shifted by a full badge width off centre, and left/right popups swapped sides.
20. **Keyboard focus.** Ending inline editing with Enter or Escape moved focus to the page body, and the panel shortcuts (Ctrl+Shift+E, Ctrl+Shift+L) opened a panel without moving focus into it. `keyboard.spec.ts` now builds, edits and saves a page with the keyboard only.
21. **Smoke test bug.** `runtime-smoke.php` stored its page ID in `$page`, a WordPress global that `setup_postdata()` overwrites, so its render check used post 1. It passed only on sites where post 1 existed.
22. **Coverage added:**
    - translation loading, both PHP `.mo` and the editor script's JSON;
    - Firefox and WebKit runs in CI;
    - a gzip size budget for the built assets.

## Fixed and added in 0.3.0

23. **Classic themes in the editor canvas.** Their `style.css` (parent and child) is now loaded too, scoped like the theme.json styles. Rules that `@scope` cannot hold (`@font-face`, `@keyframes`, `@property`) are placed before it, `@import` is dropped, and relative URLs are made absolute. Editor-only controls in the canvas are excluded from the scope. Checked locally on Twenty Twenty-One (an earlier version of the e2e test), and now in the e2e suite on a minimal classic fixture theme (WordPress 6.8 no longer ships a classic theme): the canvas text matches the frontend's font and link style, the theme's `@font-face` with a relative URL loads, and the editor toolbar keeps its own font.
24. **Right-to-left editor.** The element toolbar sat at the element's left edge instead of its start (right) edge, and toasts were off centre. Tested with the editor in `dir="rtl"`: mirrored panels, aligned selection, toolbar at the right edge, fitted tablet canvas.
25. **Map consent** is remembered for the tab (sessionStorage), and one click loads every map on the page. A new tab asks again.
26. **Browser suites on a multisite network.** All Playwright projects now pass on the network's main site, locally and in CI.
27. **Test bug.** The theme-styles test set a prop the Text widget does not have (`text` instead of `content`) and was checking the widget's default text. It passed anyway; it now checks the text it sets.

## Known issues and limitations

| Area | Issue |
| --- | --- |
| Editor canvas | Theme styles come from theme.json and the theme's `style.css`. Other stylesheets a theme enqueues (for example a separate `assets/css/main.css`) are not loaded. A theme's `@media` rules follow the editor window, not the selected device. Browsers without CSS `@scope` support show the canvas without theme styles. |
| Editor canvas | Tablet/mobile canvases are scaled to fit narrow windows, so text in the canvas gets smaller as the window narrows (76 % at 1280 px with both panels open). Close a panel to get more room. |
| VSK News Core | Not integrated: its API was not available to verify, and the brief allows only verified APIs. Integration is through the `avb/news/views_meta_key` and `avb/posts/query_args` filters. |
| Static analysis | PHPStan runs only in CI. It can't be installed here: the sandbox refuses GitHub archive downloads without credentials. |
| Dependencies | `composer.lock` was resolved on PHP 8.3. The runtime dependency (Plugin Update Checker 5.7) supports PHP 7.4+, while the dev tools (PHPUnit 11, PHPStan 2) need PHP 8.2+, so CI runs them on 8.3 only. |
| Coverage gaps | Not tested: subdomain multisite networks, the browser suites on a network's second site, WordPress's own RTL admin stylesheets with a real RTL language pack, themes other than Twenty Twenty-Five, Twenty Twenty-One (checked locally, not in CI) and the classic fixture theme, page caches, translation plugins. Firefox and WebKit run in CI only, functional tests only (the visual baselines are Chromium's). PHP 7.4 and 8.1 get the runtime smoke test in CI, not the PHPUnit suites (PHPUnit 11 needs PHP 8.2+). |
| Accessibility | Automated axe checks and a keyboard-only test. There has been **no manual screen-reader audit**, so WCAG 2.2 AA conformance is **not claimed**. |
| Performance | Bundle sizes have a CI budget (see test results). No Lighthouse or runtime performance measurement. |
| i18n | No translation ships. Loading one is tested with generated files for a test locale, not with a real translation. Editor and admin JS strings need `wp i18n make-json` on a translated `.po`; the template references `assets/editor.js` / `assets/admin.js` for that. |
| Forms | The notification email is tested through core `wp_mail()` and PHPMailer up to the finished MIME message; actual delivery (SMTP or sendmail) is not, since the test site has no mail transport. On a host addressed by IP only, WordPress's default sender `wordpress@<ip>` is rejected by PHPMailer; that is core behaviour, and sites with a domain are unaffected. |
| Map widget | Consent is remembered per tab only (sessionStorage), not across tabs or visits. Sites with a consent manager should use the `avb/map/require_consent` filter. |
| Test data | The e2e teardown deletes the pages a run creates, but a run that is killed part-way can leave pages or changed breakpoint settings. Use a throwaway site. |
| Updates | The bundled Plugin Update Checker runs in an integration test with GitHub's API answered by fixed JSON. That covers our configuration, not GitHub itself: it has never run against a real release. It ignores pre-releases and drafts, so **0.3.0 must be published as a normal release** to be offered to sites. |

## Commits

See `git log` on `claude/happy-mayer-a3lomq`, or [pull request #1](https://github.com/nirvanfreelancing-design/advercio-visual-builder/pull/1). `main` was created from the first commit (`7b3dbbe`), so the pull request shows all the work after the scaffold.

## Release

The release workflow (`.github/workflows/release.yml`) runs when a `v*` tag is pushed. It checks that the tag matches the plugin version and has a CHANGELOG entry, then builds the ZIP and creates a **draft** GitHub release.

This sandbox can push branches but not tags: the git proxy answers a tag push with HTTP 403. So `v0.3.0` must be pushed by a maintainer, or created on GitHub when drafting the release. Until then, the ZIP built locally by `node scripts/package.mjs --build` is the same package. 0.1.0 and 0.2.0 were internal builds (ZIPs sent for review), never published; if one was installed on a site, 0.3.0 is a higher version and will be offered as an update once published.
