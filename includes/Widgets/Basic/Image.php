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
 * Image widget.
 */
final class Image extends Widget {
	public function type(): string {
		return 'image';
	}
	public function title(): string {
		return __( 'Image', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'camera';
	}
	public function keywords(): array {
		return array( 'photo', 'picture', 'media' );
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'image', 'type' => 'media', 'label' => __( 'Image', 'advercio-visual-builder' ), 'dynamic' => true ),
			array( 'key' => 'size', 'type' => 'select', 'label' => __( 'Image size', 'advercio-visual-builder' ), 'default' => 'large', 'options' => array( 'thumbnail' => __( 'Thumbnail', 'advercio-visual-builder' ), 'medium' => __( 'Medium', 'advercio-visual-builder' ), 'large' => __( 'Large', 'advercio-visual-builder' ), 'full' => __( 'Full', 'advercio-visual-builder' ) ) ),
			array( 'key' => 'caption', 'type' => 'text', 'label' => __( 'Caption', 'advercio-visual-builder' ), 'dynamic' => true ),
			array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Link', 'advercio-visual-builder' ), 'dynamic' => true ),
			array( 'key' => 'lazy', 'type' => 'toggle', 'label' => __( 'Lazy load', 'advercio-visual-builder' ), 'default' => true, 'help' => __( 'Disable for the first image visible on screen (improves LCP).', 'advercio-visual-builder' ) ),
			self::align_control(),
			self::css_control( 'imgWidth', __( 'Image width', 'advercio-visual-builder' ), 'length', 'img', 'width', 'length', 'image' ),
			self::css_control( 'imgMaxWidth', __( 'Max width', 'advercio-visual-builder' ), 'length', 'img', 'max-width', 'length', 'image' ),
			self::css_control( 'imgRatio', __( 'Aspect ratio', 'advercio-visual-builder' ), 'select', 'img', 'aspect-ratio', 'ratio', 'image', array( 'auto', '1/1', '4/3', '3/2', '16/9', '21/9', '3/4', '9/16' ) ),
			self::css_control( 'imgFit', __( 'Object fit', 'advercio-visual-builder' ), 'select', 'img', 'object-fit', 'enum', 'image', array( 'fill', 'contain', 'cover', 'none', 'scale-down' ) ),
			self::css_control( 'imgPosition', __( 'Focal point', 'advercio-visual-builder' ), 'select', 'img', 'object-position', 'position', 'image', array( 'center', 'top', 'bottom', 'left', 'right', 'left top', 'right top', 'left bottom', 'right bottom' ) ),
			self::css_control( 'imgRadius', __( 'Radius', 'advercio-visual-builder' ), 'length', 'img', 'border-radius', 'spacing', 'image' ),
			self::css_control( 'imgFilter', __( 'CSS filter', 'advercio-visual-builder' ), 'text', 'img', 'filter', 'filter', 'image' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$attr = array( 'class' => 'avb-image-img' );
		if ( empty( $props['lazy'] ) ) {
			$attr['loading']       = 'eager';
			$attr['fetchpriority'] = 'high';
		}
		$img = $this->image_html( $props['image'] ?? null, (string) ( $props['size'] ?? 'large' ), $attr );
		if ( '' === $img ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Choose an image', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$link = $this->link_attrs( $props['link'] ?? null );
		if ( '' !== $link ) {
			$img = '<a' . $link . '>' . $img . '</a>';
		}
		$caption = (string) ( $props['caption'] ?? '' );
		return '<figure class="avb-figure">' . $img . ( '' !== $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>';
	}
}
