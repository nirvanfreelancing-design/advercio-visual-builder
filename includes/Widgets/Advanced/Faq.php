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
 * FAQ: accordion with FAQPage structured data enabled.
 */
final class Faq extends Accordion {
	public function type(): string {
		return 'faq';
	}
	public function title(): string {
		return __( 'FAQ', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'quote';
	}
	protected function faq_default(): bool {
		return true;
	}
}
