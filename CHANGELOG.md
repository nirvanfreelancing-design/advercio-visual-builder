# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - Unreleased (pre-release, not published)

### Added
- Versioned JSON document engine: stable IDs, validation, migrations (v0 → v1), size, depth and count limits.
- Editor:
  - Full-screen React editor with canvas, inline editing, drag and drop, multi-select, clipboard, undo/redo, zoom, preview, shortcuts and context menus.
  - Left panel: Elements, Layout presets, Navigator, Templates, Global styles, Media and History.
  - Right panel: Content, Layout, Style (normal and hover), and Advanced (responsive, interactions, conditions).
- Persistence: autosave (30 s, per user), local crash recovery, revisions, and optimistic locking with a conflict dialog.
- Responsive style compiler, mirrored in PHP and TypeScript and kept identical by a shared fixture.
- 67 widgets: 16 basic, 15 advanced, 18 news, 16 theme, plus container and form.
- Theme Builder: 15 template types, 18 display-condition rules, and deterministic priority and conflict resolution.
- Dynamic content (23 tags), forms with spam protection, popups, interactions, animations, design tokens.
- Template and component library with versioned import/export.
- GitHub Actions CI and release workflow (draft releases), release packager, Plugin Update Checker integration.
- Test suites: PHPUnit unit and real-WordPress integration, Vitest, Playwright e2e and visual.

- Automated accessibility checks (axe-core) for frontend widgets and the editor UI.

### Security
- Imported templates never keep scripts, even for administrators.
- The PHP style compiler re-validates every CSS value (defence in depth).
- Saves that exceed the document limits are refused instead of stored truncated.

### Fixed (during pre-release testing)
- REST URLs with query strings broke under plain permalinks.
- Editor showed tablet/mobile styles in Desktop mode on narrow windows.
- Widget-internal responsive CSS ignored the editor's device mode.
- Theme and wp-admin heading styles overrode the user's heading colour and font.
- Editor: target size of the dynamic-content button; contrast of muted text; multi-word widget search.
