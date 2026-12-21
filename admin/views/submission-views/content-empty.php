<?php
/**
 * Template admin/views/submission-views/content-empty.php
 *
 * Shown when the Views add-on is not active.
 *
 * @package Forminator
 */

$get_addon = FORMINATOR_PRO;

$features = array(
	array(
		'icon'        => 'eye',
		'title'       => __( 'Display Live Entries', 'forminator' ),
		'description' => __( 'Show form submissions on your website in real time.', 'forminator' ),
	),
	array(
		'icon'        => 'clock',
		'title'       => __( 'Save Time and Money', 'forminator' ),
		'description' => __( 'Build front-end views without custom development.', 'forminator' ),
	),
	array(
		'icon'        => 'widget-settings-config',
		'title'       => __( 'Manage Entries', 'forminator' ),
		'description' => __( 'View and edit submissions directly from the front end.', 'forminator' ),
	),
	array(
		'icon'        => 'brush',
		'title'       => __( 'Customize Your View', 'forminator' ),
		'description' => __( 'Choose as many form fields as you want to display.', 'forminator' ),
	),
);
?>
<div class="sui-box sui-message sui-message-lg forminator-submission-views-empty">

	<span class="forminator-submission-views-empty-icon" aria-hidden="true">
		<img src="<?php echo esc_url( forminator_plugin_url() . 'assets/images/forminator-submission-views-empty.svg' ); ?>" alt="" />
	</span>

	<div class="sui-message-content">
		<?php if ( $get_addon ) : ?>
			<h2><?php esc_html_e( 'Get the Form Views Add-on', 'forminator' ); ?></h2>
			<p><?php esc_html_e( 'The Forminator Form Views Add-on is required to create the Form Views. Install it from the Add-ons page.', 'forminator' ); ?></p>
		<?php else : ?>
			<h2><?php esc_html_e( 'Bring Your Form Entries to the Front End', 'forminator' ); ?></h2>
			<p><?php esc_html_e( 'Create custom views to display, manage, and edit Forminator form submissions on any page or post using a simple shortcode. No coding required.', 'forminator' ); ?></p>
		<?php endif; ?>
		<p>
			<?php if ( $get_addon ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=forminator-addons' ) ); ?>" class="sui-button sui-button-blue">
					<?php esc_html_e( 'Get the Add-on', 'forminator' ); ?>
				</a>
			<?php else : ?>
				<a href="<?php echo esc_url( forminator_get_link( 'plugin', 'forminator_form-views_upgrade' ) ); ?>" class="sui-button sui-button-purple forminator-submission-views-upgrade" target="_blank">
					<?php esc_html_e( 'Upgrade to Pro', 'forminator' ); ?><span class="sui-icon-open-new-window sui-sm" aria-hidden="true"></span>
				</a>
			<?php endif; ?>
		</p>
	</div>

	<div class="forminator-submission-views-features">
		<?php foreach ( array_chunk( $features, 2 ) as $features_row ) : ?>
			<div class="sui-row">
				<?php foreach ( $features_row as $feature ) : ?>
					<div class="sui-col-md-6">
						<div class="forminator-submission-views-feature">
							<span class="forminator-submission-views-feature-icon" aria-hidden="true">
								<i class="sui-icon-<?php echo esc_attr( $feature['icon'] ); ?> sui-md"></i>
							</span>
							<div class="forminator-submission-views-feature-content">
								<h3><?php echo esc_html( $feature['title'] ); ?></h3>
								<p><?php echo esc_html( $feature['description'] ); ?></p>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>

</div>
