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
 * Audio widget.
 */
final class Audio extends Widget {
	public function type(): string {
		return 'audio';
	}
	public function title(): string {
		return __( 'Audio', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'megaphone';
	}
	public function keywords(): array {
		return array( 'podcast', 'mp3', 'sound' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'file', 'type' => 'media', 'label' => __( 'Audio file', 'advercio-visual-builder' ), 'mediaType' => 'audio' ),
			array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Title', 'advercio-visual-builder' ), 'default' => '' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$url = (string) ( $props['file']['url'] ?? '' );
		if ( '' === $url ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Choose an audio file', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$title = (string) ( $props['title'] ?? '' );
		return ( '' !== $title ? '<p class="avb-audio-title">' . esc_html( $title ) . '</p>' : '' ) . '<audio class="avb-audio-player" controls preload="none" src="' . esc_url( $url ) . '"' . ( '' !== $title ? ' aria-label="' . esc_attr( $title ) . '"' : '' ) . '></audio>';
	}
}
