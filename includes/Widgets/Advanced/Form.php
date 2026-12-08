<?php
/**
 * Advanced widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Advanced;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
/**
 * Form widget. Submissions are validated server-side against the stored
 * definition of this element (never against browser-supplied field lists).
 */
final class Form extends Widget {
	public const FIELD_TYPES = array( 'text', 'email', 'tel', 'textarea', 'select', 'checkbox', 'radio', 'number', 'url', 'date' );
	public function type(): string {
		return 'form';
	}
	public function title(): string {
		return __( 'Form', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'mail';
	}
	public function category(): string {
		return 'form';
	}
	public function keywords(): array {
		return array( 'contact', 'subscribe', 'input', 'newsletter' );
	}
	public function scripts(): array {
		return array( 'forms' );
	}
	public function controls(): array {
		$types = array();
		foreach ( self::FIELD_TYPES as $t ) {
			$types[ $t ] = ucfirst( $t );
		}
		return array(
			array( 'key' => 'formName', 'type' => 'text', 'label' => __( 'Form name', 'advercio-visual-builder' ), 'default' => __( 'Contact form', 'advercio-visual-builder' ) ),
			array(
				'key'        => 'fields',
				'type'       => 'repeater',
				'label'      => __( 'Fields', 'advercio-visual-builder' ),
				'titleField' => 'label',
				'max'        => 40,
				'fields'     => array(
					array( 'key' => 'type', 'type' => 'select', 'label' => __( 'Type', 'advercio-visual-builder' ), 'default' => 'text', 'options' => $types ),
					array( 'key' => 'label', 'type' => 'text', 'label' => __( 'Label', 'advercio-visual-builder' ), 'default' => __( 'Field', 'advercio-visual-builder' ) ),
					array( 'key' => 'name', 'type' => 'text', 'label' => __( 'Field key', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'placeholder', 'type' => 'text', 'label' => __( 'Placeholder', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'options', 'type' => 'textarea', 'label' => __( 'Options (one per line)', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'required', 'type' => 'toggle', 'label' => __( 'Required', 'advercio-visual-builder' ), 'default' => false ),
					array( 'key' => 'width', 'type' => 'select', 'label' => __( 'Width', 'advercio-visual-builder' ), 'default' => '100', 'options' => array( '100' => '100%', '50' => '50%', '33' => '33%' ) ),
				),
				'default'    => array(
					array( '_id' => 'f1', 'type' => 'text', 'label' => __( 'Name', 'advercio-visual-builder' ), 'name' => 'name', 'required' => true, 'width' => '50' ),
					array( '_id' => 'f2', 'type' => 'email', 'label' => __( 'Email', 'advercio-visual-builder' ), 'name' => 'email', 'required' => true, 'width' => '50' ),
					array( '_id' => 'f3', 'type' => 'textarea', 'label' => __( 'Message', 'advercio-visual-builder' ), 'name' => 'message', 'required' => true, 'width' => '100' ),
				),
			),
			array( 'key' => 'submitText', 'type' => 'text', 'label' => __( 'Submit button', 'advercio-visual-builder' ), 'default' => __( 'Send message', 'advercio-visual-builder' ) ),
			array( 'key' => 'successMessage', 'type' => 'text', 'label' => __( 'Success message', 'advercio-visual-builder' ), 'default' => __( 'Thank you! Your message has been sent.', 'advercio-visual-builder' ) ),
			array( 'key' => 'errorMessage', 'type' => 'text', 'label' => __( 'Error message', 'advercio-visual-builder' ), 'default' => __( 'Something went wrong. Please check the form and try again.', 'advercio-visual-builder' ) ),
			array( 'key' => 'emailTo', 'type' => 'text', 'label' => __( 'Send to email', 'advercio-visual-builder' ), 'default' => '', 'help' => __( 'Defaults to the site admin email.', 'advercio-visual-builder' ) ),
			array( 'key' => 'storeSubmissions', 'type' => 'toggle', 'label' => __( 'Store submissions', 'advercio-visual-builder' ), 'default' => true ),
			self::css_control( 'fieldBg', __( 'Field background', 'advercio-visual-builder' ), 'color', 'input,select,textarea', 'background-color', 'color', 'fields' ),
			self::css_control( 'fieldBorder', __( 'Field border', 'advercio-visual-builder' ), 'color', 'input,select,textarea', 'border-color', 'color', 'fields' ),
			self::css_control( 'fieldRadius', __( 'Field radius', 'advercio-visual-builder' ), 'length', 'input,select,textarea', 'border-radius', 'spacing', 'fields' ),
		);
	}
	/**
	 * Normalised field key.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param int                  $i     Index.
	 */
	public static function field_key( array $field, int $i ): string {
		$key = sanitize_key( (string) ( $field['name'] ?? '' ) );
		return '' !== $key ? $key : 'field_' . $i;
	}
	/**
	 * Option list for select/radio/checkbox fields.
	 *
	 * @param array<string, mixed> $field Field.
	 * @return array<int, string>
	 */
	public static function options( array $field ): array {
		return array_values( array_filter( array_map( 'trim', explode( "\n", (string) ( $field['options'] ?? '' ) ) ), static function ( string $line ): bool {
			return '' !== $line;
		} ) );
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$id   = 'avb-form-' . $element['id'];
		$rows = '';
		foreach ( array_values( (array) ( $props['fields'] ?? array() ) ) as $i => $field ) {
			$type  = in_array( $field['type'] ?? '', self::FIELD_TYPES, true ) ? $field['type'] : 'text';
			$key   = self::field_key( $field, $i );
			$fid   = $id . '-' . $key;
			$req   = ! empty( $field['required'] );
			$label = esc_html( (string) ( $field['label'] ?? '' ) ) . ( $req ? ' <span class="avb-required" aria-hidden="true">*</span>' : '' );
			$ph    = '' !== ( $field['placeholder'] ?? '' ) ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '';
			$ra    = $req ? ' required aria-required="true"' : '';
			$width = (string) ( $field['width'] ?? '100' );
			$width = in_array( $width, array( '100', '50', '33' ), true ) ? $width : '100';
			switch ( $type ) {
				case 'textarea':
					$input = '<label for="' . esc_attr( $fid ) . '">' . $label . '</label><textarea id="' . esc_attr( $fid ) . '" name="' . esc_attr( $key ) . '" rows="5"' . $ph . $ra . '></textarea>';
					break;
				case 'select':
					$opts = '<option value="">' . esc_html__( '— Select —', 'advercio-visual-builder' ) . '</option>';
					foreach ( self::options( $field ) as $o ) {
						$opts .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
					}
					$input = '<label for="' . esc_attr( $fid ) . '">' . $label . '</label><select id="' . esc_attr( $fid ) . '" name="' . esc_attr( $key ) . '"' . $ra . '>' . $opts . '</select>';
					break;
				case 'radio':
				case 'checkbox':
					$opts  = self::options( $field );
					$multi = 'checkbox' === $type && count( $opts ) > 1;
					$items = '';
					foreach ( $opts ?: array( (string) ( $field['label'] ?? '' ) ) as $j => $o ) {
						$items .= '<label class="avb-choice"><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $key . ( $multi ? '[]' : '' ) ) . '" value="' . esc_attr( $o ) . '"' . ( 'radio' === $type && $req && 0 === $j ? ' required' : '' ) . ( 'checkbox' === $type && $req && ! $multi ? ' required' : '' ) . '> <span>' . esc_html( $o ) . '</span></label>';
					}
					$input = '<fieldset><legend>' . $label . '</legend>' . $items . '</fieldset>';
					break;
				default:
					$input = '<label for="' . esc_attr( $fid ) . '">' . $label . '</label><input type="' . esc_attr( $type ) . '" id="' . esc_attr( $fid ) . '" name="' . esc_attr( $key ) . '"' . $ph . $ra . ( 'email' === $type ? ' autocomplete="email"' : '' ) . ( 'tel' === $type ? ' autocomplete="tel"' : '' ) . '>';
			}
			$rows .= '<div class="avb-field avb-field--' . esc_attr( $type ) . ' avb-w-' . esc_attr( $width ) . '">' . $input . '</div>';
		}
		$hidden  = '<input type="hidden" name="_avb_doc" value="' . (int) $ctx->document_id . '"><input type="hidden" name="_avb_el" value="' . esc_attr( (string) $element['id'] ) . '">';
		$hidden .= '<div class="avb-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'advercio-visual-builder' ) . '<input type="text" name="_avb_hp" tabindex="-1" autocomplete="off"></label></div><input type="hidden" name="_avb_ts" value="' . esc_attr( (string) time() ) . '">';
		return '<form class="avb-form" novalidate data-success="' . esc_attr( (string) ( $props['successMessage'] ?? '' ) ) . '" data-error="' . esc_attr( (string) ( $props['errorMessage'] ?? '' ) ) . '" aria-label="' . esc_attr( (string) ( $props['formName'] ?? '' ) ) . '">' . $rows . $hidden . '<div class="avb-field avb-w-100"><button type="submit" class="avb-button avb-button--primary"><span class="avb-button-text">' . esc_html( (string) ( $props['submitText'] ?? '' ) ) . '</span></button></div><div class="avb-form-status" role="status" aria-live="polite"></div></form>';
	}
}
