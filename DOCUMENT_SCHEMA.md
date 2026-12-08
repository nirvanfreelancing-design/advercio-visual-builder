# Document schema

Every builder page, post and template stores a single JSON **document** in the post meta `_avb_document`. The current schema version is **1**.

The format is mirrored by:

- `src/shared/types.ts` (TypeScript);
- `includes/Document/Document.php`, `Sanitizer.php` and `Migrator.php` (PHP).

## Top level

```json
{
  "schemaVersion": 1,
  "type": "page",
  "settings": { "layout": "full-width", "hideTitle": true },
  "elements": [ /* Element[] */ ]
}
```

| Key | Type | Notes |
| --- | --- | --- |
| `schemaVersion` | int | A document with a *higher* version than the plugin supports is refused. It is never downgraded or overwritten. |
| `type` | string | `page`, or a template type (`header`, `footer`, `single`, `single-page`, `archive`, `search`, `error-404`, `home`, `popup`, `announcement`, `sidebar`, `mobile-nav`, `section`, `component`). |
| `settings` | object | Page settings, below. |
| `elements` | Element[] | Root elements. |

### `settings`

| Key | Type | Applies to |
| --- | --- | --- |
| `layout` | `default` \| `canvas` \| `full-width` | Pages. `canvas` has no theme header or footer. `full-width` removes the theme's content width. |
| `hideTitle` | bool | Pages |
| `bodyClass` | string | Pages (sanitised class list) |
| `pageStyle` | StyleMap | Styles on the document root (`.avb-doc-{id}`) |
| `previewPostId` | int | Templates: the post used for dynamic previews in the editor |
| `sticky` | bool | Header templates |
| `dismissible` | bool | Announcement templates |
| `popup` | object | Popup templates: `trigger` (`load`, `delay`, `scroll`, `exit`, `click`), `delay`, `scroll`, `frequency` (`always`, `session`, `days`, `once`), `days`, `position`, `width`, `overlay`, `closeOnOverlay`, `showClose`, `label` |

## Element

```json
{
  "id": "aB3dE6gH",
  "type": "heading",
  "name": "Hero title",
  "props": { "text": "Hello", "tag": "h1" },
  "style": {
    "desktop": { "fontSize": "48px", "color": "var(--avb-color-primary)" },
    "mobile": { "fontSize": "28px" },
    "hover": { "color": "#b91c1c" }
  },
  "advanced": { "hideOn": ["mobile"], "cssClasses": "hero", "animation": { "type": "fade-up", "duration": 600, "delay": 0 } },
  "dynamic": { "text": { "tag": "post_title", "fallback": "Untitled" } },
  "locked": false,
  "hidden": false,
  "children": []
}
```

| Key | Rules |
| --- | --- |
| `id` | `^[A-Za-z0-9_-]{4,32}$`, unique within the document. Invalid or duplicate IDs are regenerated on load and on save; they are never silently merged. The ID is stable for the life of the element and is used for the CSS selector `.avb-el-{id}`, form identity and anchors. |
| `type` | A registered widget type (`^[a-z][a-z0-9-]{1,48}$`). **Unknown types are preserved unchanged**, for example when a widget's plugin is deactivated, and render nothing. |
| `props` | Content settings, validated against the widget's controls on save (see the table below). |
| `style` | `desktop` \| `laptop` \| `tablet` \| `mobile` \| `hover` → `{ property: value }`. Values are strings and are validated per property type (`length`, `spacing`, `color`, `number`, `enum`, `image`, `gradient`, `shadow`, …). Invalid values are dropped. Keys are either global style properties (`Properties::all()`) or the widget's CSS-mapped controls. |
| `advanced` | `cssId`, `cssClasses`, `hideOn` (devices), `animation`, `hoverEffect`, `conditions` (`login`, `roles`, `from`, `to`), `click` (`popup`, `scroll` or `toggle` plus `target`), `ariaLabel`. |
| `dynamic` | Map of prop key to `{ tag, settings?, fallback? }`. `custom_field` only reads non-protected meta (keys not starting with `_`), unless allowed by the `avb/dynamic/meta_allowed` filter. |
| `locked` | When set, the editor refuses to move or delete the element. |
| `hidden` | When set, the element is not rendered on the frontend and appears faded in the editor. |
| `children` | Present on containers (and on any element that had children, to avoid data loss). |

**Responsive cascade.** Styles are desktop-first:

- desktop: no media query;
- laptop: `max-width: laptop`;
- tablet: `max-width: tablet`;
- mobile: `max-width: mobile`.

The defaults are 1366, 1024 and 767 px; they are configurable and must be strictly decreasing. `hideOn` uses exclusive ranges per device.

**Boxed containers.** With `props.contentWidth: "boxed"`, layout keys (`display`, `flex*`, `grid*`, `gap`, `align*`, `justify*`) apply to the inner `.avb-container-inner` wrapper. Box keys (padding, background, border) stay on the outer element.

### Prop validation by control type

| Control type | Stored | Validation |
| --- | --- | --- |
| `text`, `textarea`, `select`, `date`, `icon` | string | Text is sanitised; `select` must be one of the options |
| `richtext` | HTML string | `wp_kses_post` |
| `html` | HTML string | `wp_kses_post`, unless the saving user has `unfiltered_html`. **Imports never keep unfiltered HTML.** |
| `number` | number | Clamped to `min` and `max` |
| `toggle` | bool | |
| `link` | `{url,newTab,nofollow}` | Allowed schemes: http, https, mailto, tel, `#anchor`, relative paths |
| `media` / `gallery` | `{id,url,alt}` (or a list of them) | The ID must be an attachment; the URL must be http(s) |
| `repeater` | list of objects | Each field is validated with its own control rules; the number of items is capped |
| `query` | object | Post type, taxonomy terms, order and count are bounded |
| `menu`, `template` | int | |

## Limits

| Limit | Value |
| --- | --- |
| Encoded size | 4 MiB |
| Nesting depth | 24 |
| Elements | 5000 |

A save that exceeds any limit is **refused** (HTTP 400). The stored copy stays unchanged, and the editor keeps the unsaved document and its local recovery copy, so nothing is truncated silently. An import skips over-limit templates and reports them.

When *loading* a stored document that somehow exceeds a limit (for example legacy data or a direct meta write), the editor drops the excess and shows a warning.

## Migrations

`Migrator::migrate()` (PHP) and `migrate()` in `src/engine/document.ts` (TS) upgrade older documents step by step on load. The editor saves the upgraded document on the next save.

- **v0 → v1:** `content` → `elements`, and each element's `settings` → `props`.

To add a migration:

1. Bump `SCHEMA_VERSION` in both languages.
2. Add the step in both migrators.
3. Add a unit test in `tests/php/Unit/DocumentTest.php` and in `tests/js/document.test.ts`.

## Storage

| Meta key | Purpose |
| --- | --- |
| `_avb_document` | The document (JSON, slashed for `update_post_meta`) |
| `_avb_enabled` | `1` when the builder controls the post's content |
| `_avb_version` | Incremented on every save; used for optimistic locking (`baseVersion` → HTTP 409) |
| `_avb_autosave_{userId}` | Per-user autosave `{document, baseVersion, time}`; never overwrites the saved document |
| `post_content` | Plain-HTML fallback (`<!-- avb:fallback -->`), so content survives if the plugin is disabled |

Revisions copy `_avb_document`. Restoring a revision in the editor is an undoable step.
