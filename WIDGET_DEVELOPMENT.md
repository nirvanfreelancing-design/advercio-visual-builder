# Widget development

A widget is a PHP class that declares its controls and renders HTML. The editor UI is generated from the controls, so a third-party widget needs **no JavaScript**. By default it previews in the editor through the server renderer.

## Minimal widget

```php
<?php
use Advercio\VisualBuilder\Widgets\Widget;
use Advercio\VisualBuilder\Render\RenderContext;

final class My_Quote_Widget extends Widget {
	public function type(): string { return 'my-quote'; }            // ^[a-z][a-z0-9-]{1,48}$, unique; prefix it
	public function title(): string { return __( 'Quote', 'my-plugin' ); }
	public function category(): string { return 'basic'; }          // basic | advanced | news | theme | layout | form
	public function icon(): string { return 'quote'; }              // an Advercio icon slug
	public function keywords(): array { return array( 'citation', 'उद्धरण' ); }

	public function controls(): array {
		return array(
			array( 'key' => 'quote', 'type' => 'textarea', 'label' => __( 'Quote', 'my-plugin' ), 'default' => '', 'dynamic' => true ),
			array( 'key' => 'cite', 'type' => 'text', 'label' => __( 'Source', 'my-plugin' ) ),
			array( 'key' => 'showCite', 'type' => 'toggle', 'label' => __( 'Show source', 'my-plugin' ), 'default' => true ),
			// A style control: stored in element.style[device], compiled to CSS (not a prop).
			self::css_control( 'quoteColor', __( 'Quote colour', 'my-plugin' ), 'color', 'blockquote', 'color', 'color', 'quote' ),
		);
	}

	public function render( array $props, array $element, RenderContext $ctx ): string {
		$out = '<blockquote>' . esc_html( (string) ( $props['quote'] ?? '' ) ) . '</blockquote>';
		if ( ! empty( $props['showCite'] ) && '' !== ( $props['cite'] ?? '' ) ) {
			$out .= '<cite>' . esc_html( $props['cite'] ) . '</cite>';
		}
		return $out;
	}
}

add_action( 'avb/register_widgets', static function ( $registry ) {
	$registry->register( new My_Quote_Widget() );
} );
```

The renderer wraps the output in `<div class="avb-el avb-el-{id} avb-w-my-quote">`, so do not add your own outer wrapper. Style the widget with `.avb-w-my-quote …` in your own stylesheet.

## Rules for `render()`

- **Escape everything.** `$props` are validated against your controls, but treat them as untrusted when printing: use `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`.
- **No side effects.** `render()` runs in the editor preview (`$ctx->is_preview()` is true), in REST requests and on the frontend. Never write data, send mail or redirect.
- Use the helpers `link_attrs( $link )`, `image_html( $media, $size )` and `tag( $tag, $allowed, $fallback )`.
- Containers return `true` from `is_container()` and output `$ctx->children( $element )` wherever the children belong.
- If you need a frontend behaviour from the bundled runtime, call `$ctx->need( 'tabs' )` (or return it from `scripts()`). The features are `tabs`, `accordion`, `carousel`, `ticker`, `counter`, `countdown`, `video`, `lightbox`, `nav`, `form`. `frontend.js` is only loaded on pages that need it.
- Your own scripts must be progressive enhancement: the widget must make sense without JavaScript. Initialise from `AVBFrontend` markup or your own `DOMContentLoaded` handler, and be idempotent, because server previews are initialised again on every update.

## Control reference

Common keys: `key`, `type`, `label`, `default`, `section` (groups controls in a collapsible panel), `tab` (`content` by default; style controls go to `style`), `help`, `placeholder`, `condition`, `dynamic` (allow dynamic tags), `inline` (editable on the canvas — client-rendered widgets only).

| `type` | Value | Extra keys |
| --- | --- | --- |
| `text`, `textarea` | string | `placeholder` |
| `richtext` | HTML (`wp_kses_post`) | |
| `html` | HTML; unfiltered only for users with `unfiltered_html` | |
| `number` | number | `min`, `max` |
| `select` | one of the option keys | `options` (`value => label`) |
| `toggle` | bool | |
| `link` | `{url,newTab,nofollow}` | |
| `media` | `{id,url,alt}` | `mediaType` (`image`, `video`, `audio`) |
| `gallery` | list of media | |
| `color` | string | |
| `icon` | icon slug | |
| `date` | ISO date-time | |
| `menu` | nav menu ID | |
| `template` | template ID | `templateTypes` |
| `query` | posts query object | |
| `repeater` | list of objects | `fields` (controls), `titleField`, `max` |

`condition` shows a control only when other props match: `array( 'layout' => 'grid' )`, `array( 'layout' => array( 'grid', 'list' ) )`, `array( 'image' => '!empty' )`.

**CSS-mapped controls.** `css_control( $key, $label, $editor_type, $selector, $property, $value_type, $section, $enum )` stores the value per device in `element.style`, validates it with `$value_type` (`length`, `color`, `spacing`, `number`, `enum`, …) and compiles it to `.avb-el-{id} {selector} { property: value }`. `$selector` is relative to the wrapper; `''` targets the wrapper itself. `align_control( $selector )` is a shortcut for text alignment.

## Built-in widgets with instant previews

The bundled basic widgets also have a React renderer in `src/editor/renderers.tsx`, which gives instant previews and inline editing. Such a renderer must produce the **same markup** as the PHP `render()`. Return `'client'` from `preview()` only if you also ship a renderer. Third-party widgets should keep the default `'server'`.

## Config-driven news widgets

Most news widgets are entries in `includes/Widgets/Library.php` handled by `News/NewsWidget.php`: layout, query defaults, visible meta and so on. To add a variant, add an entry; there is no need to write a new class. Queries go through `News/PostsQuery.php`, which bounds counts and validates taxonomies. The `avb/posts/query_args` filter lets integrations adjust them.

## Testing a widget

- Add a case to `tests/php/Integration/RenderTest.php` (escaping, required markup).
- If the widget has CSS-mapped controls, add a case to `tests/fixtures/style-parity.cases.json`, then regenerate the fixture (see TESTING.md).
- If it is interactive, add an e2e step in `tests/e2e/widgets-frontend.spec.ts`.
