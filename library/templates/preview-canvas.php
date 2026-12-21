<?php
/**
 * Preview canvas.
 *
 * Replaces the theme template when the homepage lists posts, so those
 * posts are not rendered. A static front page keeps its own template.
 * Theme styles still load.
 *
 * Block themes render their header and footer before wp_head(), the same way
 * WordPress renders a block template. Layout styles are registered during that
 * render and printed in the head.
 *
 * @package Forminator
 */

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

$use_theme_header = ! wp_is_block_theme() && locate_template( 'header.php', false, false );

if ( ! $use_theme_header ) {
	ob_start();
	echo '<div class="wp-site-blocks">';

	if ( function_exists( 'block_template_part' ) ) {
		block_template_part( 'header' );
	}

	// Same constrained group a block theme uses around the main content.
	echo do_blocks( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		'<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} -->' .
		'<main class="wp-block-group"><div id="forminator-preview-inline"></div></main>' .
		'<!-- /wp:group -->'
	);

	if ( function_exists( 'block_template_part' ) ) {
		block_template_part( 'footer' );
	}

	echo '</div>';
	$template_html = ob_get_clean();
	?>
	<!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
	<?php
	wp_body_open();
	echo $template_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_footer();
	?>
	</body>
	</html>
	<?php
	return;
}

get_header();

// .container is the content width on Neve and other Bootstrap themes.
// header.php opens <main> and does not print it.
echo '<div class="container">';
echo '<div id="forminator-preview-inline"></div>';
echo '</div>';

get_footer();
