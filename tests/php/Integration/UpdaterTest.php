<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Updates\Updater;

/**
 * Runs the bundled Plugin Update Checker inside real WordPress. Only the HTTP
 * layer is replaced (pre_http_request): GitHub's API is answered with fixed
 * JSON, so no request leaves the machine. This checks our configuration of PUC
 * (repository, release-asset matching, no token), not GitHub itself.
 */
final class UpdaterTest extends WpTestCase {

	private const API = 'https://api.github.com/repos/nirvanfreelancing-design/advercio-visual-builder/';

	/** @var array<int, array{url:string, headers:array<string,string>}> */
	private array $requests = array();

	/** @var array<string, mixed>|null */
	private ?array $latest = null;

	protected function setUp(): void {
		parent::setUp();
		if ( ! is_readable( AVB_DIR . 'vendor/yahnis-elsts/plugin-update-checker/load-v5p7.php' ) && ! glob( AVB_DIR . 'vendor/yahnis-elsts/plugin-update-checker/load-v5p*.php' ) ) {
			$this->markTestSkipped( 'Plugin Update Checker is not installed (run composer install).' );
		}
		add_filter( 'pre_http_request', array( $this, 'fake_github' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'fake_github' ), 10 );
		parent::tearDown();
	}

	/**
	 * @param false|array<string, mixed> $pre  Short-circuit value.
	 * @param array<string, mixed>       $args Request args.
	 * @return array<string, mixed>
	 */
	public function fake_github( $pre, array $args, string $url ): array {
		$this->requests[] = array( 'url' => $url, 'headers' => (array) ( $args['headers'] ?? array() ) );
		if ( null !== $this->latest && 0 === strpos( $url, self::API . 'releases/latest' ) ) {
			return $this->response( 200, $this->latest );
		}
		return $this->response( 404, array( 'message' => 'Not Found' ) );
	}

	/**
	 * @param array<string, mixed> $body JSON body.
	 * @return array<string, mixed>
	 */
	private function response( int $code, array $body ): array {
		return array(
			'headers'  => array( 'content-type' => 'application/json' ),
			'body'     => (string) wp_json_encode( $body ),
			'response' => array( 'code' => $code, 'message' => 200 === $code ? 'OK' : 'Not Found' ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function release( string $tag, array $assets ): array {
		return array(
			'tag_name'     => $tag,
			'name'         => $tag,
			'body'         => 'Release notes',
			'draft'        => false,
			'prerelease'   => false,
			'created_at'   => '2026-12-08T00:00:00Z',
			'published_at' => '2026-12-08T00:00:00Z',
			'html_url'     => 'https://github.com/nirvanfreelancing-design/advercio-visual-builder/releases/tag/' . $tag,
			'zipball_url'  => self::API . 'zipball/' . $tag,
			'assets'       => $assets,
		);
	}

	public function test_newer_release_with_zip_asset_is_offered_as_update(): void {
		$zip          = 'https://github.com/nirvanfreelancing-design/advercio-visual-builder/releases/download/v9.9.9/advercio-visual-builder.zip';
		$this->latest = $this->release(
			'v9.9.9',
			array(
				array( 'name' => 'source-notes.txt', 'browser_download_url' => 'https://example.invalid/notes.txt', 'url' => self::API . 'releases/assets/1', 'download_count' => 0 ),
				array( 'name' => 'advercio-visual-builder.zip', 'browser_download_url' => $zip, 'url' => self::API . 'releases/assets/2', 'download_count' => 0 ),
			)
		);
		$checker = Updater::register();
		$this->assertIsObject( $checker );
		$update = $checker->requestUpdate();
		$this->assertNotNull( $update, 'an update is found' );
		$this->assertSame( '9.9.9', $update->version );
		$this->assertSame( $zip, $update->download_url, 'the release ZIP asset is used, not the source zipball' );
		$this->assertTrue( version_compare( $update->version, AVB_VERSION, '>' ) );

		$this->assertNotEmpty( $this->requests );
		foreach ( $this->requests as $req ) {
			$this->assertStringStartsWith( 'https://api.github.com/repos/nirvanfreelancing-design/advercio-visual-builder/', $req['url'] );
			$this->assertArrayNotHasKey( 'Authorization', $req['headers'], 'no token is sent without AVB_UPDATE_TOKEN' );
			$this->assertStringNotContainsString( 'access_token', $req['url'] );
		}
	}

	public function test_release_without_the_zip_asset_is_not_offered(): void {
		// GitHub's source zipball has no built assets/ or vendor/, so installing it
		// would break the plugin. A release without our ZIP must not be offered.
		$this->latest = $this->release( 'v9.9.9', array( array( 'name' => 'notes.txt', 'browser_download_url' => 'https://example.invalid/notes.txt', 'url' => self::API . 'releases/assets/1', 'download_count' => 0 ) ) );
		$update       = Updater::register()->requestUpdate();
		$this->assertNull( $update, 'no update without the advercio-visual-builder.zip asset' );
	}

	public function test_updates_can_be_disabled(): void {
		add_filter( 'avb/updates/enabled', '__return_false' );
		try {
			$this->assertNull( Updater::register() );
		} finally {
			remove_filter( 'avb/updates/enabled', '__return_false' );
		}
	}
}
