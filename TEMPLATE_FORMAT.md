# Template package format

Templates, theme parts and components are exported and imported as a single JSON file.

```json
{
  "format": "advercio-visual-builder-template",
  "formatVersion": 1,
  "generator": "Advercio Visual Builder 0.3.0",
  "exportedAt": "2026-12-08T10:00:00+00:00",
  "templates": [
    {
      "title": "Main header",
      "type": "header",
      "category": "Headers",
      "conditions": [ { "type": "include", "rule": "entire_site", "ids": [] } ],
      "priority": 0,
      "document": { "schemaVersion": 1, "type": "header", "settings": {}, "elements": [] }
    }
  ]
}
```

| Field | Rules |
| --- | --- |
| `format` | Must equal `advercio-visual-builder-template`. Anything else is rejected. |
| `formatVersion` | Must be ≤ the supported version (1). A newer package is rejected with a clear error; it is never partially imported. |
| `templates` | 1–50 entries. The file may be at most 8 MiB. |
| `type` | One of the template types in [DOCUMENT_SCHEMA.md](DOCUMENT_SCHEMA.md). An entry with an unknown type is skipped and reported. |
| `conditions` | Display conditions, sanitised on import. |
| `document` | A full document. See [DOCUMENT_SCHEMA.md](DOCUMENT_SCHEMA.md). |

## Import guarantees

1. **Nothing is overwritten.** Every imported template is created as a *new* post. Existing templates and pages are never modified.
2. **Imports are drafts.** Display conditions are stored but do nothing until a person reviews and publishes the template.
3. **No code is executed.**
   - Scripts, event-handler attributes, `javascript:` URLs and PHP tags are stripped.
   - The `html` widget keeps only post-safe HTML, even when an administrator imports the file.
   - CSS values are validated against per-property patterns.
   - The package is plain data: the plugin never `eval`s or `include`s anything from it.
4. **New IDs.** All element IDs are regenerated, so importing the same package twice can never produce duplicates.
5. **Reported, not silent.** Skipped entries and sanitiser warnings are returned to the admin UI.

The guarantees are tested in `tests/php/Integration/LibraryTest.php` against real WordPress.

## Linked components

A `component` template can be inserted into any page through the `template` widget (`props.templateId`). Edits to the component show up wherever it is used. Recursion (a component including itself, directly or indirectly) is detected, and the repeated inclusion renders nothing.

## Display conditions and priority

Each condition is `{ type: include|exclude, rule, ids[] }`. For a given request:

1. Templates with **any matching exclude** are discarded (an exclusion veto).
2. Each remaining template's **specificity** is the highest score among its matching include rules. For example, `entire_site` is 10, `singular` 20, `post` 40 (90 when specific IDs are listed), `in_category` 60, `front_page` 80.
3. The winner is decided by, in order: **specificity**, then **priority** (higher first), then **last modified** (newer first), then **post ID** (higher first).

The order of the templates in the input never affects the result. Templates that tie on specificity and priority are reported as **conflicts** on the Theme Builder screen, so the outcome is never surprising.
