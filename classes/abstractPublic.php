<?php
/**
 * Shared base for front-end classes.
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class holding the template renderer and Elementor context helpers.
 */
abstract class abstractPublic {

	/**
	 * Template renderer.
	 *
	 * @var View
	 */
	public $view;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->view = new View();
	}

	/**
	 * Whether the current request is an Elementor "preview=true" request.
	 *
	 * @return bool
	 */
	public function is_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only context check, no data is processed.
		return class_exists( '\Elementor\Utils' ) && isset( $_GET['preview'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['preview'] ) );
	}

	/**
	 * Whether the current request is the Elementor editor or its preview.
	 *
	 * The method name keeps its historical spelling for backward compatibility.
	 *
	 * @return bool
	 */
	public function isElemetorPreview() {
		return gazzit_simplepopupIsElementorEditorContext() || ( gazzit_simplepopupIsElementorActive() && $this->is_preview() );
	}
}
