<?php
/**
 * Admin: classic metabox, Elementor document controls and settings sync.
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin controller.
 */
class AdminClass {

	/**
	 * Register hooks.
	 */
	public function init() {
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		$this->addMetaBox();
	}

	/**
	 * Load admin.css (and admin.js) only on the popup screens: the edit
	 * screen, where the "Simple popup settings" metabox lives, and the
	 * popups list (stylesheet only).
	 *
	 * @param string $hook
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'gazzit-simplepopup' !== $screen->post_type ) {
			return;
		}

		// The popups list only needs the stylesheet (shortcode column).
		if ( 'edit.php' === $hook ) {
			wp_enqueue_style( 'gazzit_simplepopup_admin', plugins_url( 'assets/css/admin.css', __FILE__ ), array(), GAZZIT_POPUP_VERSION );
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );

		// plugins_url() already applies dirname() internally to its second
		// argument, so __FILE__ (not dirname(__FILE__)) is what correctly
		// resolves to this file's own "admin/" folder.
		wp_enqueue_style( 'gazzit_simplepopup_admin', plugins_url( 'assets/css/admin.css', __FILE__ ), array(), GAZZIT_POPUP_VERSION );
		wp_enqueue_script( 'gazzit_simplepopup_admin', plugins_url( 'assets/js/admin.js', __FILE__ ), array( 'wp-color-picker' ), GAZZIT_POPUP_VERSION, true );
	}



	public function addMetaBox() {
		add_action( 'load-post.php', array( $this, 'settings_post_meta_boxes_setup' ) );
		add_action( 'load-post-new.php', array( $this, 'settings_post_meta_boxes_setup' ) );
	}

	public function settings_post_meta_boxes_setup() {
		add_action( 'add_meta_boxes', array( $this, 'settings_add_post_meta_boxes' ), 10, 2 );
		add_action( 'save_post', array( $this, 'settings_save_post_class_meta' ), 10, 2 );
	}

	public function settings_add_post_meta_boxes( $post_type = '', $post = null ) {
		if ( ! $post ) {
			global $post;
		}

		// If this popup was built with Elementor, its settings live in the
		// Elementor document panel instead (see register_document_controls()),
		// so the classic Gutenberg-side metabox is no longer needed here.
		if (
				$post
				&& gazzit_simplepopupIsElementorActive()
				&& \Elementor\Plugin::$instance->documents->get( $post->ID )
				&& \Elementor\Plugin::$instance->documents->get( $post->ID )->is_built_with_elementor()
		) {
			return;
		}

		add_meta_box(
			'settings-post-class',      // Unique ID
			esc_html__( 'Simple popup settings', 'gazzit-simple-popup-everywhere' ),    // Title
			array( $this, 'settings_post_class_meta_box' ),   // Callback function
			'gazzit-simplepopup',         // Admin page (or post type)
			'side',         // Context
			'default'         // Priority
		);
	}

	/**
	 * Output a small "?" help badge with a CSS-only hover/focus tooltip.
	 * Meant to sit right after a field's label text.
	 *
	 * @param string $text
	 */
	private function tooltip( $text ) {
		printf(
			'<span class="gazzit-simplepopup-tooltip" tabindex="0" data-tooltip="%s">?</span>',
			esc_attr( $text )
		);
	}

	/**
	 * Sanitize a color value that may be a plain hex color OR an
	 * rgb()/rgba() string. sanitize_hex_color() alone only accepts hex and
	 * silently returns '' for anything else - but Elementor's COLOR control
	 * has an opacity/alpha picker enabled by default, so it commonly hands
	 * back "rgba(0,0,0,0.5)" rather than a hex value. Using only
	 * sanitize_hex_color() here would quietly drop every semi-transparent
	 * color a user picks.
	 *
	 * @param string $value
	 * @return string
	 */
	private function sanitize_css_color( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		// Standard 3/6-digit hex - the common, already-well-tested case.
		$hex = sanitize_hex_color( $value );
		if ( $hex ) {
			return $hex;
		}
		// 4-digit (#rgba) or 8-digit (#rrggbbaa) hex-with-alpha - another
		// format Elementor's alpha-enabled color picker can output, which
		// sanitize_hex_color() above doesn't recognize at all (WP core only
		// accepts plain 3/6-digit hex, no alpha digits).
		if ( preg_match( '/^#(?:[0-9a-fA-F]{4}|[0-9a-fA-F]{8})$/', $value ) ) {
			return $value;
		}
		if ( preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/i', $value ) ) {
			return $value;
		}
		return '';
	}

	/**
	 * Resolve an Elementor Global Color reference to its actual color
	 * value. When a COLOR control is set to one of the site's Global
	 * Colors (the little globe icon in the color picker) instead of a
	 * literal color, Elementor doesn't store a value under the control's
	 * own key at all - it stores a reference like
	 * "globals/colors?id=secondary" under a separate '__globals__' key,
	 * and the literal color lives in the active Kit's global color
	 * palette. This looks that up so we can still mirror an actual usable
	 * color value into our own (non-Elementor-aware) post meta.
	 *
	 * @param string $globals_ref e.g. "globals/colors?id=secondary"
	 * @return string The resolved color, or '' if it couldn't be resolved.
	 */
	private function resolve_elementor_global_color( $globals_ref ) {
		if ( ! is_string( $globals_ref ) || '' === $globals_ref || ! gazzit_simplepopupIsElementorActive() ) {
			return '';
		}

		$query = wp_parse_url( $globals_ref, PHP_URL_QUERY );
		if ( ! $query ) {
			return '';
		}
		parse_str( $query, $params );
		$id = isset( $params['id'] ) ? $params['id'] : '';
		if ( '' === $id ) {
			return '';
		}

		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->kits_manager ) ) {
			return '';
		}

		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		if ( ! $kit ) {
			return '';
		}

		foreach ( array( 'system_colors', 'custom_colors' ) as $group ) {
			$colors = $kit->get_settings( $group );
			if ( ! is_array( $colors ) ) {
				continue;
			}
			foreach ( $colors as $color_item ) {
				if ( isset( $color_item['_id'], $color_item['color'] ) && $color_item['_id'] === $id ) {
					return $color_item['color'];
				}
			}
		}

		return '';
	}

	/**
	 * Whether to show the "Popup templates (Pro)" teaser: only while the
	 * Pro add-on is not active.
	 *
	 * @return bool
	 */
	public static function show_templates_teaser() {
		/**
		 * Filters whether the free plugin shows the "Popup templates (Pro)"
		 * teaser in the popup settings.
		 *
		 * @param bool $show Default: true when the Pro add-on is not active.
		 */
		return (bool) apply_filters( 'gazzit_simplepopup_show_templates_teaser', ! defined( 'GAZZIT_POPUP_PRO_VERSION' ) );
	}

	/**
	 * The teaser itself: one line and a link, no nagging.
	 */
	private function templates_teaser() {
		?>
		<p class="gazzit-simplepopup-teaser">
			<span class="dashicons dashicons-layout" aria-hidden="true"></span>
			<?php esc_html_e( 'Want a head start? Ready-made popup templates are available in the Pro add-on.', 'gazzit-simple-popup-everywhere' ); ?>
			<a href="<?php echo esc_url( 'https://spe.gazzit.nl/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Popup templates (Pro)', 'gazzit-simple-popup-everywhere' ); ?></a>
		</p>
		<?php
	}

	public function settings_post_class_meta_box( $post ) {
		?>

		<?php wp_nonce_field( basename( __FILE__ ), 'settings_gazzit_simplepopup_class_nonce' ); ?>

		<div class="gazzit-simplepopup-metabox">

			<?php
			if ( has_action( 'gazzit_simplepopup_metabox_templates' ) ) {
				/**
				 * Fires at the top of the "Simple popup settings" box, e.g. to
				 * print a "Popup templates" button (used by the Pro add-on).
				 *
				 * @param WP_Post $post Popup being edited.
				 */
				do_action( 'gazzit_simplepopup_metabox_templates', $post );
			} elseif ( self::show_templates_teaser() ) {
				$this->templates_teaser();
			}
			?>

			<p class="gazzit-simplepopup-preview-row">
				<button type="button" class="button gazzit-simplepopup-preview-button">
					<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
					<?php esc_html_e( 'Preview popup', 'gazzit-simple-popup-everywhere' ); ?>
				</button>
				<span class="description"><?php esc_html_e( 'Opens your site with this popup shown, including unsaved changes.', 'gazzit-simple-popup-everywhere' ); ?></span>
			</p>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-style">
					<span class="dashicons dashicons-admin-appearance" aria-hidden="true"></span>
					<?php esc_html_e( 'Popup style', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Choose a ready-made visual style for this popup, or add your own via your theme.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $style = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_style', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-style" id="settings-gazzit-simplepopup-style">
					<option value="" <?php selected( $style, '' ); ?>><?php esc_html_e( 'None (plugin default)', 'gazzit-simple-popup-everywhere' ); ?></option>
					<?php foreach ( gazzit_simplepopupGetStylePresets() as $gazzit_simplepopup_style_slug => $gazzit_simplepopup_style_preset ) : ?>
						<option value="<?php echo esc_attr( $gazzit_simplepopup_style_slug ); ?>" <?php selected( $style, $gazzit_simplepopup_style_slug ); ?>><?php echo esc_html( $gazzit_simplepopup_style_preset['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">
					<?php esc_html_e( "Pick a ready-made look, or add your own by placing a CSS file in your active theme's /gazzit-simplepopup/popup-styles/ folder.", 'gazzit-simple-popup-everywhere' ); ?>
					<br/>
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %1$s: example filename, %2$s: example CSS selector, both wrapped in <code> */
							__( 'The filename becomes the style\'s slug: a file named %1$s must use %2$s as its selector prefix (targeting .popup, .close and/or .splash inside it) - a mismatched prefix is the most common reason a custom style silently does nothing.', 'gazzit-simple-popup-everywhere' ),
							'<code>bold-border-black.css</code>',
							'<code>.gazzit_simplepopup.popup-style-bold-border-black</code>'
						),
						array( 'code' => array() )
					);
					?>
				</p>
			</div>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-class">
					<span class="dashicons dashicons-tag" aria-hidden="true"></span>
					<?php esc_html_e( 'Popup class', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Add a custom CSS class to target this popup with your own styles.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<input class="widefat" type="text" name="settings-gazzit-simplepopup-class" id="settings-gazzit-simplepopup-class"
						value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_class', true ) ); ?>"/>
				<p class="description"><?php esc_html_e( 'Optional extra CSS class for custom styling.', 'gazzit-simple-popup-everywhere' ); ?></p>
			</div>

			<?php $gazzit_simplepopup_layout = gazzit_simplepopupGetLayout( $post->ID ); ?>
			<div class="gazzit-simplepopup-field gazzit-simplepopup-box-fields">
				<label>
					<span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>
					<?php esc_html_e( 'Popup box', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Size and look of the popup box itself. Leave a field empty to keep the default (or the chosen style).', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<div class="gazzit-simplepopup-inline-fields">
					<label for="settings-gazzit-simplepopup-box-width">
						<?php esc_html_e( 'Width', 'gazzit-simple-popup-everywhere' ); ?>
						<span class="gazzit-simplepopup-unit"><input type="number" min="200" max="2000" step="1" name="settings-gazzit-simplepopup-box-width" id="settings-gazzit-simplepopup-box-width"
								value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_box_width', true ) ); ?>" placeholder="600"/> px</span>
					</label>
					<label for="settings-gazzit-simplepopup-box-padding">
						<?php esc_html_e( 'Padding', 'gazzit-simple-popup-everywhere' ); ?>
						<span class="gazzit-simplepopup-unit"><input type="number" min="0" max="200" step="1" name="settings-gazzit-simplepopup-box-padding" id="settings-gazzit-simplepopup-box-padding"
								value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_box_padding', true ) ); ?>" placeholder="24"/> px</span>
					</label>
					<label for="settings-gazzit-simplepopup-box-radius">
						<?php esc_html_e( 'Corner radius', 'gazzit-simple-popup-everywhere' ); ?>
						<span class="gazzit-simplepopup-unit"><input type="number" min="0" max="100" step="1" name="settings-gazzit-simplepopup-box-radius" id="settings-gazzit-simplepopup-box-radius"
								value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_box_radius', true ) ); ?>" placeholder="5"/> px</span>
					</label>
				</div>
				<label for="settings-gazzit-simplepopup-box-border" class="gazzit-simplepopup-sublabel"><?php esc_html_e( 'Border', 'gazzit-simple-popup-everywhere' ); ?></label>
				<?php $gazzit_simplepopup_box_border = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_box_border', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-box-border" id="settings-gazzit-simplepopup-box-border">
					<option value="" <?php selected( $gazzit_simplepopup_box_border, '' ); ?>><?php esc_html_e( 'Default (thin grey line, or the chosen style)', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="none" <?php selected( $gazzit_simplepopup_box_border, 'none' ); ?>><?php esc_html_e( 'No border', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
				<label for="settings-gazzit-simplepopup-box-background" class="gazzit-simplepopup-sublabel"><?php esc_html_e( 'Background color', 'gazzit-simple-popup-everywhere' ); ?></label>
				<input type="text" class="gazzit-simplepopup-color-field" name="settings-gazzit-simplepopup-box-background" id="settings-gazzit-simplepopup-box-background"
						value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_box_background', true ) ); ?>" data-default-color=""/>
				<label for="settings-gazzit-simplepopup-overlay" class="gazzit-simplepopup-sublabel">
					<?php esc_html_e( 'Overlay', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( '"Hide" removes the dark overlay behind the popup, so visitors can keep using the page while it is open.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<select class="widefat" name="settings-gazzit-simplepopup-overlay" id="settings-gazzit-simplepopup-overlay">
					<option value="show" <?php selected( $gazzit_simplepopup_layout['overlay'], 'show' ); ?>><?php esc_html_e( 'Show', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="hide" <?php selected( $gazzit_simplepopup_layout['overlay'], 'hide' ); ?>><?php esc_html_e( 'Hide', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
				<div class="gazzit-simplepopup-overlay-option" data-overlay="show">
					<label for="settings-gazzit-simplepopup-box-overlay-color" class="gazzit-simplepopup-sublabel"><?php esc_html_e( 'Overlay color', 'gazzit-simple-popup-everywhere' ); ?></label>
					<input type="text" class="widefat" name="settings-gazzit-simplepopup-box-overlay-color" id="settings-gazzit-simplepopup-box-overlay-color"
							value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_box_overlay_color', true ) ); ?>" placeholder="rgba(0, 0, 0, 0.5)"/>
					<p class="description"><?php esc_html_e( 'Any CSS color; use rgba() for a see-through overlay. Default: rgba(0, 0, 0, 0.5).', 'gazzit-simple-popup-everywhere' ); ?></p>
				</div>
			</div>

			<hr class="gazzit-simplepopup-divider"/>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-position">
					<span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
					<?php esc_html_e( 'Show on', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( '"Only where placed" shows this popup only where you place it (shortcode or widget). "Every page" makes it appear automatically on every page.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $position = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_position', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-position" id="settings-gazzit-simplepopup-position">
					<option value="default" <?php selected( $position, 'default' ); ?>><?php esc_html_e( 'Only where placed', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="website" <?php selected( $position, 'website' ); ?>><?php esc_html_e( 'Every page', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
			</div>

			<hr class="gazzit-simplepopup-divider"/>

			<?php
			$gazzit_simplepopup_layout = gazzit_simplepopupGetLayout( $post->ID );
			$gazzit_simplepopup_fixed  = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_position_fixed', true );
			$gazzit_simplepopup_abs    = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_position_absolute', true );
			?>
			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-position-mode">
					<span class="dashicons dashicons-move" aria-hidden="true"></span>
					<?php esc_html_e( 'Position mode', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( '"Fixed" keeps the popup in place on the screen while the page scrolls. "Absolute" opens it where the visitor currently is on the page, and it then scrolls away with the page.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<select class="widefat" name="settings-gazzit-simplepopup-position-mode" id="settings-gazzit-simplepopup-position-mode">
					<option value="fixed" <?php selected( $gazzit_simplepopup_layout['mode'], 'fixed' ); ?>><?php esc_html_e( 'Fixed (stays on screen)', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="absolute" <?php selected( $gazzit_simplepopup_layout['mode'], 'absolute' ); ?>><?php esc_html_e( 'Absolute (scrolls with the page)', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
			</div>

			<div class="gazzit-simplepopup-field gazzit-simplepopup-mode-option" data-position-mode="fixed">
				<label for="settings-gazzit-simplepopup-position-fixed">
					<?php esc_html_e( 'Position on screen', 'gazzit-simple-popup-everywhere' ); ?>
				</label>
				<select class="widefat" name="settings-gazzit-simplepopup-position-fixed" id="settings-gazzit-simplepopup-position-fixed">
					<?php foreach ( self::position_labels() as $gazzit_simplepopup_pos_slug => $gazzit_simplepopup_pos_label ) : ?>
						<option value="<?php echo esc_attr( $gazzit_simplepopup_pos_slug ); ?>" <?php selected( $gazzit_simplepopup_fixed ? $gazzit_simplepopup_fixed : 'center', $gazzit_simplepopup_pos_slug ); ?>><?php echo esc_html( $gazzit_simplepopup_pos_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="gazzit-simplepopup-field gazzit-simplepopup-mode-option" data-position-mode="absolute">
				<label for="settings-gazzit-simplepopup-position-absolute">
					<?php esc_html_e( 'Horizontal position', 'gazzit-simple-popup-everywhere' ); ?>
				</label>
				<select class="widefat" name="settings-gazzit-simplepopup-position-absolute" id="settings-gazzit-simplepopup-position-absolute">
					<?php foreach ( self::position_labels( 'absolute' ) as $gazzit_simplepopup_pos_slug => $gazzit_simplepopup_pos_label ) : ?>
						<option value="<?php echo esc_attr( $gazzit_simplepopup_pos_slug ); ?>" <?php selected( $gazzit_simplepopup_abs ? $gazzit_simplepopup_abs : 'center', $gazzit_simplepopup_pos_slug ); ?>><?php echo esc_html( $gazzit_simplepopup_pos_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<?php foreach ( self::offset_labels() as $gazzit_simplepopup_side => $gazzit_simplepopup_side_label ) : ?>
				<div class="gazzit-simplepopup-field gazzit-simplepopup-offset-option" data-offset="<?php echo esc_attr( $gazzit_simplepopup_side ); ?>">
					<label for="settings-gazzit-simplepopup-offset-<?php echo esc_attr( $gazzit_simplepopup_side ); ?>">
						<?php echo esc_html( $gazzit_simplepopup_side_label ); ?>
					</label>
					<input type="number" min="0" max="1000" step="1"
							name="settings-gazzit-simplepopup-offset-<?php echo esc_attr( $gazzit_simplepopup_side ); ?>"
							id="settings-gazzit-simplepopup-offset-<?php echo esc_attr( $gazzit_simplepopup_side ); ?>"
							value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_offset_' . $gazzit_simplepopup_side, true ) ); ?>"
							placeholder="<?php echo esc_attr( gazzit_simplepopupDefaultOffset() ); ?>"/> px
				</div>
			<?php endforeach; ?>
			<p class="description gazzit-simplepopup-offset-note"><?php esc_html_e( 'Distance from the edge of the screen, in pixels (default: 20). On phones, large offsets are reduced automatically so the popup always fits on the screen.', 'gazzit-simple-popup-everywhere' ); ?></p>


			<hr class="gazzit-simplepopup-divider"/>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-show-frequency">
					<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
					<?php esc_html_e( 'Show popup', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Control how often this popup is shown to the same visitor.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $show_frequency = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_show_frequency', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-show-frequency" id="settings-gazzit-simplepopup-show-frequency">
					<option value="always" <?php selected( $show_frequency, 'always' ); ?>><?php esc_html_e( 'Every time (on every page load)', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="once" <?php selected( $show_frequency, 'once' ); ?>><?php esc_html_e( 'Once per visitor', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( "\"Once per visitor\" remembers in the visitor's browser (localStorage) that they've already seen it, so it won't show again on later visits from the same browser. Clearing browser data resets it.", 'gazzit-simple-popup-everywhere' ); ?></p>
			</div>

			<div class="gazzit-simplepopup-field gazzit-simplepopup-once-option" data-show-frequency="once">
				<label for="settings-gazzit-simplepopup-show-once-duration">
					<span class="dashicons dashicons-backup" aria-hidden="true"></span>
					<?php esc_html_e( 'Remember for', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'How long "Once per visitor" is remembered before the popup is allowed to show again.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php
				$show_once_duration = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_show_once_duration', true );
				$show_once_duration = $show_once_duration ? $show_once_duration : 'month';
				?>
				<select class="widefat" name="settings-gazzit-simplepopup-show-once-duration" id="settings-gazzit-simplepopup-show-once-duration">
					<option value="day" <?php selected( $show_once_duration, 'day' ); ?>><?php esc_html_e( 'A day', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="week" <?php selected( $show_once_duration, 'week' ); ?>><?php esc_html_e( 'A week', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="month" <?php selected( $show_once_duration, 'month' ); ?>><?php esc_html_e( 'A month', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="year" <?php selected( $show_once_duration, 'year' ); ?>><?php esc_html_e( 'A year', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="forever" <?php selected( $show_once_duration, 'forever' ); ?>><?php esc_html_e( 'Forever', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( 'After this much time passes, the popup will be allowed to show again to the same visitor.', 'gazzit-simple-popup-everywhere' ); ?></p>
			</div>

			<div class="gazzit-simplepopup-field gazzit-simplepopup-overlay-option" data-overlay="show">
				<label for="settings-gazzit-simplepopup-splash-close">
					<span class="dashicons dashicons-dismiss" aria-hidden="true"></span>
					<?php esc_html_e( 'Popup splash close', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'If "Yes", clicking the dark overlay behind the popup closes it.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $splash_close = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_splash_close', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-splash-close" id="settings-gazzit-simplepopup-splash-close">
					<option value="1" <?php selected( $splash_close, '1' ); ?>><?php esc_html_e( 'Yes', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="0" <?php selected( $splash_close, '0' ); ?>><?php esc_html_e( 'No', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
			</div>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-delay">
					<span class="dashicons dashicons-clock" aria-hidden="true"></span>
					<?php esc_html_e( 'Popup show delay (seconds)', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Seconds to wait after the page loads before showing the popup. "Default" shows it immediately.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $delay = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_delay', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-delay" id="settings-gazzit-simplepopup-delay">
					<option value="" <?php selected( $delay, '' ); ?>><?php esc_html_e( 'Default', 'gazzit-simple-popup-everywhere' ); ?></option>
					<?php for ( $i = 0; $i < 100; $i++ ) { ?>
						<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $delay, $i ); ?>><?php echo esc_html( $i ); ?></option>
					<?php } ?>
				</select>
			</div>

			<hr class="gazzit-simplepopup-divider"/>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-close-type">
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					<?php esc_html_e( 'Close button', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Choose whether the close button shows text or an icon.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $close_type = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_type', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-close-type" id="settings-gazzit-simplepopup-close-type">
					<option value="text" <?php selected( $close_type, 'text' ); ?>><?php esc_html_e( 'Text', 'gazzit-simple-popup-everywhere' ); ?></option>
					<option value="icon" <?php selected( $close_type, 'icon' ); ?>><?php esc_html_e( 'Icon', 'gazzit-simple-popup-everywhere' ); ?></option>
				</select>
			</div>

			<div class="gazzit-simplepopup-field gazzit-simplepopup-close-option" data-close-type="text">
				<label for="settings-gazzit-simplepopup-close-text">
					<?php esc_html_e( 'Close button text', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Custom text for the close button. Leave empty to use "Close".', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $close_text = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_text', true ); ?>
				<input class="widefat" type="text" name="settings-gazzit-simplepopup-close-text" id="settings-gazzit-simplepopup-close-text"
						placeholder="<?php esc_attr_e( 'Close', 'gazzit-simple-popup-everywhere' ); ?>"
						value="<?php echo esc_attr( $close_text ); ?>"/>
			</div>

			<div class="gazzit-simplepopup-field gazzit-simplepopup-close-option" data-close-type="icon">
				<label for="settings-gazzit-simplepopup-close-icon">
					<?php esc_html_e( 'Close button icon', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Pick one of the built-in icons for the close button.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $close_icon = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_icon', true ); ?>
				<select class="widefat" name="settings-gazzit-simplepopup-close-icon" id="settings-gazzit-simplepopup-close-icon">
					<?php foreach ( gazzit_simplepopupGetCloseIcons() as $gazzit_simplepopup_icon_slug => $gazzit_simplepopup_icon ) : ?>
						<option value="<?php echo esc_attr( $gazzit_simplepopup_icon_slug ); ?>" <?php selected( $close_icon, $gazzit_simplepopup_icon_slug ); ?>><?php echo esc_html( $gazzit_simplepopup_icon['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-close-text-color">
					<?php esc_html_e( 'Close button text color', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Applies to the close button label, and to the icon if "Icon" is selected above.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $close_text_color = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_text_color', true ); ?>
				<input type="text" class="gazzit-simplepopup-color-field" name="settings-gazzit-simplepopup-close-text-color" id="settings-gazzit-simplepopup-close-text-color"
						value="<?php echo esc_attr( $close_text_color ); ?>" data-default-color="#000000"/>
				<p class="description"><?php esc_html_e( 'Default: black.', 'gazzit-simple-popup-everywhere' ); ?></p>
			</div>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-close-bg-color">
					<?php esc_html_e( 'Close button background color', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Background of the close button. Applies whether the close button shows text or an icon.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php $close_bg_color = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_bg_color', true ); ?>
				<input type="text" class="gazzit-simplepopup-color-field" name="settings-gazzit-simplepopup-close-bg-color" id="settings-gazzit-simplepopup-close-bg-color"
						value="<?php echo esc_attr( $close_bg_color ); ?>" data-default-color=""/>
				<p class="description"><?php esc_html_e( 'Default: transparent.', 'gazzit-simple-popup-everywhere' ); ?></p>
			</div>

			<div class="gazzit-simplepopup-field">
				<label for="settings-gazzit-simplepopup-close-border-radius">
					<?php esc_html_e( 'Close button border radius', 'gazzit-simple-popup-everywhere' ); ?>
					<?php $this->tooltip( __( 'Corner rounding of the close button, in pixels. Applies whether it shows text or an icon.', 'gazzit-simple-popup-everywhere' ) ); ?>
				</label>
				<?php
				// Stored as CSS shorthand ("5px 5px 5px 5px"); the field shows the first value.
				$close_border_radius = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_border_radius', true );
				$close_border_radius = ( '' !== (string) $close_border_radius && preg_match( '/^\s*(\d+)/', (string) $close_border_radius, $gazzit_simplepopup_radius_match ) ) ? $gazzit_simplepopup_radius_match[1] : '';
				?>
				<input type="number" min="0" max="50" step="1" name="settings-gazzit-simplepopup-close-border-radius" id="settings-gazzit-simplepopup-close-border-radius"
						value="<?php echo esc_attr( $close_border_radius ); ?>" placeholder="5"/>
				<p class="description"><?php esc_html_e( 'Default: 5px.', 'gazzit-simple-popup-everywhere' ); ?></p>
			</div>

		</div>
		<?php
	}


	public function elementor_after_saved_elementor_data( $post_id, $editor_data ) {

		// Only relevant for our popup CPT.
		if ( 'gazzit-simplepopup' !== get_post_type( $post_id ) ) {
			return;
		}

		if ( ! gazzit_simplepopupIsElementorActive() ) {
			return;
		}

		// Read directly from the raw post meta rather than through
		// \Elementor\Core\Settings\Manager's page-settings model. That
		// model can be instantiated earlier in the same request (e.g.
		// while register_document_controls() reads current values for
		// control defaults) and caches whatever it read at that point -
		// if this save hook then asks the SAME cached model instance for
		// settings, it can hand back that stale pre-save snapshot even
		// though the real save to the database has already finished.
		// Reading the meta key directly sidesteps that entirely.
		$page_settings = get_post_meta( $post_id, '_elementor_page_settings', true );
		if ( ! is_array( $page_settings ) ) {
			$page_settings = array();
		}

		$position                      = array_key_exists( 'gazzit_simplepopup_position', $page_settings ) ? $page_settings['gazzit_simplepopup_position'] : null;
		$show_frequency                = array_key_exists( 'gazzit_simplepopup_show_frequency', $page_settings ) ? $page_settings['gazzit_simplepopup_show_frequency'] : null;
		$show_once_duration            = array_key_exists( 'gazzit_simplepopup_show_once_duration', $page_settings ) ? $page_settings['gazzit_simplepopup_show_once_duration'] : null;
		$splash_close                  = array_key_exists( 'gazzit_simplepopup_splash_close', $page_settings ) ? $page_settings['gazzit_simplepopup_splash_close'] : null;
		$delay                         = array_key_exists( 'gazzit_simplepopup_delay', $page_settings ) ? $page_settings['gazzit_simplepopup_delay'] : null;
		$class                         = array_key_exists( 'gazzit_simplepopup_class', $page_settings ) ? $page_settings['gazzit_simplepopup_class'] : null;
		$close_type                    = array_key_exists( 'gazzit_simplepopup_close_type', $page_settings ) ? $page_settings['gazzit_simplepopup_close_type'] : null;
		$close_text                    = array_key_exists( 'gazzit_simplepopup_close_text', $page_settings ) ? $page_settings['gazzit_simplepopup_close_text'] : null;
		$close_icon                    = array_key_exists( 'gazzit_simplepopup_close_icon', $page_settings ) ? $page_settings['gazzit_simplepopup_close_icon'] : null;
		$close_border_radius_raw       = array_key_exists( 'gazzit_simplepopup_close_border_radius', $page_settings ) ? $page_settings['gazzit_simplepopup_close_border_radius'] : null;
		$close_hover_border_radius_raw = array_key_exists( 'gazzit_simplepopup_close_hover_border_radius', $page_settings ) ? $page_settings['gazzit_simplepopup_close_hover_border_radius'] : null;
		$close_border_type             = array_key_exists( 'gazzit_simplepopup_close_border_type', $page_settings ) ? $page_settings['gazzit_simplepopup_close_border_type'] : null;
		$close_border_width_raw        = array_key_exists( 'gazzit_simplepopup_close_border_width', $page_settings ) ? $page_settings['gazzit_simplepopup_close_border_width'] : null;
		$close_hover_border_type       = array_key_exists( 'gazzit_simplepopup_close_hover_border_type', $page_settings ) ? $page_settings['gazzit_simplepopup_close_hover_border_type'] : null;
		$close_hover_border_width_raw  = array_key_exists( 'gazzit_simplepopup_close_hover_border_width', $page_settings ) ? $page_settings['gazzit_simplepopup_close_hover_border_width'] : null;
		$close_position                = array_key_exists( 'gazzit_simplepopup_close_position', $page_settings ) ? $page_settings['gazzit_simplepopup_close_position'] : null;
		$close_offset_v_raw            = array_key_exists( 'gazzit_simplepopup_close_offset_vertical', $page_settings ) ? $page_settings['gazzit_simplepopup_close_offset_vertical'] : null;
		$close_offset_h_raw            = array_key_exists( 'gazzit_simplepopup_close_offset_horizontal', $page_settings ) ? $page_settings['gazzit_simplepopup_close_offset_horizontal'] : null;
		$close_font_size_raw           = array_key_exists( 'gazzit_simplepopup_close_font_size', $page_settings ) ? $page_settings['gazzit_simplepopup_close_font_size'] : null;

		// Elementor never stores a value equal to its control's (fixed)
		// default, so a missing key means "the default shown in the panel".
		$gazzit_simplepopup_defaults = self::elementor_defaults();
		$position                    = null !== $position ? $position : $gazzit_simplepopup_defaults['position'];
		$show_frequency              = null !== $show_frequency ? $show_frequency : $gazzit_simplepopup_defaults['show_frequency'];
		$show_once_duration          = null !== $show_once_duration ? $show_once_duration : $gazzit_simplepopup_defaults['show_once_duration'];
		$splash_close                = null !== $splash_close ? $splash_close : $gazzit_simplepopup_defaults['splash_close'];
		$delay                       = null !== $delay ? $delay : $gazzit_simplepopup_defaults['delay'];
		$close_type                  = null !== $close_type ? $close_type : $gazzit_simplepopup_defaults['close_type'];
		$close_icon                  = null !== $close_icon ? $close_icon : $gazzit_simplepopup_defaults['close_icon'];
		$close_position              = null !== $close_position ? $close_position : $gazzit_simplepopup_defaults['close_position'];

		// A COLOR control set to one of the site's Global Colors (the globe
		// icon in the picker) doesn't get a literal value under its own key
		// at all - Elementor stores a reference like
		// "globals/colors?id=secondary" under a separate '__globals__' key
		// instead. Prefer a literal value if present; otherwise resolve the
		// Global Color reference via the active Kit; otherwise leave it
		// null (untouched), same as any other field with nothing to sync.
		$gazzit_simplepopup_globals = isset( $page_settings['__globals__'] ) && is_array( $page_settings['__globals__'] ) ? $page_settings['__globals__'] : array();

		$close_text_color = null;
		if ( array_key_exists( 'gazzit_simplepopup_close_text_color', $page_settings ) ) {
			$close_text_color = $page_settings['gazzit_simplepopup_close_text_color'];
		} elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_text_color'] ) ) {
			$gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_text_color'] );
			if ( '' !== $gazzit_simplepopup_resolved ) {
				$close_text_color = $gazzit_simplepopup_resolved;
			}
		}

		$close_bg_color = null;
		if ( array_key_exists( 'gazzit_simplepopup_close_bg_color', $page_settings ) ) {
			$close_bg_color = $page_settings['gazzit_simplepopup_close_bg_color'];
		} elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_bg_color'] ) ) {
			$gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_bg_color'] );
			if ( '' !== $gazzit_simplepopup_resolved ) {
				$close_bg_color = $gazzit_simplepopup_resolved;
			}
		}

		$close_hover_text_color = null;
		if ( array_key_exists( 'gazzit_simplepopup_close_hover_text_color', $page_settings ) ) {
			$close_hover_text_color = $page_settings['gazzit_simplepopup_close_hover_text_color'];
		} elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_text_color'] ) ) {
			$gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_text_color'] );
			if ( '' !== $gazzit_simplepopup_resolved ) {
				$close_hover_text_color = $gazzit_simplepopup_resolved;
			}
		}

		$close_hover_bg_color = null;
		if ( array_key_exists( 'gazzit_simplepopup_close_hover_bg_color', $page_settings ) ) {
			$close_hover_bg_color = $page_settings['gazzit_simplepopup_close_hover_bg_color'];
		} elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_bg_color'] ) ) {
			$gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_bg_color'] );
			if ( '' !== $gazzit_simplepopup_resolved ) {
				$close_hover_bg_color = $gazzit_simplepopup_resolved;
			}
		}

		$close_border_color = null;
		if ( array_key_exists( 'gazzit_simplepopup_close_border_color', $page_settings ) ) {
			$close_border_color = $page_settings['gazzit_simplepopup_close_border_color'];
		} elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_border_color'] ) ) {
			$gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_border_color'] );
			if ( '' !== $gazzit_simplepopup_resolved ) {
				$close_border_color = $gazzit_simplepopup_resolved;
			}
		}

		$close_hover_border_color = null;
		if ( array_key_exists( 'gazzit_simplepopup_close_hover_border_color', $page_settings ) ) {
			$close_hover_border_color = $page_settings['gazzit_simplepopup_close_hover_border_color'];
		} elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_border_color'] ) ) {
			$gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_border_color'] );
			if ( '' !== $gazzit_simplepopup_resolved ) {
				$close_hover_border_color = $gazzit_simplepopup_resolved;
			}
		}

		// Mirror the Elementor panel values into the same post meta keys used
		// by the classic metabox and read by popup.tpl.php. A missing key
		// means the control is at its default, so it is written (or cleared)
		// too - otherwise resetting a field to its default would leave the
		// old value behind.
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_position', in_array( $position, array( 'default', 'website' ), true ) ? $position : 'default' );
		if ( null !== $show_frequency && in_array( $show_frequency, array( 'always', 'once' ), true ) ) {
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_show_frequency', sanitize_key( $show_frequency ) );
		}
		if ( null !== $show_once_duration && in_array( $show_once_duration, array( 'day', 'week', 'month', 'year', 'forever' ), true ) ) {
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_show_once_duration', sanitize_key( $show_once_duration ) );
		}
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_splash_close', absint( $splash_close ) ? 1 : 0 );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_delay', '' !== (string) $delay ? absint( $delay ) : '' );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_class', sanitize_html_class( (string) $class ) );
		if ( null !== $close_type && in_array( $close_type, array( 'text', 'icon' ), true ) ) {
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_type', sanitize_key( $close_type ) );
		}
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_text', sanitize_text_field( (string) $close_text ) );
		if ( null === $close_icon || ( '' === $close_icon || array_key_exists( $close_icon, gazzit_simplepopupGetCloseIcons() ) ) ) {
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_icon', sanitize_key( $close_icon ) );
		}
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_text_color', $this->sanitize_css_color( $close_text_color ) );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_bg_color', $this->sanitize_css_color( $close_bg_color ) );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_text_color', $this->sanitize_css_color( $close_hover_text_color ) );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_bg_color', $this->sanitize_css_color( $close_hover_bg_color ) );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_radius', gazzit_simplepopupDimensionsToCss( $close_border_radius_raw ) );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_radius', gazzit_simplepopupDimensionsToCss( $close_hover_border_radius_raw ) );
		if ( null === $close_border_type || in_array( $close_border_type, array( '', 'solid', 'double', 'dotted', 'dashed', 'groove' ), true ) ) {
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_type', sanitize_key( $close_border_type ) );
		}
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_width', gazzit_simplepopupDimensionsToCss( $close_border_width_raw ) );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_color', $this->sanitize_css_color( $close_border_color ) );
		if ( null === $close_hover_border_type || in_array( $close_hover_border_type, array( '', 'solid', 'double', 'dotted', 'dashed', 'groove' ), true ) ) {
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_type', sanitize_key( $close_hover_border_type ) );
		}
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_width', gazzit_simplepopupDimensionsToCss( $close_hover_border_width_raw ) );
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_color', $this->sanitize_css_color( $close_hover_border_color ) );
		if ( null !== $close_position && in_array( $close_position, array( 'left', 'right' ), true ) ) {
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_position', sanitize_key( $close_position ) );
		}
		$gazzit_simplepopup_offset_v = ( is_array( $close_offset_v_raw ) && isset( $close_offset_v_raw['size'] ) && '' !== $close_offset_v_raw['size'] ) ? absint( $close_offset_v_raw['size'] ) : '';
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_offset_vertical', $gazzit_simplepopup_offset_v );
		$gazzit_simplepopup_offset_h = ( is_array( $close_offset_h_raw ) && isset( $close_offset_h_raw['size'] ) && '' !== $close_offset_h_raw['size'] ) ? absint( $close_offset_h_raw['size'] ) : '';
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_offset_horizontal', $gazzit_simplepopup_offset_h );
		$gazzit_simplepopup_font_size = ( is_array( $close_font_size_raw ) && isset( $close_font_size_raw['size'] ) && '' !== $close_font_size_raw['size'] ) ? absint( $close_font_size_raw['size'] ) : '';
		$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_font_size', $gazzit_simplepopup_font_size );

		// Layout: position mode, positions, offsets and overlay.
		$gazzit_simplepopup_layout_keys = array(
			'position_mode'     => 'fixed',
			'position_fixed'    => 'center',
			'position_absolute' => 'center',
			'overlay'           => 'show',
		);
		foreach ( $gazzit_simplepopup_layout_keys as $gazzit_simplepopup_key => $gazzit_simplepopup_fallback ) {
			$gazzit_simplepopup_value = array_key_exists( 'gazzit_simplepopup_' . $gazzit_simplepopup_key, $page_settings ) ? $page_settings[ 'gazzit_simplepopup_' . $gazzit_simplepopup_key ] : $gazzit_simplepopup_defaults[ $gazzit_simplepopup_key ];
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_' . $gazzit_simplepopup_key, $this->sanitize_layout_value( $gazzit_simplepopup_value, $gazzit_simplepopup_key, $gazzit_simplepopup_fallback ) );
		}
		foreach ( array( 'top', 'bottom', 'left', 'right' ) as $gazzit_simplepopup_side ) {
			$gazzit_simplepopup_raw = array_key_exists( 'gazzit_simplepopup_offset_' . $gazzit_simplepopup_side, $page_settings ) ? $page_settings[ 'gazzit_simplepopup_offset_' . $gazzit_simplepopup_side ] : null;
			$gazzit_simplepopup_px  = ( is_array( $gazzit_simplepopup_raw ) && isset( $gazzit_simplepopup_raw['size'] ) && '' !== $gazzit_simplepopup_raw['size'] )
					? min( 1000, absint( $gazzit_simplepopup_raw['size'] ) )
					: $gazzit_simplepopup_defaults['offset'];
			$this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_offset_' . $gazzit_simplepopup_side, $gazzit_simplepopup_px );
		}
	}

	/* Save the meta box’s post metadata. */
	public function settings_save_post_class_meta( $post_id, $post ) {
		/* Verify the nonce before proceeding. */
		$nonce = '';
		if ( isset( $_POST['settings_gazzit_simplepopup_class_nonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_POST['settings_gazzit_simplepopup_class_nonce'] ) );
		}
		if ( ! wp_verify_nonce( $nonce, basename( __FILE__ ) ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || GAZZIT_POPUP_POST_TYPE !== $post->post_type ) {
			return;
		}

		$post_type = get_post_type_object( $post->post_type );
		if ( ! $post_type || ! current_user_can( $post_type->cap->edit_post, $post_id ) ) {
			return;
		}

		if ( gazzit_simplepopupIsElementorActive() ) {
			$this->saveMetaDB( $post_id, '_wp_page_template', 'elementor_canvas' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; every field is sanitized in settings_from_request().
		$values = $this->settings_from_request( wp_unslash( $_POST ) );
		foreach ( $values as $meta_key => $meta_value ) {
			$this->saveMetaFromPost( $post_id, $meta_key, $meta_value );
		}

		$position                   = $values['settings_gazzit_simplepopup_position'];
		$delay                      = $values['settings_gazzit_simplepopup_delay'];
		$class                      = $values['settings_gazzit_simplepopup_class'];
		$splash_close               = $values['settings_gazzit_simplepopup_splash_close'];
		$show_frequency             = $values['settings_gazzit_simplepopup_show_frequency'];
		$show_once_duration         = $values['settings_gazzit_simplepopup_show_once_duration'];
		$close_type                 = $values['settings_gazzit_simplepopup_close_type'];
		$close_text                 = $values['settings_gazzit_simplepopup_close_text'];
		$close_icon                 = $values['settings_gazzit_simplepopup_close_icon'];
		$close_text_color           = $values['settings_gazzit_simplepopup_close_text_color'];
		$close_bg_color             = $values['settings_gazzit_simplepopup_close_bg_color'];
		$close_border_radius_number = ( '' !== $values['settings_gazzit_simplepopup_close_border_radius'] ) ? absint( $values['settings_gazzit_simplepopup_close_border_radius'] ) : '';
		$box_width                  = $values['settings_gazzit_simplepopup_box_width'];
		$box_padding                = $values['settings_gazzit_simplepopup_box_padding'];
		$box_radius                 = $values['settings_gazzit_simplepopup_box_radius'];
		$box_background             = $values['settings_gazzit_simplepopup_box_background'];
		$box_overlay_color          = $values['settings_gazzit_simplepopup_box_overlay_color'];
		$box_border                 = $values['settings_gazzit_simplepopup_box_border'];
		$position_mode              = $values['settings_gazzit_simplepopup_position_mode'];
		$position_fixed             = $values['settings_gazzit_simplepopup_position_fixed'];
		$position_absolute          = $values['settings_gazzit_simplepopup_position_absolute'];
		$overlay                    = $values['settings_gazzit_simplepopup_overlay'];
		$offsets                    = array();
		foreach ( array( 'top', 'bottom', 'left', 'right' ) as $side ) {
			$offsets[ $side ] = $values[ 'settings_gazzit_simplepopup_offset_' . $side ];
		}

		// Also mirror these values directly into Elementor's OWN settings
		// storage (_elementor_page_settings), not just our own meta keys.
		// Without this, a popup that was only ever configured via this
		// classic metabox would show blank fields the first time someone
		// opens it in Elementor - our document controls no longer read
		// post meta for their 'default' (that dynamic-default approach is
		// exactly what caused values to silently fail to save on a second
		// in-session edit - see register_document_controls()), so without
		// an explicit entry here, Elementor has genuinely nothing to show.
		// Writing it directly here keeps both editors showing the same
		// values from the very first time either one is opened.
		if ( gazzit_simplepopupIsElementorActive() ) {
			$elementor_page_settings = get_post_meta( $post_id, '_elementor_page_settings', true );
			if ( ! is_array( $elementor_page_settings ) ) {
				$elementor_page_settings = array();
			}

			$elementor_page_settings['gazzit_simplepopup_position']           = $position;
			$elementor_page_settings['gazzit_simplepopup_show_frequency']     = $show_frequency;
			$elementor_page_settings['gazzit_simplepopup_show_once_duration'] = $show_once_duration;
			$elementor_page_settings['gazzit_simplepopup_splash_close']       = (string) $splash_close;
			$elementor_page_settings['gazzit_simplepopup_delay']              = $delay;
			$elementor_page_settings['gazzit_simplepopup_class']              = $class;
			$elementor_page_settings['gazzit_simplepopup_close_type']         = $close_type;
			$elementor_page_settings['gazzit_simplepopup_close_text']         = $close_text;
			$elementor_page_settings['gazzit_simplepopup_close_icon']         = $close_icon;
			$elementor_page_settings['gazzit_simplepopup_close_text_color']   = $close_text_color;
			$elementor_page_settings['gazzit_simplepopup_close_bg_color']     = $close_bg_color;
			// Elementor's DIMENSIONS control expects an array shape (one
			// value per corner) rather than the single shorthand string our
			// own meta uses - apply the same number to all four corners.
			$elementor_page_settings['gazzit_simplepopup_close_border_radius'] = ( '' !== $close_border_radius_number ) ? array(
				'unit'     => 'px',
				'top'      => $close_border_radius_number,
				'right'    => $close_border_radius_number,
				'bottom'   => $close_border_radius_number,
				'left'     => $close_border_radius_number,
				'isLinked' => true,
			) : '';

			// Popup box: same values in Elementor's own control shapes.
			$elementor_page_settings['gazzit_simplepopup_width']             = ( '' !== $box_width ) ? array(
				'unit' => 'px',
				'size' => $box_width,
			) : '';
			$elementor_page_settings['gazzit_simplepopup_background']         = $box_background;
			$elementor_page_settings['gazzit_simplepopup_background_curtain'] = $box_overlay_color;
			if ( 'none' === $box_border ) {
				$elementor_page_settings['gazzit_simplepopup_border_type'] = 'none';
			}
			foreach ( array(
				'gazzit_simplepopup_padding'       => $box_padding,
				'gazzit_simplepopup_border_radius' => $box_radius,
			) as $gazzit_simplepopup_key => $gazzit_simplepopup_px ) {
				$elementor_page_settings[ $gazzit_simplepopup_key ] = ( '' !== $gazzit_simplepopup_px ) ? array(
					'unit'     => 'px',
					'top'      => $gazzit_simplepopup_px,
					'right'    => $gazzit_simplepopup_px,
					'bottom'   => $gazzit_simplepopup_px,
					'left'     => $gazzit_simplepopup_px,
					'isLinked' => true,
				) : '';
			}

			$elementor_page_settings['gazzit_simplepopup_position_mode']     = $position_mode;
			$elementor_page_settings['gazzit_simplepopup_position_fixed']    = $position_fixed;
			$elementor_page_settings['gazzit_simplepopup_position_absolute'] = $position_absolute;
			$elementor_page_settings['gazzit_simplepopup_overlay']           = $overlay;
			foreach ( $offsets as $side => $offset ) {
				$elementor_page_settings[ 'gazzit_simplepopup_offset_' . $side ] = array(
					'unit' => 'px',
					'size' => ( '' !== $offset ) ? $offset : gazzit_simplepopupDefaultOffset(),
				);
			}

			update_post_meta( $post_id, '_elementor_page_settings', $elementor_page_settings );
		}
	}

	/**
	 * Sanitize the "Simple popup settings" fields into post meta values.
	 * Used when the popup is saved and for the front-end preview of unsaved
	 * settings. An empty string means "not set" (the meta key is deleted).
	 *
	 * @param array $input Unslashed request data (field name => value).
	 * @return array Meta key => sanitized value.
	 */
	public function settings_from_request( $input ) {
		$input = is_array( $input ) ? $input : array();
		$text  = function ( $field, $fallback = '' ) use ( $input ) {
			return isset( $input[ $field ] ) && is_scalar( $input[ $field ] ) ? sanitize_text_field( (string) $input[ $field ] ) : $fallback;
		};
		$number = function ( $field, $min, $max ) use ( $text ) {
			$raw = $text( $field );
			return ( '' !== $raw && is_numeric( $raw ) ) ? min( $max, max( $min, absint( $raw ) ) ) : '';
		};

		$style = sanitize_key( $text( 'settings-gazzit-simplepopup-style' ) );
		if ( '' !== $style && ! array_key_exists( $style, gazzit_simplepopupGetStylePresets() ) ) {
			// Not a known preset (bundled or theme-provided) - fall back to "none".
			$style = '';
		}
		$position = sanitize_key( $text( 'settings-gazzit-simplepopup-position', 'default' ) );
		if ( ! in_array( $position, array( 'default', 'website' ), true ) ) {
			$position = 'default';
		}
		$delay = $text( 'settings-gazzit-simplepopup-delay' );
		$delay = '' !== $delay ? absint( $delay ) : '';

		$show_frequency = sanitize_key( $text( 'settings-gazzit-simplepopup-show-frequency', 'always' ) );
		if ( ! in_array( $show_frequency, array( 'always', 'once' ), true ) ) {
			$show_frequency = 'always';
		}
		$show_once_duration = sanitize_key( $text( 'settings-gazzit-simplepopup-show-once-duration', 'month' ) );
		if ( ! in_array( $show_once_duration, array( 'day', 'week', 'month', 'year', 'forever' ), true ) ) {
			$show_once_duration = 'month';
		}

		$close_type = sanitize_key( $text( 'settings-gazzit-simplepopup-close-type', 'text' ) );
		if ( ! in_array( $close_type, array( 'text', 'icon' ), true ) ) {
			$close_type = 'text';
		}
		$close_icon = sanitize_key( $text( 'settings-gazzit-simplepopup-close-icon' ) );
		if ( '' !== $close_icon && ! array_key_exists( $close_icon, gazzit_simplepopupGetCloseIcons() ) ) {
			$close_icon = '';
		}
		$close_radius = $number( 'settings-gazzit-simplepopup-close-border-radius', 0, 50 );

		$values = array(
			'settings_gazzit_simplepopup_style'              => $style,
			'settings_gazzit_simplepopup_position'           => $position,
			'settings_gazzit_simplepopup_delay'              => $delay,
			'settings_gazzit_simplepopup_class'              => sanitize_html_class( $text( 'settings-gazzit-simplepopup-class' ) ),
			'settings_gazzit_simplepopup_splash_close'       => absint( $text( 'settings-gazzit-simplepopup-splash-close', '0' ) ) ? 1 : 0,
			'settings_gazzit_simplepopup_show_frequency'     => $show_frequency,
			'settings_gazzit_simplepopup_show_once_duration' => $show_once_duration,
			'settings_gazzit_simplepopup_close_type'         => $close_type,
			'settings_gazzit_simplepopup_close_text'         => $text( 'settings-gazzit-simplepopup-close-text' ),
			'settings_gazzit_simplepopup_close_icon'         => $close_icon,
			'settings_gazzit_simplepopup_close_text_color'   => $this->sanitize_css_color( $text( 'settings-gazzit-simplepopup-close-text-color' ) ),
			'settings_gazzit_simplepopup_close_bg_color'     => $this->sanitize_css_color( $text( 'settings-gazzit-simplepopup-close-bg-color' ) ),
			// Stored as a CSS shorthand string (e.g. "5px 5px 5px 5px"), the
			// same format Elementor's 4-corner DIMENSIONS control produces.
			'settings_gazzit_simplepopup_close_border_radius' => ( '' !== $close_radius ) ? "{$close_radius}px {$close_radius}px {$close_radius}px {$close_radius}px" : '',
			// Popup box (Block Editor popups; Elementor popups use their own panel).
			'settings_gazzit_simplepopup_box_width'          => $number( 'settings-gazzit-simplepopup-box-width', 200, 2000 ),
			'settings_gazzit_simplepopup_box_padding'        => $number( 'settings-gazzit-simplepopup-box-padding', 0, 200 ),
			'settings_gazzit_simplepopup_box_radius'         => $number( 'settings-gazzit-simplepopup-box-radius', 0, 100 ),
			'settings_gazzit_simplepopup_box_background'     => $this->sanitize_css_color( $text( 'settings-gazzit-simplepopup-box-background' ) ),
			'settings_gazzit_simplepopup_box_overlay_color'  => $this->sanitize_css_color( $text( 'settings-gazzit-simplepopup-box-overlay-color' ) ),
			'settings_gazzit_simplepopup_box_border'         => ( 'none' === sanitize_key( $text( 'settings-gazzit-simplepopup-box-border' ) ) ) ? 'none' : '',
			'settings_gazzit_simplepopup_position_mode'      => $this->sanitize_layout_value( $text( 'settings-gazzit-simplepopup-position-mode' ), 'position_mode', 'fixed' ),
			'settings_gazzit_simplepopup_position_fixed'     => $this->sanitize_layout_value( $text( 'settings-gazzit-simplepopup-position-fixed' ), 'position_fixed', 'center' ),
			'settings_gazzit_simplepopup_position_absolute'  => $this->sanitize_layout_value( $text( 'settings-gazzit-simplepopup-position-absolute' ), 'position_absolute', 'center' ),
			'settings_gazzit_simplepopup_overlay'            => $this->sanitize_layout_value( $text( 'settings-gazzit-simplepopup-overlay' ), 'overlay', 'show' ),
		);
		foreach ( array( 'top', 'bottom', 'left', 'right' ) as $side ) {
			$values[ 'settings_gazzit_simplepopup_offset_' . $side ] = $number( 'settings-gazzit-simplepopup-offset-' . $side, 0, 1000 );
		}
		return $values;
	}

	public function saveMetaFromPost( $post_id, $meta_key, $post_value ) {
		$new_meta_value = $post_value;
		$this->saveMetaDB( $post_id, $meta_key, $new_meta_value );
	}

	/**
	 * Save a meta value. An empty string (or null) deletes the key; any
	 * other value - including 0 / '0' - is stored as is.
	 *
	 * @param int    $post_id        Post ID.
	 * @param string $meta_key       Meta key.
	 * @param mixed  $new_meta_value Value.
	 */
	public function saveMetaDB( $post_id, $meta_key, $new_meta_value ) {
		if ( null === $new_meta_value || '' === $new_meta_value ) {
			delete_post_meta( $post_id, $meta_key );
			return;
		}
		update_post_meta( $post_id, $meta_key, $new_meta_value );
	}


	public function admin_init() {
		$taxonomy = GAZZIT_POPUP_POST_TYPE;
		add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'shortcode_taxonomy_columns' ) );
		add_action( 'manage_' . $taxonomy . '_posts_custom_column', array( $this, 'shortcode_taxonomy_rows' ), 10, 2 );
		if ( gazzit_simplepopupIsElementorActive() ) {
			add_action( 'elementor/documents/register_controls', array( $this, 'register_document_controls' ) );
			add_action( 'elementor/editor/after_save', array( $this, 'elementor_after_saved_elementor_data' ), 10, 2 );
			add_action(
				'wp_insert_post',
				function ( $post_id, $post, $update ) {
					if ( GAZZIT_POPUP_POST_TYPE === $post->post_type && ! $update ) {
						update_post_meta( $post_id, '_wp_page_template', 'elementor_canvas' );
					}
				},
				10,
				3
			);
		}
	}

	/**
	 * Fixed defaults of the Elementor document controls. They must never be
	 * computed from saved data: Elementor omits values equal to a control's
	 * default when saving, so a moving default would drop real choices.
	 *
	 * @return array
	 */
	public static function elementor_defaults() {
		return array(
			'position'           => 'default',
			'show_frequency'     => 'once',
			'show_once_duration' => 'month',
			'splash_close'       => '1',
			'delay'              => 3,
			'close_type'         => 'icon',
			'close_icon'         => 'circle-x',
			'close_position'     => 'right',
			'position_mode'      => 'fixed',
			'position_fixed'     => 'center',
			'position_absolute'  => 'center',
			'offset'             => gazzit_simplepopupDefaultOffset(),
			'overlay'            => 'show',
		);
	}

	/**
	 * Translated labels of the popup positions.
	 *
	 * @param string $mode 'fixed' (9 positions) or 'absolute' (3 positions).
	 * @return array Slug => label.
	 */
	public static function position_labels( $mode = 'fixed' ) {
		if ( 'absolute' === $mode ) {
			return array(
				'center' => __( 'Center', 'gazzit-simple-popup-everywhere' ),
				'left'   => __( 'Left', 'gazzit-simple-popup-everywhere' ),
				'right'  => __( 'Right', 'gazzit-simple-popup-everywhere' ),
			);
		}
		return array(
			'center'       => __( 'Center', 'gazzit-simple-popup-everywhere' ),
			'top'          => __( 'Top', 'gazzit-simple-popup-everywhere' ),
			'bottom'       => __( 'Bottom', 'gazzit-simple-popup-everywhere' ),
			'left'         => __( 'Left', 'gazzit-simple-popup-everywhere' ),
			'right'        => __( 'Right', 'gazzit-simple-popup-everywhere' ),
			'top-left'     => __( 'Top left', 'gazzit-simple-popup-everywhere' ),
			'top-right'    => __( 'Top right', 'gazzit-simple-popup-everywhere' ),
			'bottom-left'  => __( 'Bottom left', 'gazzit-simple-popup-everywhere' ),
			'bottom-right' => __( 'Bottom right', 'gazzit-simple-popup-everywhere' ),
		);
	}

	/**
	 * Translated labels of the offset fields.
	 *
	 * @return array Side => label.
	 */
	public static function offset_labels() {
		return array(
			'top'    => __( 'Offset from top', 'gazzit-simple-popup-everywhere' ),
			'bottom' => __( 'Offset from bottom', 'gazzit-simple-popup-everywhere' ),
			'left'   => __( 'Offset from left', 'gazzit-simple-popup-everywhere' ),
			'right'  => __( 'Offset from right', 'gazzit-simple-popup-everywhere' ),
		);
	}

	/**
	 * Sanitize a layout select value against its allowed list.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $option   Key of gazzit_simplepopupGetLayoutOptions().
	 * @param string $fallback Value used when $value is not allowed.
	 * @return string
	 */
	private function sanitize_layout_value( $value, $option, $fallback ) {
		$options = gazzit_simplepopupGetLayoutOptions();
		$value   = sanitize_key( (string) $value );
		return in_array( $value, $options[ $option ], true ) ? $value : $fallback;
	}

	public function register_document_controls( $document ) {

		if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase || ! $document::get_property( 'has_elements' ) ) {
			return;
		}

		// These controls are specific to our popup CPT; without this check
		// they would previously show up on every Elementor-editable page/post.
		$popup_id = $document->get_main_id();
		if ( 'gazzit-simplepopup' !== get_post_type( $popup_id ) ) {
			return;
		}

		$document->start_controls_section(
			'gazzit_simplepopup_general_settings',
			array(
				'label' => esc_html__( 'Popup settings', 'gazzit-simple-popup-everywhere' ),
				'tab'   => \Elementor\Controls_Manager::TAB_SETTINGS,
			)
		);

		// Behavior settings shared with the classic (Gutenberg) metabox.
		//
		// IMPORTANT: these defaults are intentionally FIXED, not read from
		// post meta. Elementor's editor caches "what counts as the default"
		// in the browser once, when the panel first loads, and on every
		// save it omits sending a value that matches that cached default
		// (an optimization - no need to explicitly store what's already
		// the default). If the default were computed from post meta (as it
		// used to be here), it would shift on every save - so a value that
		// legitimately differed from last session's default could exactly
		// match THIS session's (now-different) default and silently never
		// get sent to the server at all, even though the user explicitly
		// picked it. Concretely: set to "once", save (fine, since it
		// differs from the original default) -> our sync hook writes
		// "once" into post meta -> without reloading, set back to
		// "always" -> but by now the *server* computes default="once"
		// (from that very meta write), while the *browser* is still using
		// its original page-load default="always" - so "always" LOOKS
		// like "back to default" to the browser and never gets sent,
		// leaving the stale "once" in place. A fixed default never moves,
		// so client and server always agree on the same baseline for the
		// whole session and no legitimately-picked value is ever mistaken
		// for "unchanged from default".
		//
		// The classic metabox's save handler mirrors these values directly
		// into _elementor_page_settings (see settings_save_post_class_meta()),
		// so a popup configured there shows correctly here too, on first
		// open - without needing to lean on the control's own 'default' for
		// that, which is what caused the original bug.
		if ( self::show_templates_teaser() ) {
			$document->add_control(
				'gazzit_simplepopup_templates_teaser',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'Want a head start? Ready-made popup templates are available in the Pro add-on.', 'gazzit-simple-popup-everywhere' ) . ' <a href="' . esc_url( 'https://spe.gazzit.nl/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Popup templates (Pro)', 'gazzit-simple-popup-everywhere' ) . '</a>',
					'content_classes' => 'elementor-descriptor',
				)
			);
		}

		$document->add_control(
			'gazzit_simplepopup_class',
			array(
				'label'       => esc_html__( 'Popup class', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'description' => esc_html__( 'Add a custom CSS class to target this popup with your own styles.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_position',
			array(
				'label'       => esc_html__( 'Show on', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					'default' => esc_html__( 'Only where placed', 'gazzit-simple-popup-everywhere' ),
					'website' => esc_html__( 'Every page', 'gazzit-simple-popup-everywhere' ),
				),
				'default'     => 'default',
				'description' => esc_html__( '"Only where placed" shows this popup only where you place it (shortcode or widget). "Every page" makes it appear automatically on every page.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_show_frequency',
			array(
				'label'       => esc_html__( 'Show popup', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				// 'once' listed first so it shows as the visually-selected
				// option when untouched (default stays '' - see the note
				// above).
					'options' => array(
						'once'   => esc_html__( 'Once per visitor', 'gazzit-simple-popup-everywhere' ),
						'always' => esc_html__( 'Every time (on every page load)', 'gazzit-simple-popup-everywhere' ),
					),
				'default'     => 'once',
				'description' => esc_html__( "\"Once per visitor\" uses the visitor's browser storage to remember they've already seen it.", 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_show_once_duration',
			array(
				'label'       => esc_html__( 'Remember for', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				// 'month' listed first for the same reason as above.
					'options' => array(
						'month'   => esc_html__( 'A month', 'gazzit-simple-popup-everywhere' ),
						'day'     => esc_html__( 'A day', 'gazzit-simple-popup-everywhere' ),
						'week'    => esc_html__( 'A week', 'gazzit-simple-popup-everywhere' ),
						'year'    => esc_html__( 'A year', 'gazzit-simple-popup-everywhere' ),
						'forever' => esc_html__( 'Forever', 'gazzit-simple-popup-everywhere' ),
					),
				'default'     => 'month',
				'condition'   => array( 'gazzit_simplepopup_show_frequency' => 'once' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_splash_close',
			array(
				'label'       => esc_html__( 'Popup splash close', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					'1' => esc_html__( 'Yes', 'gazzit-simple-popup-everywhere' ),
					'0' => esc_html__( 'No', 'gazzit-simple-popup-everywhere' ),
				),
				'default'     => '1',
				'condition'   => array( 'gazzit_simplepopup_overlay!' => 'hide' ),
				'description' => esc_html__( 'If "Yes", clicking the dark overlay behind the popup closes it.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_delay',
			array(
				'label'       => esc_html__( 'Popup show delay (seconds)', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 99,
				'step'        => 1,
				// NUMBER controls have no options list to reorder (unlike
				// the SELECT fields above), so this is a real default value,
				// not a safe sentinel. Setting delay to exactly 3 twice in a
				// row without reloading the editor could theoretically hit
				// the same "matches default, Elementor won't resend it"
				// omission bug described above - narrow and unlikely, but
				// real. Flag if this is ever hit in practice.
					'default' => 3,
				'description' => esc_html__( 'Seconds to wait after the page loads before showing the popup. 0 shows it immediately.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_type',
			array(
				'label'       => esc_html__( 'Close button', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				// 'icon' listed first for the same reason as show_frequency above.
					'options' => array(
						'icon' => esc_html__( 'Icon', 'gazzit-simple-popup-everywhere' ),
						'text' => esc_html__( 'Text', 'gazzit-simple-popup-everywhere' ),
					),
				'default'     => 'icon',
				'description' => esc_html__( 'Choose whether the close button shows text or an icon.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_text',
			array(
				'label'       => esc_html__( 'Close button text', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Close', 'gazzit-simple-popup-everywhere' ),
				'default'     => '',
				'condition'   => array( 'gazzit_simplepopup_close_type' => 'text' ),
				'description' => esc_html__( 'Custom text for the close button. Leave empty to use "Close".', 'gazzit-simple-popup-everywhere' ),
			)
		);

		// Build the icon options with 'circle-x' (X in circle) moved to the
		// front, so it's the visually-selected option by default - same
		// first-option trick as the other SELECT fields above.
		$gazzit_simplepopup_close_icon_options = array();
		$gazzit_simplepopup_all_close_icons    = gazzit_simplepopupGetCloseIcons();
		if ( isset( $gazzit_simplepopup_all_close_icons['circle-x'] ) ) {
			$gazzit_simplepopup_close_icon_options['circle-x'] = $gazzit_simplepopup_all_close_icons['circle-x']['label'];
		}
		foreach ( $gazzit_simplepopup_all_close_icons as $gazzit_simplepopup_icon_slug => $gazzit_simplepopup_icon ) {
			if ( 'circle-x' === $gazzit_simplepopup_icon_slug ) {
				continue;
			}
			$gazzit_simplepopup_close_icon_options[ $gazzit_simplepopup_icon_slug ] = $gazzit_simplepopup_icon['label'];
		}

		$document->add_control(
			'gazzit_simplepopup_close_icon',
			array(
				'label'       => esc_html__( 'Close button icon', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => $gazzit_simplepopup_close_icon_options,
				'default'     => 'circle-x',
				'condition'   => array( 'gazzit_simplepopup_close_type' => 'icon' ),
				'description' => esc_html__( 'Pick one of the built-in icons for the close button.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->end_controls_section();

		// Position mode, position, offsets and overlay. Same fixed-default
		// rule as above; synced to post meta in elementor_after_saved_elementor_data().
		$document->start_controls_section(
			'gazzit_simplepopup_layout_settings',
			array(
				'label' => esc_html__( 'Popup position', 'gazzit-simple-popup-everywhere' ),
				'tab'   => \Elementor\Controls_Manager::TAB_SETTINGS,
			)
		);

		$document->add_control(
			'gazzit_simplepopup_position_mode',
			array(
				'label'       => esc_html__( 'Position mode', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					'fixed'    => esc_html__( 'Fixed (stays on screen)', 'gazzit-simple-popup-everywhere' ),
					'absolute' => esc_html__( 'Absolute (scrolls with the page)', 'gazzit-simple-popup-everywhere' ),
				),
				'default'     => 'fixed',
				'description' => esc_html__( '"Fixed" keeps the popup in place on the screen while the page scrolls. "Absolute" opens it where the visitor currently is on the page, and it then scrolls away with the page.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_position_fixed',
			array(
				'label'     => esc_html__( 'Position on screen', 'gazzit-simple-popup-everywhere' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'options'   => self::position_labels(),
				'default'   => 'center',
				'condition' => array( 'gazzit_simplepopup_position_mode' => 'fixed' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_position_absolute',
			array(
				'label'     => esc_html__( 'Horizontal position', 'gazzit-simple-popup-everywhere' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'options'   => self::position_labels( 'absolute' ),
				'default'   => 'center',
				'condition' => array( 'gazzit_simplepopup_position_mode' => 'absolute' ),
			)
		);

		// Each offset only shows for the positions it applies to.
		$gazzit_simplepopup_fixed_term        = function ( $positions ) {
			return array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'gazzit_simplepopup_position_mode',
						'operator' => '==',
						'value'    => 'fixed',
					),
					array(
						'name'     => 'gazzit_simplepopup_position_fixed',
						'operator' => 'in',
						'value'    => $positions,
					),
				),
			);
		};
		$gazzit_simplepopup_absolute_term     = function ( $positions ) {
			return array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'gazzit_simplepopup_position_mode',
						'operator' => '==',
						'value'    => 'absolute',
					),
					array(
						'name'     => 'gazzit_simplepopup_position_absolute',
						'operator' => 'in',
						'value'    => $positions,
					),
				),
			);
		};
		$gazzit_simplepopup_offset_conditions = array(
			'top'    => array( $gazzit_simplepopup_fixed_term( array( 'top', 'top-left', 'top-right' ) ), $gazzit_simplepopup_absolute_term( array( 'center', 'left', 'right' ) ) ),
			'bottom' => array( $gazzit_simplepopup_fixed_term( array( 'bottom', 'bottom-left', 'bottom-right' ) ) ),
			'left'   => array( $gazzit_simplepopup_fixed_term( array( 'left', 'top-left', 'bottom-left' ) ), $gazzit_simplepopup_absolute_term( array( 'left' ) ) ),
			'right'  => array( $gazzit_simplepopup_fixed_term( array( 'right', 'top-right', 'bottom-right' ) ), $gazzit_simplepopup_absolute_term( array( 'right' ) ) ),
		);

		foreach ( self::offset_labels() as $gazzit_simplepopup_side => $gazzit_simplepopup_side_label ) {
			$document->add_control(
				'gazzit_simplepopup_offset_' . $gazzit_simplepopup_side,
				array(
					'label'      => esc_html( $gazzit_simplepopup_side_label ),
					'type'       => \Elementor\Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array(
						'px' => array(
							'min'  => 0,
							'max'  => 1000,
							'step' => 1,
						),
					),
					'default'    => array(
						'unit' => 'px',
						'size' => gazzit_simplepopupDefaultOffset(),
					),
					'conditions' => array(
						'relation' => 'or',
						'terms'    => $gazzit_simplepopup_offset_conditions[ $gazzit_simplepopup_side ],
					),
				)
			);
		}

		$document->add_control(
			'gazzit_simplepopup_offsets_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Distance from the edge of the screen, in pixels (default: 20). On phones, large offsets are reduced automatically so the popup always fits on the screen.', 'gazzit-simple-popup-everywhere' ),
				'content_classes' => 'elementor-descriptor',
			)
		);


		$document->end_controls_section();

		// Visual settings (width/background/margin/padding) below.
		$document->start_controls_section(
			'gazzit_simplepopup_settings',
			array(
				'label' => esc_html__( 'Popup settings', 'gazzit-simple-popup-everywhere' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$document->add_control(
			'gazzit_simplepopup_width',
			array(
				'label'       => esc_html__( 'Popup width', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min'  => 300,
						'max'  => 2000,
						'step' => 5,
					),
					'%'  => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'size_units'  => array( 'px', '%' ),

				'default'     => array(
					'unit' => 'px',
					'size' => 600,
				),
				'selectors'   => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'width: {{SIZE}}{{UNIT}}',
				),
				'description' => esc_html__( 'Sets how wide the popup box appears.', 'gazzit-simple-popup-everywhere' ),
			)
		);
		$document->add_control(
			'gazzit_simplepopup_background',
			array(
				'label'       => esc_html__( 'Popup background', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'selectors'   => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'background-color: {{VALUE}}',
				),
				'description' => esc_html__( 'Background color of the popup box itself.', 'gazzit-simple-popup-everywhere' ),
			)
		);
		$document->add_control(
			'gazzit_simplepopup_overlay',
			array(
				'label'       => esc_html__( 'Overlay', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					'show' => esc_html__( 'Show', 'gazzit-simple-popup-everywhere' ),
					'hide' => esc_html__( 'Hide', 'gazzit-simple-popup-everywhere' ),
				),
				'default'     => 'show',
				'description' => esc_html__( '"Hide" removes the dark overlay behind the popup, so visitors can keep using the page while it is open.', 'gazzit-simple-popup-everywhere' ),
			)
		);
		$document->add_control(
			'gazzit_simplepopup_background_curtain',
			array(
				'label'       => esc_html__( 'Overlay color', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'selectors'   => array(
					'{{WRAPPER}}' => 'background-color: {{VALUE}}',
				),
				'condition'   => array( 'gazzit_simplepopup_overlay!' => 'hide' ),
				'description' => esc_html__( 'Color of the dark overlay behind the popup. Use the opacity slider in the color picker for a see-through overlay.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_margin',
			array(
				'label'       => esc_html__( 'Popup margin', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px', '%', 'em', 'rem', 'custom' ),
				'default'     => array(
					'top'      => 0,
					'right'    => 0,
					'bottom'   => 0,
					'left'     => 0,
					'unit'     => '%',
					'isLinked' => true,
				),
				'selectors'   => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'description' => esc_html__( 'Extra space around the outside of the popup box.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_padding',
			array(
				'label'       => esc_html__( 'Popup padding', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px', '%', 'em', 'rem', 'custom' ),
				'default'     => array(
					'top'      => 0,
					'right'    => 0,
					'bottom'   => 0,
					'left'     => 0,
					'unit'     => '%',
					'isLinked' => true,
				),

				'selectors'   => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'description' => esc_html__( 'Space between the popup box\'s edge and its content.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_border_type',
			array(
				'label'       => esc_html__( 'Border Type', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				// 'none' is a real, distinct option value (not the empty
				// string) so explicitly choosing it is never mistaken for
				// "field untouched" - see the note on the behavior controls
				// above about why a value matching the control's own fixed
				// default can silently fail to save.
					'options' => array(
						'none'   => esc_html__( 'None', 'gazzit-simple-popup-everywhere' ),
						'solid'  => esc_html__( 'Solid', 'gazzit-simple-popup-everywhere' ),
						'double' => esc_html__( 'Double', 'gazzit-simple-popup-everywhere' ),
						'dotted' => esc_html__( 'Dotted', 'gazzit-simple-popup-everywhere' ),
						'dashed' => esc_html__( 'Dashed', 'gazzit-simple-popup-everywhere' ),
						'groove' => esc_html__( 'Groove', 'gazzit-simple-popup-everywhere' ),
					),
				'default'     => '',
				'selectors'   => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'border-style: {{VALUE}};',
				),
				'description' => esc_html__( 'Border style around the popup box. Leave unset to keep the plugin\'s own default border.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_border_width',
			array(
				'label'      => esc_html__( 'Border Width', 'gazzit-simple-popup-everywhere' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'gazzit_simplepopup_border_type' => array( 'solid', 'double', 'dotted', 'dashed', 'groove' ) ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_border_color',
			array(
				'label'     => esc_html__( 'Border Color', 'gazzit-simple-popup-everywhere' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'border-color: {{VALUE}};',
				),
				'condition' => array( 'gazzit_simplepopup_border_type' => array( 'solid', 'double', 'dotted', 'dashed', 'groove' ) ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_border_radius',
			array(
				'label'       => esc_html__( 'Border Radius', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px', '%' ),
				'selectors'   => array(
					'{{WRAPPER}} div.elementor-edit-area' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'description' => esc_html__( 'Corner rounding of the popup box itself.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->end_controls_section();

		// Close button appearance (position, offset, colors, border radius
		// for Normal and Hover) lives under the Style tab - it's presentation,
		// not content/behavior, so it belongs alongside the other visual
		// controls rather than in the General section above.
		$document->start_controls_section(
			'gazzit_simplepopup_close_button_style',
			array(
				'label' => esc_html__( 'Close button style', 'gazzit-simple-popup-everywhere' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_position',
			array(
				'label'       => esc_html__( 'Close button position', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					'right' => esc_html__( 'Right', 'gazzit-simple-popup-everywhere' ),
					'left'  => esc_html__( 'Left', 'gazzit-simple-popup-everywhere' ),
				),
				'default'     => 'right',
				'description' => esc_html__( 'Which side of the popup the close button sits on. Default: right.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_offset_vertical',
			array(
				'label'       => esc_html__( 'Vertical offset', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 10,
				),
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'top: {{SIZE}}{{UNIT}};',
				),
				'description' => esc_html__( 'Distance from the top edge. Default: 10px.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_offset_horizontal',
			array(
				'label'       => esc_html__( 'Horizontal offset', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 10,
				),
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => '--gsp-close-h: {{SIZE}}{{UNIT}};',
				),
				'description' => esc_html__( 'Distance from the left/right edge (whichever side is chosen above). Default: 10px.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_font_size',
			array(
				'label'       => esc_html__( 'Font size', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SLIDER,
				'size_units'  => array( 'px' ),
				'range'       => array(
					'px' => array(
						'min'  => 8,
						'max'  => 40,
						'step' => 1,
					),
				),
				'default'     => array(
					'unit' => 'px',
					'size' => 13,
				),
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'font-size: {{SIZE}}{{UNIT}};',
				),
				'description' => esc_html__( 'Size of the close button text. Default: 13px.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->start_controls_tabs( 'gazzit_simplepopup_close_style_tabs' );

		$document->start_controls_tab(
			'gazzit_simplepopup_close_style_normal',
			array( 'label' => esc_html__( 'Normal', 'gazzit-simple-popup-everywhere' ) )
		);

		$document->add_control(
			'gazzit_simplepopup_close_text_color',
			array(
				'label'       => esc_html__( 'Text Color', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'default'     => '',
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'color: {{VALUE}};',
				),
				'description' => esc_html__( 'Applies to the label, and to the icon if "Icon" is selected in Popup settings. Default: black.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_bg_color',
			array(
				'label'       => esc_html__( 'Background Color', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'default'     => '',
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'background-color: {{VALUE}};',
				),
				'description' => esc_html__( 'Default: transparent.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_border_type',
			array(
				'label'       => esc_html__( 'Border Type', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					''       => esc_html__( 'None', 'gazzit-simple-popup-everywhere' ),
					'solid'  => esc_html__( 'Solid', 'gazzit-simple-popup-everywhere' ),
					'double' => esc_html__( 'Double', 'gazzit-simple-popup-everywhere' ),
					'dotted' => esc_html__( 'Dotted', 'gazzit-simple-popup-everywhere' ),
					'dashed' => esc_html__( 'Dashed', 'gazzit-simple-popup-everywhere' ),
					'groove' => esc_html__( 'Groove', 'gazzit-simple-popup-everywhere' ),
				),
				'default'     => '',
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-style: {{VALUE}};',
				),
				'description' => esc_html__( 'Default: none.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_border_width',
			array(
				'label'      => esc_html__( 'Border Width', 'gazzit-simple-popup-everywhere' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'gazzit_simplepopup_close_border_type!' => '' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_border_color',
			array(
				'label'     => esc_html__( 'Border Color', 'gazzit-simple-popup-everywhere' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-color: {{VALUE}};',
				),
				'condition' => array( 'gazzit_simplepopup_close_border_type!' => '' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_border_radius',
			array(
				'label'       => esc_html__( 'Border Radius', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px', '%' ),
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'description' => esc_html__( 'Default: 5px on every corner.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->end_controls_tab();

		$document->start_controls_tab(
			'gazzit_simplepopup_close_style_hover',
			array( 'label' => esc_html__( 'Hover', 'gazzit-simple-popup-everywhere' ) )
		);

		$document->add_control(
			'gazzit_simplepopup_close_hover_text_color',
			array(
				'label'       => esc_html__( 'Text Color', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'default'     => '',
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'color: {{VALUE}};',
				),
				'description' => esc_html__( 'Leave empty to keep the Normal-state color on hover.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_hover_bg_color',
			array(
				'label'       => esc_html__( 'Background Color', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::COLOR,
				'default'     => '',
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'background-color: {{VALUE}};',
				),
				'description' => esc_html__( 'Leave empty to keep the Normal-state background on hover.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_hover_border_type',
			array(
				'label'       => esc_html__( 'Border Type', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => array(
					''       => esc_html__( 'None', 'gazzit-simple-popup-everywhere' ),
					'solid'  => esc_html__( 'Solid', 'gazzit-simple-popup-everywhere' ),
					'double' => esc_html__( 'Double', 'gazzit-simple-popup-everywhere' ),
					'dotted' => esc_html__( 'Dotted', 'gazzit-simple-popup-everywhere' ),
					'dashed' => esc_html__( 'Dashed', 'gazzit-simple-popup-everywhere' ),
					'groove' => esc_html__( 'Groove', 'gazzit-simple-popup-everywhere' ),
				),
				'default'     => '',
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-style: {{VALUE}};',
				),
				'description' => esc_html__( 'Leave unset to keep the Normal-state border type on hover.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_hover_border_width',
			array(
				'label'      => esc_html__( 'Border Width', 'gazzit-simple-popup-everywhere' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'condition'  => array( 'gazzit_simplepopup_close_hover_border_type!' => '' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_hover_border_color',
			array(
				'label'     => esc_html__( 'Border Color', 'gazzit-simple-popup-everywhere' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-color: {{VALUE}};',
				),
				'condition' => array( 'gazzit_simplepopup_close_hover_border_type!' => '' ),
			)
		);

		$document->add_control(
			'gazzit_simplepopup_close_hover_border_radius',
			array(
				'label'       => esc_html__( 'Border Radius', 'gazzit-simple-popup-everywhere' ),
				'type'        => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units'  => array( 'px', '%' ),
				'selectors'   => array(
					'{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'description' => esc_html__( 'Leave empty to keep the Normal-state radius on hover.', 'gazzit-simple-popup-everywhere' ),
			)
		);

		$document->end_controls_tab();
		$document->end_controls_tabs();

		$document->end_controls_section();
		$document->remove_control( 'template' );
	}


	public function shortcode_taxonomy_columns( $original_columns ) {
		$new_columns['shortcode'] = esc_html__( 'Shortcode', 'gazzit-simple-popup-everywhere' );
		return array_merge( $original_columns, $new_columns );
	}

	public function shortcode_taxonomy_rows( $column_name, $post_id ) {
		if ( 'shortcode' === $column_name ) {
			echo '<input type="text" class="gazzit-simplepopup-shortcode" readonly="readonly" aria-label="' . esc_attr__( 'Shortcode', 'gazzit-simple-popup-everywhere' ) . '" value="[' . esc_attr( GAZZIT_POPUP_SHORTCODE ) . ' id=' . esc_attr( $post_id ) . ']">';
		}
	}
}