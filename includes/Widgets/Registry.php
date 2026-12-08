<?php
/**
 * Widget registry.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Holds registered widgets. Third parties register through the `avb/register_widgets` action.
 */
final class Registry {

	/**
	 * Registered widgets keyed by type.
	 *
	 * @var array<string, Widget>
	 */
	private $widgets = array();

	/**
	 * Shared instance.
	 *
	 * @var Registry|null
	 */
	private static $instance = null;

	/**
	 * Shared registry populated with core widgets.
	 */
	public static function instance(): Registry {
		if ( null === self::$instance ) {
			self::$instance = new self();
			foreach ( Library::core_widgets() as $widget ) {
				self::$instance->register( $widget );
			}
			if ( function_exists( 'do_action' ) ) {
				/**
				 * Register additional widgets.
				 *
				 * @param Registry $registry Widget registry.
				 */
				do_action( 'avb/register_widgets', self::$instance );
			}
		}
		return self::$instance;
	}

	/**
	 * Reset the shared instance (tests).
	 */
	public static function reset(): void {
		self::$instance = null;
	}

	/**
	 * Register a widget.
	 *
	 * @param Widget $widget Widget.
	 * @throws \InvalidArgumentException On invalid or duplicate type.
	 */
	public function register( Widget $widget ): void {
		$type = $widget->type();
		if ( ! preg_match( '/^[a-z][a-z0-9-]{1,48}$/', $type ) ) {
			throw new \InvalidArgumentException( 'Invalid widget type: ' . $type ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		if ( isset( $this->widgets[ $type ] ) ) {
			throw new \InvalidArgumentException( 'Duplicate widget type: ' . $type ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		$this->widgets[ $type ] = $widget;
	}

	/**
	 * Get a widget.
	 *
	 * @param string $type Widget type.
	 */
	public function get( string $type ): ?Widget {
		return $this->widgets[ $type ] ?? null;
	}

	/**
	 * All widgets.
	 *
	 * @return array<string, Widget>
	 */
	public function all(): array {
		return $this->widgets;
	}

	/**
	 * Editor schema for all widgets.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function schema(): array {
		return array_values(
			array_map(
				static function ( Widget $w ) {
					return $w->to_schema();
				},
				$this->widgets
			)
		);
	}
}
