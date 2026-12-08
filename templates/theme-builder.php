<?php
/**
 * Theme Builder location template (single, archive, search, 404, homepage).
 *
 * @package Advercio\VisualBuilder
 */

defined( 'ABSPATH' ) || exit;

$avb_integration = \Advercio\VisualBuilder\ThemeBuilder\Integration::instance();
\Advercio\VisualBuilder\ThemeBuilder\Integration::open_page( 'avb-theme-template' );
?>
<main id="avb-main" class="avb-main">
	<?php
	// Escaped by the renderer.
	echo $avb_integration->render_location_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	?>
</main>
<?php
\Advercio\VisualBuilder\ThemeBuilder\Integration::close_page();
