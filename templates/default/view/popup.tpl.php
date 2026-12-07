<?php
/**
 * Popup markup.
 *
 * Variables: $this->post (WP_Post), $this->overrides (array).
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gazzit_simplepopup_id           = absint( $this->post->ID );
$gazzit_simplepopup_is_elementor = gazzit_simplepopupIsBuiltWithElementor( $gazzit_simplepopup_id );

// Per-placement overrides (e.g. set via the "Simple Popup" Elementor widget)
// take precedence over the popup's own saved settings for this render only.
// An empty/missing override key means "use whatever is saved on the popup".
$gazzit_simplepopup_overrides = isset( $this->overrides ) && is_array( $this->overrides ) ? $this->overrides : array();

$gazzit_simplepopup_custom_class = ( ! empty( $gazzit_simplepopup_overrides['class'] ) )
		? $gazzit_simplepopup_overrides['class']
		: get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_class', true );

$gazzit_simplepopup_delay_value = ( '' !== ( $gazzit_simplepopup_overrides['delay'] ?? '' ) )
		? $gazzit_simplepopup_overrides['delay']
		: get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_delay', true );

$gazzit_simplepopup_splash_close_value = ( '' !== ( $gazzit_simplepopup_overrides['splash_close'] ?? '' ) )
		? $gazzit_simplepopup_overrides['splash_close']
		: get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_splash_close', true );

// Render-only override: when explicitly '0', the popup still renders (and
// gets its close/splash click handlers bound normally) but is never shown
// on its own - only via window.gazzitSimplePopupShow(id), called from
// wherever triggers it (e.g. a Pro "open on click" selector). No post-meta
// fallback here - this isn't a popup setting, it's a per-render instruction.
$gazzit_simplepopup_auto_show = ( '0' === ( $gazzit_simplepopup_overrides['auto_show'] ?? '' ) ) ? 'no' : '';

$gazzit_simplepopup_close_type                = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_type', true );
$gazzit_simplepopup_close_type                = $gazzit_simplepopup_close_type ? $gazzit_simplepopup_close_type : 'text';
$gazzit_simplepopup_close_text                = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_text', true );
$gazzit_simplepopup_close_icon                = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_icon', true );
$gazzit_simplepopup_close_text_color          = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_text_color', true );
$gazzit_simplepopup_close_bg_color            = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_bg_color', true );
$gazzit_simplepopup_close_border_radius       = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_border_radius', true );
$gazzit_simplepopup_close_hover_text_color    = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_hover_text_color', true );
$gazzit_simplepopup_close_hover_bg_color      = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_hover_bg_color', true );
$gazzit_simplepopup_close_hover_border_radius = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_hover_border_radius', true );
$gazzit_simplepopup_close_border_type         = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_border_type', true );
$gazzit_simplepopup_close_border_width        = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_border_width', true );
$gazzit_simplepopup_close_border_color        = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_border_color', true );
$gazzit_simplepopup_close_hover_border_type   = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_hover_border_type', true );
$gazzit_simplepopup_close_hover_border_width  = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_hover_border_width', true );
$gazzit_simplepopup_close_hover_border_color  = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_hover_border_color', true );
$gazzit_simplepopup_close_position            = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_position', true );
$gazzit_simplepopup_close_position            = ( 'left' === $gazzit_simplepopup_close_position ) ? 'left' : 'right';
$gazzit_simplepopup_close_offset_v            = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_offset_vertical', true );
$gazzit_simplepopup_close_offset_h            = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_offset_horizontal', true );
$gazzit_simplepopup_close_font_size           = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_font_size', true );

$gazzit_simplepopup_style_slug   = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_style', true );
$gazzit_simplepopup_style_class  = '';
$gazzit_simplepopup_style_markup = '';

if ( $gazzit_simplepopup_style_slug ) {
	$gazzit_simplepopup_style_presets = gazzit_simplepopupGetStylePresets();
	if ( isset( $gazzit_simplepopup_style_presets[ $gazzit_simplepopup_style_slug ] ) ) {
		$gazzit_simplepopup_style_class  = 'popup-style-' . sanitize_html_class( $gazzit_simplepopup_style_slug );
		$gazzit_simplepopup_style_handle = 'gazzit-simplepopup-style-' . sanitize_key( $gazzit_simplepopup_style_slug );
		if ( wp_doing_ajax() || did_action( 'wp_print_footer_scripts' ) ) {
			// The enqueue system can't print anymore (Elementor's live widget
			// preview returns a raw HTML fragment), so inline the local file.
			$gazzit_simplepopup_style_file = $gazzit_simplepopup_style_presets[ $gazzit_simplepopup_style_slug ]['path'];
			if ( is_readable( $gazzit_simplepopup_style_file ) ) {
				$gazzit_simplepopup_style_markup = gazzit_simplepopupInlineCss( (string) file_get_contents( $gazzit_simplepopup_style_file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin/theme CSS file.
			}
		} else {
			wp_enqueue_style( $gazzit_simplepopup_style_handle, $gazzit_simplepopup_style_presets[ $gazzit_simplepopup_style_slug ]['url'], array( 'gazzit-simplepopup-public' ), GAZZIT_POPUP_VERSION );
		}
	}
}

// Selectors start with "div." so these per-popup settings beat the base
// stylesheet (.gazzit_simplepopup .popup) whatever order the two load in,
// while style presets (.gazzit_simplepopup.popup-style-x .popup) still win.
$gazzit_simplepopup_dynamic_css = '';

if ( $gazzit_simplepopup_is_elementor ) {
	$gazzit_simplepopup_page_settings_manager = \Elementor\Core\Settings\Manager::get_settings_managers( 'page' );
	$gazzit_simplepopup_page_settings_model   = $gazzit_simplepopup_page_settings_manager->get_model( $gazzit_simplepopup_id );

	$gazzit_simplepopup_background_curtain = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_background_curtain' );
	$gazzit_simplepopup_background         = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_background' );
	$gazzit_simplepopup_width_settings     = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_width' );
	$gazzit_simplepopup_width              = ( is_array( $gazzit_simplepopup_width_settings ) && isset( $gazzit_simplepopup_width_settings['size'] ) && '' !== $gazzit_simplepopup_width_settings['size'] )
			? floatval( $gazzit_simplepopup_width_settings['size'] ) . ( ( isset( $gazzit_simplepopup_width_settings['unit'] ) && '%' === $gazzit_simplepopup_width_settings['unit'] ) ? '%' : 'px' )
			: '';
		$gazzit_simplepopup_margin         = gazzit_simplepopupDimensionsToCss( $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_margin' ) );
	$gazzit_simplepopup_padding            = gazzit_simplepopupDimensionsToCss( $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_padding' ) );
	$gazzit_simplepopup_border_type        = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_border_type' );
	$gazzit_simplepopup_border_width       = gazzit_simplepopupDimensionsToCss( $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_border_width' ) );
	$gazzit_simplepopup_border_color       = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_border_color' );
	$gazzit_simplepopup_border_radius_box  = gazzit_simplepopupDimensionsToCss( $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_border_radius' ) );
} else {
	// Block Editor popups: the "Popup box" fields of the settings box.
	$gazzit_simplepopup_box_width          = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_box_width', true );
	$gazzit_simplepopup_box_padding        = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_box_padding', true );
	$gazzit_simplepopup_box_radius         = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_box_radius', true );
	$gazzit_simplepopup_background_curtain = (string) get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_box_overlay_color', true );
	$gazzit_simplepopup_background         = (string) get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_box_background', true );
	$gazzit_simplepopup_width              = ( '' !== (string) $gazzit_simplepopup_box_width ) ? absint( $gazzit_simplepopup_box_width ) . 'px' : '';
	$gazzit_simplepopup_margin             = '';
	$gazzit_simplepopup_padding            = ( '' !== (string) $gazzit_simplepopup_box_padding ) ? absint( $gazzit_simplepopup_box_padding ) . 'px' : '';
	$gazzit_simplepopup_border_type        = ( 'none' === get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_box_border', true ) ) ? 'none' : '';
	$gazzit_simplepopup_border_width       = '';
	$gazzit_simplepopup_border_color       = '';
	$gazzit_simplepopup_border_radius_box  = ( '' !== (string) $gazzit_simplepopup_box_radius ) ? absint( $gazzit_simplepopup_box_radius ) . 'px' : '';
}

// Width/background/background_curtain/margin/padding here are always the
// popup's OWN saved settings - when the "Simple Popup" widget overrides
// them for a specific placement, that now happens entirely client-side via
// Elementor's native 'selectors' (see PopupWidget::register_controls()),
// not through this template.
if ( ! empty( $gazzit_simplepopup_background_curtain ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .splash { background-color: " . esc_attr( $gazzit_simplepopup_background_curtain ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_background ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { background-color: " . esc_attr( $gazzit_simplepopup_background ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_width ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { width: " . esc_attr( $gazzit_simplepopup_width ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_margin ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { margin: " . esc_attr( $gazzit_simplepopup_margin ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_padding ) ) {
	// Padding lives on the inner scroll area, so the scrollbar sits at the
	// popup's edge instead of inside the padding.
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .gsp-body { padding: " . esc_attr( $gazzit_simplepopup_padding ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_border_type ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { border-style: " . esc_attr( $gazzit_simplepopup_border_type ) . '; }';
	if ( ! empty( $gazzit_simplepopup_border_width ) ) {
		$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { border-width: " . esc_attr( $gazzit_simplepopup_border_width ) . '; }';
	}
	if ( ! empty( $gazzit_simplepopup_border_color ) ) {
		$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { border-color: " . esc_attr( $gazzit_simplepopup_border_color ) . '; }';
	}
}
if ( ! empty( $gazzit_simplepopup_border_radius_box ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { border-radius: " . esc_attr( $gazzit_simplepopup_border_radius_box ) . '; }';
}

// Position mode, position, offsets and overlay. Offsets are passed to the
// stylesheet as CSS variables; public_global.css picks the ones that apply
// to the chosen position and adapts them on small screens.
$gazzit_simplepopup_layout       = gazzit_simplepopupGetLayout( $gazzit_simplepopup_id );
$gazzit_simplepopup_layout_class = 'gsp-mode-' . $gazzit_simplepopup_layout['mode'] . ' gsp-pos-' . $gazzit_simplepopup_layout['position'];
if ( 'hide' === $gazzit_simplepopup_layout['overlay'] ) {
	$gazzit_simplepopup_layout_class .= ' gsp-no-overlay';
}
$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} {";
foreach ( $gazzit_simplepopup_layout['offsets'] as $gazzit_simplepopup_side => $gazzit_simplepopup_offset ) {
	$gazzit_simplepopup_dynamic_css .= ' --gsp-' . $gazzit_simplepopup_side . ': ' . absint( $gazzit_simplepopup_offset ) . 'px;';
}
$gazzit_simplepopup_dynamic_css .= ' }';
if ( ! empty( $gazzit_simplepopup_close_text_color ) ) {
	// Sets color on .close itself (not just text) so the icon SVGs, which
	// use stroke="currentColor", pick up the same color automatically.
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { color: " . esc_attr( $gazzit_simplepopup_close_text_color ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_close_bg_color ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { background: " . esc_attr( $gazzit_simplepopup_close_bg_color ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_close_border_radius ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { border-radius: " . esc_attr( $gazzit_simplepopup_close_border_radius ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_close_border_type ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { border-style: " . esc_attr( $gazzit_simplepopup_close_border_type ) . '; }';
	if ( ! empty( $gazzit_simplepopup_close_border_width ) ) {
		$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { border-width: " . esc_attr( $gazzit_simplepopup_close_border_width ) . '; }';
	}
	if ( ! empty( $gazzit_simplepopup_close_border_color ) ) {
		$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { border-color: " . esc_attr( $gazzit_simplepopup_close_border_color ) . '; }';
	}
}
if ( ! empty( $gazzit_simplepopup_close_hover_text_color ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close:hover { color: " . esc_attr( $gazzit_simplepopup_close_hover_text_color ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_close_hover_bg_color ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close:hover { background: " . esc_attr( $gazzit_simplepopup_close_hover_bg_color ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_close_hover_border_radius ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close:hover { border-radius: " . esc_attr( $gazzit_simplepopup_close_hover_border_radius ) . '; }';
}
if ( ! empty( $gazzit_simplepopup_close_hover_border_type ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close:hover { border-style: " . esc_attr( $gazzit_simplepopup_close_hover_border_type ) . '; }';
	if ( ! empty( $gazzit_simplepopup_close_hover_border_width ) ) {
		$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close:hover { border-width: " . esc_attr( $gazzit_simplepopup_close_hover_border_width ) . '; }';
	}
	if ( ! empty( $gazzit_simplepopup_close_hover_border_color ) ) {
		$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close:hover { border-color: " . esc_attr( $gazzit_simplepopup_close_hover_border_color ) . '; }';
	}
}
// Position (left/right) + offsets. Resolved server-side directly to the
// correct CSS property (no CSS-variable trick needed here - that's only
// used for the Elementor editor's live preview, which can't know server
// state ahead of a save).
$gazzit_simplepopup_close_offset_v_css = ( '' !== $gazzit_simplepopup_close_offset_v ) ? absint( $gazzit_simplepopup_close_offset_v ) : 10;
$gazzit_simplepopup_close_offset_h_css = ( '' !== $gazzit_simplepopup_close_offset_h ) ? absint( $gazzit_simplepopup_close_offset_h ) : 10;
$gazzit_simplepopup_dynamic_css       .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { top: {$gazzit_simplepopup_close_offset_v_css}px; ";
if ( 'left' === $gazzit_simplepopup_close_position ) {
	$gazzit_simplepopup_dynamic_css .= "left: {$gazzit_simplepopup_close_offset_h_css}px; right: auto;";
} else {
	$gazzit_simplepopup_dynamic_css .= "right: {$gazzit_simplepopup_close_offset_h_css}px; left: auto;";
}
$gazzit_simplepopup_dynamic_css .= ' }';
if ( ! empty( $gazzit_simplepopup_close_font_size ) ) {
	$gazzit_simplepopup_dynamic_css .= "div.gazzit_simplepopup_{$gazzit_simplepopup_id} .popup .close { font-size: " . absint( $gazzit_simplepopup_close_font_size ) . 'px; }';
}
// Inside the Elementor editor (or its preview mode), the popup shouldn't
// auto-appear on load via its normal appearDelay timer - it should only
// show when explicitly triggered (selecting the "Simple Popup" widget's
// panel calls window.gazzitSimplePopupShow(), see elementor-editor.js).
$gazzit_simplepopup_is_editor_preview = gazzit_simplepopupIsElementorEditorContext();

$gazzit_simplepopup_show_frequency = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_show_frequency', true );
$gazzit_simplepopup_show_once      = ( 'once' === $gazzit_simplepopup_show_frequency );

$gazzit_simplepopup_show_once_duration = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_show_once_duration', true );
$gazzit_simplepopup_show_once_duration = $gazzit_simplepopup_show_once_duration ? $gazzit_simplepopup_show_once_duration : 'month';
$gazzit_simplepopup_duration_map       = array(
	'day'     => DAY_IN_SECONDS,
	'week'    => WEEK_IN_SECONDS,
	'month'   => MONTH_IN_SECONDS,
	'year'    => YEAR_IN_SECONDS,
	'forever' => 0, // 0 = never expires.
);
$gazzit_simplepopup_show_once_seconds  = isset( $gazzit_simplepopup_duration_map[ $gazzit_simplepopup_show_once_duration ] )
		? $gazzit_simplepopup_duration_map[ $gazzit_simplepopup_show_once_duration ]
		: MONTH_IN_SECONDS;

// Per-popup front-end settings, read by public_global.js from the
// data-gsp-settings attribute. Kept on the element itself (instead of a
// separate script) so it travels with the markup in every context,
// including Elementor's AJAX widget re-render.
$gazzit_simplepopup_settings = array(
	'appearDelay'      => (string) absint( $gazzit_simplepopup_delay_value ),
	'splashClose'      => '1' === (string) $gazzit_simplepopup_splash_close_value ? '1' : '0',
	'isEditorPreview'  => $gazzit_simplepopup_is_editor_preview,
	'showOnce'         => $gazzit_simplepopup_show_once,
	'showOnceDuration' => absint( $gazzit_simplepopup_show_once_seconds ),
	'autoShow'         => $gazzit_simplepopup_auto_show,
	'positionMode'     => $gazzit_simplepopup_layout['mode'],
	'offsetTop'        => absint( $gazzit_simplepopup_layout['offsets']['top'] ),
);

$gazzit_simplepopup_title = get_the_title( $this->post );

// Preset/dynamic CSS goes through the enqueue system when possible; the
// helper returns a <style> tag only where that can't print anymore.
echo $gazzit_simplepopup_style_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS stripped of tags in gazzit_simplepopupInlineCss().
echo gazzit_simplepopupInlineCss( $gazzit_simplepopup_dynamic_css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS stripped of tags in the helper.
?>
<div class="gazzit_simplepopup gazzit_simplepopup_<?php echo esc_attr( $gazzit_simplepopup_id ); ?> <?php echo esc_attr( $gazzit_simplepopup_layout_class ); ?> <?php echo esc_attr( $gazzit_simplepopup_style_class ); ?> <?php echo esc_attr( $gazzit_simplepopup_custom_class ); ?>"
	rel="<?php echo esc_attr( $gazzit_simplepopup_id ); ?>"
	data-gsp-settings="<?php echo esc_attr( wp_json_encode( $gazzit_simplepopup_settings ) ); ?>"
	style="display: none"
>
	<div class="splash" aria-hidden="true"></div>
	<div class="popup" role="dialog" aria-modal="<?php echo 'hide' === $gazzit_simplepopup_layout['overlay'] ? 'false' : 'true'; ?>" tabindex="-1"
	<?php
	if ( '' !== $gazzit_simplepopup_title ) :
		?>
		aria-label="<?php echo esc_attr( wp_strip_all_tags( $gazzit_simplepopup_title ) ); ?>"<?php endif; ?>>
		<button type="button" class="close" aria-label="<?php esc_attr_e( 'Close popup', 'gazzit-simple-popup-everywhere' ); ?>">
			<?php
			if ( 'icon' === $gazzit_simplepopup_close_type ) {
				$gazzit_simplepopup_close_icons = gazzit_simplepopupGetCloseIcons();
				if ( $gazzit_simplepopup_close_icon && isset( $gazzit_simplepopup_close_icons[ $gazzit_simplepopup_close_icon ] ) ) {
					echo gazzit_simplepopupKsesSvg( $gazzit_simplepopup_close_icons[ $gazzit_simplepopup_close_icon ]['svg'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with wp_kses() in the helper.
				} elseif ( ! empty( $gazzit_simplepopup_close_icons ) ) {
					$gazzit_simplepopup_first_icon = reset( $gazzit_simplepopup_close_icons );
					echo gazzit_simplepopupKsesSvg( $gazzit_simplepopup_first_icon['svg'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with wp_kses() in the helper.
				} else {
					esc_html_e( 'Close', 'gazzit-simple-popup-everywhere' );
				}
			} else {
				echo esc_html( $gazzit_simplepopup_close_text ? $gazzit_simplepopup_close_text : __( 'Close', 'gazzit-simple-popup-everywhere' ) );
			}
			?>
		</button>

		<div class="gsp-body">
		<?php
		if ( $gazzit_simplepopup_is_elementor ) {
			// get_builder_content() enqueues this popup's CSS with
			// 'elementor-frontend' as a dependency; make sure it's registered
			// when rendering from Elementor's AJAX widget preview.
			if ( ! wp_style_is( 'elementor-frontend', 'registered' ) ) {
				\Elementor\Plugin::$instance->frontend->register_styles();
			}
			// Print this popup's own Elementor CSS ourselves, since the
			// popup is rendered inside another page.
			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				$gazzit_simplepopup_post_css_file = \Elementor\Core\Files\CSS\Post::create( $gazzit_simplepopup_id );
				echo gazzit_simplepopupInlineCss( (string) $gazzit_simplepopup_post_css_file->get_content() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS stripped of tags in the helper.
			}
			// Elementor escapes its own widget output; running it through
			// wp_kses_post() would strip forms, inputs, iframes and SVGs.
			echo \Elementor\Plugin::$instance->frontend->get_builder_content( $gazzit_simplepopup_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output generated and escaped by Elementor.
		} else {
			// Rendered like the_content (blocks, shortcodes, embeds). Saved
			// content is already filtered by core on save for users without
			// the unfiltered_html capability.
			echo gazzit_simplepopupRenderContent( $this->post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Post content, rendered the same way as the_content().
		}
		?>
		</div>
	</div>
</div>
