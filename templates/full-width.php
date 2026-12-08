<?php
/**
 * Full-width layout: theme header and footer, builder content at full width.
 *
 * @package Advercio\VisualBuilder
 */

defined( 'ABSPATH' ) || exit;

\Advercio\VisualBuilder\ThemeBuilder\Integration::open_page( 'avb-full-width-layout' );
?>
<main id="avb-main" class="avb-main">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php
\Advercio\VisualBuilder\ThemeBuilder\Integration::close_page();
