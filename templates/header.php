<?php
/**
 * Header replacement for classic themes (Theme Builder header template).
 *
 * @package Advercio\VisualBuilder
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'avb-has-header' ); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#avb-content"><?php esc_html_e( 'Skip to content', 'advercio-visual-builder' ); ?></a>
<?php
// Escaped by the renderer.
echo \Advercio\VisualBuilder\ThemeBuilder\Integration::instance()->header_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div id="avb-content" class="avb-site-content">
