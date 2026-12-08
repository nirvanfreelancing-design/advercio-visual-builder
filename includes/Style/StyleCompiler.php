<?php
/**
 * Compiles sanitised document style data into CSS.
 *
 * The algorithm is mirrored in src/engine/style-compiler.ts; both are verified
 * against the same fixtures (tests/fixtures/style-parity.json).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Style;

use Advercio\VisualBuilder\Widgets\Controls;
use Advercio\VisualBuilder\Widgets\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Desktop-first responsive CSS compiler.
 */
final class StyleCompiler {

	/**
	 * Widget registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Breakpoints.
	 *
	 * @var array<string, int>
	 */
	private $bps;

	/**
	 * Rules grouped by device: device => list of [selector, declarations].
	 *
	 * @var array<string, array<int, array{0:string,1:array<int,string>}>>
	 */
	private $rules = array();

	/**
	 * Visibility rules: device => selectors.
	 *
	 * @var array<string, array<int, string>>
	 */
	private $hidden = array();

	/**
	 * Constructor.
	 *
	 * @param Registry|null           $registry Registry.
	 * @param array<string, int>|null $bps      Breakpoints.
	 */
	public function __construct( ?Registry $registry = null, ?array $bps = null ) {
		$this->registry = $registry ?? Registry::instance();
		$this->bps      = $bps ?? Breakpoints::get();
	}

	/**
	 * Compile CSS for a list of (sanitised) elements.
	 *
	 * @param array<int, array<string, mixed>> $elements Elements.
	 * @param array<string, mixed>             $page     Page-level style (applied to .avb-doc-{id}).
	 * @param string                           $page_selector Page wrapper selector.
	 */
	public function compile( array $elements, array $page = array(), string $page_selector = '' ): string {
		$this->rules  = array();
		$this->hidden = array();
		if ( '' !== $page_selector && $page ) {
			$this->collect_style( $page_selector, $page, array(), false );
		}
		$this->collect( $elements );

		$css = '';
		foreach ( array( 'desktop', 'hover' ) as $device ) {
			$css .= $this->print_rules( $this->rules[ $device ] ?? array() );
		}
		foreach ( array( 'laptop', 'tablet', 'mobile' ) as $device ) {
			if ( ! empty( $this->rules[ $device ] ) ) {
				$css .= '@media ' . Breakpoints::max_query( $device, $this->bps ) . '{' . $this->print_rules( $this->rules[ $device ] ) . '}';
			}
		}
		foreach ( Breakpoints::DEVICES as $device ) {
			if ( ! empty( $this->hidden[ $device ] ) ) {
				$css .= '@media ' . Breakpoints::range_query( $device, $this->bps ) . '{' . implode( ',', $this->hidden[ $device ] ) . '{display:none!important}}';
			}
		}
		return $css;
	}

	/**
	 * Collect rules recursively.
	 *
	 * @param array<int, array<string, mixed>> $elements Elements.
	 */
	private function collect( array $elements ): void {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) || empty( $el['id'] ) ) {
				continue;
			}
			$selector = '.avb-el-' . $el['id'];
			$widget   = $this->registry->get( (string) $el['type'] );
			$controls = $widget ? Controls::style_controls( $widget->controls() ) : array();
			$props    = (array) ( $el['props'] ?? array() );
			$boxed    = $widget && $widget->is_container() && 'boxed' === ( $props['contentWidth'] ?? 'full' );
			$this->collect_style( $selector, (array) ( $el['style'] ?? array() ), $controls, $boxed );

			foreach ( (array) ( $el['advanced']['hideOn'] ?? array() ) as $device ) {
				$this->hidden[ $device ][] = $selector;
			}
			if ( ! empty( $el['children'] ) && is_array( $el['children'] ) ) {
				$this->collect( $el['children'] );
			}
		}
	}

	/**
	 * Collect the style rules of one element.
	 *
	 * @param string                              $selector Element selector.
	 * @param array<string, mixed>                $style    Style data.
	 * @param array<string, array<string, mixed>> $controls Widget style controls.
	 * @param bool                                $boxed    Whether layout keys target the inner wrapper.
	 */
	private function collect_style( string $selector, array $style, array $controls, bool $boxed ): void {
		$props  = Properties::all();
		$layout = array_flip( Properties::layout_keys() );
		foreach ( array( 'desktop', 'laptop', 'tablet', 'mobile', 'hover' ) as $device ) {
			if ( empty( $style[ $device ] ) || ! is_array( $style[ $device ] ) ) {
				continue;
			}
			$hover   = 'hover' === $device;
			$grouped = array();
			foreach ( $style[ $device ] as $key => $value ) {
				// Values are validated again here (defence in depth): documents may reach
				// the compiler without passing the save-time sanitiser (legacy data, direct meta writes).
				if ( isset( $props[ $key ] ) ) {
					$value = Properties::validate( $value, $props[ $key ][1], $props[ $key ][2] ?? array() );
					if ( null === $value ) {
						continue;
					}
					$sel = $selector;
					if ( $boxed && isset( $layout[ $key ] ) ) {
						$sel .= ( $hover ? ':hover' : '' ) . '>.avb-container-inner';
					} elseif ( $hover ) {
						$sel .= ':hover';
					}
					$grouped[ $sel ][] = $props[ $key ][0] . ':' . $value;
				} elseif ( isset( $controls[ $key ]['css'] ) ) {
					$css   = $controls[ $key ]['css'];
					$value = Properties::validate( $value, (string) ( $css['type'] ?? '' ), (array) ( $css['enum'] ?? array() ) );
					if ( null === $value ) {
						continue;
					}
					$sub = (string) ( $css['selector'] ?? '' );
					if ( '' === $sub ) {
						$sel = $selector . ( $hover ? ':hover' : '' );
					} else {
						$parts = array();
						foreach ( explode( ',', $sub ) as $part ) {
							$parts[] = $selector . ' ' . trim( $part ) . ( $hover ? ':hover' : '' );
						}
						$sel = implode( ',', $parts );
					}
					$grouped[ $sel ][] = $css['property'] . ':' . $value;
				}
			}
			foreach ( $grouped as $sel => $decls ) {
				$this->rules[ $device ][] = array( $sel, $decls );
			}
		}
	}

	/**
	 * Print rules.
	 *
	 * @param array<int, array{0:string,1:array<int,string>}> $rules Rules.
	 */
	private function print_rules( array $rules ): string {
		$css = '';
		foreach ( $rules as $rule ) {
			$css .= $rule[0] . '{' . implode( ';', $rule[1] ) . '}';
		}
		return $css;
	}
}
