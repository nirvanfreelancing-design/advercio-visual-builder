<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Admin\Admin;
use Advercio\VisualBuilder\Plugin;

/**
 * Translations load from the plugin's languages/ folder: a real .mo for PHP
 * strings (written with core's MO class) and a JED JSON file for the editor
 * script, named the way `wp i18n make-json` names it. The files are written
 * for a test locale and removed afterwards.
 */
final class TranslationTest extends WpTestCase {

	private const DOMAIN = 'advercio-visual-builder';
	private const LOCALE = 'de_DE';

	/** @var string[] */
	private array $files = array();

	protected function setUp(): void {
		parent::setUp();
		add_filter( 'plugin_locale', array( $this, 'locale' ), 10, 2 );
		add_filter( 'determine_locale', array( $this, 'determine_locale' ) );
	}

	protected function tearDown(): void {
		remove_filter( 'plugin_locale', array( $this, 'locale' ) );
		remove_filter( 'determine_locale', array( $this, 'determine_locale' ) );
		foreach ( $this->files as $f ) {
			if ( is_file( $f ) ) {
				unlink( $f );
			}
		}
		unload_textdomain( self::DOMAIN );
		Plugin::load_textdomain();
		parent::tearDown();
	}

	/** @param string $locale Locale. @param string $domain Domain. */
	public function locale( $locale, $domain = '' ): string {
		return self::DOMAIN === $domain ? self::LOCALE : (string) $locale;
	}

	public function determine_locale(): string {
		return self::LOCALE;
	}

	public function test_php_strings_load_from_the_plugin_languages_folder(): void {
		require_once ABSPATH . WPINC . '/pomo/mo.php';
		$mo = new \MO();
		$mo->add_entry( new \Translation_Entry( array( 'singular' => 'Network', 'translations' => array( 'Netzwerk' ) ) ) );
		$file          = AVB_DIR . 'languages/' . self::DOMAIN . '-' . self::LOCALE . '.mo';
		$this->files[] = $file;
		$this->assertTrue( $mo->export_to_file( $file ) );

		unload_textdomain( self::DOMAIN );
		$this->assertTrue( Plugin::load_textdomain(), 'load_plugin_textdomain() did not find the .mo in languages/.' );
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
		$this->assertSame( 'Netzwerk', __( 'Network', self::DOMAIN ) );
	}

	public function test_editor_script_translations_load_for_the_registered_handle(): void {
		$this->as_admin();
		$page         = $this->page();
		$_GET['post'] = (string) $page;
		$md5          = md5( 'assets/editor.js' ); // The .pot references the built file by this path.
		$file          = AVB_DIR . 'languages/' . self::DOMAIN . '-' . self::LOCALE . '-' . $md5 . '.json';
		$this->files[] = $file;
		$json          = array(
			'domain'      => 'messages',
			'locale_data' => array( 'messages' => array( '' => array( 'domain' => 'messages', 'lang' => 'de' ), 'Undo' => array( 'Rückgängig' ) ) ),
		);
		file_put_contents( $file, wp_json_encode( $json ) );

		Admin::instance()->enqueue_editor();
		unset( $_GET['post'] );
		$this->assertTrue( wp_script_is( 'avb-editor', 'enqueued' ) );
		$loaded = load_script_textdomain( 'avb-editor', self::DOMAIN, AVB_DIR . 'languages' );
		$this->assertIsString( $loaded, 'No translation file was found for the avb-editor handle.' );
		$this->assertSame( array( 'Rückgängig' ), json_decode( $loaded, true )['locale_data']['messages']['Undo'] );
		wp_dequeue_script( 'avb-editor' );
	}
}
