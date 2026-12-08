<?php
/**
 * Basic widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Basic;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;

/**
 * Button widget.
 */
final class Button extends Widget {
	public function type(): string {
		return 'button';
	}
	public function title(): string {
		return __( 'Button', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'arrow-right';
	}
	public function keywords(): array {
		return array( 'cta', 'link', 'action' );
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'text', 'type' => 'text', 'label' => __( 'Text', 'advercio-visual-builder' ), 'default' => __( 'Click here', 'advercio-visual-builder' ), 'dynamic' => true, 'inline' => true ),
			array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Link', 'advercio-visual-builder' ), 'default' => array( 'url' => '#', 'newTab' => false, 'nofollow' => false ), 'dynamic' => true ),
			array( 'key' => 'icon', 'type' => 'icon', 'label' => __( 'Icon', 'advercio-visual-builder' ) ),
			array( 'key' => 'iconPosition', 'type' => 'select', 'label' => __( 'Icon position', 'advercio-visual-builder' ), 'default' => 'after', 'options' => array( 'before' => __( 'Before', 'advercio-visual-builder' ), 'after' => __( 'After', 'advercio-visual-builder' ) ) ),
			array( 'key' => 'variant', 'type' => 'select', 'label' => __( 'Style', 'advercio-visual-builder' ), 'default' => 'primary', 'options' => array( 'primary' => __( 'Primary', 'advercio-visual-builder' ), 'outline' => __( 'Outline', 'advercio-visual-builder' ), 'ghost' => __( 'Text', 'advercio-visual-builder' ) ) ),
			self::align_control(),
			self::css_control( 'btnBg', __( 'Background', 'advercio-visual-builder' ), 'color', '.avb-button', 'background-color', 'color', 'button' ),
			self::css_control( 'btnColor', __( 'Text color', 'advercio-visual-builder' ), 'color', '.avb-button', 'color', 'color', 'button' ),
			self::css_control( 'btnBorderColor', __( 'Border color', 'advercio-visual-builder' ), 'color', '.avb-button', 'border-color', 'color', 'button' ),
			self::css_control( 'btnPadding', __( 'Padding', 'advercio-visual-builder' ), 'spacing', '.avb-button', 'padding', 'spacing', 'button' ),
			self::css_control( 'btnRadius', __( 'Radius', 'advercio-visual-builder' ), 'length', '.avb-button', 'border-radius', 'spacing', 'button' ),
			self::css_control( 'btnFontSize', __( 'Font size', 'advercio-visual-builder' ), 'length', '.avb-button', 'font-size', 'length', 'button' ),
			self::css_control( 'btnWidth', __( 'Width', 'advercio-visual-builder' ), 'length', '.avb-button', 'width', 'length', 'button' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$text = (string) ( $props['text'] ?? '' );
		$icon = Icons::svg( (string) ( $props['icon'] ?? '' ) );
		$body = '<span class="avb-button-text">' . esc_html( $text ) . '</span>';
		$body = 'before' === ( $props['iconPosition'] ?? 'after' ) ? $icon . $body : $body . $icon;
		$cls  = 'avb-button avb-button--' . sanitize_html_class( (string) ( $props['variant'] ?? 'primary' ) );
		$link = $this->link_attrs( $props['link'] ?? null );
		if ( '' === $link ) {
			return '<span class="' . esc_attr( $cls ) . '">' . $body . '</span>';
		}
		return '<a class="' . esc_attr( $cls ) . '"' . $link . '>' . $body . '</a>';
	}
}
