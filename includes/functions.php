<?php
/**
 * Helper functions.
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load a file from the plugin's classes/ folder.
 *
 * @param string $class_name File name, e.g. "PopupWidget.php".
 */
function gazzit_simplepopupPluginLoadClass( $class_name ) {
	require_once GAZZIT_POPUP_CLASSES_DIR . basename( $class_name );
}

/**
 * Whether Elementor is loaded.
 *
 * @return bool
 */
function gazzit_simplepopupIsElementorActive() {
	return (bool) did_action( 'elementor/loaded' );
}

/**
 * Whether the current request is the Elementor editor or its preview iframe.
 *
 * @return bool
 */
function gazzit_simplepopupIsElementorEditorContext() {
	if ( ! gazzit_simplepopupIsElementorActive() || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	$elementor = \Elementor\Plugin::$instance;

	return ( isset( $elementor->editor ) && $elementor->editor && $elementor->editor->is_edit_mode() )
		|| ( isset( $elementor->preview ) && $elementor->preview && $elementor->preview->is_preview_mode() );
}

/**
 * Whether a popup is built with Elementor.
 *
 * @param int $popup_id Popup post ID.
 * @return bool
 */
function gazzit_simplepopupIsBuiltWithElementor( $popup_id ) {
	if ( ! gazzit_simplepopupIsElementorActive() || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	$document = \Elementor\Plugin::$instance->documents->get( absint( $popup_id ) );

	return $document && $document->is_built_with_elementor();
}

/**
 * Render a non-Elementor popup's content the same way core renders
 * the_content (blocks, shortcodes, paragraphs, responsive images), without
 * running third-party the_content callbacks (share buttons, related posts
 * and similar) that don't belong inside a popup.
 *
 * @param WP_Post $post Popup post.
 * @return string
 */
function gazzit_simplepopupRenderContent( $post ) {
	$content = (string) $post->post_content;

	if ( has_blocks( $content ) ) {
		gazzit_simplepopupEnqueueBlockStyles( parse_blocks( $content ) );
		$content = do_blocks( $content );
	} else {
		$content = wpautop( $content );
	}

	$content = shortcode_unautop( $content );
	$content = do_shortcode( $content );
	$content = wp_filter_content_tags( $content, 'gazzit_simplepopup' );

	/**
	 * Filter the rendered content of a (non-Elementor) popup.
	 *
	 * @param string  $content Rendered HTML.
	 * @param WP_Post $post    Popup post.
	 */
	return (string) apply_filters( 'gazzit_simplepopup_content', $content, $post );
}

/**
 * Make sure the styles of the blocks used in a popup are loaded. Popups are
 * rendered outside the page content, and some themes and page builders
 * (for example Elementor's optimized Gutenberg loading) remove the block
 * styles from their pages, which leaves Block Editor popups without
 * columns, button and other block styles. The styles are enqueued here;
 * any that still didn't print are added inline at the end of the page
 * (see gazzit_simplepopupPrintMissingBlockStyles()).
 *
 * @param array $blocks Parsed blocks.
 */
function gazzit_simplepopupEnqueueBlockStyles( $blocks ) {
	gazzit_simplepopupNeedBlockStyle( 'wp-block-library' );
	$registry = WP_Block_Type_Registry::get_instance();
	foreach ( (array) $blocks as $block ) {
		if ( ! empty( $block['blockName'] ) ) {
			$type = $registry->get_registered( $block['blockName'] );
			if ( $type && ! empty( $type->style_handles ) ) {
				foreach ( $type->style_handles as $handle ) {
					gazzit_simplepopupNeedBlockStyle( $handle );
				}
			}
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			gazzit_simplepopupEnqueueBlockStyles( $block['innerBlocks'] );
		}
	}
}

/**
 * Enqueue one block style handle and remember it.
 *
 * @param string|null $handle Style handle; null returns the remembered list.
 * @return string[]
 */
function gazzit_simplepopupNeedBlockStyle( $handle = null ) {
	static $handles = array();
	if ( null === $handle ) {
		return array_keys( $handles );
	}
	if ( ! isset( $handles[ $handle ] ) && wp_style_is( $handle, 'registered' ) ) {
		$handles[ $handle ] = true;
		wp_enqueue_style( $handle );
		if ( 1 === count( $handles ) ) {
			add_action( 'wp_footer', 'gazzit_simplepopupPrintMissingBlockStyles', 99 );
		}
	}
	return array_keys( $handles );
}

/**
 * Print block styles a popup needs that were removed from the page, inline,
 * from WordPress's own block style files.
 */
function gazzit_simplepopupPrintMissingBlockStyles() {
	$styles = wp_styles();
	$css    = '';
	foreach ( gazzit_simplepopupNeedBlockStyle() as $handle ) {
		if ( wp_style_is( $handle, 'done' ) || ! isset( $styles->registered[ $handle ] ) ) {
			continue;
		}
		$style = $styles->registered[ $handle ];
		$path  = isset( $style->extra['path'] ) ? (string) $style->extra['path'] : '';
		if ( '' === $path && is_string( $style->src ) && '' !== $style->src ) {
			// Core styles are registered with a path relative to the site.
			$relative = wp_parse_url( $style->src, PHP_URL_PATH );
			$path     = ( $relative && 0 === strpos( $relative, '/' . WPINC . '/' ) ) ? ABSPATH . ltrim( $relative, '/' ) : '';
		}
		if ( '' !== $path && is_readable( $path ) && '.css' === substr( $path, -4 ) ) {
			$css .= (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local WordPress core CSS file.
		}
		$inline = $styles->get_data( $handle, 'after' );
		if ( is_array( $inline ) ) {
			$css .= implode( "\n", $inline );
		}
		$styles->done[] = $handle;
	}
	if ( '' !== $css ) {
		echo '<style id="gazzit-simplepopup-block-styles">' . wp_strip_all_tags( $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS from WordPress core files, stripped of tags.
	}
}

/**
 * Attach CSS to the plugin's front-end stylesheet so it prints through the
 * normal enqueue system. Falls back to returning a <style> tag only when the
 * enqueue system can no longer print it: during AJAX/REST renders (Elementor's
 * live widget preview returns a raw HTML fragment) or after footer styles
 * have already been printed.
 *
 * @param string $css Raw CSS.
 * @return string Markup to output ('' when the CSS was enqueued).
 */
function gazzit_simplepopupInlineCss( $css ) {
	$css = trim( wp_strip_all_tags( (string) $css ) );
	if ( '' === $css ) {
		return '';
	}

	static $index = 0;

	$can_queue = ! wp_doing_ajax()
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		&& ! did_action( 'wp_print_footer_scripts' );

	if ( $can_queue ) {
		// Source-less handles holding only inline CSS. Once one has been
		// printed (e.g. in <head>, since block themes render content before
		// wp_head), the next one prints with the late (footer) styles.
		$handle = 'gazzit-simplepopup-dynamic' . ( $index ? '-' . $index : '' );
		if ( wp_style_is( $handle, 'done' ) ) {
			++$index;
			$handle = 'gazzit-simplepopup-dynamic-' . $index;
		}
		if ( ! wp_style_is( $handle, 'registered' ) ) {
			wp_register_style( $handle, false, array(), GAZZIT_POPUP_VERSION );
		}
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, $css );
		return '';
	}

	return '<style id="gazzit-simplepopup-inline-' . esc_attr( wp_unique_id() ) . '">' . $css . '</style>';
}

/**
 * Allowed markup for the plugin's inline SVG icons.
 *
 * @return array
 */
function gazzit_simplepopupSvgAllowedHtml() {
	$common = array(
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'class'           => true,
		'style'           => true,
	);

	return array(
		'svg'      => array_merge(
			$common,
			array(
				'xmlns'       => true,
				'viewbox'     => true,
				'width'       => true,
				'height'      => true,
				'aria-hidden' => true,
				'focusable'   => true,
				'role'        => true,
			)
		),
		'g'        => $common,
		'path'     => array_merge( $common, array( 'd' => true ) ),
		'line'     => array_merge(
			$common,
			array(
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			)
		),
		'circle'   => array_merge(
			$common,
			array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			)
		),
		'rect'     => array_merge(
			$common,
			array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
				'ry'     => true,
			)
		),
		'polyline' => array_merge( $common, array( 'points' => true ) ),
		'polygon'  => array_merge( $common, array( 'points' => true ) ),
	);
}

/**
 * Escape an inline SVG icon for output.
 *
 * @param string $svg SVG markup.
 * @return string
 */
function gazzit_simplepopupKsesSvg( $svg ) {
	return wp_kses( (string) $svg, gazzit_simplepopupSvgAllowedHtml() );
}

/**
 * Central gate deciding whether a popup should display right now, for a
 * given visitor request. This is the single place show_popup() and
 * footer_popup() check before rendering a popup's markup at all - if
 * anything says "no", the popup doesn't render, so there's nothing for
 * the front-end JS to even consider showing.
 *
 * It's built as a filter specifically so new display conditions can be
 * added later WITHOUT modifying this function, show_popup(), or
 * footer_popup() - just register another callback on the same filter.
 * The Pro add-on's date/time schedule feature is the first real consumer
 * of this filter, registered entirely from its own plugin file.
 *
 * A callback receives ($should_display, $popup_id) and returns a
 * (possibly changed) boolean. Once anything returns false, later
 * callbacks still run (filters always run every registered callback), so
 * a callback should leave an already-false value alone rather than
 * overriding it back to true:
 *
 *     add_filter( 'gazzit_simplepopup_should_display', function( $should_display, $popup_id ) {
 *         if ( ! $should_display ) {
 *             return false; // respect an earlier condition's result
 *         }
 *         if ( is_user_logged_in() ) {
 *             return false; // e.g. never show this popup to logged-in users
 *         }
 *         return $should_display;
 *     }, 10, 2 );
 *
 * @param int $popup_id
 * @return bool
 */
function gazzit_simplepopupShouldDisplay( $popup_id ) {
	return (bool) apply_filters( 'gazzit_simplepopup_should_display', true, absint( $popup_id ) );
}

/**
 * Built-in icon choices for the popup's close button. Filterable so a theme
 * or another plugin can add its own: each entry needs 'label' (shown in the
 * dropdown) and 'svg' (raw inline SVG markup). Icons use stroke="currentColor"
 * so they inherit whatever text color the ".close" element/style has.
 *
 * @return array<string, array{label: string, svg: string}> Keyed by icon slug.
 */
function gazzit_simplepopupGetCloseIcons() {
	$icons = array(
		'x'        => array(
			'label' => __( 'X (simple)', 'gazzit-simple-popup-everywhere' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="4" y1="4" x2="16" y2="16"></line><line x1="16" y1="4" x2="4" y2="16"></line></svg>',
		),
		'x-bold'   => array(
			'label' => __( 'X (bold)', 'gazzit-simple-popup-everywhere' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"><line x1="4" y1="4" x2="16" y2="16"></line><line x1="16" y1="4" x2="4" y2="16"></line></svg>',
		),
		'circle-x' => array(
			'label' => __( 'X in circle', 'gazzit-simple-popup-everywhere' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="10" cy="10" r="8"></circle><line x1="7" y1="7" x2="13" y2="13"></line><line x1="13" y1="7" x2="7" y2="13"></line></svg>',
		),
		'square-x' => array(
			'label' => __( 'X in square', 'gazzit-simple-popup-everywhere' ),
			'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><rect x="2" y="2" width="16" height="16" rx="3"></rect><line x1="7" y1="7" x2="13" y2="13"></line><line x1="13" y1="7" x2="7" y2="13"></line></svg>',
		),
	);

	/**
	 * Filter the available close-button icon choices.
	 *
	 * @param array $icons Keyed by icon slug, each with 'label' and 'svg'.
	 */
	return apply_filters( 'gazzit_simplepopup_close_icons', $icons );
}

/**
 * Discover available popup style presets. Scans the plugin's own bundled
 * styles first, then a folder inside the active theme
 * (get_stylesheet_directory() . '/gazzit-simplepopup/popup-styles/'), so
 * theme developers can add their own presets without touching the plugin.
 * A theme file with the same slug (filename) as a bundled one overrides it,
 * the same way WordPress lets a theme override a plugin's own templates.
 *
 * @return array<string, array{label: string, path: string, url: string}> Keyed by style slug.
 */
function gazzit_simplepopupGetStylePresets() {
	static $presets = null;

	if ( null !== $presets ) {
		return $presets;
	}

	$presets = array();

	$sources = array(
		GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'templates/default/css/popup-styles/' => GAZZIT_POPUP_PLUGIN_URL . 'templates/default/css/popup-styles/',
		trailingslashit( get_stylesheet_directory() ) . 'gazzit-simplepopup/popup-styles/' => trailingslashit( get_stylesheet_directory_uri() ) . 'gazzit-simplepopup/popup-styles/',
	);

	foreach ( $sources as $dir => $url ) {
		if ( ! is_dir( $dir ) ) {
			continue;
		}

		$files = glob( trailingslashit( $dir ) . '*.css' );
		if ( ! $files ) {
			continue;
		}

		foreach ( $files as $file ) {
			$slug = sanitize_key( basename( $file, '.css' ) );
			if ( '' === $slug ) {
				continue;
			}

			// A later source (the theme folder) overrides an earlier one
			// (the plugin's bundled presets) when the slug matches.
			$presets[ $slug ] = array(
				'label' => gazzit_simplepopupGetStyleLabel( $file, $slug ),
				'path'  => $file,
				'url'   => $url . rawurlencode( basename( $file ) ),
			);
		}
	}

	return $presets;
}

/**
 * Read an optional "Style Name: ..." header from the top of a preset CSS
 * file - the same idea as a theme's style.css header - for a nicer dropdown
 * label. Falls back to a title-cased version of the file's slug.
 *
 * @param string $file Absolute path to the CSS file.
 * @param string $slug Style slug.
 * @return string
 */
function gazzit_simplepopupGetStyleLabel( $file, $slug ) {
	$fallback = ucwords( str_replace( array( '-', '_' ), ' ', $slug ) );
	$headers  = get_file_data( $file, array( 'name' => 'Style Name' ) );
	$label    = isset( $headers['name'] ) ? sanitize_text_field( $headers['name'] ) : '';

	return '' !== $label ? $label : $fallback;
}

/**
 * Convert an Elementor DIMENSIONS control value (an array with
 * top/right/bottom/left/unit keys) into a plain CSS shorthand string, e.g.
 * "10px 5px 10px 5px". Returns '' if the value is missing or every side is
 * empty, so callers can treat that as "nothing set / inherit".
 *
 * @param array|null $dimensions
 * @return string
 */
function gazzit_simplepopupDimensionsToCss( $dimensions ) {
	if ( empty( $dimensions ) || ! is_array( $dimensions ) ) {
		return '';
	}

	$unit   = isset( $dimensions['unit'] ) ? $dimensions['unit'] : 'px';
	$top    = isset( $dimensions['top'] ) && '' !== $dimensions['top'] ? $dimensions['top'] : '';
	$right  = isset( $dimensions['right'] ) && '' !== $dimensions['right'] ? $dimensions['right'] : '';
	$bottom = isset( $dimensions['bottom'] ) && '' !== $dimensions['bottom'] ? $dimensions['bottom'] : '';
	$left   = isset( $dimensions['left'] ) && '' !== $dimensions['left'] ? $dimensions['left'] : '';

	if ( '' === $top && '' === $right && '' === $bottom && '' === $left ) {
		return '';
	}

	$top    = '' !== $top ? $top : '0';
	$right  = '' !== $right ? $right : '0';
	$bottom = '' !== $bottom ? $bottom : '0';
	$left   = '' !== $left ? $left : '0';

	return "{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit}";
}

/**
 * Allowed values of the popup layout settings (position mode, positions and
 * overlay), shared by the metabox, the Elementor controls and the template.
 *
 * @return array
 */
function gazzit_simplepopupGetLayoutOptions() {
	return array(
		'position_mode'     => array( 'fixed', 'absolute' ),
		'position_fixed'    => array( 'center', 'top', 'bottom', 'left', 'right', 'top-left', 'top-right', 'bottom-left', 'bottom-right' ),
		'position_absolute' => array( 'center', 'left', 'right' ),
		'overlay'           => array( 'show', 'hide' ),
	);
}

/**
 * Default offset (in pixels) from the screen edge used when none is saved.
 *
 * @return int
 */
function gazzit_simplepopupDefaultOffset() {
	return 20;
}

/**
 * Which offsets apply to a given position mode and position.
 *
 * @param string $mode     'fixed' or 'absolute'.
 * @param string $position Position slug.
 * @return string[] Subset of top, bottom, left, right.
 */
function gazzit_simplepopupGetUsedOffsets( $mode, $position ) {
	if ( 'absolute' === $mode ) {
		$offsets = array( 'top' );
		if ( 'left' === $position || 'right' === $position ) {
			$offsets[] = $position;
		}
		return $offsets;
	}

	if ( 'center' === $position ) {
		return array();
	}

	return array_values( array_intersect( array( 'top', 'bottom', 'left', 'right' ), explode( '-', $position ) ) );
}

/**
 * Normalized layout settings of a popup (position mode, position, offsets
 * and overlay), read from post meta with defaults for anything missing.
 *
 * @param int $popup_id Popup post ID.
 * @return array {
 *     @type string $mode     'fixed' or 'absolute'.
 *     @type string $position Position slug valid for the mode.
 *     @type array  $offsets  Offsets in px, keyed top/bottom/left/right.
 *     @type string $overlay  'show' or 'hide'.
 * }
 */
function gazzit_simplepopupGetLayout( $popup_id ) {
	$options = gazzit_simplepopupGetLayoutOptions();

	$mode = (string) get_post_meta( $popup_id, 'settings_gazzit_simplepopup_position_mode', true );
	$mode = in_array( $mode, $options['position_mode'], true ) ? $mode : 'fixed';

	$position_key = 'absolute' === $mode ? 'position_absolute' : 'position_fixed';
	$position     = (string) get_post_meta( $popup_id, 'settings_gazzit_simplepopup_' . $position_key, true );
	$position     = in_array( $position, $options[ $position_key ], true ) ? $position : 'center';

	$offsets = array();
	foreach ( array( 'top', 'bottom', 'left', 'right' ) as $side ) {
		$value            = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_offset_' . $side, true );
		$offsets[ $side ] = ( '' !== (string) $value ) ? min( 1000, absint( $value ) ) : gazzit_simplepopupDefaultOffset();
	}

	$overlay = (string) get_post_meta( $popup_id, 'settings_gazzit_simplepopup_overlay', true );
	$overlay = in_array( $overlay, $options['overlay'], true ) ? $overlay : 'show';

	return array(
		'mode'     => $mode,
		'position' => $position,
		'offsets'  => $offsets,
		'overlay'  => $overlay,
	);
}
