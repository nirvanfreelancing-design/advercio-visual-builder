<?php
/**
 * Secure server-side form submission handling.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Forms;

use Advercio\VisualBuilder\Core\PostTypes;
use Advercio\VisualBuilder\Document\Document;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Widgets\Advanced\Form;
use Advercio\VisualBuilder\Widgets\Controls;
use Advercio\VisualBuilder\Widgets\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Validates submissions against the stored form definition.
 */
final class FormHandler {

	public const RATE_LIMIT  = 5;
	public const RATE_WINDOW = 60;
	public const MIN_SECONDS = 2;

	/**
	 * Register hooks.
	 */
	public static function register(): void {
		add_action(
			'rest_api_init',
			static function () {
				register_rest_route(
					'avb/v1',
					'/forms/submit',
					array(
						'methods'             => 'POST',
						'callback'            => array( self::class, 'rest_submit' ),
						'permission_callback' => '__return_true', // Public endpoint; protected by validation, honeypot and rate limiting.
					)
				);
			}
		);
	}

	/**
	 * REST callback.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function rest_submit( \WP_REST_Request $request ) {
		$result = self::handle( (array) $request->get_params(), self::client_key() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $result );
	}

	/**
	 * Hashed client identifier for rate limiting (no raw IP is stored).
	 */
	private static function client_key(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return wp_hash( $ip . '|avb-form' );
	}

	/**
	 * Find the stored form element.
	 *
	 * @param int    $doc_id     Document (post/template) ID.
	 * @param string $element_id Element ID.
	 * @return array<string, mixed>|null
	 */
	public static function find_form( int $doc_id, string $element_id ): ?array {
		$post = get_post( $doc_id );
		if ( ! $post || 'publish' !== $post->post_status || ! Repository::is_enabled( $doc_id ) ) {
			return null;
		}
		$doc = Repository::load( $doc_id );
		if ( ! $doc || ! preg_match( Document::ID_PATTERN, $element_id ) ) {
			return null;
		}
		$el = Document::find( (array) $doc['elements'], $element_id );
		return ( $el && 'form' === ( $el['type'] ?? '' ) ) ? $el : null;
	}

	/**
	 * Process a submission.
	 *
	 * @param array<string, mixed> $params Request params.
	 * @param string               $client Client key.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function handle( array $params, string $client ) {
		$generic = new \WP_Error( 'avb_form_invalid', __( 'The form could not be submitted.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
		$el      = self::find_form( absint( $params['_avb_doc'] ?? 0 ), (string) ( $params['_avb_el'] ?? '' ) );
		if ( ! $el ) {
			return $generic;
		}
		// Honeypot and minimum fill time: respond as success to avoid tipping off bots.
		$ts = absint( $params['_avb_ts'] ?? 0 );
		if ( '' !== (string) ( $params['_avb_hp'] ?? '' ) || ( ! $ts || time() - $ts < self::MIN_SECONDS ) ) {
			return array( 'success' => true, 'message' => '' );
		}
		$rate_key = 'avb_rl_' . substr( $client, 0, 32 );
		$count    = (int) get_transient( $rate_key );
		if ( $count >= self::RATE_LIMIT ) {
			return new \WP_Error( 'avb_form_rate', __( 'Too many submissions. Please try again in a minute.', 'advercio-visual-builder' ), array( 'status' => 429 ) );
		}
		set_transient( $rate_key, $count + 1, self::RATE_WINDOW );

		$widget = Registry::instance()->get( 'form' );
		$props  = array_merge( $widget ? Controls::defaults( $widget->controls() ) : array(), (array) $el['props'] );
		$fields = array();
		$errors = array();
		foreach ( array_values( (array) ( $props['fields'] ?? array() ) ) as $i => $field ) {
			$key   = Form::field_key( $field, $i );
			$label = (string) ( $field['label'] ?? $key );
			$type  = in_array( $field['type'] ?? '', Form::FIELD_TYPES, true ) ? $field['type'] : 'text';
			$raw   = $params[ $key ] ?? '';
			$value = self::validate_field( $type, $raw, $field );
			if ( null === $value ) {
				/* translators: %s: field label */
				$errors[ $key ] = sprintf( __( '%s is invalid.', 'advercio-visual-builder' ), $label );
				continue;
			}
			if ( ! empty( $field['required'] ) && ( '' === $value || array() === $value ) ) {
				/* translators: %s: field label */
				$errors[ $key ] = sprintf( __( '%s is required.', 'advercio-visual-builder' ), $label );
				continue;
			}
			$fields[ $key ] = array(
				'label' => $label,
				'type'  => $type,
				'value' => $value,
			);
		}
		if ( $errors ) {
			return new \WP_Error( 'avb_form_validation', (string) ( $props['errorMessage'] ?? '' ), array( 'status' => 422, 'fields' => $errors ) );
		}

		$form_name = (string) ( $props['formName'] ?? __( 'Form', 'advercio-visual-builder' ) );
		if ( ! empty( $props['storeSubmissions'] ) ) {
			$sub_id = wp_insert_post(
				array(
					'post_type'   => PostTypes::SUBMISSION,
					'post_status' => 'private',
					/* translators: 1: form name, 2: date */
					'post_title'  => sprintf( __( '%1$s — %2$s', 'advercio-visual-builder' ), $form_name, wp_date( 'Y-m-d H:i' ) ),
				),
				true
			);
			if ( ! is_wp_error( $sub_id ) ) {
				update_post_meta( $sub_id, '_avb_fields', wp_slash( (string) wp_json_encode( $fields, JSON_UNESCAPED_UNICODE ) ) );
				update_post_meta( $sub_id, '_avb_source', absint( $params['_avb_doc'] ?? 0 ) );
			}
		}
		self::send_email( $props, $fields, $form_name );
		/**
		 * Fires after a valid form submission.
		 *
		 * @param array<string, mixed> $fields Validated fields.
		 * @param array<string, mixed> $props  Form props.
		 */
		do_action( 'avb/form/submitted', $fields, $props );
		return array( 'success' => true, 'message' => (string) ( $props['successMessage'] ?? '' ) );
	}

	/**
	 * Validate a single field value. Returns null when invalid.
	 *
	 * @param string               $type  Field type.
	 * @param mixed                $raw   Raw value.
	 * @param array<string, mixed> $field Field definition.
	 * @return string|array<int,string>|null
	 */
	public static function validate_field( string $type, $raw, array $field ) {
		$options = Form::options( $field );
		if ( 'checkbox' === $type && is_array( $raw ) ) {
			$vals = array_values( array_map( 'strval', array_filter( $raw, 'is_scalar' ) ) );
			return array_diff( $vals, $options ) ? null : $vals;
		}
		if ( ! is_scalar( $raw ) ) {
			return null;
		}
		$raw = trim( (string) $raw );
		if ( mb_strlen( $raw ) > 5000 ) {
			return null;
		}
		if ( '' === $raw ) {
			return '';
		}
		switch ( $type ) {
			case 'email':
				$email = sanitize_email( $raw );
				return is_email( $email ) ? $email : null;
			case 'tel':
				return preg_match( '/^[0-9+()\-.\s]{5,30}$/', $raw ) ? $raw : null;
			case 'url':
				$url = esc_url_raw( $raw, array( 'http', 'https' ) );
				return '' !== $url ? $url : null;
			case 'number':
				return is_numeric( $raw ) ? $raw : null;
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : null;
			case 'select':
			case 'radio':
				return in_array( $raw, $options, true ) ? $raw : null;
			case 'checkbox':
				return ( ! $options || in_array( $raw, $options, true ) || in_array( $raw, array( 'on', '1', (string) ( $field['label'] ?? '' ) ), true ) ) ? $raw : null;
			case 'textarea':
				return sanitize_textarea_field( $raw );
			default:
				return sanitize_text_field( $raw );
		}
	}

	/**
	 * Email the submission.
	 *
	 * @param array<string, mixed> $props     Form props.
	 * @param array<string, mixed> $fields    Fields.
	 * @param string               $form_name Form name.
	 */
	private static function send_email( array $props, array $fields, string $form_name ): void {
		$to = sanitize_email( (string) ( $props['emailTo'] ?? '' ) );
		if ( ! is_email( $to ) ) {
			$to = (string) get_option( 'admin_email' );
		}
		$lines   = array();
		$headers = array();
		foreach ( $fields as $f ) {
			$value   = is_array( $f['value'] ) ? implode( ', ', $f['value'] ) : (string) $f['value'];
			$lines[] = $f['label'] . ': ' . $value;
			if ( 'email' === $f['type'] && is_email( $value ) && ! $headers ) {
				$headers[] = 'Reply-To: ' . str_replace( array( "\r", "\n" ), '', $value );
			}
		}
		/* translators: 1: site name, 2: form name */
		$subject = sprintf( __( '[%1$s] New submission: %2$s', 'advercio-visual-builder' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $form_name );
		wp_mail( $to, str_replace( array( "\r", "\n" ), ' ', $subject ), implode( "\n", $lines ), $headers );
	}
}
