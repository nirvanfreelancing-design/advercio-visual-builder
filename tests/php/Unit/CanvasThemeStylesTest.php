<?php
namespace Advercio\VisualBuilder\Tests\Unit;

use Advercio\VisualBuilder\Admin\CanvasThemeStyles;
use PHPUnit\Framework\TestCase;

final class CanvasThemeStylesTest extends TestCase {

	private static function open(): string {
		return '@scope (' . CanvasThemeStyles::SCOPE . ') to (' . CanvasThemeStyles::SCOPE_LIMIT . ') {';
	}

	public function test_wraps_in_scope_and_retargets_document_selectors(): void {
		$css = ':root{--a:1}body{color:red}html, body .x{margin:0}:where(body){padding:0}:root :where(.y)>*{gap:1px}body>p{c:d}body.home{e:f}';
		$this->assertSame(
			self::open() . ':scope{--a:1}:scope{color:red}:scope, :scope .x{margin:0}:where(:scope){padding:0}:scope :where(.y)>*{gap:1px}:scope>p{c:d}:scope.home{e:f}}',
			CanvasThemeStyles::scope( $css )
		);
	}

	public function test_leaves_values_and_class_names_alone(): void {
		$css = '.has-body-font{font-family:var(--wp--preset--font-family--body)}.tbody{x:y}.html-block{a:b}#body-id{c:d}';
		$this->assertSame( self::open() . $css . '}', CanvasThemeStyles::scope( $css ) );
	}

	public function test_moves_rules_that_scope_cannot_hold_and_drops_imports(): void {
		$css = '@charset "utf-8";@import url("x.css");/* a { } */'
			. '@font-face{font-family:"T";src:url(t.woff2)}'
			. 'a{color:red}'
			. '@media (min-width:600px){body{margin:0}}'
			. '@keyframes spin{from{opacity:0}to{opacity:1}}'
			. '@-webkit-keyframes spin{from{opacity:0}}'
			. '.q::before{content:"} {"}';
		$out = CanvasThemeStyles::scope( $css );
		$this->assertStringStartsWith( '@font-face{font-family:"T";src:url(t.woff2)}' . "\n" . '@keyframes spin{from{opacity:0}to{opacity:1}}' . "\n" . '@-webkit-keyframes spin{from{opacity:0}}' . "\n" . '@scope', $out );
		$this->assertStringContainsString( '{a{color:red}@media (min-width:600px){:scope{margin:0}}.q::before{content:"} {"}}', $out );
		$this->assertStringNotContainsString( '@import', $out );
		$this->assertStringNotContainsString( '@charset', $out );
	}

	public function test_relative_urls_become_absolute(): void {
		$css = 'a{background:url(img/a.png)}b{background:url("../b.svg")}c{background:url(\'c.png\')}'
			. 'd{background:url(data:image/png;base64,AA)}e{background:url(https://x.test/e.png)}f{background:url(/f.png)}g{filter:url(#g)}';
		$this->assertSame(
			'a{background:url(https://s.test/t/img/a.png)}b{background:url("https://s.test/t/../b.svg")}c{background:url(\'https://s.test/t/c.png\')}'
			. 'd{background:url(data:image/png;base64,AA)}e{background:url(https://x.test/e.png)}f{background:url(/f.png)}g{filter:url(#g)}',
			CanvasThemeStyles::absolute_urls( $css, 'https://s.test/t/' )
		);
	}

	public function test_cannot_close_the_style_element(): void {
		$this->assertStringNotContainsStringIgnoringCase( '</style', CanvasThemeStyles::scope( '.a{content:"</style><script>x</script>"}' ) );
	}

	public function test_empty_stylesheet_gives_nothing(): void {
		$this->assertSame( '', CanvasThemeStyles::scope( "  \n/* only a comment */" ) );
	}
}
