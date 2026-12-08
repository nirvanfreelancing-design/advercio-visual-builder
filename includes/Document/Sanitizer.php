<?php
/**
 * Document validation and sanitisation. Browser input is never trusted:
 * every document is rebuilt from scratch here before it is stored or rendered.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Document;

use Advercio\VisualBuilder\Dynamic\DynamicContent;
use Advercio\VisualBuilder\Style\Breakpoints;
use Advercio\VisualBuilder\Style\Properties;
use Advercio\VisualBuilder\Widgets\Controls;
use Advercio\VisualBuilder\Widgets\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and sanitises documents.
 */
final class Sanitizer {

	/**
	 * Whether a structural limit (depth or element count) dropped content.
	 *
	 * @var bool
	 */
	private $limit_exceeded = false;

	/**
	 * Whether a structural limit dropped content. Saves refuse such documents
	 * instead of storing a truncated copy.
	 */
	public function limit_exceeded(): bool {
		return $this->limit_exceeded;
	}

	public const ANIMATIONS    = array( 'none', 'fade-in', 'fade-up', 'fade-down', 'fade-left', 'fade-right', 'zoom-in', 'zoom-out' );
	public const HOVER_EFFECTS = array( 'none', 'grow', 'shrink', 'float', 'shadow' );
	public const STATES        = array( 'hover' );

	/**
	 * Widget registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Non-fatal problems found while sanitising.
	 *
	 * @var array<int, string>
	 */
	private $errors = array();

	/**
	 * Element counter.
	 *
	 * @var int
	 */
	private $count = 0;

	/**
	 * Seen element IDs.
	 *
	 * @var array<string, bool>
	 */
	private $ids = array();

	/**
	 * Constructor.
	 *
	 * @param Registry|null $registry Widget registry.
	 */
	public function __construct( ?Registry $registry = null ) {
		$this->registry = $registry ?? Registry::instance();
	}

	/**
	 * Problems found during the last run.
	 *
	 * @return array<int, string>
	 */
	public function errors(): array {
		return $this->errors;
	}

	/**
	 * Sanitise a full document.
	 *
	 * @param mixed $raw Raw (decoded) document.
	 * @return array<string, mixed>
	 * @throws \InvalidArgumentException When the document cannot be accepted at all.
	 */
	public function document( $raw ): array {
		$this->errors = array();
		$this->count          = 0;
		$this->ids            = array();
		$this->limit_exceeded = false;
		if ( ! is_array( $raw ) ) {
			throw new \InvalidArgumentException( 'Document must be an object.' );
		}
		$migrated = Migrator::migrate( $raw );
		if ( null === $migrated ) {
			throw new \InvalidArgumentException( 'Document was created by a newer version of Advercio Visual Builder.' );
		}
		$type = is_string( $migrated['type'] ?? null ) && in_array( $migrated['type'], Document::TYPES, true ) ? $migrated['type'] : 'page';
		return array(
			'schemaVersion' => Document::SCHEMA_VERSION,
			'type'          => $type,
			'settings'      => (object) $this->settings( $migrated['settings'] ?? array() ),
			'elements'      => $this->elements( is_array( $migrated['elements'] ?? null ) ? $migrated['elements'] : array(), 0 ),
		);
	}

	/**
	 * Sanitise a list of elements (also used for clipboard/section payloads).
	 *
	 * @param array<int, mixed> $list  Raw elements.
	 * @param int               $depth Depth.
	 * @return array<int, array<string, mixed>>
	 */
	public function elements( array $list, int $depth ): array {
		$out = array();
		if ( $depth >= Document::MAX_DEPTH ) {
			$this->limit_exceeded = true;
			$this->errors[]       = 'Maximum nesting depth exceeded; deeper elements were removed.';
			return $out;
		}
		foreach ( array_values( $list ) as $raw ) {
			$el = $this->element( $raw, $depth );
			if ( null !== $el ) {
				$out[] = $el;
			}
		}
		return $out;
	}

	/**
	 * Sanitise one element.
	 *
	 * @param mixed $raw   Raw element.
	 * @param int   $depth Depth.
	 * @return array<string, mixed>|null
	 */
	private function element( $raw, int $depth ): ?array {
		if ( ! is_array( $raw ) || ! is_string( $raw['type'] ?? null ) ) {
			$this->errors[] = 'Skipped an element without a valid type.';
			return null;
		}
		if ( ++$this->count > Document::MAX_ELEMENTS ) {
			$this->limit_exceeded = true;
			if ( Document::MAX_ELEMENTS + 1 === $this->count ) {
				$this->errors[] = 'Maximum element count exceeded.';
			}
			return null;
		}
		$type = preg_replace( '/[^a-z0-9-]/', '', strtolower( $raw['type'] ) ) ?? '';
		if ( '' === $type ) {
			return null;
		}
		$id = is_string( $raw['id'] ?? null ) && preg_match( Document::ID_PATTERN, $raw['id'] ) ? $raw['id'] : '';
		if ( '' === $id || isset( $this->ids[ $id ] ) ) {
			$id = Document::new_id();
		}
		$this->ids[ $id ] = true;

		$widget   = $this->registry->get( $type );
		$controls = $widget ? $widget->controls() : array();
		$el       = array(
			'id'    => $id,
			'type'  => $type,
			'props' => (object) ( $widget ? Controls::sanitize_props( $controls, $raw['props'] ?? array() ) : $this->generic( $raw['props'] ?? array(), 0 ) ),
			'style' => (object) $this->style( $raw['style'] ?? array(), Controls::style_controls( $controls ) ),
		);
		if ( ! $widget ) {
			$this->errors[] = sprintf( 'Unknown element type "%s" was preserved but will not render.', $type );
		}
		$name = is_string( $raw['name'] ?? null ) ? mb_substr( sanitize_text_field( $raw['name'] ), 0, 80 ) : '';
		if ( '' !== $name ) {
			$el['name'] = $name;
		}
		$advanced = $this->advanced( $raw['advanced'] ?? array() );
		if ( $advanced ) {
			$el['advanced'] = $advanced;
		}
		$dynamic = $this->dynamic( $raw['dynamic'] ?? array(), $controls );
		if ( $dynamic ) {
			$el['dynamic'] = $dynamic;
		}
		if ( ! empty( $raw['locked'] ) ) {
			$el['locked'] = true;
		}
		if ( ! empty( $raw['hidden'] ) ) {
			$el['hidden'] = true;
		}
		$is_container = $widget ? $widget->is_container() : is_array( $raw['children'] ?? null );
		if ( $is_container ) {
			$el['children'] = $this->elements( is_array( $raw['children'] ?? null ) ? $raw['children'] : array(), $depth + 1 );
		}
		return $el;
	}

	/**
	 * Sanitise responsive style data.
	 *
	 * @param mixed                               $raw      Raw style.
	 * @param array<string, array<string, mixed>> $controls Widget style controls.
	 * @return array<string, array<string, string>>
	 */
	public function style( $raw, array $controls = array() ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$props = Properties::all();
		$out   = array();
		foreach ( array_merge( Breakpoints::DEVICES, self::STATES ) as $device ) {
			if ( empty( $raw[ $device ] ) || ! is_array( $raw[ $device ] ) ) {
				continue;
			}
			$clean = array();
			foreach ( $raw[ $device ] as $key => $value ) {
				$key = (string) $key;
				if ( isset( $props[ $key ] ) ) {
					$valid = Properties::validate( $value, $props[ $key ][1], $props[ $key ][2] ?? array() );
				} elseif ( isset( $controls[ $key ]['css'] ) ) {
					$css   = $controls[ $key ]['css'];
					$valid = Properties::validate( $value, (string) ( $css['type'] ?? 'length' ), (array) ( $css['enum'] ?? array() ) );
				} else {
					continue;
				}
				if ( null !== $valid ) {
					$clean[ $key ] = $valid;
				}
			}
			if ( $clean ) {
				$out[ $device ] = $clean;
			}
		}
		return $out;
	}

	/**
	 * Sanitise advanced settings.
	 *
	 * @param mixed $raw Raw.
	 * @return array<string, mixed>
	 */
	private function advanced( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		if ( is_string( $raw['cssId'] ?? null ) && preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $raw['cssId'] ) ) {
			$out['cssId'] = $raw['cssId'];
		}
		if ( is_string( $raw['cssClasses'] ?? null ) ) {
			$classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $raw['cssClasses'] ) ?: array() ) );
			if ( $classes ) {
				$out['cssClasses'] = implode( ' ', array_slice( array_unique( $classes ), 0, 10 ) );
			}
		}
		if ( is_array( $raw['hideOn'] ?? null ) ) {
			$hide = array_values( array_intersect( Breakpoints::DEVICES, $raw['hideOn'] ) );
			if ( $hide ) {
				$out['hideOn'] = $hide;
			}
		}
		if ( is_array( $raw['animation'] ?? null ) && in_array( $raw['animation']['type'] ?? '', self::ANIMATIONS, true ) && 'none' !== $raw['animation']['type'] ) {
			$out['animation'] = array(
				'type'     => $raw['animation']['type'],
				'duration' => min( 5000, max( 100, (int) ( $raw['animation']['duration'] ?? 600 ) ) ),
				'delay'    => min( 5000, max( 0, (int) ( $raw['animation']['delay'] ?? 0 ) ) ),
			);
		}
		if ( in_array( $raw['hoverEffect'] ?? '', self::HOVER_EFFECTS, true ) && 'none' !== $raw['hoverEffect'] ) {
			$out['hoverEffect'] = $raw['hoverEffect'];
		}
		if ( is_array( $raw['conditions'] ?? null ) ) {
			$c     = $raw['conditions'];
			$conds = array();
			if ( in_array( $c['login'] ?? '', array( 'in', 'out' ), true ) ) {
				$conds['login'] = $c['login'];
			}
			if ( is_array( $c['roles'] ?? null ) ) {
				$roles = array_values( array_filter( array_map( 'sanitize_key', array_slice( $c['roles'], 0, 20 ) ) ) );
				if ( $roles ) {
					$conds['roles'] = $roles;
				}
			}
			foreach ( array( 'from', 'to' ) as $k ) {
				if ( is_string( $c[ $k ] ?? null ) && preg_match( '/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/', $c[ $k ] ) ) {
					$conds[ $k ] = $c[ $k ];
				}
			}
			if ( $conds ) {
				$out['conditions'] = $conds;
			}
		}
		if ( is_array( $raw['click'] ?? null ) && in_array( $raw['click']['action'] ?? '', array( 'popup', 'scroll', 'toggle' ), true ) ) {
			$out['click'] = array(
				'action' => $raw['click']['action'],
				'target' => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $raw['click']['target'] ?? '' ) ),
			);
		}
		if ( is_string( $raw['ariaLabel'] ?? null ) && '' !== trim( $raw['ariaLabel'] ) ) {
			$out['ariaLabel'] = mb_substr( sanitize_text_field( $raw['ariaLabel'] ), 0, 200 );
		}
		return $out;
	}

	/**
	 * Sanitise dynamic content bindings.
	 *
	 * @param mixed                            $raw      Raw.
	 * @param array<int, array<string, mixed>> $controls Widget controls.
	 * @return array<string, array<string, mixed>>
	 */
	private function dynamic( $raw, array $controls ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$allowed = array();
		foreach ( Controls::content_controls( $controls ) as $c ) {
			if ( ! empty( $c['dynamic'] ) ) {
				$allowed[ $c['key'] ] = true;
			}
		}
		$tags = DynamicContent::tags();
		$out  = array();
		foreach ( $raw as $key => $binding ) {
			if ( ! isset( $allowed[ $key ] ) || ! is_array( $binding ) || ! isset( $tags[ $binding['tag'] ?? '' ] ) ) {
				continue;
			}
			$settings = array();
			foreach ( is_array( $binding['settings'] ?? null ) ? $binding['settings'] : array() as $sk => $sv ) {
				if ( is_scalar( $sv ) && preg_match( '/^[a-zA-Z][a-zA-Z0-9_]{0,31}$/', (string) $sk ) ) {
					$settings[ $sk ] = sanitize_text_field( (string) $sv );
				}
			}
			$out[ $key ] = array(
				'tag'      => $binding['tag'],
				'settings' => (object) $settings,
				'fallback' => is_scalar( $binding['fallback'] ?? null ) ? sanitize_text_field( (string) $binding['fallback'] ) : '',
			);
		}
		return $out;
	}

	/**
	 * Sanitise document settings.
	 *
	 * @param mixed $raw Raw.
	 * @return array<string, mixed>
	 */
	public function settings( $raw ): array {
		if ( is_object( $raw ) ) {
			$raw = (array) $raw;
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		if ( in_array( $raw['layout'] ?? '', array( 'default', 'canvas', 'full-width' ), true ) ) {
			$out['layout'] = $raw['layout'];
		}
		if ( ! empty( $raw['hideTitle'] ) ) {
			$out['hideTitle'] = true;
		}
		if ( isset( $raw['previewPostId'] ) && is_numeric( $raw['previewPostId'] ) ) {
			$out['previewPostId'] = absint( $raw['previewPostId'] );
		}
		if ( is_string( $raw['bodyClass'] ?? null ) ) {
			$out['bodyClass'] = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $raw['bodyClass'] ) ?: array() ) ) );
		}
		$page_style = $this->style( $raw['pageStyle'] ?? array() );
		if ( $page_style ) {
			$out['pageStyle'] = $page_style;
		}
		if ( is_array( $raw['popup'] ?? null ) ) {
			$p            = $raw['popup'];
			$out['popup'] = array(
				'trigger'        => in_array( $p['trigger'] ?? '', array( 'load', 'delay', 'scroll', 'exit', 'click' ), true ) ? $p['trigger'] : 'delay',
				'delay'          => min( 600, max( 0, (int) ( $p['delay'] ?? 3 ) ) ),
				'scroll'         => min( 100, max( 0, (int) ( $p['scroll'] ?? 50 ) ) ),
				'frequency'      => in_array( $p['frequency'] ?? '', array( 'always', 'session', 'once', 'days' ), true ) ? $p['frequency'] : 'session',
				'days'           => min( 365, max( 1, (int) ( $p['days'] ?? 7 ) ) ),
				'position'       => in_array( $p['position'] ?? '', array( 'center', 'top', 'bottom', 'left', 'right' ), true ) ? $p['position'] : 'center',
				'width'          => Properties::validate( $p['width'] ?? '', 'length' ) ?? '600px',
				'overlay'        => ! isset( $p['overlay'] ) || ! empty( $p['overlay'] ),
				'closeOnOverlay' => ! isset( $p['closeOnOverlay'] ) || ! empty( $p['closeOnOverlay'] ),
				'showClose'      => ! isset( $p['showClose'] ) || ! empty( $p['showClose'] ),
				'label'          => is_string( $p['label'] ?? null ) ? sanitize_text_field( $p['label'] ) : '',
			);
		}
		if ( ! empty( $raw['sticky'] ) ) {
			$out['sticky'] = true;
		}
		if ( ! empty( $raw['dismissible'] ) ) {
			$out['dismissible'] = true;
		}
		return $out;
	}

	/**
	 * Generic sanitisation for props of unknown widget types (data preservation).
	 *
	 * @param mixed $value Value.
	 * @param int   $depth Depth.
	 * @return mixed
	 */
	private function generic( $value, int $depth ) {
		if ( $depth > 6 ) {
			return null;
		}
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( array_slice( $value, 0, 200, true ) as $k => $v ) {
				$key         = is_int( $k ) ? $k : preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $k );
				$out[ $key ] = $this->generic( $v, $depth + 1 );
			}
			return $out;
		}
		if ( is_string( $value ) ) {
			return wp_kses_post( $value );
		}
		return is_scalar( $value ) || null === $value ? $value : null;
	}
}
