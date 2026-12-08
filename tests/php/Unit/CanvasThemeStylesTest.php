<?php
namespace Advercio\VisualBuilder\Tests\Unit;

use Advercio\VisualBuilder\Admin\CanvasThemeStyles;
use PHPUnit\Framework\TestCase;

final class CanvasThemeStylesTest extends TestCase {

	public function test_wraps_in_scope_and_retargets_document_selectors(): void {
		$css = ':root{--a:1}body{color:red}html, body .x{margin:0}:where(body){padding:0}:root :where(.y)>*{gap:1px}body>p{c:d}';
		$this->assertSame(
			'@scope (.avb-canvas-viewport) {:scope{--a:1}:scope{color:red}:scope, :scope .x{margin:0}:where(:scope){padding:0}:scope :where(.y)>*{gap:1px}:scope>p{c:d}}',
			CanvasThemeStyles::scope( $css )
		);
	}

	public function test_leaves_values_and_class_names_alone(): void {
		$css = '.has-body-font{font-family:var(--wp--preset--font-family--body)}.tbody{x:y}.html-block{a:b}#body-id{c:d}';
		$this->assertSame( '@scope (.avb-canvas-viewport) {' . $css . '}', CanvasThemeStyles::scope( $css ) );
	}

	public function test_cannot_close_the_style_element(): void {
		$this->assertStringNotContainsStringIgnoringCase( '</style', CanvasThemeStyles::scope( '.a{content:"</style><script>x</script>"}' ) );
	}

	public function test_empty_stylesheet_gives_nothing(): void {
		$this->assertSame( '', CanvasThemeStyles::scope( "  \n" ) );
	}
}
