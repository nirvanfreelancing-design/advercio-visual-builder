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
/**
 * Call to action box.
 */
final class Cta extends Widget {
	public function type(): string {
		return 'cta';
	}
	public function title(): string {
		return __( 'Call to Action', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'megaphone';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'eyebrow', 'type' => 'text', 'label' => __( 'Eyebrow', 'advercio-visual-builder' ), 'default' => __( 'Newsletter', 'advercio-visual-builder' ) ),
			array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Title', 'advercio-visual-builder' ), 'default' => __( 'Get the day’s top stories in your inbox', 'advercio-visual-builder' ) ),
			array( 'key' => 'text', 'type' => 'textarea', 'label' => __( 'Description', 'advercio-visual-builder' ), 'default' => __( 'Join thousands of readers who start their morning with us.', 'advercio-visual-builder' ) ),
			array( 'key' => 'buttonText', 'type' => 'text', 'label' => __( 'Button text', 'advercio-visual-builder' ), 'default' => __( 'Subscribe', 'advercio-visual-builder' ) ),
			array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Button link', 'advercio-visual-builder' ), 'default' => array( 'url' => '#', 'newTab' => false, 'nofollow' => false ) ),
			array( 'key' => 'image', 'type' => 'media', 'label' => __( 'Image', 'advercio-visual-builder' ) ),
			self::align_control(),
			self::css_control( 'boxBg', __( 'Background', 'advercio-visual-builder' ), 'color', '.avb-cta-box', 'background-color', 'color', 'box' ),
			self::css_control( 'boxColor', __( 'Text color', 'advercio-visual-builder' ), 'color', '.avb-cta-box', 'color', 'color', 'box' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$img = $this->image_html( $props['image'] ?? null, 'large', array( 'class' => 'avb-cta-image' ) );
		return '<div class="avb-cta-box">' . $img . '<div class="avb-cta-body">' . ( '' !== ( $props['eyebrow'] ?? '' ) ? '<span class="avb-eyebrow">' . esc_html( $props['eyebrow'] ) . '</span>' : '' ) . '<h2 class="avb-cta-title">' . esc_html( (string) ( $props['title'] ?? '' ) ) . '</h2><p>' . esc_html( (string) ( $props['text'] ?? '' ) ) . '</p><a class="avb-button avb-button--primary"' . $this->link_attrs( $props['link'] ?? array( 'url' => '#' ) ) . '><span class="avb-button-text">' . esc_html( (string) ( $props['buttonText'] ?? '' ) ) . '</span></a></div></div>';
	}
}
