<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Core\Installer;
use Advercio\VisualBuilder\Core\Settings;
use Advercio\VisualBuilder\Document\Repository;

/**
 * Real multisite network (scripts/setup-wp-sqlite.sh with AVB_MULTISITE=1).
 * Skipped on single-site installs. Each test creates its own subsite and
 * deletes it afterwards, so the main site is never touched.
 */
final class MultisiteTest extends WpTestCase {

	private int $site = 0;

	protected function setUp(): void {
		parent::setUp();
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite test: run against a network (AVB_MULTISITE=1 in the setup script).' );
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( ! is_plugin_active_for_network( plugin_basename( AVB_FILE ) ) ) {
			$this->markTestSkipped( 'Multisite test: the plugin must be network-activated.' );
		}
		// Core reads REMOTE_ADDR when it creates a site; a CLI run has none.
		$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
		$site = wp_insert_site(
			array(
				'domain'  => get_network()->domain,
				'path'    => '/avbtest' . wp_generate_password( 6, false, false ) . '/',
				'title'   => 'AVB test site',
				'user_id' => 1,
			)
		);
		$this->assertIsInt( $site );
		$this->site = $site;
	}

	protected function tearDown(): void {
		if ( $this->site ) {
			if ( ms_is_switched() ) {
				restore_current_blog();
			}
			require_once ABSPATH . 'wp-admin/includes/ms.php';
			wp_delete_site( $this->site );
		}
		parent::tearDown();
	}

	public function test_site_created_while_network_active_is_set_up(): void {
		switch_to_blog( $this->site );
		$this->assertSame( Installer::DB_VERSION, (int) get_option( Installer::DB_OPTION ) );
		$this->assertIsArray( get_option( Settings::OPTION ) );
		restore_current_blog();
	}

	public function test_documents_and_settings_are_per_site(): void {
		$main_breakpoints = Settings::get()['breakpoints'];
		switch_to_blog( $this->site );
		$s                            = Settings::get();
		$s['breakpoints']['tablet']   = 900;
		Settings::update( $s );
		$page = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Subsite page' ) );
		$this->assertNotWPError( Repository::save( $page, self::doc( array( self::el( 'heading', array( 'text' => 'Only on the subsite' ) ) ) ) ) );
		$this->assertSame( 900, Settings::get()['breakpoints']['tablet'] );
		$this->assertStringContainsString( 'Only on the subsite', (string) Repository::load( $page )['elements'][0]['props']['text'] );
		restore_current_blog();

		$this->assertSame( $main_breakpoints, Settings::get()['breakpoints'], 'Main site settings must not change.' );
		$other = get_post( $page );
		$this->assertTrue( null === $other || 'Subsite page' !== $other->post_title, 'The subsite page must not appear on the main site.' );
	}

	public function test_site_admin_without_unfiltered_html_cannot_store_scripts(): void {
		$admin = $this->user( 'subscriber' );
		add_user_to_blog( $this->site, $admin, 'administrator' );
		switch_to_blog( $this->site );
		wp_set_current_user( $admin );
		$this->assertTrue( current_user_can( 'edit_pages' ) );
		$this->assertFalse( current_user_can( 'unfiltered_html' ), 'On multisite only super admins have unfiltered_html.' );

		$page = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Script test', 'post_author' => $admin ) );
		$res  = $this->rest( 'POST', "/avb/v1/documents/$page", array( 'document' => self::doc( array( self::el( 'html', array( 'html' => '<p>kept</p><script>steal()</script>' ) ) ) ), 'baseVersion' => 0 ) );
		$this->assertSame( 200, $res->get_status() );
		$html = (string) Repository::load( $page )['elements'][0]['props']['html'];
		$this->assertStringContainsString( '<p>kept</p>', $html );
		$this->assertStringNotContainsString( '<script', $html );
		wp_set_current_user( 0 );
		restore_current_blog();
	}

	public function test_uninstall_cleans_a_site_and_keeps_data_unless_asked(): void {
		switch_to_blog( $this->site );
		$tpl = (int) wp_insert_post( array( 'post_type' => 'avb_template', 'post_status' => 'publish', 'post_title' => 'Tpl' ) );

		Installer::uninstall_site( false );
		$this->assertFalse( get_option( Settings::OPTION ) );
		$this->assertFalse( get_option( Installer::DB_OPTION ) );
		$this->assertNotNull( get_post( $tpl ), 'Builder data stays without AVB_REMOVE_ALL_DATA.' );

		Installer::uninstall_site( true );
		$this->assertNull( get_post( $tpl ) );
		restore_current_blog();
	}

	/** @param mixed $actual */
	private function assertNotWPError( $actual ): void {
		$this->assertFalse( is_wp_error( $actual ), is_wp_error( $actual ) ? $actual->get_error_message() : '' );
	}
}
