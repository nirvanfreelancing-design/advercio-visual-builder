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
/**
 * Search form.
 */
final class Search extends Widget {
	public function type(): string {
		return 'search';
	}
	public function title(): string {
		return __( 'Search', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'search';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'placeholder', 'type' => 'text', 'label' => __( 'Placeholder', 'advercio-visual-builder' ), 'default' => __( 'Search…', 'advercio-visual-builder' ) ),
			array( 'key' => 'buttonText', 'type' => 'text', 'label' => __( 'Button label', 'advercio-visual-builder' ), 'default' => __( 'Search', 'advercio-visual-builder' ) ),
			array( 'key' => 'iconOnly', 'type' => 'toggle', 'label' => __( 'Icon button', 'advercio-visual-builder' ), 'default' => true ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$fid   = 'avb-s-' . $element['id'];
		$label = (string) ( $props['buttonText'] ?? '' );
		$btn   = ! empty( $props['iconOnly'] ) ? Icons::svg( 'search' ) . '<span class="screen-reader-text">' . esc_html( $label ) . '</span>' : esc_html( $label );
		return '<form role="search" method="get" class="avb-search-form" action="' . esc_url( home_url( '/' ) ) . '"><label class="screen-reader-text" for="' . esc_attr( $fid ) . '">' . esc_html__( 'Search for:', 'advercio-visual-builder' ) . '</label><input type="search" id="' . esc_attr( $fid ) . '" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr( (string) ( $props['placeholder'] ?? '' ) ) . '"><button type="submit">' . $btn . '</button></form>';
	}
}
