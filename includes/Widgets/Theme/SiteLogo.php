<?php
/**
 * Theme Builder widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Theme;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
 * Site logo (Customizer logo, with site title fallback).
 */
final class SiteLogo extends Widget {
	public function type(): string {
		return 'site-logo';
	}
	public function title(): string {
		return __( 'Site Logo', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'home';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'image', 'type' => 'media', 'label' => __( 'Custom logo (optional)', 'advercio-visual-builder' ) ),
			self::align_control(),
			self::css_control( 'logoWidth', __( 'Width', 'advercio-visual-builder' ), 'length', 'img', 'width', 'length', 'logo' ),
			self::css_control( 'logoHeight', __( 'Max height', 'advercio-visual-builder' ), 'length', 'img', 'max-height', 'length', 'logo' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$name  = get_bloginfo( 'name' );
		$media = $props['image'] ?? null;
		if ( empty( $media['url'] ) && empty( $media['id'] ) ) {
			$logo  = (int) get_theme_mod( 'custom_logo' );
			$media = $logo ? array( 'id' => $logo, 'url' => '', 'alt' => $name ) : null;
		}
		$img = $this->image_html( $media, 'full', array( 'alt' => $name, 'loading' => 'eager', 'class' => 'avb-logo-img' ) );
		return '<a class="avb-logo-link" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . ( '' !== $img ? $img : '<span class="avb-logo-text">' . esc_html( $name ) . '</span>' ) . '</a>';
	}
}
