# Advercio Visual Builder

A drag-and-drop visual website builder for WordPress, with a Theme Builder, reusable templates and components, and news-focused widgets.

> Status: **0.1.0, pre-release.** See [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md) for what is verified, what is not, and known issues.

## Features

- **Visual editor.** Full-screen React app with a live canvas, inline text editing, drag and drop and multi-select. It also has copy/paste (including across pages), undo/redo with coalescing, zoom, preview mode, keyboard shortcuts (`?`) and context menus.
- **Panels.** The left panel has Elements (search, categories, favourites, recently used), Layout presets, Navigator (tree with rename, hide, lock and reorder), Templates, Global styles, Media and History (session steps and revisions). The right panel has Content, Layout, Style (normal and hover), and Advanced (responsive visibility, interactions, display conditions).
- **Layout.** Flexbox and CSS Grid containers, boxed or full-width sections, and grid presets.
- **Responsive design.** Desktop-first with Desktop, Laptop, Tablet and Mobile breakpoints, all configurable. Every style value can differ per device. The canvas shows exactly the cascade of the selected device.
- **Design tokens.** Global colours, fonts and sizes become CSS custom properties (`--avb-color-*`, `--avb-font-*`).
- **Widgets (67).**
  - Basic: heading, text, button, image, video, gallery and more.
  - Advanced: tabs, accordion, form, pricing table, countdown and more.
  - Theme: site logo, menus, post content, breadcrumbs and more.
  - News (18): news grid/list/carousel/ticker, trending, most read, live updates and more.
- **Theme Builder.** Header, footer, single, archive, search, 404, popup and announcement templates. Display conditions with include/exclude rules. Deterministic priority and conflict resolution, with the conflicts listed in the admin.
- **Dynamic content.** 23 tags (post, author, archive, site, user and safe custom fields), each with a fallback.
- **Templates and components.** Save sections or pages as templates, and insert linked components. Import and export use a versioned JSON format; imports become drafts, and no code from a package is ever executed.
- **Forms.** Server-validated, stored as private submissions with optional email. Spam protection uses a honeypot, a minimum fill time and rate limiting.
- **Safety.**
  - Versioned document schema with migrations.
  - Autosave every 30 s, plus a local crash-recovery copy and revisions.
  - Optimistic locking: a stale save opens a conflict dialog and never overwrites silently.
- **Accessibility.** Keyboard-operable editor, ARIA tree, tabs and dialogs. Frontend widgets follow WAI-ARIA patterns and respect `prefers-reduced-motion`.
- **Updates.** Through the [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) from GitHub releases.

## Requirements

- WordPress 6.4+ (tested on 6.8.2)
- PHP 7.4+ (syntax checked on 7.4, 8.1 and 8.3 in CI; tests run on 8.3)
- A modern browser for the editor (evergreen Chromium, Firefox, Safari). Automated tests cover Chromium only.

## Quick start

See [INSTALLATION.md](INSTALLATION.md). To work on the code:

```bash
composer install && npm ci && npm run build
```

## Documentation

| File | Contents |
| --- | --- |
| [INSTALLATION.md](INSTALLATION.md) | Install, update, configuration constants |
| [ARCHITECTURE.md](ARCHITECTURE.md) | How the pieces fit together |
| [DOCUMENT_SCHEMA.md](DOCUMENT_SCHEMA.md) | The JSON document format and migrations |
| [WIDGET_DEVELOPMENT.md](WIDGET_DEVELOPMENT.md) | Writing and registering widgets |
| [TEMPLATE_FORMAT.md](TEMPLATE_FORMAT.md) | Template import/export package format |
| [SECURITY.md](SECURITY.md) | Threat model, protections and reporting |
| [TESTING.md](TESTING.md) | Test suites and environment matrix |
| [DEVELOPMENT_PLAN.md](DEVELOPMENT_PLAN.md) | Phases and roadmap |
| [DEVELOPMENT_STATUS.md](DEVELOPMENT_STATUS.md) | Honest current status, test results, known issues |
| [CHANGELOG.md](CHANGELOG.md) | Release notes |

## License

GPL-2.0-or-later.
