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
