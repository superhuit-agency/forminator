<?php
/**
 * WPML String Translation packages for Custom Forms.
 *
 * One form ID across languages. UI strings are registered on save and applied on front render.
 * Notification subject/body strings are registered for translation; only respondent
 * (user) emails apply them at send time. Admin notifications keep builder text.
 * The WPML language at submit time is stored on the entry and shown in entry detail.
 *
 * @package Forminator
 * @since   1.59.0
 */

/**
 * Class Forminator_WPML
 *
 * @since 1.59.0
 */
class Forminator_WPML {

	/**
	 * Package kind title (WPML UI).
	 */
	const PACKAGE_KIND = 'Forminator Form';

	/**
	 * Package kind slug.
	 */
	const PACKAGE_KIND_SLUG = 'forminator-form';

	/**
	 * Entry meta key for the WPML language at submit time.
	 */
	const ENTRY_LANGUAGE_META = '_wpml_language';

	/**
	 * Hidden input posted with the form so admin-ajax keeps the page language.
	 */
	const LANGUAGE_INPUT = 'forminator_wpml_language';

	/**
	 * Exact field property keys that are always treated as translatable text.
	 *
	 * Most UI strings are matched by suffix (see is_translatable_field_key()).
	 *
	 * @var string[]
	 */
	private static $field_exact_text_keys = array(
		'placeholder',
		'description',
		'field_label',
		'section_title',
		'section_subtitle',
		'variations',
		'consent_description',
		'validation_text',
		'add_action_text',
		'remove_action_text',
		// Calculation / slider display text (not Name "prefix" enable flag — see is_flag_like_value()).
		'prefix',
		'suffix',
		// Slider custom min/max labels (also matched by _label; listed for clarity).
		'slider_min_label',
		'slider_max_label',
		// Legacy page-break field button labels (migrated into paginationData on load).
		'pagination-footer-button-text',
		'pagination-right-button-text',
	);

	/**
	 * Top-level form settings keys (string name suffix => WPML string type).
	 *
	 * Only customized values saved on the form are registered. Built-in gettext
	 * defaults that were never edited are out of scope for this ticket.
	 *
	 * @var array
	 */
	private static $settings_keys = array(
		// Login / registration.
		'hidden-login-form-message'        => 'VISUAL',
		'hidden-registration-form-message' => 'VISUAL',
		'remember-me-label'                => 'LINE',
		// Submission UX.
		'indicator-label'                  => 'LINE',
		'spam-fail-message'                => 'AREA',
		'limit-per-user-error'             => 'AREA',
		// Lifespan.
		'expire_message'                   => 'AREA',
		// Save and Continue (draft).
		'sc_link_text'                     => 'LINE',
		'sc_message'                       => 'VISUAL',
		'sc_email_input_label'             => 'LINE',
		'sc_email_placeholder'             => 'LINE',
		'sc_email_button_label'            => 'LINE',
	);

	/**
	 * Legacy thank-you keys on settings (used only when $model->behaviors is empty).
	 *
	 * Modern forms keep these next to behaviors; the front only shows behavior messages.
	 *
	 * @var array
	 */
	private static $legacy_settings_thankyou_keys = array(
		'thankyou-message'        => 'VISUAL',
		'email-thankyou-message'  => 'VISUAL',
		'manual-thankyou-message' => 'VISUAL',
	);

	/**
	 * Nested settings under submitData / paginationData.
	 *
	 * @var array
	 */
	private static $nested_settings_keys = array(
		'submitData'     => array(
			'custom-submit-text'          => 'LINE',
			'custom-invalid-form-message' => 'AREA',
		),
		'paginationData' => array(
			'prev-text'     => 'LINE',
			'next-text'     => 'LINE',
			'last-steps'    => 'LINE',
			'last-previous' => 'LINE',
		),
	);

	/**
	 * Translatable keys on each after-submission behavior (Inline Message, etc.).
	 *
	 * Modern forms store these on $model->behaviors; older forms may still use settings.
	 *
	 * @var array
	 */
	private static $behavior_text_keys = array(
		'thankyou-message'        => 'VISUAL',
		'email-thankyou-message'  => 'VISUAL',
		'manual-thankyou-message' => 'VISUAL',
	);

	/**
	 * Translatable keys on each email notification.
	 *
	 * Registered in the form package for WPML. Applied only to respondent emails at send time.
	 *
	 * @var array
	 */
	private static $notification_text_keys = array(
		'email-subject'               => 'LINE',
		'email-editor'                => 'VISUAL',
		'email-subject-method-email'  => 'LINE',
		'email-editor-method-email'   => 'VISUAL',
		'email-subject-method-manual' => 'LINE',
		'email-editor-method-manual'  => 'VISUAL',
	);

	/**
	 * Skip translate filter while loading a model for registration.
	 *
	 * @var bool
	 */
	private static $skip_translate = false;

	/**
	 * Whether WPML String Translation packages are available.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return has_action( 'wpml_register_string' ) || has_filter( 'wpml_translate_string' );
	}

	/**
	 * Bootstrap hooks when WPML is present.
	 *
	 * @return void
	 */
	public static function init() {
		// Keep showing a stored language after WPML is deactivated.
		add_filter( 'forminator_custom_form_entries_iterator', array( __CLASS__, 'add_language_to_entry_detail' ), 10, 2 );

		if ( ! self::is_active() ) {
			return;
		}

		add_filter( 'forminator_render_form_markup', array( __CLASS__, 'add_submit_language_field' ), 10, 3 );
		add_filter( 'forminator_custom_form_submit_field_data', array( __CLASS__, 'save_submit_language' ), 10, 2 );

		add_filter( 'wpml_active_string_package_kinds', array( __CLASS__, 'register_package_kind' ) );

		add_action( 'forminator_custom_form_action_create', array( __CLASS__, 'register_form_strings' ), 20, 5 );
		add_action( 'forminator_custom_form_action_update', array( __CLASS__, 'register_form_strings' ), 20, 5 );
		add_action( 'forminator_form_action_delete', array( __CLASS__, 'delete_form_package' ) );

		add_filter( 'forminator_model', array( __CLASS__, 'maybe_translate_form_model' ), 10, 2 );
	}

	/**
	 * Declare Forminator Form packages for WPML.
	 *
	 * @param array $kinds Active package kinds.
	 * @return array
	 */
	public static function register_package_kind( $kinds ) {
		$kinds[ self::PACKAGE_KIND_SLUG ] = array(
			'title'  => self::PACKAGE_KIND,
			'slug'   => self::PACKAGE_KIND_SLUG,
			'plural' => self::PACKAGE_KIND,
		);

		return $kinds;
	}

	/**
	 * Register (or refresh) string package after form create/update.
	 *
	 * @param int    $form_id  Form ID.
	 * @param string $title    Form title (unused for package naming).
	 * @param string $status   Form status.
	 * @param array  $fields   Field wrappers (unused; model is loaded by ID).
	 * @param array  $settings Form settings (unused; model is loaded by ID).
	 * @return void
	 */
	public static function register_form_strings( $form_id, $title = '', $status = '', $fields = array(), $settings = array() ) {
		unset( $title, $status, $fields, $settings );

		$form_id = absint( $form_id );
		if ( ! $form_id || ! self::is_active() ) {
			return;
		}

		self::$skip_translate = true;
		$model                = Forminator_Base_Form_Model::get_model( $form_id );
		self::$skip_translate = false;

		if ( ! $model instanceof Forminator_Form_Model ) {
			return;
		}

		self::register_strings_from_model( $model );
	}

	/**
	 * Register package strings from an already loaded form model.
	 *
	 * @param Forminator_Form_Model $model Form model.
	 * @return void
	 */
	private static function register_strings_from_model( Forminator_Form_Model $model ) {
		$package = self::get_package( $model->id );

		do_action( 'wpml_start_string_package_registration', $package );

		self::walk_form_strings(
			$model,
			function ( $value, $string_name, $string_title, $string_type ) use ( $package ) {
				if ( '' === $value || null === $value ) {
					return;
				}
				if ( ! is_scalar( $value ) ) {
					return;
				}
				do_action( 'wpml_register_string', (string) $value, $string_name, $package, $string_title, $string_type );
			}
		);

		do_action( 'wpml_delete_unused_package_strings', $package );
	}

	/**
	 * Remove package when a form is deleted.
	 *
	 * @param int $form_id Form ID.
	 * @return void
	 */
	public static function delete_form_package( $form_id ) {
		$form_id = absint( $form_id );
		if ( ! $form_id || ! self::is_active() ) {
			return;
		}

		do_action( 'wpml_delete_package', $form_id, self::PACKAGE_KIND_SLUG );
	}

	/**
	 * Apply package translations on the front end (same form ID, current language).
	 *
	 * @param Forminator_Base_Form_Model|false $model Model.
	 * @param int                              $id    Module ID.
	 * @return Forminator_Base_Form_Model|false
	 */
	public static function maybe_translate_form_model( $model, $id ) {
		unset( $id );

		if ( self::$skip_translate || ! $model instanceof Forminator_Form_Model || ! self::is_active() ) {
			return $model;
		}

		if ( ! self::should_apply_translations() ) {
			return $model;
		}

		$package = self::get_package( $model->id );

		self::walk_form_strings(
			$model,
			function ( $value, $string_name ) use ( $package ) {
				return apply_filters( 'wpml_translate_string', $value, $string_name, $package );
			},
			true
		);

		return $model;
	}

	/**
	 * Whether current request should show translated form UI strings.
	 *
	 * Builder / admin screens keep the source language so editors see stored values.
	 *
	 * @return bool
	 */
	private static function should_apply_translations() {
		if ( ! is_admin() ) {
			return true;
		}

		if ( ! wp_doing_ajax() ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only action name check.
		$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';

		$front_actions = array(
			'forminator_load_form',
			'forminator_email_draft_link',
		);

		/**
		 * Filter AJAX actions that should receive WPML-translated form strings.
		 *
		 * @param string[] $front_actions Action names.
		 */
		$front_actions = apply_filters( 'forminator_wpml_front_ajax_actions', $front_actions );

		foreach ( $front_actions as $front_action ) {
			if ( $action === $front_action || 0 === strpos( $action, 'forminator_submit_form_' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Build WPML package array for a form.
	 *
	 * Package `name` is the form ID. Title is a stable Forminator + ID label (not the form title).
	 *
	 * @param int $form_id Form ID.
	 * @return array
	 */
	private static function get_package( $form_id ) {
		$form_id   = absint( $form_id );
		$edit_link = '';
		if ( is_admin() ) {
			$edit_link = admin_url( 'admin.php?page=forminator-cform-wizard&id=' . $form_id );
		}

		return array(
			'kind'      => self::PACKAGE_KIND,
			'kind_slug' => self::PACKAGE_KIND_SLUG,
			'name'      => $form_id,
			'title'     => sprintf(
				/* translators: %d: form ID */
				__( 'Forminator Form #%d', 'forminator' ),
				$form_id
			),
			'edit_link' => $edit_link,
			'view_link' => '',
		);
	}

	/**
	 * Apply package translations to a respondent (user) notification at send time.
	 *
	 * Admin / site-owner notifications are left as configured in the form builder.
	 * Uses the current WPML language (submit-time language on the front end).
	 *
	 * Only email-subject / email-editor are translated for send. After registration
	 * activation swaps method copy onto those keys, the WPML string name follows the
	 * matching -method-email / -method-manual entry so the activation translation is used.
	 *
	 * @param array $notification Notification settings.
	 * @param int   $form_id      Form ID.
	 * @return array
	 */
	public static function maybe_translate_respondent_notification( $notification, $form_id ) {
		if ( ! is_array( $notification ) || ! self::is_active() ) {
			return $notification;
		}

		$form_id = absint( $form_id );
		if ( ! $form_id || ! self::is_respondent_notification( $notification ) ) {
			return $notification;
		}

		$package = self::get_package( $form_id );
		$slug    = ! empty( $notification['slug'] ) ? $notification['slug'] : 'notification';

		foreach ( array( 'email-subject', 'email-editor' ) as $key ) {
			if ( empty( $notification[ $key ] ) || ! is_scalar( $notification[ $key ] ) ) {
				continue;
			}
			$string_key           = self::get_notification_string_key( $notification, $key );
			$string_name          = 'notification-' . $slug . '-' . $string_key;
			$notification[ $key ] = apply_filters(
				'wpml_translate_string',
				(string) $notification[ $key ],
				$string_name,
				$package
			);
		}

		return $notification;
	}

	/**
	 * Resolve the WPML string name suffix for a notification field used at send time.
	 *
	 * Registration may copy email-subject-method-* / email-editor-method-* onto the
	 * default keys. Prefer the method key name when the values still match.
	 *
	 * @param array  $notification Notification settings.
	 * @param string $key          email-subject or email-editor.
	 * @return string
	 */
	private static function get_notification_string_key( $notification, $key ) {
		foreach ( array( 'email', 'manual' ) as $method ) {
			$method_key = $key . '-method-' . $method;
			if (
				! empty( $notification[ $method_key ] )
				&& is_scalar( $notification[ $method_key ] )
				&& (string) $notification[ $key ] === (string) $notification[ $method_key ]
			) {
				return $method_key;
			}
		}

		return $key;
	}

	/**
	 * Whether a notification is aimed at the respondent (user confirmation / draft link).
	 *
	 * Detected by form-field recipient placeholders (e.g. {email-1}), the draft
	 * recipient tag, or type save_draft. Literal admin addresses stay untranslated.
	 *
	 * @param array $notification Notification settings.
	 * @return bool
	 */
	public static function is_respondent_notification( $notification ) {
		if ( ! is_array( $notification ) ) {
			return false;
		}

		if ( ! empty( $notification['type'] ) && 'save_draft' === $notification['type'] ) {
			return true;
		}

		$haystacks = array();
		if ( ! empty( $notification['recipients'] ) ) {
			$haystacks[] = is_array( $notification['recipients'] )
				? implode( ',', $notification['recipients'] )
				: (string) $notification['recipients'];
		}

		if ( ! empty( $notification['routing'] ) && is_array( $notification['routing'] ) ) {
			foreach ( $notification['routing'] as $route ) {
				if ( ! empty( $route['email'] ) ) {
					$haystacks[] = (string) $route['email'];
				}
			}
		}

		foreach ( $haystacks as $haystack ) {
			// Form field merge tags ({email-1}) or draft recipient tag.
			if ( preg_match( '/\{(?:save_and_continue_email|[a-zA-Z][a-zA-Z0-9_]*-\d+)\}/', $haystack ) ) {
				return true;
			}
		}

		/**
		 * Filter whether a Forminator notification should use WPML-translated copy.
		 *
		 * @param bool  $is_respondent Whether this is a respondent email.
		 * @param array $notification  Notification settings.
		 */
		return (bool) apply_filters( 'forminator_wpml_is_respondent_notification', false, $notification );
	}

	/**
	 * Walk translatable form strings.
	 *
	 * Callback receives ( $value, $string_name, $string_title, $string_type ).
	 * When $mutate is true, return value from callback replaces the stored string on the model.
	 * Notification strings are registered but never mutated here — respondent emails
	 * are translated at send time only (see maybe_translate_respondent_notification()).
	 *
	 * @param Forminator_Form_Model $model    Form model.
	 * @param callable              $callback Callback.
	 * @param bool                  $mutate   Whether to write translated values back onto the model.
	 * @return void
	 */
	private static function walk_form_strings( Forminator_Form_Model $model, callable $callback, $mutate = false ) {
		$fields = $model->get_fields();
		if ( ! empty( $fields ) && is_array( $fields ) ) {
			foreach ( $fields as $field ) {
				if ( ! $field instanceof Forminator_Form_Field_Model ) {
					continue;
				}
				self::walk_field_strings( $field, $callback, $mutate );
			}
		}

		self::walk_behavior_strings( $model, $callback, $mutate );

		// Register notification copy for WPML; do not rewrite onto the model on front render.
		if ( ! $mutate ) {
			self::walk_notification_strings( $model, $callback, false );
		}

		if ( empty( $model->settings ) || ! is_array( $model->settings ) ) {
			return;
		}

		$settings = $model->settings;

		$settings_keys = self::$settings_keys;
		// Front uses behaviors when present; settings thank-you is only the empty-behaviors fallback.
		if ( empty( $model->behaviors ) ) {
			$settings_keys = array_merge( $settings_keys, self::$legacy_settings_thankyou_keys );
		}

		foreach ( $settings_keys as $key => $type ) {
			if ( empty( $settings[ $key ] ) || ! is_scalar( $settings[ $key ] ) ) {
				continue;
			}
			$string_name  = 'settings-' . $key;
			$string_title = $key;
			$result       = $callback( (string) $settings[ $key ], $string_name, $string_title, $type );
			if ( $mutate && is_string( $result ) ) {
				$settings[ $key ] = $result;
			}
		}

		foreach ( self::$nested_settings_keys as $group => $keys ) {
			if ( empty( $settings[ $group ] ) || ! is_array( $settings[ $group ] ) ) {
				continue;
			}
			foreach ( $keys as $key => $type ) {
				if ( empty( $settings[ $group ][ $key ] ) || ! is_scalar( $settings[ $group ][ $key ] ) ) {
					continue;
				}
				$string_name  = 'settings-' . $group . '-' . $key;
				$string_title = $group . ' / ' . $key;
				$result       = $callback( (string) $settings[ $group ][ $key ], $string_name, $string_title, $type );
				if ( $mutate && is_string( $result ) ) {
					$settings[ $group ][ $key ] = $result;
				}
			}

			// Pagination per-page labels: {page-break-id}-steps / -previous / -next.
			if ( 'paginationData' === $group ) {
				foreach ( $settings[ $group ] as $pkey => $pvalue ) {
					if ( isset( $keys[ $pkey ] ) || ! is_string( $pvalue ) || '' === $pvalue ) {
						continue;
					}
					if ( ! preg_match( '/-(steps|previous|next)$/', $pkey ) ) {
						continue;
					}
					$string_name  = 'settings-paginationData-' . $pkey;
					$string_title = 'pagination / ' . $pkey;
					$result       = $callback( $pvalue, $string_name, $string_title, 'LINE' );
					if ( $mutate && is_string( $result ) ) {
						$settings[ $group ][ $pkey ] = $result;
					}
				}
			}
		}

		if ( $mutate ) {
			$model->settings = $settings;
		}
	}

	/**
	 * Walk email notification subject and body strings.
	 *
	 * @param Forminator_Form_Model $model    Form model.
	 * @param callable              $callback Callback.
	 * @param bool                  $mutate   Whether to mutate notifications on the model.
	 * @return void
	 */
	private static function walk_notification_strings( Forminator_Form_Model $model, callable $callback, $mutate ) {
		if ( empty( $model->notifications ) || ! is_array( $model->notifications ) ) {
			return;
		}

		$notifications = $model->notifications;
		$changed       = false;

		foreach ( $notifications as $index => $notification ) {
			if ( ! is_array( $notification ) ) {
				continue;
			}
			$slug = ! empty( $notification['slug'] ) ? $notification['slug'] : (string) $index;

			foreach ( self::$notification_text_keys as $key => $type ) {
				if ( empty( $notification[ $key ] ) || ! is_scalar( $notification[ $key ] ) ) {
					continue;
				}
				$string_name  = 'notification-' . $slug . '-' . $key;
				$string_title = 'notification / ' . $slug . ' / ' . $key;
				$result       = $callback( (string) $notification[ $key ], $string_name, $string_title, $type );
				if ( $mutate && is_string( $result ) ) {
					$notifications[ $index ][ $key ] = $result;
					$changed                         = true;
				}
			}
		}

		if ( $mutate && $changed ) {
			$model->notifications = $notifications;
		}
	}

	/**
	 * Walk after-submission behavior messages (Inline Message / thank you).
	 *
	 * @param Forminator_Form_Model $model    Form model.
	 * @param callable              $callback Callback.
	 * @param bool                  $mutate   Whether to mutate behaviors on the model.
	 * @return void
	 */
	private static function walk_behavior_strings( Forminator_Form_Model $model, callable $callback, $mutate ) {
		if ( empty( $model->behaviors ) || ! is_array( $model->behaviors ) ) {
			return;
		}

		$behaviors = $model->behaviors;
		$changed   = false;

		foreach ( $behaviors as $index => $behavior ) {
			if ( ! is_array( $behavior ) ) {
				continue;
			}
			$behavior_id = ! empty( $behavior['slug'] ) ? $behavior['slug'] : (string) $index;

			foreach ( self::$behavior_text_keys as $key => $type ) {
				if ( empty( $behavior[ $key ] ) || ! is_scalar( $behavior[ $key ] ) ) {
					continue;
				}
				$string_name  = 'behavior-' . $behavior_id . '-' . $key;
				$string_title = 'behavior / ' . $behavior_id . ' / ' . $key;
				$result       = $callback( (string) $behavior[ $key ], $string_name, $string_title, $type );
				if ( $mutate && is_string( $result ) ) {
					$behaviors[ $index ][ $key ] = $result;
					$changed                     = true;
				}
			}
		}

		if ( $mutate && $changed ) {
			$model->behaviors = $behaviors;
		}
	}

	/**
	 * Walk one field's translatable properties (labels, placeholders, option labels, etc.).
	 *
	 * Covers complex/multi subfields by matching key suffixes (_label, _placeholder, …)
	 * and hyphenated confirm-* keys. Option values are not registered so conditions stay stable.
	 *
	 * @param Forminator_Form_Field_Model $field    Field model.
	 * @param callable                    $callback Callback.
	 * @param bool                        $mutate   Whether to mutate the field.
	 * @return void
	 */
	private static function walk_field_strings( Forminator_Form_Field_Model $field, callable $callback, $mutate ) {
		$element_id = $field->slug;
		if ( empty( $element_id ) ) {
			$element_id = $field->element_id;
		}
		if ( empty( $element_id ) ) {
			return;
		}

		$properties = $field->to_array();
		foreach ( $properties as $key => $value ) {
			if ( 'options' === $key ) {
				continue;
			}
			if ( ! self::is_translatable_field_key( $key, $value ) ) {
				continue;
			}

			$string_type  = self::get_field_string_type( $key );
			$string_name  = $element_id . '-' . $key;
			$string_title = $element_id . ' / ' . $key;
			$result       = $callback( (string) $value, $string_name, $string_title, $string_type );
			if ( $mutate && is_string( $result ) ) {
				$field->$key = $result;
			}
		}

		$options = $field->options;
		if ( empty( $options ) || ! is_array( $options ) ) {
			return;
		}

		// Option UI text: label for all choices; placeholder/description for "Other" custom option.
		$option_text_keys = array( 'label', 'placeholder', 'description' );

		$changed = false;
		foreach ( $options as $index => $option ) {
			if ( ! is_array( $option ) ) {
				continue;
			}
			$option_key = ! empty( $option['key'] ) ? $option['key'] : (string) $index;
			foreach ( $option_text_keys as $text_key ) {
				if ( empty( $option[ $text_key ] ) || ! is_scalar( $option[ $text_key ] ) ) {
					continue;
				}
				$string_name  = $element_id . '-option-' . $option_key . '-' . $text_key;
				$string_title = $element_id . ' / option ' . $text_key;
				$string_type  = ( 'label' === $text_key ) ? 'LINE' : 'AREA';
				$result       = $callback( (string) $option[ $text_key ], $string_name, $string_title, $string_type );
				if ( $mutate && is_string( $result ) ) {
					$options[ $index ][ $text_key ] = $result;
					$changed                        = true;
				}
			}
		}

		if ( $mutate && $changed ) {
			$field->options = $options;
		}
	}

	/**
	 * Whether a field property should be registered / translated.
	 *
	 * @param string $key   Property key.
	 * @param mixed  $value Property value.
	 * @return bool
	 */
	private static function is_translatable_field_key( $key, $value ) {
		if ( ! is_string( $key ) || ! is_scalar( $value ) || is_bool( $value ) ) {
			return false;
		}

		$value = (string) $value;
		if ( '' === $value ) {
			return false;
		}

		// Name uses prefix=true; Rating uses suffix as a show/hide flag.
		if ( in_array( $key, array( 'prefix', 'suffix' ), true ) && self::is_flag_like_value( $value ) ) {
			return false;
		}

		if ( in_array( $key, self::$field_exact_text_keys, true ) ) {
			return true;
		}

		// Name/address/date/time subfields: fname_placeholder, street_address_label, hh_label, …
		// Plus validation: required_message, fname_required_message, restrict_message, …
		// Group repeater: add_action_text / remove_action_text (also in exact list).
		if ( preg_match( '/(_label|_placeholder|_description|_message|_mismatch|_action_text)$/', $key ) ) {
			return true;
		}

		// Email/password confirmation: confirm-email-label, confirm-password-placeholder, etc.
		if ( preg_match( '/-(label|placeholder|description|message|mismatch)$/', $key ) ) {
			return true;
		}

		// Legacy pagination button labels on page-break fields.
		if ( preg_match( '/-button-text$/', $key ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Whether a stored value looks like an on/off flag rather than UI text.
	 *
	 * @param string $value Property value.
	 * @return bool
	 */
	private static function is_flag_like_value( $value ) {
		return in_array(
			strtolower( trim( $value ) ),
			array( 'true', 'false', '1', '0', 'yes', 'no', 'on', 'off' ),
			true
		);
	}

	/**
	 * WPML string editor type for a field property key.
	 *
	 * @param string $key Property key.
	 * @return string LINE|AREA|VISUAL
	 */
	private static function get_field_string_type( $key ) {
		if ( in_array( $key, array( 'variations', 'consent_description' ), true ) ) {
			return 'VISUAL';
		}

		if ( preg_match( '/(_description|description|-description|_message|message|-message|_mismatch|-mismatch)$/', $key ) ) {
			return 'AREA';
		}

		return 'LINE';
	}

	/**
	 * Add the current WPML language to the form markup.
	 *
	 * Submit runs on admin-ajax, where WPML often stays on the default language.
	 * The value rendered with the form is the language the visitor submitted from.
	 *
	 * @param string $html      Form markup.
	 * @param array  $fields    Form fields. Unused.
	 * @param string $form_type Module type.
	 * @return string
	 */
	public static function add_submit_language_field( $html, $fields, $form_type ) {
		unset( $fields );

		if ( 'custom-form' !== $form_type || ! is_string( $html ) || ! self::is_active() ) {
			return $html;
		}

		$language = self::get_current_language_code();
		if ( '' === $language ) {
			return $html;
		}

		$input = sprintf(
			'<input type="hidden" name="%1$s" value="%2$s" />',
			esc_attr( self::LANGUAGE_INPUT ),
			esc_attr( $language )
		);

		$pos = strrpos( $html, '</form>' );
		if ( false === $pos ) {
			return $html;
		}

		return substr( $html, 0, $pos ) . $input . substr( $html, $pos );
	}

	/**
	 * Store the submit language on the entry.
	 *
	 * @param array $field_data_array Entry field data.
	 * @param int   $form_id          Form ID. Unused.
	 * @return array
	 */
	public static function save_submit_language( $field_data_array, $form_id ) {
		unset( $form_id );

		if ( ! is_array( $field_data_array ) || ! self::is_active() ) {
			return $field_data_array;
		}

		$language = self::get_submit_language_code();
		if ( '' === $language ) {
			return $field_data_array;
		}

		foreach ( $field_data_array as $field ) {
			if ( isset( $field['name'] ) && self::ENTRY_LANGUAGE_META === $field['name'] ) {
				return $field_data_array;
			}
		}

		$field_data_array[] = array(
			'name'  => self::ENTRY_LANGUAGE_META,
			'value' => $language,
		);

		return $field_data_array;
	}

	/**
	 * Show the stored language in the submission detail.
	 *
	 * @param array                       $iterator Entries iterator row.
	 * @param Forminator_Form_Entry_Model $entry    Entry.
	 * @return array
	 */
	public static function add_language_to_entry_detail( $iterator, $entry ) {
		if ( ! is_array( $iterator ) || ! $entry instanceof Forminator_Form_Entry_Model ) {
			return $iterator;
		}

		if ( ! isset( $iterator['detail']['items'] ) || ! is_array( $iterator['detail']['items'] ) ) {
			return $iterator;
		}

		$language = $entry->get_meta( self::ENTRY_LANGUAGE_META, '' );
		if ( ! is_string( $language ) || '' === $language ) {
			return $iterator;
		}

		$item = array(
			'type'        => 'wpml_language',
			'label'       => esc_html__( 'Language', 'forminator' ),
			'value'       => self::format_language_label( $language ),
			'sub_entries' => array(),
		);

		$insert_at = 0;
		foreach ( $iterator['detail']['items'] as $index => $detail_item ) {
			if ( isset( $detail_item['type'] ) && 'entry_time_created' === $detail_item['type'] ) {
				$insert_at = $index + 1;
				break;
			}
		}

		array_splice( $iterator['detail']['items'], $insert_at, 0, array( $item ) );

		return $iterator;
	}

	/**
	 * Language to store: the posted page language, then the current WPML language.
	 *
	 * @return string
	 */
	private static function get_submit_language_code() {
		$posted = '';
		if ( class_exists( 'Forminator_CForm_Front_Action' ) && isset( Forminator_CForm_Front_Action::$prepared_data[ self::LANGUAGE_INPUT ] ) ) {
			$posted = Forminator_CForm_Front_Action::$prepared_data[ self::LANGUAGE_INPUT ];
			unset( Forminator_CForm_Front_Action::$prepared_data[ self::LANGUAGE_INPUT ] );
		}

		$language = self::sanitize_language_code( $posted );
		if ( '' !== $language ) {
			return $language;
		}

		return self::get_current_language_code();
	}

	/**
	 * Current WPML language code, or an empty string.
	 *
	 * @return string
	 */
	private static function get_current_language_code() {
		$language = apply_filters( 'wpml_current_language', null );

		return self::sanitize_language_code( $language );
	}

	/**
	 * Keep only an active WPML language code.
	 *
	 * @param mixed $language Raw language.
	 * @return string
	 */
	private static function sanitize_language_code( $language ) {
		if ( ! is_string( $language ) ) {
			return '';
		}

		$language = sanitize_key( $language );
		if ( '' === $language || strlen( $language ) > 20 ) {
			return '';
		}

		$codes = self::get_active_language_codes();
		if ( ! empty( $codes ) && ! in_array( $language, $codes, true ) ) {
			return '';
		}

		return $language;
	}

	/**
	 * Active WPML language codes.
	 *
	 * @return string[]
	 */
	private static function get_active_language_codes() {
		$languages = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		if ( ! is_array( $languages ) ) {
			return array();
		}

		$codes = array();
		foreach ( array_keys( $languages ) as $code ) {
			$code = sanitize_key( (string) $code );
			if ( '' !== $code ) {
				$codes[] = $code;
			}
		}

		return $codes;
	}

	/**
	 * Entry detail label, with the native name when WPML still knows it.
	 *
	 * @param string $code Stored language code.
	 * @return string
	 */
	private static function format_language_label( $code ) {
		$code      = sanitize_key( $code );
		$languages = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		if ( is_array( $languages ) && isset( $languages[ $code ]['native_name'] ) && is_string( $languages[ $code ]['native_name'] ) && '' !== $languages[ $code ]['native_name'] ) {
			return $languages[ $code ]['native_name'] . ' (' . $code . ')';
		}

		return $code;
	}
}
