# Installation

## From a release ZIP

1. Download `advercio-visual-builder.zip` from a GitHub release.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, then upload and activate it.
3. Open **Advercio** in the admin menu. Use **New page with Advercio** to start, or click **Edit with Advercio** on any page or post.

The ZIP contains the built assets and the Plugin Update Checker. No Composer or Node is needed on the server.

## From source (development)

```bash
git clone https://github.com/nirvanfreelancing-design/advercio-visual-builder.git
cd advercio-visual-builder
composer install
npm ci
npm run build
```

Symlink or copy the folder into `wp-content/plugins/`, then activate it. `npm run watch` rebuilds on change.

Build a release ZIP locally (output in `dist/`):

```bash
node scripts/package.mjs --build
```

## Updates

Updates come from GitHub releases through the Plugin Update Checker. The release asset must be named `advercio-visual-builder.zip`.

| Setting | Where | Purpose |
| --- | --- | --- |
| `AVB_UPDATE_TOKEN` | `wp-config.php` constant | Optional GitHub token, only needed if the repository is private. **Never** commit it or put it in the plugin. |
| `avb/updates/enabled` | filter | Return `false` to disable update checks. |
| `avb/updates/repository` | filter | Use a different repository URL (for example a fork). |

## Configuration

- **Global styles:** colours, fonts, boxed width and breakpoints. Open the editor's left panel → *Global styles*. This needs the `edit_theme_options` capability.
- **Supported post types:** pages and posts by default. Change them with the `avb/supported_post_types` filter.
- **Theme Builder:** Advercio → *Theme Builder*. Create a template, then set its conditions and priority.

## Multisite

Network-activate the plugin from *Network Admin → Plugins*: every existing site is set up, and sites created later are set up automatically. Settings, documents and templates are per site. On a network only super admins have `unfiltered_html`, so the HTML widget keeps scripts only for them; site administrators get filtered HTML.

## Uninstall

Deleting the plugin from the Plugins screen runs `uninstall.php`, which removes the plugin's options. On a multisite network it does this for every site.

- By default, page documents, templates and form submissions are **kept**. Each builder page also keeps a plain-HTML fallback in `post_content`, so pages do not go blank.
- To remove all data as well, define `AVB_REMOVE_ALL_DATA` as `true` in `wp-config.php` before deleting. This removes every `_avb_*` meta, all templates and all submissions, and it is irreversible.
