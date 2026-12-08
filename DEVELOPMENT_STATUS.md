# Development status

**Version:** 0.1.0 (pre-release; the `v0.1.0` tag is not on GitHub yet) · **Branch:** `claude/happy-mayer-a3lomq` · **Last updated:** 2026-12-08

Every result below was produced by actually running the suite. Anything not run is labelled **not run**.

## Test results

All suites ran on 2026-12-08 in the environment described in [TESTING.md](TESTING.md):

- WordPress 6.8.2 + SQLite, Twenty Twenty-Five theme;
- PHP 8.3.6;
- Node 22;
- headless Chromium 158 (Playwright 1.63).

"Fresh site" means a site created by `scripts/setup-wp-sqlite.sh` immediately before the run. "Dev site" is the long-lived development site.

| Suite | Real or mocked | Result |
| --- | --- | --- |
| `php -l` on all plugin PHP (8.3) | — | No errors |
| PHPUnit unit | Stubbed WP functions | **46 tests, 158 assertions: pass** |
| PHPUnit integration | **Real WordPress** | **47 tests, 159 assertions: pass** on the fresh site and on the dev site (SQLite) |
| TypeScript `tsc --noEmit` (strict) | — | 0 errors |
| ESLint (src, tests, scripts) | — | 0 problems |
| Vitest | jsdom (Node for the build-script tests), no WordPress | **49 tests in 10 files: pass** |
| Playwright e2e (11 tests) | **Real WordPress, real browser** | **Pass** on both sites. A teardown step then deleted every page the run created; the page count before and after a full run was the same (56). |
| Playwright visual (6 screenshots) | Real | **Pass** on both sites. The baselines were regenerated on a fresh site, with test-served fonts, and reviewed by eye before committing. They also pass with the system's Inter and Devanagari fonts hidden from fontconfig; with font pinning off, the same run fails by about 3%. |
| Playwright accessibility (3 axe scans) | Real | **Pass**: no WCAG A/AA rule violations |
| Translation template (`make-pot.mjs --check`) | — | Up to date, 949 strings. `msgfmt --check` passes. Cross-checked against GNU xgettext on the PHP sources: no string missing. |
| `debug.log` after the full e2e run | Real | No PHP notices or warnings from the plugin |
| Release ZIP (`scripts/package.mjs`) | — | Builds. Production vendor contains only the Plugin Update Checker; secret scan clean. |
| MariaDB 10.11 site (`AVB_DB=mysql`) | **Real WordPress on MariaDB** | Integration **47 tests: pass**; Playwright **22: pass**; runtime smoke **6 checks: pass**; no database errors or plugin warnings in debug.log |
| Runtime smoke (`tests/smoke/runtime-smoke.php`) | Real WordPress, no PHPUnit | **Pass** on SQLite and MariaDB (PHP 8.3). I checked that it fails when a widget raises a PHP warning. |
| `scripts/setup-wp-sqlite.sh` | — | Works **from local sources** (`WP_SOURCE_DIR`). The download path is **not run**, because wordpress.org is blocked in this sandbox. |
| PHPStan (level 5) | — | Ran in CI only (it can't be installed locally). The first run found **5 errors**, all fixed in the following commit (below); the result of the re-run is in the commit's CI run. |
| PHP 7.4 / 8.1 | — | **Not run** locally. CI lints the syntax on them; no tests run on them. |
| GitHub Actions CI | — | Run 48037938274: PHPStan found 5 errors (fixed). Run 48038292200 (commit 21f7eef): PHP 7.4/8.1/8.3 (lint, PHPStan, unit), TypeScript, **real-WordPress integration** and **13 e2e/accessibility tests all pass**. The 6 **visual comparisons failed** (2–3% frontend and 7–9% editor pixel differences, same image sizes) because the runner's system fonts differ from the machine that generated the baselines. The PHP-warning check failed because of a false match on the workspace path (fixed). The visual step is now non-blocking in CI until CI-generated baselines are reviewed (see TESTING.md).  Run 48039217466 (commit c8b6d2b): **all jobs green**. The visual step reports success only because it is non-blocking (`continue-on-error`); its diffs still exist. Run 48045043893 (964781d) and run 48046054488 (b1eeade): 4 visual shots still differed; images printed to the CI log showed body text wrapping differently (fixed in 6c2e229). **Run 48047483925 (commit a0d29e4): all jobs green, nothing non-blocking:** PHP 7.4/8.1/8.3 (lint, PHPStan, unit); TypeScript; real-WordPress integration (47) and Playwright e2e/accessibility (14) and **visual (6)**; runtime smoke on PHP 7.4 + MySQL 5.7, PHP 8.1 + MariaDB 10.6, and PHP 8.3 + MySQL 8.0 (plus the integration suite there). |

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

## Known issues and limitations

| Area | Issue |
| --- | --- |
| Editor canvas | The theme's stylesheet is not loaded into the canvas (same-document rendering, not an iframe). Typography can differ from the frontend, for example the system font in the editor vs. the theme's Manrope on the frontend. |
| Editor canvas | Below about 1440 px of window width (with both panels open), the 768 px Tablet canvas no longer fits and scrolls sideways (73 px at 1366 px). The canvas padding already shrinks to zero first; use the zoom control to see the whole device. |
| VSK News Core | Not integrated: its API was not available to verify, and the brief allows only verified APIs. Integration is through the `avb/news/views_meta_key` and `avb/posts/query_args` filters. |
| Static analysis | PHPStan runs only in CI. It can't be installed here: the sandbox refuses GitHub archive downloads without credentials. |
| Dependencies | `composer.lock` was resolved on PHP 8.3. The runtime dependency (Plugin Update Checker 5.7) supports PHP 7.4+, while the dev tools (PHPUnit 11, PHPStan 2) need PHP 8.2+, so CI runs them on 8.3 only. |
| Coverage gaps | Not tested: multisite, Firefox/WebKit, RTL languages, other themes, page caches, translation plugins. PHP 7.4 and 8.1 get the runtime smoke test in CI, not the PHPUnit suites (PHPUnit 11 needs PHP 8.2+). MySQL/MariaDB: see the test results. |
| Accessibility | Automated axe checks only. There has been no manual screen-reader or keyboard-only audit, so WCAG 2.2 AA conformance is **not claimed**. |
| Performance | Not measured beyond bundle size: editor.js 132 KB (41 KB gzip), frontend.js 17 KB (5.9 KB gzip), frontend.css 27.6 KB (6.3 KB gzip) plus 1.7 KB of breakpoint rules inline. No Lighthouse runs, no budget. |
| i18n | The `.pot` is generated and checked, but no translation ships, and loading a translation has not been tested. Editor and admin JS strings need `wp i18n make-json` on a translated `.po`; the template references `assets/editor.js` / `assets/admin.js` for that. |
| Forms | The notification email is tested through core `wp_mail()` and PHPMailer up to the finished MIME message; actual delivery (SMTP or sendmail) is not, since the test site has no mail transport. On a host addressed by IP only, WordPress's default sender `wordpress@<ip>` is rejected by PHPMailer; that is core behaviour, and sites with a domain are unaffected. |
| Map widget | Consent is per page view: the visitor's click is not remembered. Sites with a consent manager should use the `avb/map/require_consent` filter. |
| Test data | The e2e teardown deletes the pages a run creates, but a run that is killed part-way can leave pages or changed breakpoint settings. Use a throwaway site. |
| Updates | The bundled Plugin Update Checker runs in an integration test with GitHub's API answered by fixed JSON. That covers our configuration, not GitHub itself: it has never run against a real release. By default it ignores pre-releases and drafts, so a 0.1.0 published as a pre-release is not offered to sites. |

## Commits

See `git log` on `claude/happy-mayer-a3lomq`. The branch is pushed to GitHub; the `v0.1.0` tag is not (see Release below).

## Release

The release workflow (`.github/workflows/release.yml`) runs when a `v*` tag is pushed. It checks that the tag matches the plugin version and has a CHANGELOG entry, then builds the ZIP and creates a **draft** GitHub release.

This sandbox can push branches but not tags: the git proxy answers a tag push with HTTP 403. So `v0.1.0` must be pushed by a maintainer, or created on GitHub when drafting the release. Until then, the ZIP built locally by `node scripts/package.mjs --build` is the same package.
