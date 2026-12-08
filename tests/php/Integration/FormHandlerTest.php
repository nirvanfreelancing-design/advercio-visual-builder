<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Core\PostTypes;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Forms\FormHandler;

final class FormHandlerTest extends WpTestCase {

	private int $page;
	private string $form_id = 'form1234';

	protected function setUp(): void {
		parent::setUp();
		$this->as_admin();
		$this->page = $this->page();
		$form       = self::el(
			'form',
			array(
				'formName'         => 'Contact',
				'storeSubmissions' => true,
				'emailTo'          => '',
				'fields'           => array(
					array( 'type' => 'text', 'label' => 'Name', 'name' => 'name', 'required' => true ),
					array( 'type' => 'email', 'label' => 'Email', 'name' => 'email', 'required' => true ),
					array( 'type' => 'select', 'label' => 'Topic', 'name' => 'topic', 'options' => "Sales\nSupport" ),
				),
			),
			null,
			array( 'id' => $this->form_id )
		);
		Repository::save( $this->page, self::doc( array( $form ) ) );
		add_filter( 'pre_wp_mail', '__return_true' );
		wp_set_current_user( 0 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_wp_mail', '__return_true' );
		foreach ( get_posts( array( 'post_type' => PostTypes::SUBMISSION, 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_avb_source', 'meta_value' => $this->page ) ) as $p ) {
			wp_delete_post( $p->ID, true );
		}
		parent::tearDown();
	}

	private function params( array $fields ): array {
		return array_merge( array( '_avb_doc' => $this->page, '_avb_el' => $this->form_id, '_avb_ts' => time() - 10, '_avb_hp' => '' ), $fields );
	}

	private function client(): string {
		return 'test-' . wp_generate_password( 12, false );
	}

	public function test_valid_submission_is_stored_privately(): void {
		$res = FormHandler::handle( $this->params( array( 'name' => 'Asha <b>K</b>', 'email' => 'asha@example.com', 'topic' => 'Support' ) ), $this->client() );
		$this->assertIsArray( $res );
		$this->assertTrue( $res['success'] );
		$subs = get_posts( array( 'post_type' => PostTypes::SUBMISSION, 'post_status' => 'private', 'meta_key' => '_avb_source', 'meta_value' => $this->page ) );
		$this->assertCount( 1, $subs );
		$fields = json_decode( (string) get_post_meta( $subs[0]->ID, '_avb_fields', true ), true );
		$this->assertSame( 'Asha K', $fields['name']['value'] );
	}

	/**
	 * Runs WordPress's real wp_mail() and PHPMailer up to the built MIME message;
	 * only the final transport (SMTP / sendmail) is replaced. No mail is sent.
	 */
	public function test_notification_email_is_built_by_wp_mail(): void {
		global $phpmailer;
		require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
		require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
		$previous  = $phpmailer;
		$phpmailer = new class( true ) extends \PHPMailer\PHPMailer\PHPMailer {
			/** @var array<int, string> */
			public array $messages = array();
			public function send() {
				if ( ! $this->preSend() ) {
					return false;
				}
				$this->messages[] = $this->getSentMIMEMessage();
				return true;
			}
		};
		remove_filter( 'pre_wp_mail', '__return_true' );
		$failed = null;
		$on_fail = static function ( $error ) use ( &$failed ) {
			$failed = $error;
		};
		add_action( 'wp_mail_failed', $on_fail );
		// The test site's host is an IP, so core's default sender (wordpress@127.0.0.1) is
		// rejected by PHPMailer. Real sites have a domain; give the test one.
		$from = static fn() => 'wordpress@example.com';
		add_filter( 'wp_mail_from', $from );
		try {
			$doc = Repository::load( $this->page );
			$doc['elements'][0]['props']['emailTo']  = 'team@example.com';
			$doc['elements'][0]['props']['formName'] = "Contact\r\nBcc: evil@example.com";
			$this->as_admin();
			Repository::save( $this->page, $doc );
			wp_set_current_user( 0 );

			$res = FormHandler::handle( $this->params( array( 'name' => 'Asha', 'email' => 'asha@example.com', 'topic' => 'Sales' ) ), $this->client() );
			$this->assertTrue( $res['success'] );
			$this->assertNull( $failed, 'wp_mail reported no failure' );
			$this->assertCount( 1, $phpmailer->messages );
			$mime = $phpmailer->messages[0];
			$this->assertMatchesRegularExpression( '/^To: team@example\.com\r?$/m', $mime );
			$this->assertMatchesRegularExpression( '/^Reply-To: asha@example\.com\r?$/m', $mime );
			$head    = (array) iconv_mime_decode_headers( substr( $mime, 0, (int) strpos( $mime, "\r\n\r\n" ) ), ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8' );
			$subject = (string) $head['Subject'];
			$this->assertStringContainsString( 'New submission: Contact', $subject );
			$this->assertStringNotContainsString( "\n", $subject );
			$this->assertArrayNotHasKey( 'Bcc', $head, 'a newline in the form name cannot add headers' );
			$this->assertDoesNotMatchRegularExpression( '/^Bcc:/mi', $mime, 'a newline in the form name cannot add headers' );
			$this->assertStringContainsString( 'Name: Asha', $mime );
			$this->assertStringContainsString( 'Topic: Sales', $mime );

			// A forged email field value cannot inject a Reply-To with extra headers.
			$phpmailer->messages = array();
			$res = FormHandler::handle( $this->params( array( 'name' => 'B', 'email' => "b@example.com\r\nBcc: evil@example.com", 'topic' => 'Sales' ) ), $this->client() );
			$this->assertDoesNotMatchRegularExpression( '/^Bcc:/mi', implode( "\n", $phpmailer->messages ) );
		} finally {
			remove_action( 'wp_mail_failed', $on_fail );
			remove_filter( 'wp_mail_from', $from );
			add_filter( 'pre_wp_mail', '__return_true' );
			$phpmailer = $previous;
		}
	}

	public function test_required_and_invalid_fields_are_reported(): void {
		$res = FormHandler::handle( $this->params( array( 'name' => '', 'email' => 'not-an-email', 'topic' => 'Hacking' ) ), $this->client() );
		$this->assertInstanceOf( \WP_Error::class, $res );
		$fields = $res->get_error_data()['fields'];
		$this->assertArrayHasKey( 'name', $fields );
		$this->assertArrayHasKey( 'email', $fields );
		$this->assertArrayHasKey( 'topic', $fields, 'values outside the option list are rejected' );
	}

	public function test_bots_get_silent_success_without_storage(): void {
		foreach ( array( array( '_avb_hp' => 'spam' ), array( '_avb_ts' => time() ), array( '_avb_ts' => '' ) ) as $trap ) {
			$res = FormHandler::handle( array_merge( $this->params( array( 'name' => 'Bot', 'email' => 'b@example.com' ) ), $trap ), $this->client() );
			$this->assertTrue( $res['success'] );
		}
		$this->assertCount( 0, get_posts( array( 'post_type' => PostTypes::SUBMISSION, 'post_status' => 'any', 'meta_key' => '_avb_source', 'meta_value' => $this->page ) ) );
	}

	public function test_rate_limit(): void {
		$client = $this->client();
		for ( $i = 0; $i < FormHandler::RATE_LIMIT; $i++ ) {
			FormHandler::handle( $this->params( array( 'name' => 'n', 'email' => 'a@example.com' ) ), $client );
		}
		$res = FormHandler::handle( $this->params( array( 'name' => 'n', 'email' => 'a@example.com' ) ), $client );
		$this->assertInstanceOf( \WP_Error::class, $res );
		$this->assertSame( 429, $res->get_error_data()['status'] );
	}

	public function test_unknown_form_or_unpublished_page_is_rejected(): void {
		$this->assertInstanceOf( \WP_Error::class, FormHandler::handle( array( '_avb_doc' => $this->page, '_avb_el' => 'nope1234', '_avb_ts' => time() - 10 ), $this->client() ) );
		wp_update_post( array( 'ID' => $this->page, 'post_status' => 'draft' ) );
		$this->assertInstanceOf( \WP_Error::class, FormHandler::handle( $this->params( array( 'name' => 'n', 'email' => 'a@example.com' ) ), $this->client() ) );
	}
}
