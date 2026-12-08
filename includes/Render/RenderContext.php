<?php
/**
 * Render context shared through a render pass.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Render;

defined( 'ABSPATH' ) || exit;

/**
 * Mutable state for a single render pass.
 */
final class RenderContext {

	/**
	 * Rendering mode: 'frontend' or 'preview' (editor server preview).
	 *
	 * @var string
	 */
	public $mode = 'frontend';

	/**
	 * Post ID providing dynamic content (current post).
	 *
	 * @var int
	 */
	public $post_id = 0;

	/**
	 * ID of the post/template that owns the document being rendered.
	 *
	 * @var int
	 */
	public $document_id = 0;

	/**
	 * Component/template IDs being rendered (recursion guard).
	 *
	 * @var array<int, int>
	 */
	public $stack = array();

	/**
	 * Frontend runtime features required by rendered widgets.
	 *
	 * @var array<string, bool>
	 */
	public $features = array();

	/**
	 * Referenced documents (components) whose CSS must also be printed.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public $documents = array();

	/**
	 * Renderer, used by containers to render children.
	 *
	 * @var Renderer
	 */
	public $renderer;

	/**
	 * Constructor.
	 *
	 * @param Renderer $renderer Renderer.
	 */
	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Render the children of an element.
	 *
	 * @param array<string, mixed> $element Element.
	 */
	public function children( array $element ): string {
		return $this->renderer->render_elements( is_array( $element['children'] ?? null ) ? $element['children'] : array(), $this );
	}

	/**
	 * Mark a frontend feature as needed.
	 *
	 * @param string $feature Feature key.
	 */
	public function need( string $feature ): void {
		$this->features[ $feature ] = true;
	}

	/**
	 * Whether rendering for the editor preview.
	 */
	public function is_preview(): bool {
		return 'preview' === $this->mode;
	}
}
