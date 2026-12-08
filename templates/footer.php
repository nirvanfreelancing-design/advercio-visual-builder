<?php
/**
 * Footer replacement for classic themes (Theme Builder footer template).
 *
 * @package Advercio\VisualBuilder
 */

defined( 'ABSPATH' ) || exit;
?>
</div>
<?php
// Escaped by the renderer.
echo \Advercio\VisualBuilder\ThemeBuilder\Integration::instance()->footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
wp_footer();
?>
</body>
</html>
