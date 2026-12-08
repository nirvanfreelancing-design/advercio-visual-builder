<?php
/**
 * News widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\News;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
 * Advertisement placement. Reserves space to avoid layout shift and is clearly labelled.
 */
final class AdSlot extends Widget {
	public function type(): string {
		return 'ad-slot';
	}
	public function title(): string {
		return __( 'Ad Placement', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'news';
	}
	public function icon(): string {
		return 'megaphone';
	}
	public function keywords(): array {
		return array( 'advertisement', 'banner', 'adsense', 'sponsor' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'mode', 'type' => 'select', 'label' => __( 'Ad type', 'advercio-visual-builder' ), 'default' => 'image', 'options' => array( 'image' => __( 'Image banner', 'advercio-visual-builder' ), 'code' => __( 'Ad code', 'advercio-visual-builder' ) ) ),
			array( 'key' => 'image', 'type' => 'media', 'label' => __( 'Banner image', 'advercio-visual-builder' ), 'condition' => array( 'mode' => 'image' ) ),
			array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Banner link', 'advercio-visual-builder' ), 'condition' => array( 'mode' => 'image' ) ),
			array( 'key' => 'code', 'type' => 'html', 'label' => __( 'Ad code', 'advercio-visual-builder' ), 'default' => '', 'condition' => array( 'mode' => 'code' ), 'help' => __( 'Script tags are only kept for users allowed to post unfiltered HTML.', 'advercio-visual-builder' ) ),
			array( 'key' => 'label', 'type' => 'text', 'label' => __( 'Label', 'advercio-visual-builder' ), 'default' => __( 'Advertisement', 'advercio-visual-builder' ) ),
			array( 'key' => 'slotName', 'type' => 'text', 'label' => __( 'Placement name', 'advercio-visual-builder' ), 'default' => 'leaderboard', 'help' => __( 'Exposed as data-avb-slot for ad managers.', 'advercio-visual-builder' ) ),
			self::css_control( 'reserve', __( 'Reserved height', 'advercio-visual-builder' ), 'length', '.avb-ad-inner', 'min-height', 'length', 'ad' ),
		);
	}
	public function default_style(): array {
		return array( 'desktop' => array( 'reserve' => '90px' ), 'mobile' => array( 'reserve' => '250px' ) );
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$label = (string) ( $props['label'] ?? '' );
		if ( 'code' === ( $props['mode'] ?? 'image' ) ) {
			$code  = (string) ( $props['code'] ?? '' );
			$inner = $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Ad code (rendered on the live site)', 'advercio-visual-builder' ) . '</div>' : $code;
		} else {
			$inner = $this->image_html( $props['image'] ?? null, 'full' );
			$link  = $this->link_attrs( $props['link'] ?? null );
			if ( '' !== $inner && '' !== $link ) {
				$inner = '<a' . str_replace( 'rel="', 'rel="sponsored ', $link ) . ( false === strpos( $link, 'rel=' ) ? ' rel="sponsored"' : '' ) . '>' . $inner . '</a>';
			}
			if ( '' === $inner ) {
				$inner = $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Choose a banner image', 'advercio-visual-builder' ) . '</div>' : '';
			}
		}
		if ( '' === $inner ) {
			return '';
		}
		return '<aside class="avb-ad" data-avb-slot="' . esc_attr( sanitize_key( (string) ( $props['slotName'] ?? '' ) ) ) . '" aria-label="' . esc_attr( $label ) . '">' . ( '' !== $label ? '<span class="avb-ad-label">' . esc_html( $label ) . '</span>' : '' ) . '<div class="avb-ad-inner">' . $inner . '</div></aside>';
	}
}
