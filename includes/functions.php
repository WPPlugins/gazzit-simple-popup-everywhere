<?php
if (!defined('ABSPATH')) exit;
function gazzit_simplepopupPluginLoadClass($className){
    require_once(GAZZIT_POPUP_CLASSES_DIR . $className);
}

function gazzit_simplepopupPluginLoadAdminClass($className){
    require_once(GAZZIT_POPUP_CLASSES_ADMIN_DIR.$className);
}

function gazzit_simplepopupPluginLoadInclude($include){
    require_once(GAZZIT_POPUP_INCLUDES_DIR.$include);
}

function gazzit_simplepopupIsElementorActive(){
    return did_action('elementor/loaded');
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
        'x' => array(
            'label' => __( 'X (simple)', 'gazzit-simple-popup-everywhere' ),
            'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="4" y1="4" x2="16" y2="16"></line><line x1="16" y1="4" x2="4" y2="16"></line></svg>',
        ),
        'x-bold' => array(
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
 * @return array<string, array{label: string, path: string}> Keyed by style slug.
 */
function gazzit_simplepopupGetStylePresets() {
    static $presets = null;

    if ( null !== $presets ) {
        return $presets;
    }

    $presets = array();

    $sources = array(
        GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'templates/default/css/popup-styles/',
        trailingslashit( get_stylesheet_directory() ) . 'gazzit-simplepopup/popup-styles/',
    );

    foreach ( $sources as $dir ) {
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
 * @param string $file
 * @param string $slug
 * @return string
 */
function gazzit_simplepopupGetStyleLabel( $file, $slug ) {
    $fallback = ucwords( str_replace( array( '-', '_' ), ' ', $slug ) );

    $handle = @fopen( $file, 'r' );
    if ( ! $handle ) {
        return $fallback;
    }

    $header = fread( $handle, 2000 );
    fclose( $handle );

    if ( preg_match( '/Style Name:\s*(.+?)\s*(?:\*\/)?\s*$/im', $header, $matches ) ) {
        $label = sanitize_text_field( trim( $matches[1] ) );
        if ( '' !== $label ) {
            return $label;
        }
    }

    return $fallback;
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
    $top    = isset( $dimensions['top'] )    && '' !== $dimensions['top']    ? $dimensions['top']    : '';
    $right  = isset( $dimensions['right'] )  && '' !== $dimensions['right']  ? $dimensions['right']  : '';
    $bottom = isset( $dimensions['bottom'] ) && '' !== $dimensions['bottom'] ? $dimensions['bottom'] : '';
    $left   = isset( $dimensions['left'] )   && '' !== $dimensions['left']   ? $dimensions['left']   : '';

    if ( '' === $top && '' === $right && '' === $bottom && '' === $left ) {
        return '';
    }

    $top    = '' !== $top    ? $top    : '0';
    $right  = '' !== $right  ? $right  : '0';
    $bottom = '' !== $bottom ? $bottom : '0';
    $left   = '' !== $left   ? $left   : '0';

    return "{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit}";
}