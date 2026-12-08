# Security

## Reporting a vulnerability

Please report privately through GitHub's **Security → Report a vulnerability** on this repository, not in a public issue. Include the steps to reproduce and the affected version.

## Threat model and protections

| Threat | Protection |
| --- | --- |
| **Unauthorised REST access** | Every route has a capability check. Documents need `edit_post` on that post. Templates and conditions need `edit_pages` and `edit_theme_options`. Global styles need `edit_theme_options`. Template delete needs `delete_post`. All requests need the `wp_rest` nonce, which the editor refreshes when it expires. |
| **Publishing beyond one's role** | A contributor's publish request is stored as `pending`. Status changes go through `current_user_can( 'publish_posts' )`. |
| **Stored XSS through content** | Every prop is validated by control type on save. Rich text uses `wp_kses_post`. Links allow only http(s), mailto, tel, anchors and relative URLs. Output is escaped in `render()`. |
| **XSS through the HTML widget** | Raw HTML only for users with `unfiltered_html` (single-site admins and editors by default; on multisite only super admins, tested in `MultisiteTest`). Everyone else gets `wp_kses_post`. |
| **CSS injection** | Every style value must match a per-type pattern. `;{}<>\`, comments, `expression`, `javascript:`, `@import`, `url()` (except http(s) images) and non-`--avb-` `var()` are rejected. Validation runs when the document is saved **and again in the PHP compiler**, so a document that bypassed the sanitiser cannot inject CSS. The TS compiler applies the same rules in the editor. |
| **Malicious template packages** | Imports are data only. No PHP or JS from a package is ever executed. Scripts are stripped even for administrators. Imports become new **drafts** (nothing is overwritten) with regenerated IDs. Size, count and format version are bounded. See TEMPLATE_FORMAT.md. |
| **Shortcode widget** | Runs `do_shortcode()` like post content does, so it has the same trust level as an author writing shortcodes in a post. |
| **Information disclosure through dynamic tags** | `custom_field` reads only non-protected meta (keys not starting with `_`) unless a key is explicitly allowed through `avb/dynamic/meta_allowed`. Post tags respect `read_post` and password protection. |
| **Form spam and abuse** | The form definition is read from the stored, published document, never from the request. Defences: a honeypot field, a minimum fill time of 2 s (a missing timestamp counts as a bot), and rate limiting of 5 submissions per 60 s per client. Bots get a silent "success". Values are validated against the field types and options. Submissions are stored as `private` posts; mail uses `wp_mail` with sanitised headers. |
| **Lost or overwritten work** | Optimistic locking: a stale `baseVersion` gets 409 and a conflict dialog, never a silent overwrite. Other safeguards: per-user autosave, a local recovery copy, revisions, undoable restores, and refusal (instead of truncation) when a document exceeds the limits. |
| **Denial of service through huge documents** | Limits of 4 MiB, 24 nesting levels and 5000 elements. Imports are limited to 50 templates and 8 MiB. Preview render requests are batched and capped. |
| **Secrets in distributed code** | The update token is read only from the `AVB_UPDATE_TOKEN` constant in `wp-config.php`. `scripts/package.mjs` scans the release ZIP for token and key patterns and fails if it finds any. |
| **Third-party embeds** | Videos load only after a click (a facade), from youtube-nocookie.com and player.vimeo.com only. The map widget (a keyless Google Maps embed) is **click-to-load by default**. Until the visitor presses *Load map*, the page contains only a notice and a link, and nothing is requested from Google; the frontend script accepts only `https://maps.google.com/maps?` URLs for the frame. Without JavaScript the link opens Google Maps in a new tab. Editors can turn the step off per widget (*Ask before loading Google Maps*), and a consent manager can skip it with the `avb/map/require_consent` filter. |

## Tests covering security

These run against real WordPress (`tests/php/Integration`):

- **SanitizerTest:** XSS, the HTML widget capability, links, styles, depth, dynamic bindings, protected meta.
- **LibraryTest:** imports never keep scripts, never overwrite, reject foreign or future packages.
- **FormHandlerTest:** honeypot, minimum time, rate limit, unpublished forms.
- **RestPermissionsTest:** anonymous, subscriber, author and contributor access, 409 conflicts, refusal of over-limit documents.

The style parity fixture also includes hostile CSS values, which both compilers must drop.
