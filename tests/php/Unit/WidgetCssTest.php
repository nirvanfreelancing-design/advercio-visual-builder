<?php
namespace Advercio\VisualBuilder\Tests\Unit;

use Advercio\VisualBuilder\Style\WidgetCss;
use PHPUnit\Framework\TestCase;

final class WidgetCssTest extends TestCase {

	private const CSS = "@media(max-width:1024px){.a{x:1}}\n@media (max-width: 767px){.b{x:2}}\n@media(max-width:480px){.c{x:3}}\n@media(max-width:782px){.d{x:4}}";

	public function test_default_breakpoints_keep_the_built_widths(): void {
		$out = WidgetCss::rewrite( self::CSS, array( 'laptop' => 1366, 'tablet' => 1024, 'mobile' => 767 ) );
		$this->assertStringContainsString( '@media (max-width:1024px){.a', $out );
		$this->assertStringContainsString( '@media (max-width:767px){.b', $out );
		$this->assertStringContainsString( '@media (max-width:480px){.c', $out );
	}

	public function test_custom_breakpoints_move_widget_rules(): void {
		$out = WidgetCss::rewrite( self::CSS, array( 'laptop' => 1280, 'tablet' => 900, 'mobile' => 600 ) );
		$this->assertStringContainsString( '@media (max-width:900px){.a', $out );
		$this->assertStringContainsString( '@media (max-width:600px){.b', $out );
		$this->assertStringContainsString( '@media (max-width:480px){.c', $out );
		// Widths that are not widget breakpoints (WordPress admin bar) are left alone.
		$this->assertStringContainsString( '@media (max-width:782px){.d', $out );
	}

	public function test_small_phone_step_stays_below_a_narrow_mobile_breakpoint(): void {
		$out = WidgetCss::rewrite( self::CSS, array( 'laptop' => 1280, 'tablet' => 700, 'mobile' => 420 ) );
		$this->assertStringContainsString( '@media (max-width:420px){.b', $out );
		$this->assertStringContainsString( '@media (max-width:419px){.c', $out );
	}
}
