<?php
/**
 * Shared full-screen preview.
 *
 * Forms, polls, and quizzes can register a renderer later. The shell is the
 * same: one front-end container, then the iframe asks for HTML with the
 * current unsaved data.
 *
 * @package Forminator
 */

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * Class Forminator_Preview
 *
 * @since 1.59.0
 */
class Forminator_Preview {

	/**
	 * Query arg that marks a preview request.
	 */
	const QUERY_ARG = 'forminator_preview';

	/**
	 * Registered preview types.
	 *
	 * @var array
	 */
	private static $types = array();

	/**
	 * Whether the modal markup was printed.
	 *
	 * @var bool
	 */
	private static $modal_rendered = false;

	/**
	 * Whether the preview placeholder was printed.
	 *
	 * @var bool
	 */
	private $placeholder_printed = false;

	/**
	 * Register a preview type.
	 *
	 * The callback receives the item id and unsaved data, and returns HTML
	 * or a WP_Error. It must sanitize the unsaved data.
	 *
	 * @since 1.59.0
	 *
	 * @param string   $type     Preview type, for example submission-view.
	 * @param callable $callback Renderer.
	 * @param array    $args     {
	 *     Optional. Arguments for this type.
	 *
	 *     @type string $capability Permission slug passed to forminator_is_user_allowed().
	 * }
	 */
	public static function register( $type, $callback, $args = array() ) {
		if ( ! is_string( $type ) || '' === $type || ! is_callable( $callback ) ) {
			return;
		}

		self::$types[ $type ] = array(
			'callback'   => $callback,
			'capability' => isset( $args['capability'] ) ? $args['capability'] : '',
		);
	}

	/**
	 * Register preview request handling.
	 *
	 * @since 1.59.0
	 */
	public static function init() {
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_filter( 'request', array( __CLASS__, 'remove_preview_query_var' ) );
		add_filter( 'redirect_canonical', array( __CLASS__, 'prevent_canonical_redirect' ) );
		add_action( 'wp_ajax_forminator_preview', array( __CLASS__, 'ajax_render' ) );

		// Before the main query, so posts_per_page applies on a latest-posts homepage.
		add_action( 'init', array( __CLASS__, 'maybe_start' ) );
	}

	/**
	 * Keep the preview arg on the front-end URL.
	 *
	 * @since 1.59.0
	 *
	 * @param array $vars Query vars.
	 *
	 * @return array
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = self::QUERY_ARG;

		return $vars;
	}

	/**
	 * Remove the preview arg from the parsed request.
	 *
	 * WordPress uses the static front page only when the query is empty, or
	 * limited to preview, page, paged and cpage. Leaving this arg in the query
	 * makes that request the blog.
	 *
	 * @since 1.59.0
	 *
	 * @param array $query_vars Parsed query vars.
	 *
	 * @return array
	 */
	public static function remove_preview_query_var( $query_vars ) {
		unset( $query_vars[ self::QUERY_ARG ] );

		return $query_vars;
	}

	/**
	 * Do not strip the preview arg with a canonical redirect.
	 *
	 * @since 1.59.0
	 *
	 * @param string|false $redirect Redirect URL.
	 *
	 * @return string|false
	 */
	public static function prevent_canonical_redirect( $redirect ) {
		if ( self::is_preview_request() ) {
			return false;
		}

		return $redirect;
	}

	/**
	 * Front-end URL loaded in the preview iframe.
	 *
	 * The item id and unsaved data are sent after the iframe loads.
	 *
	 * @since 1.59.0
	 *
	 * @return string
	 */
	public static function get_preview_url() {
		return add_query_arg(
			array(
				self::QUERY_ARG => 1,
			),
			home_url( '/' )
		);
	}

	/**
	 * Print the preview modal.
	 *
	 * Call this from inside .sui-wrap on each screen that opens the preview.
	 *
	 * @since 1.59.0
	 */
	public static function render_modal() {
		if ( self::$modal_rendered ) {
			return;
		}

		self::$modal_rendered = true;

		include forminator_plugin_dir() . 'admin/views/common/preview-modal.php';
	}

	/**
	 * Enqueue the admin script that opens the modal.
	 *
	 * @since 1.59.0
	 */
	public static function enqueue() {
		wp_enqueue_script(
			'forminator-preview',
			forminator_plugin_url() . 'assets/js/admin/preview.js',
			array( 'jquery', 'shared-ui' ),
			FORMINATOR_VERSION,
			true
		);

		wp_localize_script(
			'forminator-preview',
			'forminatorPreview',
			array(
				'url' => self::get_preview_url(),
			)
		);
	}

	/**
	 * Whether the current request is a preview.
	 *
	 * @since 1.59.0
	 *
	 * @return bool
	 */
	private static function is_preview_request() {
		return (bool) filter_input( INPUT_GET, self::QUERY_ARG, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Whether the current user may use one preview type.
	 *
	 * @since 1.59.0
	 *
	 * @param string $type Preview type.
	 *
	 * @return bool
	 */
	private static function user_can( $type ) {
		if ( ! isset( self::$types[ $type ] ) || ! self::$types[ $type ]['capability'] ) {
			return false;
		}

		return forminator_is_user_allowed( self::$types[ $type ]['capability'] );
	}

	/**
	 * Whether the current user may open the preview page.
	 *
	 * The page does not know the type yet. The iframe request checks the type.
	 *
	 * @since 1.59.0
	 *
	 * @return bool
	 */
	private static function user_can_any() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		foreach ( array_keys( self::$types ) as $type ) {
			if ( self::user_can( $type ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Start the preview when this is a preview request.
	 *
	 * @since 1.59.0
	 */
	public static function maybe_start() {
		if ( is_admin() || ! self::is_preview_request() ) {
			return;
		}

		$preview = new self();
		$preview->boot();
	}

	/**
	 * Prepare the front page and the script that inserts the preview once.
	 *
	 * @since 1.59.0
	 */
	private function boot() {
		if ( ! self::user_can_any() ) {
			wp_die(
				esc_html__( 'You do not have permission to preview this.', 'forminator' ),
				esc_html__( 'Preview', 'forminator' ),
				array( 'response' => 403 )
			);
		}

		// With a priority of 20 to override possible theme or plugin filters.
		add_filter( 'show_admin_bar', '__return_false', 20 );

		// The homepage hero is replaced by the preview, so Astra's transparent
		// header must reserve its own space instead of overlapping that content.
		add_filter( 'astra_is_transparent_header', '__return_false', 20 );

		// Remove WordPress emoji. It generates a JS error in Firefox.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );

		// Hustle popups, slide-ins and floating modules would cover the preview.
		add_filter( 'hustle_render_module_markup', '__return_empty_string' );

		add_action( 'pre_get_posts', array( $this, 'pre_get_posts' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// A static front page already wraps the_content in the theme container.
		if ( $this->is_static_front_page() ) {
			add_filter( 'the_content', array( $this, 'replace_front_page_content' ), 99 );
			add_action( 'wp_footer', array( $this, 'ensure_placeholder' ), 1 );
		}

		// After the theme and other plugins choose a template, including block themes.
		add_filter( 'template_include', array( $this, 'preview_template' ), 999 );
	}

	/**
	 * Whether the homepage is a static page.
	 *
	 * Latest posts keep the preview canvas. A static page keeps the theme template.
	 *
	 * @since 1.59.0
	 *
	 * @return bool
	 */
	private function is_static_front_page() {
		return 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) > 0;
	}

	/**
	 * Keep the homepage query small.
	 *
	 * The preview template does not render these posts.
	 *
	 * @since 1.59.0
	 *
	 * @param WP_Query $query The WP_Query instance.
	 */
	public function pre_get_posts( $query ) {
		if ( $query->is_main_query() ) {
			$query->set( 'posts_per_page', 1 );
		}
	}

	/**
	 * Use the preview canvas instead of the theme template.
	 *
	 * A static front page keeps its template, so the theme content wrapper stays.
	 *
	 * @since 1.59.0
	 *
	 * @param string $template Theme template path.
	 *
	 * @return string
	 */
	public function preview_template( $template ) {
		if ( $this->is_static_front_page() ) {
			return $template;
		}

		$preview_template = forminator_plugin_dir() . 'library/templates/preview-canvas.php';

		if ( file_exists( $preview_template ) ) {
			return $preview_template;
		}

		return $template;
	}

	/**
	 * Replace the static front page body with the preview placeholder.
	 *
	 * @since 1.59.0
	 *
	 * @param string $content Page content.
	 *
	 * @return string
	 */
	public function replace_front_page_content( $content ) {
		if ( ! is_main_query() || (int) get_the_ID() !== (int) get_option( 'page_on_front' ) ) {
			return $content;
		}

		if ( $this->placeholder_printed ) {
			return '';
		}

		$this->placeholder_printed = true;

		return $this->placeholder_html();
	}

	/**
	 * Print the placeholder when the front page template has no content.
	 *
	 * @since 1.59.0
	 */
	public function ensure_placeholder() {
		if ( $this->placeholder_printed ) {
			return;
		}

		$this->placeholder_printed = true;

		echo $this->placeholder_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup from placeholder_html().
	}

	/**
	 * Markup the front script fills with the preview HTML.
	 *
	 * @since 1.59.0
	 *
	 * @return string
	 */
	private function placeholder_html() {
		return '<div id="forminator-preview-inline"></div>';
	}

	/**
	 * Script that receives the unsaved data and inserts the preview once.
	 *
	 * @since 1.59.0
	 */
	public function enqueue_scripts() {
		wp_enqueue_script(
			'forminator-preview-front',
			forminator_plugin_url() . 'assets/js/front/preview.js',
			array( 'jquery' ),
			FORMINATOR_VERSION,
			true
		);

		wp_localize_script(
			'forminator-preview-front',
			'forminatorPreviewFront',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php', is_ssl() ? 'https' : 'http' ),
				'nonce'   => wp_create_nonce( 'forminator_preview' ),
				'error'   => esc_html__( 'The preview could not be loaded.', 'forminator' ),
			)
		);
	}

	/**
	 * Render one registered preview type for the iframe.
	 *
	 * @since 1.59.0
	 */
	public static function ajax_render() {
		check_ajax_referer( 'forminator_preview', 'nonce' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above.
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';

		if ( ! self::user_can( $type ) ) {
			wp_send_json_error( esc_html__( 'You do not have permission to preview this.', 'forminator' ) );
		}

		$id = (int) filter_input( INPUT_POST, 'id', FILTER_VALIDATE_INT );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce checked above. The renderer sanitizes its own data.
		$raw = isset( $_POST['previewData'] ) ? json_decode( wp_unslash( $_POST['previewData'] ), true ) : null;

		$html = call_user_func( self::$types[ $type ]['callback'], $id, is_array( $raw ) ? $raw : null );

		if ( is_wp_error( $html ) ) {
			wp_send_json_error( $html->get_error_message() );
		}

		wp_send_json_success(
			array(
				'html' => (string) $html,
			)
		);
	}
}
