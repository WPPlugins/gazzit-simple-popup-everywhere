<?php
/**
 * Minimal template renderer.
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders PHP templates from templates/{template}/view/. Template variables
 * are set as properties on the instance ($view->post = ...) and read inside
 * the template via $this->post.
 */
class View {

	/**
	 * Template folder name inside /templates.
	 *
	 * @var string
	 */
	protected $template = 'default';

	/**
	 * Template variables.
	 *
	 * @var array
	 */
	protected $vars = array();

	/**
	 * Set a template variable.
	 *
	 * @param string $name  Variable name.
	 * @param mixed  $value Value.
	 */
	public function __set( $name, $value ) {
		$this->vars[ $name ] = $value;
	}

	/**
	 * Get a template variable.
	 *
	 * @param string $name Variable name.
	 * @return mixed|null
	 */
	public function __get( $name ) {
		return isset( $this->vars[ $name ] ) ? $this->vars[ $name ] : null;
	}

	/**
	 * Check whether a template variable is set.
	 *
	 * @param string $name Variable name.
	 * @return bool
	 */
	public function __isset( $name ) {
		return isset( $this->vars[ $name ] );
	}

	/**
	 * Unset a template variable.
	 *
	 * @param string $name Variable name.
	 */
	public function __unset( $name ) {
		unset( $this->vars[ $name ] );
	}

	/**
	 * Render a template file and return its output.
	 *
	 * @param string $filename Template file name, e.g. "popup.tpl.php".
	 * @return string
	 */
	public function render( $filename ) {
		$file = GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'templates/' . $this->template . '/view/' . ltrim( basename( $filename ), '/' );

		if ( ! is_file( $file ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Template file %s not found.', $filename ) ), '1.5.0' );
			return '';
		}

		ob_start();
		include $file;
		return (string) ob_get_clean();
	}
}
