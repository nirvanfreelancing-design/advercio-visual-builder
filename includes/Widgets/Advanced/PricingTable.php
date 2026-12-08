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
 * Pricing table.
 */
final class PricingTable extends Widget {
	public function type(): string {
		return 'pricing-table';
	}
	public function title(): string {
		return __( 'Pricing Table', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'star';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Plan name', 'advercio-visual-builder' ), 'default' => __( 'Professional', 'advercio-visual-builder' ) ),
			array( 'key' => 'price', 'type' => 'text', 'label' => __( 'Price', 'advercio-visual-builder' ), 'default' => '49' ),
			array( 'key' => 'currency', 'type' => 'text', 'label' => __( 'Currency', 'advercio-visual-builder' ), 'default' => '$' ),
			array( 'key' => 'period', 'type' => 'text', 'label' => __( 'Period', 'advercio-visual-builder' ), 'default' => __( '/month', 'advercio-visual-builder' ) ),
			array( 'key' => 'badge', 'type' => 'text', 'label' => __( 'Badge', 'advercio-visual-builder' ), 'default' => __( 'Popular', 'advercio-visual-builder' ) ),
			array(
				'key'        => 'features',
				'type'       => 'repeater',
				'label'      => __( 'Features', 'advercio-visual-builder' ),
				'titleField' => 'text',
				'fields'     => array(
					array( 'key' => 'text', 'type' => 'text', 'label' => __( 'Feature', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'included', 'type' => 'toggle', 'label' => __( 'Included', 'advercio-visual-builder' ), 'default' => true ),
				),
				'default'    => array(
					array( '_id' => 'f1', 'text' => __( 'Unlimited pages', 'advercio-visual-builder' ), 'included' => true ),
					array( '_id' => 'f2', 'text' => __( 'Theme Builder', 'advercio-visual-builder' ), 'included' => true ),
					array( '_id' => 'f3', 'text' => __( 'Priority support', 'advercio-visual-builder' ), 'included' => false ),
				),
			),
			array( 'key' => 'buttonText', 'type' => 'text', 'label' => __( 'Button text', 'advercio-visual-builder' ), 'default' => __( 'Get started', 'advercio-visual-builder' ) ),
			array( 'key' => 'buttonLink', 'type' => 'link', 'label' => __( 'Button link', 'advercio-visual-builder' ), 'default' => array( 'url' => '#', 'newTab' => false, 'nofollow' => false ) ),
			self::css_control( 'accent', __( 'Accent color', 'advercio-visual-builder' ), 'color', '', '--avb-accent', 'color', 'card' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$features = '';
		foreach ( (array) ( $props['features'] ?? array() ) as $f ) {
			$inc       = ! empty( $f['included'] );
			$features .= '<li class="' . ( $inc ? 'is-included' : 'is-excluded' ) . '">' . Icons::svg( $inc ? 'check' : 'x' ) . '<span>' . esc_html( (string) ( $f['text'] ?? '' ) ) . '</span>' . ( $inc ? '' : '<span class="screen-reader-text">' . esc_html__( '(not included)', 'advercio-visual-builder' ) . '</span>' ) . '</li>';
		}
		$badge = (string) ( $props['badge'] ?? '' );
		return '<div class="avb-pricing-card">' . ( '' !== $badge ? '<span class="avb-badge">' . esc_html( $badge ) . '</span>' : '' ) . '<h3 class="avb-pricing-title">' . esc_html( (string) ( $props['title'] ?? '' ) ) . '</h3><div class="avb-pricing-price"><span class="avb-currency">' . esc_html( (string) ( $props['currency'] ?? '' ) ) . '</span><strong>' . esc_html( (string) ( $props['price'] ?? '' ) ) . '</strong><span class="avb-period">' . esc_html( (string) ( $props['period'] ?? '' ) ) . '</span></div><ul class="avb-pricing-features">' . $features . '</ul><a class="avb-button avb-button--primary"' . $this->link_attrs( $props['buttonLink'] ?? array( 'url' => '#' ) ) . '><span class="avb-button-text">' . esc_html( (string) ( $props['buttonText'] ?? '' ) ) . '</span></a></div>';
	}
}
