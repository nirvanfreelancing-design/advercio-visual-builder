# Development plan

Phases 1–13 from the product brief, with the status of each. Evidence for every "done" item is in [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md). "Done" means implemented **and** covered by executed tests, unless noted.

| # | Phase | Scope | Status |
| --- | --- | --- | --- |
| 1 | Foundation | Plugin bootstrap, autoloader, post types, settings, REST skeleton, build tooling | Done |
| 2 | Document engine | Versioned JSON schema, stable IDs, validation, migrations, undo/redo, autosave, revisions, recovery, conflict locking | Done |
| 3 | Editor shell | Full-screen app, toolbar, left panel (Elements, Layout, Navigator, Templates, Global styles, Media, History), inspector tabs, shortcuts, context menus | Done |
| 4 | Canvas | Live rendering, inline editing, drag and drop, multi-select, copy/paste, zoom, device modes | Done |
| 5 | Layout and styling | Flex and Grid containers, presets, per-device styles, hover states, design tokens, custom breakpoints | Done; see the known issues on breakpoints |
| 6 | Widgets | 16 basic, 15 advanced and 1 form widget, plus the container and 16 theme widgets | Done. Not every widget has its own behaviour test; 22 are covered by the axe scan. |
| 7 | News widgets | 18 config-driven news widgets; optional VSK News Core integration | Widgets done. **VSK integration not done:** its API is unverified, so only filters are offered. |
| 8 | Theme Builder | 15 template types, display conditions, deterministic priority and conflicts, header and footer replacement, popups, announcements | Done for Twenty Twenty-Five; other themes untested |
| 9 | Dynamic content | 23 tags, fallbacks, safe custom fields | Done. Binding restrictions are covered by integration tests; the output of each tag is not tested individually. |
| 10 | Templates and components | Save, insert, linked components, versioned import/export | Done |
| 11 | Forms, popups, interactions, media | Server-validated forms, anti-spam, popups with triggers and frequency, animations, click actions, the WP media library | Done; email delivery untested (no mail server in the test environment) |
| 12 | Quality | Security hardening, WCAG 2.2 AA (automated axe), performance, PHPUnit, Vitest, Playwright e2e and visual | Done with gaps: no manual a11y audit, no performance budget or Lighthouse runs, Chromium only |
| 13 | Release | GitHub Actions CI, release ZIP, changelog, Plugin Update Checker, docs | Implemented; **CI and release workflows have never run** (nothing pushed) |

## Next steps (proposed)

1. Push the branch (needs your permission) and let CI run. In particular, look at the first PHPStan result, which has never been seen.
2. Commit a `composer.lock` for reproducible CI and release builds.
3. Load the active theme's stylesheet into the canvas, probably by moving the canvas into an iframe, so editor typography matches the frontend.
4. Generate `frontend.css`'s widget breakpoints from the configured breakpoints, and compile linked-component CSS in device mode in the editor.
5. Run the PHPUnit and e2e suites on PHP 7.4/8.1 and on MySQL. Add Firefox and WebKit Playwright projects. Test RTL and multisite.
6. Generate a `.pot` file and load translations.
7. Do a manual accessibility audit with NVDA/VoiceOver and keyboard-only use; set a performance budget and run Lighthouse on the frontend.
8. Verify the VSK News Core API, then build a dedicated adapter.
