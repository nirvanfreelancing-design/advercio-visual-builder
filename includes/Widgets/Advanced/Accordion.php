<?php
/**
 * Advanced widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Advanced;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
 * Accordion built on <details>/<summary> (works without JavaScript).
 */
class Accordion extends Widget {
	public function type(): string {
		return 'accordion';
	}
	public function title(): string {
		return __( 'Accordion', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'chevron-down';
	}
	public function category(): string {
		return 'advanced';
	}
	public function keywords(): array {
		return array( 'collapse', 'faq', 'toggle' );
	}
	public function scripts(): array {
		return array( 'accordion' );
	}
	/**
	 * Whether multiple items can be open by default.
	 */
	protected function multiple_default(): bool {
		return false;
	}
	/**
	 * Whether FAQ schema is enabled by default.
	 */
	protected function faq_default(): bool {
		return false;
	}
	public function controls(): array {
		return array(
			array(
				'key'        => 'items',
				'type'       => 'repeater',
				'label'      => __( 'Items', 'advercio-visual-builder' ),
				'titleField' => 'title',
				'fields'     => array(
					array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Title', 'advercio-visual-builder' ), 'default' => __( 'Question', 'advercio-visual-builder' ) ),
					array( 'key' => 'content', 'type' => 'richtext', 'label' => __( 'Content', 'advercio-visual-builder' ), 'default' => '' ),
				),
				'default'    => array(
					array( '_id' => 'q1', 'title' => __( 'What is included?', 'advercio-visual-builder' ), 'content' => '<p>' . __( 'Everything you need to get started.', 'advercio-visual-builder' ) . '</p>' ),
					array( '_id' => 'q2', 'title' => __( 'Can I change it later?', 'advercio-visual-builder' ), 'content' => '<p>' . __( 'Yes, at any time.', 'advercio-visual-builder' ) . '</p>' ),
				),
			),
			array( 'key' => 'firstOpen', 'type' => 'toggle', 'label' => __( 'First item open', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'multiple', 'type' => 'toggle', 'label' => __( 'Allow multiple open', 'advercio-visual-builder' ), 'default' => $this->multiple_default() ),
			array( 'key' => 'faqSchema', 'type' => 'toggle', 'label' => __( 'Output FAQ structured data', 'advercio-visual-builder' ), 'default' => $this->faq_default() ),
			self::css_control( 'titleColor', __( 'Title color', 'advercio-visual-builder' ), 'color', 'summary', 'color', 'color', 'items' ),
			self::css_control( 'itemBg', __( 'Item background', 'advercio-visual-builder' ), 'color', 'details', 'background-color', 'color', 'items' ),
			self::css_control( 'itemBorder', __( 'Border color', 'advercio-visual-builder' ), 'color', 'details', 'border-color', 'color', 'items' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$out   = '<div class="avb-accordion" data-multiple="' . ( empty( $props['multiple'] ) ? '0' : '1' ) . '">';
		$faq   = array();
		foreach ( array_values( (array) ( $props['items'] ?? array() ) ) as $i => $item ) {
			$title   = (string) ( $item['title'] ?? '' );
			$content = wp_kses_post( (string) ( $item['content'] ?? '' ) );
			$open    = 0 === $i && ! empty( $props['firstOpen'] );
			$out    .= '<details' . ( $open ? ' open' : '' ) . '><summary><span>' . esc_html( $title ) . '</span>' . Icons::svg( 'chevron-down' ) . '</summary><div class="avb-accordion-content">' . $content . '</div></details>';
			$faq[]   = array(
				'@type'          => 'Question',
				'name'           => $title,
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $content ) ),
			);
		}
		$out .= '</div>';
		if ( ! empty( $props['faqSchema'] ) && $faq && ! $ctx->is_preview() ) {
			$json = wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE );
			$out .= '<script type="application/ld+json">' . $json . '</script>';
		}
		return $out;
	}
}
