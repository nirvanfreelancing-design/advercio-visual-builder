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
 * Data table (rows separated by new lines, cells by "|").
 */
final class Table extends Widget {
	public function type(): string {
		return 'table';
	}
	public function title(): string {
		return __( 'Table', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'menu';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'caption', 'type' => 'text', 'label' => __( 'Caption', 'advercio-visual-builder' ), 'default' => '' ),
			array( 'key' => 'data', 'type' => 'textarea', 'label' => __( 'Rows (cells separated by |)', 'advercio-visual-builder' ), 'default' => "Plan | Price | Pages\nBasic | ₹999 | 5\nPro | ₹2,499 | Unlimited" ),
			array( 'key' => 'header', 'type' => 'toggle', 'label' => __( 'First row is header', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'striped', 'type' => 'toggle', 'label' => __( 'Striped rows', 'advercio-visual-builder' ), 'default' => true ),
			self::css_control( 'headBg', __( 'Header background', 'advercio-visual-builder' ), 'color', 'thead th', 'background-color', 'color', 'table' ),
			self::css_control( 'headColor', __( 'Header text', 'advercio-visual-builder' ), 'color', 'thead th', 'color', 'color', 'table' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$rows = array_values( array_filter( array_map( 'trim', explode( "\n", (string) ( $props['data'] ?? '' ) ) ), static function ( string $line ): bool {
			return '' !== $line;
		} ) );
		if ( ! $rows ) {
			return '';
		}
		$html = '<div class="avb-table-scroll" tabindex="0"><table class="avb-table' . ( ! empty( $props['striped'] ) ? ' is-striped' : '' ) . '">';
		if ( '' !== ( $props['caption'] ?? '' ) ) {
			$html .= '<caption>' . esc_html( $props['caption'] ) . '</caption>';
		}
		foreach ( $rows as $i => $row ) {
			$cells = array_map( 'trim', explode( '|', $row ) );
			$head  = 0 === $i && ! empty( $props['header'] );
			$tr    = '<tr>';
			foreach ( $cells as $c ) {
				$tr .= $head ? '<th scope="col">' . esc_html( $c ) . '</th>' : '<td>' . esc_html( $c ) . '</td>';
			}
			$tr   .= '</tr>';
			$html .= $head ? '<thead>' . $tr . '</thead><tbody>' : $tr;
		}
		if ( ! empty( $props['header'] ) ) {
			$html .= '</tbody>';
		}
		return $html . '</table></div>';
	}
}
