<?php
/**
 * Base class for all widgets (including the container).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets;

use Advercio\VisualBuilder\Render\RenderContext;

defined( 'ABSPATH' ) || exit;

/**
 * A widget declares its identity, controls (schema + defaults) and server renderer.
 * The editor builds its properties panel from the exported control schema.
 */
abstract class Widget {

	/**
	 * Unique widget type identifier (lowercase, dash separated).
	 */
	abstract public function type(): string;

	/**
	 * Human readable title.
	 */
	abstract public function title(): string;

	/**
	 * Render the widget inner HTML. Output MUST be escaped.
	 *
	 * @param array<string, mixed> $props   Sanitised props merged with defaults.
	 * @param array<string, mixed> $element Full element node.
	 * @param RenderContext        $ctx     Render context.
	 */
	abstract public function render( array $props, array $element, RenderContext $ctx ): string;

	/**
	 * Category: layout, basic, advanced, news, theme, form.
	 */
	public function category(): string {
		return 'basic';
	}

	/**
	 * Editor icon key (see Icons).
	 */
	public function icon(): string {
		return 'star';
	}

	/**
	 * Search keywords.
	 *
	 * @return array<int, string>
	 */
	public function keywords(): array {
		return array();
	}

	/**
	 * Whether the widget accepts child elements.
	 */
	public function is_container(): bool {
		return false;
	}

	/**
	 * HTML tag for the element wrapper.
	 *
	 * @param array<string, mixed> $props Props.
	 */
	public function wrapper_tag( array $props ): string {
		unset( $props );
		return 'div';
	}

	/**
	 * Extra wrapper attributes (already escaped), e.g. href for linked containers.
	 *
	 * @param array<string, mixed> $props Props.
	 */
	public function wrapper_attrs( array $props ): string {
		unset( $props );
		return '';
	}

	/**
	 * Control definitions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function controls(): array {
		return array();
	}

	/**
	 * Default wrapper style applied when the widget is inserted.
	 *
	 * @return array<string, array<string, string>>
	 */
	public function default_style(): array {
		return array();
	}

	/**
	 * Frontend runtime features needed (e.g. 'tabs', 'carousel').
	 *
	 * @return array<int, string>
	 */
	public function scripts(): array {
		return array();
	}

	/**
	 * How the editor previews this widget: 'client' (React renderer) or 'server'.
	 */
	public function preview(): string {
		return 'server';
	}

	/**
	 * Schema exported to the editor.
	 *
	 * @return array<string, mixed>
	 */
	public function to_schema(): array {
		return array(
			'type'         => $this->type(),
			'title'        => $this->title(),
			'category'     => $this->category(),
			'icon'         => $this->icon(),
			'keywords'     => $this->keywords(),
			'isContainer'  => $this->is_container(),
			'controls'     => $this->controls(),
			'defaultStyle' => (object) $this->default_style(),
			'preview'      => $this->preview(),
		);
	}

	/**
	 * Helper: build a link attribute string from a link object.
	 *
	 * @param mixed $link Link object.
	 */
	protected function link_attrs( $link ): string {
		if ( ! is_array( $link ) || empty( $link['url'] ) ) {
			return '';
		}
		$url   = (string) $link['url'];
		$attrs = ' href="' . ( '#' === $url[0] ? esc_attr( $url ) : esc_url( $url ) ) . '"';
		$rel   = array();
		if ( ! empty( $link['newTab'] ) ) {
			$attrs .= ' target="_blank"';
			$rel[]  = 'noopener';
		}
		if ( ! empty( $link['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		if ( $rel ) {
			$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
		}
		return $attrs;
	}

	/**
	 * Helper: render an image from a media object with responsive attributes.
	 *
	 * @param mixed                $media Media object.
	 * @param string               $size  Registered image size.
	 * @param array<string, mixed> $attr  Extra attributes.
	 */
	protected function image_html( $media, string $size = 'large', array $attr = array() ): string {
		if ( ! is_array( $media ) ) {
			return '';
		}
		$attr = array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), $attr );
		if ( isset( $media['alt'] ) && '' !== $media['alt'] ) {
			$attr['alt'] = $media['alt'];
		}
		if ( ! empty( $media['id'] ) && function_exists( 'wp_get_attachment_image' ) ) {
			$html = wp_get_attachment_image( (int) $media['id'], $size, false, $attr );
			if ( $html ) {
				return $html;
			}
		}
		if ( empty( $media['url'] ) ) {
			return '';
		}
		$out = '<img src="' . esc_url( $media['url'] ) . '"';
		if ( ! isset( $attr['alt'] ) ) {
			$attr['alt'] = '';
		}
		foreach ( $attr as $k => $v ) {
			$out .= ' ' . esc_attr( (string) $k ) . '="' . esc_attr( (string) $v ) . '"';
		}
		return $out . '>';
	}

	/**
	 * Helper: allowed heading/text tag.
	 *
	 * @param mixed              $tag     Requested tag.
	 * @param array<int, string> $allowed Allowed tags.
	 * @param string             $fallback Fallback tag.
	 */
	protected function tag( $tag, array $allowed, string $fallback ): string {
		return is_string( $tag ) && in_array( $tag, $allowed, true ) ? $tag : $fallback;
	}

	/**
	 * Common control: alignment style control mapped to text-align.
	 *
	 * @param string $selector CSS selector relative to the wrapper.
	 * @return array<string, mixed>
	 */
	protected static function align_control( string $selector = '' ): array {
		return array(
			'key'     => 'align',
			'type'    => 'align',
			'label'   => __( 'Alignment', 'advercio-visual-builder' ),
			'tab'     => 'style',
			'section' => 'content',
			'css'     => array( 'selector' => $selector, 'property' => 'text-align', 'type' => 'enum', 'enum' => array( 'left', 'center', 'right', 'justify' ) ),
		);
	}

	/**
	 * Common control: a CSS-mapped style control.
	 *
	 * @param string             $key      Control key.
	 * @param string             $label    Label.
	 * @param string             $type     Editor control type (color, length, select...).
	 * @param string             $selector Selector relative to wrapper ('' = wrapper).
	 * @param string             $property CSS property.
	 * @param string             $vtype    Value type for validation.
	 * @param string             $section  Panel section.
	 * @param array<int, string> $enum     Enum values.
	 * @return array<string, mixed>
	 */
	protected static function css_control( string $key, string $label, string $type, string $selector, string $property, string $vtype, string $section = 'style', array $enum = array() ): array {
		$css = array( 'selector' => $selector, 'property' => $property, 'type' => $vtype );
		if ( $enum ) {
			$css['enum'] = $enum;
		}
		return array(
			'key'     => $key,
			'type'    => $type,
			'label'   => $label,
			'tab'     => 'style',
			'section' => $section,
			'css'     => $css,
		);
	}
}
