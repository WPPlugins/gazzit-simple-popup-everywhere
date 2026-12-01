<?php
/**
 * Block Editor: show the popup as it will look, and preview it on the site.
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * While a popup is edited in the Block Editor, the editing canvas is styled
 * like the popup itself (overlay, box, close button, position, style
 * preset) and follows the "Simple popup settings" fields live. A "Preview
 * popup" button opens the site with the popup shown, using the unsaved
 * settings (see PublicClass::maybe_start_preview()).
 */
class EditorPreview {

	/**
	 * Hooks.
	 */
	public function init() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_gazzit_simplepopup_preview', array( $this, 'ajax_preview' ) );
	}

	/**
	 * Store the current settings for a front-end preview and return its
	 * link (see PublicClass::maybe_start_preview()).
	 */
	public function ajax_preview() {
		$popup_id = isset( $_POST['popup'] ) ? absint( $_POST['popup'] ) : 0;
		check_ajax_referer( 'gazzit_simplepopup_preview_' . $popup_id, 'nonce' );
		if ( ! $popup_id || GAZZIT_POPUP_POST_TYPE !== get_post_type( $popup_id ) || ! current_user_can( 'edit_post', $popup_id ) ) {
			wp_send_json_error( null, 403 );
		}

		$admin = new AdminClass();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized field by field in settings_from_request().
		$meta  = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? $admin->settings_from_request( wp_unslash( $_POST['settings'] ) ) : array();
		$token = strtolower( wp_generate_password( 24, false, false ) );

		set_transient(
			PublicClass::preview_key( $token ),
			array(
				'id'   => $popup_id,
				'user' => get_current_user_id(),
				'meta' => $meta,
			),
			15 * MINUTE_IN_SECONDS
		);

		wp_send_json_success( array( 'url' => add_query_arg( 'gsp_preview', $token, home_url( '/' ) ) ) );
	}

	/**
	 * The popup being edited, if this is a Block Editor popup screen.
	 *
	 * @return \WP_Post|null
	 */
	protected function current_popup() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || GAZZIT_POPUP_POST_TYPE !== $screen->post_type || 'post' !== $screen->base ) {
			return null;
		}
		$post = get_post();
		if ( ! $post || GAZZIT_POPUP_POST_TYPE !== $post->post_type || gazzit_simplepopupIsBuiltWithElementor( $post->ID ) ) {
			return null;
		}
		return $post;
	}

	/**
	 * Load the editor script and its data.
	 */
	public function enqueue() {
		$post = $this->current_popup();
		if ( ! $post ) {
			return;
		}

		wp_enqueue_script(
			'gazzit-simplepopup-editor-preview',
			GAZZIT_POPUP_PLUGIN_URL . 'admin/assets/js/editor-preview.js',
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-data', 'wp-i18n', 'wp-components' ),
			GAZZIT_POPUP_VERSION,
			true
		);
		wp_set_script_translations( 'gazzit-simplepopup-editor-preview', 'gazzit-simple-popup-everywhere', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'languages' );

		$icons = array();
		foreach ( gazzit_simplepopupGetCloseIcons() as $slug => $icon ) {
			$icons[ $slug ] = (string) $icon['svg'];
		}

		$close_offset_v = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_offset_vertical', true );
		$close_offset_h = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_offset_horizontal', true );
		$close_size     = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_font_size', true );

		wp_localize_script(
			'gazzit-simplepopup-editor-preview',
			'gazzitSimplePopupEditorPreview',
			array(
				'postId'      => $post->ID,
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'gazzit_simplepopup_preview_' . $post->ID ),
				'icons'       => $icons,
				'presetCss'   => $this->preset_css(),
				'closeTop'    => ( '' !== (string) $close_offset_v ) ? absint( $close_offset_v ) : 10,
				'closeSide'   => ( '' !== (string) $close_offset_h ) ? absint( $close_offset_h ) : 10,
				'closeLeft'   => 'left' === get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_position', true ),
				'closeSize'   => $close_size ? absint( $close_size ) : 13,
				'closeText'   => __( 'Close', 'gazzit-simple-popup-everywhere' ),
				'defaultOffset' => gazzit_simplepopupDefaultOffset(),
			)
		);
	}

	/**
	 * Style presets rewritten for the editor canvas: the popup box is the
	 * editor's root block container, the close button is its ::after and the
	 * overlay is the canvas background. Rules the canvas can't show (hover
	 * states, elements inside the close button) simply don't match.
	 *
	 * @return string
	 */
	public function preset_css() {
		$css = '';
		foreach ( gazzit_simplepopupGetStylePresets() as $slug => $preset ) {
			if ( empty( $preset['path'] ) || ! is_readable( $preset['path'] ) ) {
				continue;
			}
			$source = (string) file_get_contents( $preset['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin/theme CSS file.
			$source = preg_replace( '#/\*.*?\*/#s', '', $source );
			$scope  = '.gsp-ep.gsp-ep.gsp-ep.gsp-ep.gsp-ep-style-' . sanitize_html_class( $slug );
			$source = str_replace( '.gazzit_simplepopup.popup-style-' . $slug, $scope, $source );

			$map    = array(
				'/(\s)\.close:hover(?=[\s:{,.\[>]|$)/' => '$1.gsp-ep-never',
				'/(\s)\.close(?=[\s:{,.\[>]|$)/'       => '$1.is-root-container::after',
				'/(\s)\.popup(?=[\s:{,.\[>]|$)/'       => '$1.is-root-container',
				'/(\s)\.gsp-body(?=[\s:{,.\[>]|$)/'    => '$1.is-root-container',
				'/(\s)\.splash(?=[\s:{,.\[>]|$)/'      => '',
			);
			$source = preg_replace( array_keys( $map ), array_values( $map ), $source );
			// "::after svg", "::after:hover" etc. are invalid, so those rules
			// are dropped by the browser on their own.
			$css .= wp_strip_all_tags( $source ) . "\n";
		}
		return $css;
	}
}
