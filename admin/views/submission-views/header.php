<?php
/**
 * Template admin/views/submission-views/header.php
 *
 * @package Forminator
 */

?>
<header class="sui-header">
	<h1 class="sui-header-title"><?php esc_html_e( 'Views', 'forminator' ); ?></h1>

	<?php if ( ! FORMINATOR_PRO ) : ?>
		<div class="sui-actions-left">
			<span class="sui-tag sui-tag-pro sui-tag-sm"><?php esc_html_e( 'PRO', 'forminator' ); ?></span>
		</div>
	<?php endif; ?>

	<?php do_action( 'forminator_submission_views_header_actions' ); ?>

	<div class="sui-actions-right">
		<?php if ( forminator_is_show_documentation_link() ) : ?>
			<a href="https://wpmudev.com/docs/wpmu-dev-plugins/forminator/#submission-views" target="_blank" class="sui-button sui-button-ghost">
				<i class="sui-icon-academy" aria-hidden="true"></i> <?php esc_html_e( 'View Documentation', 'forminator' ); ?>
			</a>
		<?php endif; ?>
	</div>
</header>
