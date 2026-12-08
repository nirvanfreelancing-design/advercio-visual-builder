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
 * Testimonial widget.
 */
final class Testimonial extends Widget {
	public function type(): string {
		return 'testimonial';
	}
	public function title(): string {
		return __( 'Testimonial', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'quote';
	}
	public function keywords(): array {
		return array( 'review', 'quote', 'feedback' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'quote', 'type' => 'textarea', 'label' => __( 'Quote', 'advercio-visual-builder' ), 'default' => __( 'This product changed the way our newsroom works. Highly recommended.', 'advercio-visual-builder' ) ),
			array( 'key' => 'name', 'type' => 'text', 'label' => __( 'Name', 'advercio-visual-builder' ), 'default' => __( 'Jane Doe', 'advercio-visual-builder' ) ),
			array( 'key' => 'role', 'type' => 'text', 'label' => __( 'Role', 'advercio-visual-builder' ), 'default' => __( 'Editor in Chief', 'advercio-visual-builder' ) ),
			array( 'key' => 'photo', 'type' => 'media', 'label' => __( 'Photo', 'advercio-visual-builder' ) ),
			array( 'key' => 'rating', 'type' => 'number', 'label' => __( 'Rating (0-5)', 'advercio-visual-builder' ), 'default' => 5, 'min' => 0, 'max' => 5 ),
			self::align_control(),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$rating = (int) ( $props['rating'] ?? 0 );
		$stars  = '';
		if ( $rating > 0 ) {
			/* translators: %d: rating */
			$stars = '<div class="avb-rating" role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %d out of 5', 'advercio-visual-builder' ), $rating ) ) . '">' . str_repeat( Icons::svg( 'star' ), $rating ) . '</div>';
		}
		$photo = $this->image_html( $props['photo'] ?? null, 'thumbnail', array( 'class' => 'avb-testimonial-photo' ) );
		return '<figure class="avb-testimonial-card">' . $stars . '<blockquote><p>' . esc_html( (string) ( $props['quote'] ?? '' ) ) . '</p></blockquote><figcaption>' . $photo . '<span><strong>' . esc_html( (string) ( $props['name'] ?? '' ) ) . '</strong><small>' . esc_html( (string) ( $props['role'] ?? '' ) ) . '</small></span></figcaption></figure>';
	}
}
