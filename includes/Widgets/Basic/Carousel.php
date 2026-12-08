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
 * Image/slide carousel built on CSS scroll-snap (works without JS; JS adds controls).
 */
final class Carousel extends Widget {
	public function type(): string {
		return 'carousel';
	}
	public function title(): string {
		return __( 'Carousel', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'arrow-right';
	}
	public function keywords(): array {
		return array( 'slider', 'slides', 'swipe' );
	}
	public function scripts(): array {
		return array( 'carousel' );
	}
	public function controls(): array {
		return array(
			array(
				'key'        => 'slides',
				'type'       => 'repeater',
				'label'      => __( 'Slides', 'advercio-visual-builder' ),
				'titleField' => 'title',
				'fields'     => array(
					array( 'key' => 'image', 'type' => 'media', 'label' => __( 'Image', 'advercio-visual-builder' ) ),
					array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Title', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'text', 'type' => 'textarea', 'label' => __( 'Text', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Link', 'advercio-visual-builder' ) ),
				),
				'default'    => array(
					array( '_id' => 's1', 'title' => __( 'Slide one', 'advercio-visual-builder' ), 'text' => '' ),
					array( '_id' => 's2', 'title' => __( 'Slide two', 'advercio-visual-builder' ), 'text' => '' ),
					array( '_id' => 's3', 'title' => __( 'Slide three', 'advercio-visual-builder' ), 'text' => '' ),
				),
			),
			array( 'key' => 'autoplay', 'type' => 'number', 'label' => __( 'Autoplay (seconds, 0 = off)', 'advercio-visual-builder' ), 'default' => 0, 'min' => 0, 'max' => 30 ),
			array( 'key' => 'arrows', 'type' => 'toggle', 'label' => __( 'Arrows', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'dots', 'type' => 'toggle', 'label' => __( 'Dots', 'advercio-visual-builder' ), 'default' => true ),
			self::css_control( 'perView', __( 'Slides per view', 'advercio-visual-builder' ), 'number', '.avb-carousel-track', '--avb-per-view', 'number', 'layout' ),
			self::css_control( 'gap', __( 'Gap', 'advercio-visual-builder' ), 'length', '.avb-carousel-track', '--avb-gap', 'length', 'layout' ),
			self::css_control( 'ratio', __( 'Aspect ratio', 'advercio-visual-builder' ), 'select', '.avb-slide-media', 'aspect-ratio', 'ratio', 'layout', array( '16/9', '4/3', '1/1', '3/4', '21/9' ) ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$slides = '';
		$i      = 0;
		$total  = count( (array) ( $props['slides'] ?? array() ) );
		foreach ( (array) ( $props['slides'] ?? array() ) as $slide ) {
			++$i;
			$media = $this->image_html( $slide['image'] ?? null, 'large' );
			$body  = '<div class="avb-slide-media">' . $media . '</div>';
			if ( '' !== ( $slide['title'] ?? '' ) || '' !== ( $slide['text'] ?? '' ) ) {
				$body .= '<div class="avb-slide-caption">' . ( '' !== ( $slide['title'] ?? '' ) ? '<h3>' . esc_html( $slide['title'] ) . '</h3>' : '' ) . ( '' !== ( $slide['text'] ?? '' ) ? '<p>' . esc_html( $slide['text'] ) . '</p>' : '' ) . '</div>';
			}
			$link = $this->link_attrs( $slide['link'] ?? null );
			/* translators: 1: slide number, 2: total slides */
			$label   = sprintf( __( 'Slide %1$d of %2$d', 'advercio-visual-builder' ), $i, $total );
			$slides .= '<div class="avb-slide" role="group" aria-roledescription="slide" aria-label="' . esc_attr( $label ) . '">' . ( '' !== $link ? '<a' . $link . '>' . $body . '</a>' : $body ) . '</div>';
		}
		$attrs = ' data-autoplay="' . (int) ( $props['autoplay'] ?? 0 ) . '" data-arrows="' . ( empty( $props['arrows'] ) ? '0' : '1' ) . '" data-dots="' . ( empty( $props['dots'] ) ? '0' : '1' ) . '"';
		return '<div class="avb-carousel" role="region" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Carousel', 'advercio-visual-builder' ) . '"' . $attrs . '><div class="avb-carousel-track" tabindex="0">' . $slides . '</div></div>';
	}
}
