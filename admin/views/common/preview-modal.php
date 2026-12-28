<?php
/**
 * Full-screen preview modal.
 *
 * Title, item name, desktop and mobile toggle, refresh, and a front-end iframe.
 *
 * @package Forminator
 */

if ( ! defined( 'ABSPATH' ) ) {
	die();
}
?>

<div class="sui-modal forminator-modal-preview">

	<div
		class="sui-modal-content"
		role="dialog"
		id="forminator-dialog--preview"
		aria-modal="true"
		aria-labelledby="forminator-dialog--preview-title"
		aria-describedby="forminator-dialog--preview-description"
	>

		<div class="forminator-preview">

			<button
				type="button"
				class="sui-button-icon forminator-preview-close sui-tooltip sui-tooltip-bottom"
				data-tooltip="<?php esc_attr_e( 'Close', 'forminator' ); ?>"
				data-modal-close
			>
				<span class="sui-icon-close sui-md" aria-hidden="true"></span>
				<span class="sui-screen-reader-text"><?php esc_html_e( 'Close this dialog window', 'forminator' ); ?></span>
			</button>

			<div class="forminator-preview-header">

				<div class="forminator-preview-side-left">

					<h3 id="forminator-dialog--preview-title" class="forminator-preview-title" tabindex="-1"><?php esc_html_e( 'Preview', 'forminator' ); ?></h3>

					<p id="forminator-dialog--preview-description" class="forminator-preview-description"></p>

				</div>

				<div class="forminator-preview-side-center">
					<button
						type="button"
						class="forminator-preview-device-button forminator-preview-button-left sui-tooltip sui-tooltip-bottom sui-active"
						aria-label="<?php esc_attr_e( 'Preview on desktop', 'forminator' ); ?>"
						data-device="desktop"
						data-selected="<?php esc_attr_e( 'Desktop preview enabled', 'forminator' ); ?>"
						data-tooltip="<?php esc_attr_e( 'Desktop', 'forminator' ); ?>"
					>
						<svg width="16" height="16" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M11.234 15a.246.246 0 00.188-.085.313.313 0 00.078-.22v-.324a.313.313 0 00-.078-.22.246.246 0 00-.188-.085h-1.5V12.45h5.282c.27 0 .502-.104.695-.314.16-.174.254-.379.281-.612L16 11.38v-9.31c0-.295-.096-.547-.29-.757A.912.912 0 0015.017 1H.984a.912.912 0 00-.695.314C.096 1.524 0 1.776 0 2.07v9.311c0 .295.096.544.29.748a.923.923 0 00.694.305h5.282v1.632H4.625a.27.27 0 00-.195.084.297.297 0 00-.086.221v.323a.297.297 0 00.21.297l.071.009h6.61zm3.016-4.451H1.75V2.886h12.5v7.663z" fill="#888"/></svg>
						<span class="sui-screen-reader-text"><?php esc_html_e( 'Preview on desktop', 'forminator' ); ?></span>
					</button>
					<button
						type="button"
						class="forminator-preview-device-button forminator-preview-button-right sui-tooltip sui-tooltip-bottom"
						aria-label="<?php esc_attr_e( 'Preview on mobile', 'forminator' ); ?>"
						data-device="mobile"
						data-selected="<?php esc_attr_e( 'Mobile preview enabled', 'forminator' ); ?>"
						data-tooltip="<?php esc_attr_e( 'Mobile', 'forminator' ); ?>"
					>
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" aria-hidden="true"><path fill="#888" d="M13.42 16a.57.57 0 00.58-.578V.578A.57.57 0 0013.42 0H2.547A.57.57 0 002 .563v14.874a.57.57 0 00.548.563H13.42zm-1.355-1.86H3.919V1.86h8.146v12.28zm-4.081 1.391a.464.464 0 01-.347-.14.455.455 0 01-.137-.329c0-.124.046-.234.137-.328a.464.464 0 01.347-.14c.129 0 .24.047.33.14a.455.455 0 01.138.329.455.455 0 01-.137.328.445.445 0 01-.331.14z"/></svg>
						<span class="sui-screen-reader-text"><?php esc_html_e( 'Preview on mobile', 'forminator' ); ?></span>
					</button>
				</div>

				<div tabindex="-1" class="forminator-preview-side-right">
					<button
						type="button"
						id="forminator-preview-reload"
						class="sui-button-icon sui-tooltip sui-tooltip-bottom"
						aria-label="<?php esc_attr_e( 'Reload Preview', 'forminator' ); ?>"
						data-tooltip="<?php esc_attr_e( 'Reload', 'forminator' ); ?>"
					>
						<span class="sui-icon-refresh sui-md" aria-hidden="true"></span>
						<span class="sui-screen-reader-text"><?php esc_html_e( 'Reload Preview', 'forminator' ); ?></span>
					</button>
					<span class="forminator-preview-button-space" aria-hidden="true"></span>
				</div>

			</div>

			<div class="forminator-preview-body">

				<div id="forminator-preview-loader" class="forminator-preview-loader">
					<span class="sui-icon-loader sui-loading" aria-hidden="true"></span>
				</div>

				<div id="forminator-preview-iframe-container" class="forminator-preview-iframe" style="display: none;" aria-hidden="true">
					<p id="forminator-preview-selected-device" role="alert" class="sui-screen-reader-text" aria-live="polite"></p>

					<p id="forminator-preview-loaded" role="alert" class="sui-screen-reader-text" aria-live="polite"><?php esc_html_e( 'Preview finished loading.', 'forminator' ); ?></p>

					<iframe
						id="forminator-preview-iframe"
						title="<?php esc_attr_e( 'A preview of your module', 'forminator' ); ?>"
						sandbox="allow-same-origin allow-scripts allow-forms"
					></iframe>
				</div>

			</div>

		</div>

	</div>

</div>
