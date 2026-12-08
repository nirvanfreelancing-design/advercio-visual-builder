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
 * Featured image of the current post.
 */
final class FeaturedImage extends Widget {
	public function type(): string {
		return 'featured-image';
	}
	public function title(): string {
		return __( 'Featured Image', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'camera';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'size', 'type' => 'select', 'label' => __( 'Image size', 'advercio-visual-builder' ), 'default' => 'large', 'options' => array( 'medium' => __( 'Medium', 'advercio-visual-builder' ), 'large' => __( 'Large', 'advercio-visual-builder' ), 'full' => __( 'Full', 'advercio-visual-builder' ) ) ),
			array( 'key' => 'caption', 'type' => 'toggle', 'label' => __( 'Show caption', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'fallback', 'type' => 'media', 'label' => __( 'Fallback image', 'advercio-visual-builder' ) ),
			self::css_control( 'ratio', __( 'Aspect ratio', 'advercio-visual-builder' ), 'select', 'img', 'aspect-ratio', 'ratio', 'image', array( 'auto', '16/9', '4/3', '3/2', '1/1' ) ),
			self::css_control( 'radius', __( 'Radius', 'advercio-visual-builder' ), 'length', 'img', 'border-radius', 'spacing', 'image' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$size = (string) ( $props['size'] ?? 'large' );
		if ( $ctx->post_id && has_post_thumbnail( $ctx->post_id ) ) {
			$id      = (int) get_post_thumbnail_id( $ctx->post_id );
			$img     = wp_get_attachment_image( $id, $size, false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'class' => 'avb-featured-img' ) );
			$caption = ! empty( $props['caption'] ) ? wp_get_attachment_caption( $id ) : '';
			return '<figure class="avb-figure">' . $img . ( $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>';
		}
		$fallback = $this->image_html( $props['fallback'] ?? null, $size );
		if ( '' !== $fallback ) {
			return '<figure class="avb-figure">' . $fallback . '</figure>';
		}
		return $ctx->is_preview() ? '<div class="avb-placeholder avb-placeholder--image">' . esc_html__( 'Featured image', 'advercio-visual-builder' ) . '</div>' : '';
	}
}
