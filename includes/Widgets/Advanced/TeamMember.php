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
 * Team member card.
 */
final class TeamMember extends Widget {
	public function type(): string {
		return 'team-member';
	}
	public function title(): string {
		return __( 'Team Member', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'user';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'photo', 'type' => 'media', 'label' => __( 'Photo', 'advercio-visual-builder' ) ),
			array( 'key' => 'name', 'type' => 'text', 'label' => __( 'Name', 'advercio-visual-builder' ), 'default' => __( 'Aarav Sharma', 'advercio-visual-builder' ) ),
			array( 'key' => 'role', 'type' => 'text', 'label' => __( 'Position', 'advercio-visual-builder' ), 'default' => __( 'Senior Reporter', 'advercio-visual-builder' ) ),
			array( 'key' => 'bio', 'type' => 'textarea', 'label' => __( 'Bio', 'advercio-visual-builder' ), 'default' => '' ),
			array( 'key' => 'email', 'type' => 'link', 'label' => __( 'Profile / email link', 'advercio-visual-builder' ) ),
			self::align_control(),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$photo = $this->image_html( $props['photo'] ?? null, 'medium', array( 'class' => 'avb-team-photo' ) );
		$link  = $this->link_attrs( $props['email'] ?? null );
		$name  = esc_html( (string) ( $props['name'] ?? '' ) );
		return '<div class="avb-team-card">' . $photo . '<h3 class="avb-team-name">' . ( '' !== $link ? '<a' . $link . '>' . $name . '</a>' : $name ) . '</h3><p class="avb-team-role">' . esc_html( (string) ( $props['role'] ?? '' ) ) . '</p>' . ( '' !== ( $props['bio'] ?? '' ) ? '<p class="avb-team-bio">' . esc_html( $props['bio'] ) . '</p>' : '' ) . '</div>';
	}
}
