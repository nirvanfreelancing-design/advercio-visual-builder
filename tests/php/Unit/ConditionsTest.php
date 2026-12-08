<?php
namespace Advercio\VisualBuilder\Tests\Unit;

use Advercio\VisualBuilder\ThemeBuilder\Conditions;
use PHPUnit\Framework\TestCase;

final class ConditionsTest extends TestCase {

	private function c( string $rule, array $ids = array(), string $type = 'include', string $post_type = '' ): array {
		return array( 'type' => $type, 'rule' => $rule, 'ids' => $ids, 'postType' => $post_type );
	}

	private function single_post( int $id = 5, array $cats = array( 3 ) ): array {
		return array( 'singular' => true, 'post_type' => 'post', 'post_id' => $id, 'author_id' => 2, 'terms' => array( 'category' => $cats, 'post_tag' => array() ) );
	}

	public function test_specific_beats_general(): void {
		$templates = array(
			array( 'id' => 1, 'conditions' => array( $this->c( 'entire_site' ) ), 'priority' => 100, 'modified' => '2026-01-02' ),
			array( 'id' => 2, 'conditions' => array( $this->c( 'post', array( 5 ) ) ), 'priority' => 0, 'modified' => '2026-01-01' ),
		);
		$this->assertSame( 2, Conditions::resolve( $templates, $this->single_post() )['winner'] );
	}

	public function test_exclusion_vetoes(): void {
		$conds = array( $this->c( 'entire_site' ), $this->c( 'in_category', array( 3 ), 'exclude' ) );
		$this->assertSame( 0, Conditions::evaluate( $conds, $this->single_post() ) );
		$this->assertGreaterThan( 0, Conditions::evaluate( $conds, $this->single_post( 6, array( 9 ) ) ) );
	}

	public function test_tie_break_priority_then_modified_then_id(): void {
		$ctx = $this->single_post();
		$base = array( 'conditions' => array( $this->c( 'singular' ) ) );
		$r = Conditions::resolve(
			array(
				$base + array( 'id' => 1, 'priority' => 5, 'modified' => '2026-01-01' ),
				$base + array( 'id' => 2, 'priority' => 1, 'modified' => '2026-06-01' ),
			),
			$ctx
		);
		$this->assertSame( 1, $r['winner'], 'higher priority wins' );
		$r = Conditions::resolve(
			array(
				$base + array( 'id' => 1, 'priority' => 0, 'modified' => '2026-01-01 10:00:00' ),
				$base + array( 'id' => 2, 'priority' => 0, 'modified' => '2026-03-01 10:00:00' ),
			),
			$ctx
		);
		$this->assertSame( 2, $r['winner'], 'newer wins at equal priority' );
		$this->assertSame( array( 1 ), $r['conflicts'] );
		$r = Conditions::resolve(
			array(
				$base + array( 'id' => 7, 'priority' => 0, 'modified' => '2026-01-01' ),
				$base + array( 'id' => 9, 'priority' => 0, 'modified' => '2026-01-01' ),
			),
			$ctx
		);
		$this->assertSame( 9, $r['winner'], 'higher ID wins on a full tie (deterministic)' );
	}

	public function test_resolution_is_order_independent(): void {
		$ctx = $this->single_post();
		$list = array(
			array( 'id' => 3, 'conditions' => array( $this->c( 'singular' ) ), 'priority' => 0, 'modified' => '2026-01-01' ),
			array( 'id' => 4, 'conditions' => array( $this->c( 'in_category', array( 3 ) ) ), 'priority' => 0, 'modified' => '2026-01-01' ),
			array( 'id' => 5, 'conditions' => array( $this->c( 'entire_site' ) ), 'priority' => 9, 'modified' => '2026-01-01' ),
		);
		$a = Conditions::resolve( $list, $ctx )['winner'];
		$b = Conditions::resolve( array_reverse( $list ), $ctx )['winner'];
		$this->assertSame( 4, $a );
		$this->assertSame( $a, $b );
	}

	public function test_archives_and_special_pages(): void {
		$this->assertGreaterThan( 0, Conditions::match( $this->c( 'category_archive', array( 3 ) ), array( 'archive' => true, 'archive_kind' => 'category', 'archive_term_id' => 3 ) ) );
		$this->assertSame( 0, Conditions::match( $this->c( 'category_archive', array( 4 ) ), array( 'archive' => true, 'archive_kind' => 'category', 'archive_term_id' => 3 ) ) );
		$this->assertGreaterThan( 0, Conditions::match( $this->c( 'not_found' ), array( 'not_found' => true ) ) );
		$this->assertSame( 0, Conditions::match( $this->c( 'search' ), $this->single_post() ) );
	}

	public function test_sanitize_drops_unknown_rules_and_caps_ids(): void {
		$out = Conditions::sanitize( array( array( 'rule' => 'bogus' ), array( 'rule' => 'post', 'ids' => array( '7', 'x', 7 ), 'type' => 'weird' ) ) );
		$this->assertCount( 1, $out );
		$this->assertSame( array( 7 ), $out[0]['ids'] );
		$this->assertSame( 'include', $out[0]['type'] );
	}

	public function test_no_match_no_winner(): void {
		$this->assertSame( 0, Conditions::resolve( array( array( 'id' => 1, 'conditions' => array(), 'priority' => 0, 'modified' => '' ) ), $this->single_post() )['winner'] );
	}
}
