<?php
/**
 * Canvas layout: a blank page with only the builder content (no theme header/footer).
 *
 * @package Advercio\VisualBuilder
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'avb-canvas-layout' ); ?>>
<?php wp_body_open(); ?>
<main id="avb-main" class="avb-main">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php wp_footer(); ?>
</body>
</html>
