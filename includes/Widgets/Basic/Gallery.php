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
 * Image gallery (grid) with optional lightbox.
 */
final class Gallery extends Widget {
	public function type(): string {
		return 'gallery';
	}
	public function title(): string {
		return __( 'Gallery', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'camera';
	}
	public function keywords(): array {
		return array( 'images', 'photos', 'grid', 'lightbox' );
	}
	public function scripts(): array {
		return array( 'lightbox' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'images', 'type' => 'gallery', 'label' => __( 'Images', 'advercio-visual-builder' ), 'default' => array() ),
			array( 'key' => 'size', 'type' => 'select', 'label' => __( 'Image size', 'advercio-visual-builder' ), 'default' => 'medium_large', 'options' => array( 'thumbnail' => __( 'Thumbnail', 'advercio-visual-builder' ), 'medium' => __( 'Medium', 'advercio-visual-builder' ), 'medium_large' => __( 'Medium large', 'advercio-visual-builder' ), 'large' => __( 'Large', 'advercio-visual-builder' ) ) ),
			array( 'key' => 'lightbox', 'type' => 'toggle', 'label' => __( 'Open in lightbox', 'advercio-visual-builder' ), 'default' => true ),
			self::css_control( 'columns', __( 'Columns', 'advercio-visual-builder' ), 'number', '.avb-gallery-grid', '--avb-columns', 'integer', 'layout' ),
			self::css_control( 'gap', __( 'Gap', 'advercio-visual-builder' ), 'length', '.avb-gallery-grid', 'gap', 'length', 'layout' ),
			self::css_control( 'ratio', __( 'Aspect ratio', 'advercio-visual-builder' ), 'select', '.avb-gallery-grid img', 'aspect-ratio', 'ratio', 'layout', array( 'auto', '1/1', '4/3', '3/2', '16/9' ) ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$images = (array) ( $props['images'] ?? array() );
		if ( ! $images ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Add images to the gallery', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$out = '<div class="avb-gallery-grid">';
		foreach ( $images as $img ) {
			$tag = $this->image_html( $img, (string) ( $props['size'] ?? 'medium_large' ) );
			if ( '' === $tag ) {
				continue;
			}
			$full = ! empty( $img['id'] ) ? wp_get_attachment_image_url( (int) $img['id'], 'full' ) : ( $img['url'] ?? '' );
			$out .= ! empty( $props['lightbox'] ) && $full ? '<a class="avb-gallery-item" href="' . esc_url( (string) $full ) . '" data-avb-lightbox="' . esc_attr( (string) $element['id'] ) . '">' . $tag . '</a>' : '<div class="avb-gallery-item">' . $tag . '</div>';
		}
		return $out . '</div>';
	}
}
