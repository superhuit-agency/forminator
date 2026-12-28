<?php
/**
 * Forminator Admin Addon Page
 *
 * @package Forminator
 */

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Class Forminator_Admin_Addons_Page
 *
 * @since 1.15
 */
class Forminator_Admin_Addons_Page {

	/**
	 * Plugin instance
	 *
	 * @since  1.11
	 * @access private
	 * @var null
	 */
	private static $instance = null;

	/**
	 * Geolocation Project ID
	 */
	const GEOLOCATION_PID = 4276231;

	/**
	 * Form View Add-on Project ID
	 */
	const VIEWS_PID = 4779406;

	/**
	 * Extension Pack Add-on Project ID
	 */
	const EXTENSION_PACK_PID = 4262971; // TODO: This should be replaced with actual PID when available.

	/**
	 * Return the plugin instance
	 *
	 * @return Forminator_Admin_Addons_Page|null
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Addons action ajax
	 *
	 * @param string $action Ajax action.
	 */
	public function addons_action_ajax( $action ) {
		$pid        = intval( Forminator_Core::sanitize_text_field( 'pid' ) );
		$is_network = 1 === intval( Forminator_Core::sanitize_text_field( 'is_network' ) ) && is_super_admin();

		// Managing Forminator add-ons does not grant WordPress plugin management.
		if ( ! self::can_perform_addon_action( $action, $is_network ) ) {
			wp_send_json_error(
				array(
					'error' => array(
						'message' => esc_html__( 'Unfortunately, you do not have the required permissions to perform this action.', 'forminator' ),
					),
				)
			);
		}

		switch ( $action ) {
			case 'addons-install-activate':
			case 'addons-install':
				if ( $pid ) {
					if ( WPMUDEV_Dashboard::$upgrader->user_can_install( $pid ) ) {
						$installed = WPMUDEV_Dashboard::$upgrader->is_project_installed( $pid );
						if ( ! $installed ) {
							$success = WPMUDEV_Dashboard::$upgrader->install( $pid );
							if ( $success ) {
								$html_addons = $this->addons_html( $pid );
								$button_html = $this->addon_details_cta( $pid );
								if ( 'addons-install-activate' === $action ) {
									$this->activate_addon( $pid, $is_network );
								}
								wp_send_json_success(
									array(
										'message' => /* translators: %s: Add-on name */ sprintf( esc_html__( '%s was successfully installed', 'forminator' ), $this->get_addon_value( $pid, 'name' ) ),
										'html'    => $html_addons,
										'button'  => $button_html,
									)
								);
							}
						}
					} else {
						wp_send_json_error(
							array(
								'error' => array(
									'message' => esc_html__( 'Unfortunately, you do not have the required permissions to perform this action.', 'forminator' ),
								),
							)
						);
					}
				}
				$err = WPMUDEV_Dashboard::$upgrader->get_error();
				wp_send_json_error(
					array(
						'error' => $err,
					)
				);
				break;
			case 'addons-activate':
				if ( $pid ) {
					$this->activate_addon( $pid, $is_network );
				}
				break;
			case 'addons-deactivate':
				if ( $pid ) {
					$local = WPMUDEV_Dashboard::$site->get_cached_projects( $pid );
					if ( empty( $local ) ) {
						$errors['error'] = array(
							'message' => esc_html__( 'Not installed', 'forminator' ),
						);
						wp_send_json_error( $errors );
					}

					// Check that it's a valid plugin.
					$valid = validate_plugin( $local['filename'] );
					if ( is_wp_error( $valid ) ) {
						$errors['error'] = array(
							'file'    => $pid,
							'code'    => $valid->get_error_code(),
							'message' => $valid->get_error_message(),
						);
						wp_send_json_error( $errors );
					}

					deactivate_plugins( $local['filename'], false, $is_network );
					// there is no return so we always call it a success.
					WPMUDEV_Dashboard::$site->schedule_shutdown_refresh();
					$html_addons = $this->addons_html( $pid );
					$button_html = $this->addon_details_cta( $pid );
					wp_send_json_success(
						array(
							'message' => /* translators: %s: Add-on name */ sprintf( esc_html__( '%s was successfully deactivated', 'forminator' ), $this->get_addon_value( $pid, 'name' ) ),
							'html'    => $html_addons,
							'button'  => $button_html,
						)
					);
				}
				break;
			case 'addons-delete':
				if ( $pid ) {
					if ( WPMUDEV_Dashboard::$upgrader->delete_plugin( $pid ) ) {
						$html_addons = $this->addons_html( $pid );
						$button_html = $this->addon_details_cta( $pid );
						wp_send_json_success(
							array(
								'message' => /* translators: %s: Add-on name */ sprintf( esc_html__( '%s was successfully deleted', 'forminator' ), $this->get_addon_value( $pid, 'name' ) ),
								'html'    => $html_addons,
								'button'  => $button_html,
							)
						);
					} else {
						$err = WPMUDEV_Dashboard::$upgrader->get_error();
						wp_send_json_error( $err );
					}
				}
				break;
			case 'addons-update':
				if ( $pid ) {
					$success = WPMUDEV_Dashboard::$upgrader->upgrade( $pid );

					if ( ! $success ) {
						$error           = WPMUDEV_Dashboard::$upgrader->get_error();
						$errors['error'] = array(
							'message' => $error['message'],
						);
						wp_send_json_error( $errors );
					}

					$html_addons = $this->addons_html( $pid );
					$button_html = $this->addon_details_cta( $pid );
					wp_send_json_success(
						array(
							'message' => /* translators: %s: Add-on name */ sprintf( esc_html__( '%s was successfully updated', 'forminator' ), $this->get_addon_value( $pid, 'name' ) ),
							'html'    => $html_addons,
							'button'  => $button_html,
						)
					);
				}
				break;
			default:
				wp_send_json_error(
					array(
						'message' => sprintf(
						/* translators: %s: Action */
							esc_html__( 'Unknown action: %s', 'forminator' ),
							esc_html( $action )
						),
					)
				);
				break;
		}
	}

	/**
	 * Check the plugin capability required by an add-on action
	 *
	 * @since 1.58
	 *
	 * @param string $action Add-on action.
	 * @param bool   $is_network Whether the action is network wide.
	 *
	 * @return bool
	 */
	private static function can_perform_addon_action( $action, $is_network ) {
		switch ( $action ) {
			case 'addons-install-activate':
				$allowed = current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' );
				break;
			case 'addons-install':
				$allowed = current_user_can( 'install_plugins' );
				break;
			case 'addons-activate':
			case 'addons-deactivate':
				$allowed = current_user_can( 'activate_plugins' );
				break;
			case 'addons-delete':
				$allowed = current_user_can( 'delete_plugins' );
				break;
			case 'addons-update':
				$allowed = current_user_can( 'update_plugins' );
				break;
			default:
				// Unknown actions are rejected by the switch below.
				return true;
		}

		return $allowed && ( ! $is_network || current_user_can( 'manage_network_plugins' ) );
	}

	/**
	 * Activate addon
	 *
	 * @param string $pid The Project ID.
	 * @param bool   $is_network Whether the addon is network activated.
	 */
	private function activate_addon( $pid, $is_network ) {

		$local = WPMUDEV_Dashboard::$site->get_cached_projects( $pid );
		if ( empty( $local ) ) {
			$errors['error'] = array(
				'message' => esc_html__( 'Not installed', 'forminator' ),
			);
			wp_send_json_error( $errors );
		}

		$result = activate_plugin( $local['filename'], '', $is_network );
		if ( is_wp_error( $result ) ) {
			$errors['error'] = array(
				'file'    => $pid,
				'code'    => $result->get_error_code(),
				'message' => $result->get_error_message(),
			);
			wp_send_json_error( $errors );
		} else {
			WPMUDEV_Dashboard::$site->schedule_shutdown_refresh();
			$html_addons = $this->addons_html( $pid );
			$button_html = $this->addon_details_cta( $pid );
			wp_send_json_success(
				array(
					'message' => /* translators: %s: Add-on name */ sprintf( esc_html__( '%s was successfully activated', 'forminator' ), $this->get_addon_value( $pid, 'name' ) ),
					'html'    => $html_addons,
					'button'  => $button_html,
				)
			);
		}
	}

	/**
	 * Render addons content
	 *
	 * @param string $name Name.
	 * @param string $pid The Project ID.
	 * @param array  $addons Addons.
	 */
	public function addons_render( $name, $pid, $addons = array() ) {

		$views_root = realpath( forminator_plugin_dir() . 'admin/views/addons' );
		$file_path  = realpath( forminator_plugin_dir() . 'admin/views/addons/' . $name . '.php' );

		// Only render views that resolve inside the add-on views directory.
		$path = false;
		if ( $views_root && $file_path
			&& 0 === strpos( $file_path, $views_root . DIRECTORY_SEPARATOR ) ) {
			$path = $file_path;
		}

		if ( $path ) {

			if ( empty( $addons ) ) {
				$addons = $this->get_addons( $pid );
			}

			/**
			 * Output some content before the template is loaded, or modify the
			 * variables passed to the file.
			 *
			 * @var  array $data The
			 */
			$new_data = apply_filters( 'forminator_before-' . $name, $addons );
			if ( isset( $new_data ) && is_array( $new_data ) ) {
				$addons = $new_data;
			}

			require $path;

			/**
			 * Output code or do stuff after the template was loaded.
			 */
			do_action( 'forminator_after-' . $name );
		} else {
			printf(
				'<div class="error"><p>%s</p></div>',
				sprintf(
				/* translators: %s: name of the file */
					esc_html__( 'Error: The file %s does not exist. Please re-install the plugin.', 'forminator' ),
					'"' . esc_html( $name ) . '"'
				)
			);
		}
	}

	/**
	 * Get addon
	 *
	 * @param string $pid The Project ID.
	 *
	 * @return array|false|object
	 */
	public function get_addons( $pid ) {
		$addon = array();
		if ( $pid ) {
			$addon = self::get_project_info_from_wpmudev_dashboard( $pid );
		}

		return $addon;
	}

	/**
	 * Get addon value
	 *
	 * @param string $pid The Project ID.
	 * @param string $key Key.
	 *
	 * @return string
	 */
	public function get_addon_value( $pid, $key ) {
		$value = '';
		$addon = $this->get_addons( $pid );
		if ( ! empty( $addon ) ) {
			$value = isset( $addon->{$key} ) ? $addon->{$key} : '';
		}

		return $value;
	}

	/**
	 * Get addon slug based on PID.
	 *
	 * @param string $pid The Project ID.
	 *
	 * @return string
	 */
	public static function get_addon_slug( $pid ) {
		switch ( $pid ) {
			case 3953609:
				$addon_slug = 'stripe';
				break;
			case 4262971:
				$addon_slug = 'pdf';
				break;
			case self::GEOLOCATION_PID:
				$addon_slug = 'geolocation';
				break;
			case self::EXTENSION_PACK_PID:
				$addon_slug = 'extension-pack';
				break;
			case self::VIEWS_PID:
				$addon_slug = 'views';
				break;
			default:
				$addon_slug = '';
				break;
		}

		return $addon_slug;
	}

	/**
	 * Get addons html
	 *
	 * @param string $pid The Project ID.
	 *
	 * @return string
	 */
	public function addons_html( $pid ) {
		ob_start();
		$this->addons_render( 'addons-list', $pid );

		return ob_get_clean();
	}

	/**
	 * Get addon details cta
	 *
	 * @param string $pid The Project ID.
	 *
	 * @return string
	 */
	public function addon_details_cta( $pid ) {
		ob_start();
		$this->addons_render( 'addon-cta-button', $pid );
		return ob_get_clean();
	}

	/**
	 * Renders a view file with static call.
	 *
	 * @since 1.0
	 * @since 4.2.0 Moved from Opt_In to this class.
	 *
	 * @param string     $file Path to the view file.
	 * @param array      $params Array whose keys will be variable names when within the view file.
	 * @param bool|false $return_value Whether to echo or return the contents.
	 * @return string
	 */
	public function render_template( $file, $params = array(), $return_value = false ) {
		/*
		 * Hold the method state in variables that are unlikely to be used by callers of the method,
		 * then drop the originals so EXTR_SKIP does not skip a template variable sharing their name.
		 */
		$forminator_template = $file;
		$forminator_buffered = $return_value;
		$forminator_params   = $params;
		unset( $file, $return_value, $params );

		extract( $forminator_params, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract

		if ( $forminator_buffered ) {
			ob_start();
		}

		$forminator_template_root = realpath( forminator_plugin_dir() );
		$forminator_template_path = realpath( forminator_plugin_dir() . $forminator_template . '.php' );

		// Only include templates that resolve inside the plugin directory.
		if ( $forminator_template_root && $forminator_template_path
			&& 0 === strpos( $forminator_template_path, $forminator_template_root . DIRECTORY_SEPARATOR ) ) {
			include $forminator_template_path;
		}

		if ( $forminator_buffered ) {
			return ob_get_clean();
		}

		if ( ! empty( $forminator_params ) ) {
			foreach ( $forminator_params as $forminator_param ) {
				unset( $forminator_param );
			}
		}
	}

	/**
	 * Get addon by id
	 *
	 * @param string $pid The Project ID.
	 *
	 * @return false|object|stdClass
	 */
	public static function forminator_addon_by_pid( $pid ) {
		$res = array();
		if ( class_exists( 'WPMUDEV_Dashboard' ) ) {
			$res = self::get_project_info_from_wpmudev_dashboard( $pid, true );
		} else {
			$addons = self::forminator_get_static_addons();
			foreach ( $addons as $addon ) {
				if ( $pid === $addon->pid ) {
					$res = $addon;
				}
			}
		}

		return $res;
	}

	/**
	 * Replace the addon name, info, features, and logo from the static addon.
	 * To display the translated content and the bundled logo.
	 *
	 * @since 1.31
	 *
	 * @param mixed $project The addon object.
	 * @return mixed
	 */
	private static function override_content_from_static_addons( $project ) {
		if ( ! empty( $project->pid ) ) {
			$addons = self::forminator_get_static_addons();
			foreach ( $addons as $addon ) {
				if ( $project->pid === $addon->pid ) {
					$project->name     = $addon->name;
					$project->info     = $addon->info;
					$project->features = $addon->features;
					if ( ! empty( $addon->is_free ) ) {
						$project->is_free = true;
					}
					$project->has_config = ! empty( $addon->has_config );
					if ( ! empty( $addon->url->thumbnail ) ) {
						if ( ! is_object( $project->url ) ) {
							$project->url = new stdClass();
						} else {
							// Shallow clone of the project still shares this object with the Dashboard cache.
							$project->url = clone $project->url;
						}
						$project->url->thumbnail = $addon->url->thumbnail;
					}
				}
			}
		}

		return $project;
	}

	/**
	 * Get project details from WPMUDEV dashboard.
	 *
	 * @since  1.31
	 *
	 * @param  int  $pid        The Project ID.
	 * @param  bool $fetch_full Optional. If true, then even potentially
	 *                          time-consuming preparation is done.
	 *                          e.g. load changelog via API.
	 *
	 * @return object Details about the project.
	 */
	public static function get_project_info_from_wpmudev_dashboard( $pid, $fetch_full = false ) {
		$res = array();
		if ( class_exists( 'WPMUDEV_Dashboard' ) ) {
			$project_info = WPMUDEV_Dashboard::$site->get_project_info( $pid, $fetch_full );
			if ( ! empty( $project_info->pid ) ) {
				$res = clone $project_info;

				// Override the content from plugin to load the translated content.
				$res = self::override_content_from_static_addons( $res );
			}
		}

		return $res;
	}

	/**
	 * Get static addons
	 *
	 * @return stdClass[]
	 */
	public static function forminator_get_static_addons() {
		// Stripe Addon.
		$stripe_addon                    = new stdClass();
		$stripe_addon->pid               = 3953609;
		$stripe_addon->name              = esc_html__( 'Forminator Stripe Subscriptions Add-on', 'forminator' );
		$stripe_addon->info              = esc_html__( 'The Stripe subscription add-on lets you collect recurring/subscription payments with Forminator Pro on your WordPress sites.', 'forminator' );
		$stripe_addon->version_latest    = '1.0';
		$stripe_addon->version_installed = '1.0';
		$stripe_addon->is_network_admin  = is_network_admin();
		$stripe_addon->has_config        = true;
		$stripe_addon->is_hidden         = false;
		$stripe_addon->is_installed      = false;
		$stripe_addon->features          = array(
			esc_html__( 'Create and manage one-time and recurring Stripe payments in Forminator Pro.', 'forminator' ),
			esc_html__( 'Set up products in Forminator within minutes.', 'forminator' ),
			esc_html__( 'Offer users a trial period for your product before they start paying.', 'forminator' ),
			esc_html__( 'Use conditional logic to process payments based on form input field values.', 'forminator' ),
		);
		$stripe_addon->url               = (object) array(
			'thumbnail' => esc_url( forminator_plugin_url() . 'assets/images/forminator-stripe-logo@2x.png' ),
		);
		$stripe_addon->changelog         = array(
			array(
				'time'    => '1628782583',
				'version' => '1.0',
				'log'     => '<p>- First public release</p>',
			),
		);
		$stripe_addon->pro_url           = 'https://wpmudev.com/project/forminator-pro/?utm_source=forminator&utm_medium=plugin&utm_campaign=forminator_stripe-addon';

		// PDF Addon.
		$pdf_addon                    = new stdClass();
		$pdf_addon->pid               = 4262971;
		$pdf_addon->name              = esc_html__( 'PDF Generator Add-on', 'forminator' );
		$pdf_addon->info              = esc_html__( 'Generate and send PDF files (e.g. form entries, receipts, invoices, quotations) to users after form submission.', 'forminator' );
		$pdf_addon->version_latest    = '1.0';
		$pdf_addon->version_installed = '1.0';
		$pdf_addon->is_network_admin  = is_network_admin();
		$pdf_addon->has_config        = false;
		$pdf_addon->is_hidden         = false;
		$pdf_addon->is_installed      = false;
		$pdf_addon->features          = array(
			esc_html__( 'No limit on the number of PDFs you can generate for your forms.', 'forminator' ),
			esc_html__( 'Generate PDF files in seconds with our easy-to-use pre-designed templates.', 'forminator' ),
			esc_html__( 'Send customized email Notifications to admins and visitors with PDF attachments.', 'forminator' ),
			esc_html__( 'Download the PDFs of the form submissions on the Submissions page.', 'forminator' ),
			esc_html__( 'Generate payment receipts and invoices.', 'forminator' ),
		);
		$pdf_addon->url               = (object) array(
			'thumbnail' => esc_url( forminator_plugin_url() . 'assets/images/pdf-logo@2x.png' ),
		);
		$pdf_addon->changelog         = array(
			array(
				'time'    => '1691653012',
				'version' => '1.0',
				'log'     => '<p>- First public release</p>',
			),
		);
		$pdf_addon->pro_url           = 'https://wpmudev.com/project/forminator-pro/?utm_source=forminator&utm_medium=plugin&utm_campaign=forminator_pdf-addon';

		// Geolocation Addon.
		$geo_addon                    = new stdClass();
		$geo_addon->pid               = self::GEOLOCATION_PID;
		$geo_addon->name              = esc_html__( 'Geolocation Add-on', 'forminator' );
		$geo_addon->info              = esc_html__( 'Collect your form submitter’s location information and provide address auto-completion using Google Maps API.', 'forminator' );
		$geo_addon->version_latest    = '1.0';
		$geo_addon->version_installed = '1.0';
		$geo_addon->is_network_admin  = is_network_admin();
		$geo_addon->has_config        = true;
		$geo_addon->is_hidden         = false;
		$geo_addon->is_installed      = false;
		$geo_addon->features          = array(
			esc_html__( 'Collect and store your users\' geolocation information.', 'forminator' ),
			esc_html__( 'Add address auto-completion to your forms\' address field(s).', 'forminator' ),
			esc_html__( 'See your users\' geolocation on Google Maps.', 'forminator' ),
		);
		$geo_addon->url               = (object) array(
			'thumbnail' => esc_url( forminator_plugin_url() . 'assets/images/geolocation-logo@2x.png' ),
		);
		$geo_addon->changelog         = array(
			array(
				'time'    => '1688169600',
				'version' => '1.0',
				'log'     => '<p>- First public release</p>',
			),
		);

		$geo_addon->pro_url = 'https://wpmudev.com/project/forminator-pro/?utm_source=forminator&utm_medium=plugin&utm_campaign=forminator_geolocation-addon';

		// Extension Pack Addon.
		$extension_pack_addon                    = new stdClass();
		$extension_pack_addon->pid               = self::EXTENSION_PACK_PID;
		$extension_pack_addon->name              = esc_html__( 'Extension Pack Add-on', 'forminator' );
		$extension_pack_addon->info              = esc_html__( 'Add powerful enhancements to your forms with this growing set of advanced features — designed to boost engagement, reduce abandonment, and help you capture more data effortlessly.', 'forminator' );
		$extension_pack_addon->version_latest    = '1.0';
		$extension_pack_addon->version_installed = '1.0';
		$extension_pack_addon->is_network_admin  = is_network_admin();
		$extension_pack_addon->has_config        = false;
		$extension_pack_addon->is_hidden         = false;
		$extension_pack_addon->is_installed      = false;
		$extension_pack_addon->is_free           = true;
		$extension_pack_addon->features          = array(
			esc_html__( 'Form Abandonment', 'forminator' ),
			esc_html__( 'More features coming soon', 'forminator' ),
		);
		$extension_pack_addon->url               = (object) array(
			'thumbnail' => esc_url( forminator_plugin_url() . 'assets/images/extension-pack-logo@2x.png' ),
		);
		$extension_pack_addon->changelog         = array(
			array(
				'time'    => '1756753985',
				'version' => '1.0',
				'log'     => '<p>- First public release</p>',
			),
		);
		$extension_pack_addon->pro_url           = 'https://wpmudev.com/project/forminator-pro/?utm_source=forminator&utm_medium=plugin&utm_campaign=forminator_extension-pack-addon';

		// Form View Add-on.
		$views_addon                    = new stdClass();
		$views_addon->pid               = self::VIEWS_PID;
		$views_addon->name              = esc_html__( 'Form View Add-on', 'forminator' );
		$views_addon->info              = esc_html__( 'Display your form submissions on your site. Build a searchable table of entries from any form and let visitors open each entry to see its full details.', 'forminator' );
		$views_addon->version_latest    = '1.0';
		$views_addon->version_installed = '1.0';
		$views_addon->is_network_admin  = is_network_admin();
		$views_addon->has_config        = false;
		$views_addon->is_hidden         = false;
		$views_addon->is_installed      = false;
		$views_addon->features          = array(
			esc_html__( 'Show submissions from any form in a front-end table.', 'forminator' ),
			esc_html__( 'Choose which fields appear in the table and which appear only in the detailed view.', 'forminator' ),
			esc_html__( 'Let visitors search, filter and download entries.', 'forminator' ),
			esc_html__( 'Show views to everyone or only to logged-in users.', 'forminator' ),
			esc_html__( 'Match your site automatically, with styles inherited from your theme.', 'forminator' ),
		);
		$views_addon->url               = (object) array(
			'thumbnail' => esc_url( forminator_plugin_url() . 'assets/images/views-logo@2x.png' ),
		);
		$views_addon->changelog         = array(
			array(
				'time'    => '1796601600',
				'version' => '1.0',
				'log'     => '<p>- First public release</p>',
			),
		);
		$views_addon->pro_url           = 'https://wpmudev.com/project/forminator-pro/?utm_source=forminator&utm_medium=plugin&utm_campaign=forminator_views-addon';

		$addons = array(
			$geo_addon,
			$pdf_addon,
			$stripe_addon,
			$views_addon,
		);

		if ( ! forminator_form_abandonment_disabled() ) {
			$addons[] = $extension_pack_addon;
		}

		return $addons;
	}
}
