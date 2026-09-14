<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$gazzit_simplepopup_id = $this->post->ID;
$gazzit_simplepopup_css_class = $gazzit_simplepopup_id == 27 ? 'popup_style_1' : '';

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

$gazzit_simplepopup_close_type = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_type', true );
$gazzit_simplepopup_close_type = $gazzit_simplepopup_close_type ? $gazzit_simplepopup_close_type : 'text';
$gazzit_simplepopup_close_text = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_text', true );
$gazzit_simplepopup_close_icon = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_close_icon', true );

$gazzit_simplepopup_style_slug  = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_style', true );
$gazzit_simplepopup_style_class = '';
$gazzit_simplepopup_style_css   = '';

if ( $gazzit_simplepopup_style_slug ) {
    $gazzit_simplepopup_style_presets = gazzit_simplepopupGetStylePresets();
    if ( isset( $gazzit_simplepopup_style_presets[ $gazzit_simplepopup_style_slug ] ) ) {
        $gazzit_simplepopup_style_class = 'popup-style-' . sanitize_html_class( $gazzit_simplepopup_style_slug );
        $gazzit_simplepopup_style_file  = $gazzit_simplepopup_style_presets[ $gazzit_simplepopup_style_slug ]['path'];
        if ( file_exists( $gazzit_simplepopup_style_file ) ) {
            $gazzit_simplepopup_style_css = (string) file_get_contents( $gazzit_simplepopup_style_file );
        }
    }
}

$gazzit_simplepopup_dynamic_css = '';

if ( gazzit_simplepopupIsElementorActive() && \Elementor\Plugin::$instance->documents->get( $gazzit_simplepopup_id )->is_built_with_elementor() ) {
    $gazzit_simplepopup_page_settings_manager = \Elementor\Core\Settings\Manager::get_settings_managers( 'page' );
    $gazzit_simplepopup_page_settings_model   = $gazzit_simplepopup_page_settings_manager->get_model( $gazzit_simplepopup_id );

    $gazzit_simplepopup_background_curtain = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_background_curtain' );
    $gazzit_simplepopup_background         = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_background' );
    $gazzit_simplepopup_width_settings     = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_width' );
    $gazzit_simplepopup_width              = $gazzit_simplepopup_width_settings && '' !== $gazzit_simplepopup_width_settings['size']
            ? $gazzit_simplepopup_width_settings['size'] . $gazzit_simplepopup_width_settings['unit']
            : '';
    // Margin/padding weren't previously read here at all - their "selectors"
    // only ever styled Elementor's own editing canvas, never the real popup.
    $gazzit_simplepopup_margin  = gazzit_simplepopupDimensionsToCss( $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_margin' ) );
    $gazzit_simplepopup_padding = gazzit_simplepopupDimensionsToCss( $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_padding' ) );
} else {
    $gazzit_simplepopup_background_curtain = '';
    $gazzit_simplepopup_background         = '';
    $gazzit_simplepopup_width              = '';
    $gazzit_simplepopup_margin             = '';
    $gazzit_simplepopup_padding            = '';
}

// As with class/delay/splash_close above: an override (e.g. from the widget)
// wins over the popup's own saved value; otherwise fall back to it.
$gazzit_simplepopup_effective_curtain    = ! empty( $gazzit_simplepopup_overrides['background_curtain'] ) ? $gazzit_simplepopup_overrides['background_curtain'] : $gazzit_simplepopup_background_curtain;
$gazzit_simplepopup_effective_background = ! empty( $gazzit_simplepopup_overrides['background'] ) ? $gazzit_simplepopup_overrides['background'] : $gazzit_simplepopup_background;
$gazzit_simplepopup_effective_width      = ! empty( $gazzit_simplepopup_overrides['width'] ) ? $gazzit_simplepopup_overrides['width'] : $gazzit_simplepopup_width;
$gazzit_simplepopup_effective_margin     = ! empty( $gazzit_simplepopup_overrides['margin'] ) ? $gazzit_simplepopup_overrides['margin'] : $gazzit_simplepopup_margin;
$gazzit_simplepopup_effective_padding    = ! empty( $gazzit_simplepopup_overrides['padding'] ) ? $gazzit_simplepopup_overrides['padding'] : $gazzit_simplepopup_padding;

if ( ! empty( $gazzit_simplepopup_effective_curtain ) ) {
    $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .splash { background-color: " . esc_attr( $gazzit_simplepopup_effective_curtain ) . "; }";
}
if ( ! empty( $gazzit_simplepopup_effective_background ) ) {
    $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { background-color: " . esc_attr( $gazzit_simplepopup_effective_background ) . "; }";
}
if ( ! empty( $gazzit_simplepopup_effective_width ) ) {
    $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { width: " . esc_attr( $gazzit_simplepopup_effective_width ) . "; }";
}
if ( ! empty( $gazzit_simplepopup_effective_margin ) ) {
    $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { margin: " . esc_attr( $gazzit_simplepopup_effective_margin ) . "; }";
}
if ( ! empty( $gazzit_simplepopup_effective_padding ) ) {
    $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { padding: " . esc_attr( $gazzit_simplepopup_effective_padding ) . "; }";
}
// Inside the Elementor editor (or its preview mode), the popup shouldn't
// auto-appear on load via its normal appearDelay timer - it should only
// show when explicitly triggered (selecting the "Simple Popup" widget's
// panel calls window.gazzitSimplePopupShow(), see elementor-editor.js).
// Same checks as abstractPublic::isElemetorPreview(), inlined here since
// this template only has access to the View object, not that method.
$gazzit_simplepopup_is_editor_preview = gazzit_simplepopupIsElementorActive() && (
                \Elementor\Plugin::$instance->editor->is_edit_mode()
                || \Elementor\Plugin::$instance->preview->is_preview_mode()
        );

$gazzit_simplepopup_script_data = sprintf(
        "
        if (typeof simplePopupSettingsGlobal === 'undefined') { var simplePopupSettingsGlobal = {}; }
        simplePopupSettingsGlobal[%d] = {
            'closeClass' : 'close',
            'closeOnce' : true,
            'appearDelay' : '%s',
            'splashClose' : '%s',
            'isEditorPreview' : %s
        };
        ",
        absint( $gazzit_simplepopup_id ),
        esc_js( $gazzit_simplepopup_delay_value ),
        esc_js( $gazzit_simplepopup_splash_close_value ),
        $gazzit_simplepopup_is_editor_preview ? 'true' : 'false'
);
?>
<?php if ( ! empty( $gazzit_simplepopup_style_css ) ) : ?>
    <style><?php echo $gazzit_simplepopup_style_css; ?></style>
<?php endif; ?>
<?php if ( ! empty( $gazzit_simplepopup_dynamic_css ) ) : ?>
    <style><?php echo $gazzit_simplepopup_dynamic_css; ?></style>
<?php endif; ?>
<script>
    <?php echo $gazzit_simplepopup_script_data; ?>
</script>
<?php
// The preset <style>, dynamic <style> and settings <script> above are all
// embedded directly in this markup - NOT via wp_add_inline_script()/
// wp_add_inline_style() - because this template can be rendered from inside
// Elementor's render_widget AJAX call (used to live-update the "Simple
// Popup" widget's preview whenever a panel setting changes). That request
// returns a raw HTML fragment and never triggers wp_head()/wp_footer(), so
// anything attached via wp_add_inline_* would silently never be printed at
// all in that context. Embedding it in the fragment itself guarantees it
// travels along no matter how or when this markup ends up in the page.
?>
<div class="gazzit_simplepopup gazzit_simplepopup_<?php echo esc_attr( $gazzit_simplepopup_id ); ?> <?php echo esc_attr( $gazzit_simplepopup_css_class ); ?> <?php echo esc_attr( $gazzit_simplepopup_style_class ); ?> <?php echo esc_attr( $gazzit_simplepopup_custom_class ); ?>"
     rel="<?php echo esc_attr( $gazzit_simplepopup_id ); ?>"
     style="display: none"
>
    <div class="splash"></div>
    <div class="popup">
        <div class="close">
            <?php
            if ( 'icon' === $gazzit_simplepopup_close_type ) {
                $gazzit_simplepopup_close_icons = gazzit_simplepopupGetCloseIcons();
                if ( $gazzit_simplepopup_close_icon && isset( $gazzit_simplepopup_close_icons[ $gazzit_simplepopup_close_icon ] ) ) {
                    // Trusted, plugin-defined inline SVG markup (optionally
                    // extended via the gazzit_simplepopup_close_icons filter) -
                    // not user-supplied content, so it's fine to echo raw.
                    echo $gazzit_simplepopup_close_icons[ $gazzit_simplepopup_close_icon ]['svg'];
                } elseif ( ! empty( $gazzit_simplepopup_close_icons ) ) {
                    $gazzit_simplepopup_first_icon = reset( $gazzit_simplepopup_close_icons );
                    echo $gazzit_simplepopup_first_icon['svg'];
                } else {
                    esc_html_e( 'Close', 'gazzit-simple-popup-everywhere' );
                }
            } else {
                echo esc_html( $gazzit_simplepopup_close_text ? $gazzit_simplepopup_close_text : __( 'Close', 'gazzit-simple-popup-everywhere' ) );
            }
            ?>
        </div>

        <?php
        $gazzit_simplepopup_elementor_css = '';
        if ( gazzit_simplepopupIsElementorActive() && \Elementor\Plugin::$instance->documents->get( $gazzit_simplepopup_id )->is_built_with_elementor() ) {
            // get_builder_content() makes Elementor enqueue this popup's own
            // CSS file with 'elementor-frontend' as a dependency. When this
            // runs from inside Elementor's editor - e.g. via its
            // render_widget AJAX call - the normal wp_enqueue_scripts
            // sequence that registers 'elementor-frontend' hasn't necessarily
            // run yet, which trips a "dependencies that are not registered"
            // _doing_it_wrong notice. Registering the style first (a no-op if
            // already registered) avoids that.
            if ( ! wp_style_is( 'elementor-frontend', 'registered' ) ) {
                \Elementor\Plugin::$instance->frontend->register_styles();
            }
            // Get this popup's own CSS as a plain string (generating the file
            // first if it's missing/stale) and print it ourselves via a
            // literal <style> tag further down - NOT through Elementor's own
            // $with_css=true embedding, since that wraps it in a <style> tag
            // INSIDE the string we then have to pass through wp_kses_post()
            // for the actual content, and wp_kses_post() strips <style> tags
            // (not in its allowed list) while leaving the raw CSS text behind
            // - which is exactly the "raw CSS dumped as visible text" bug.
            if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
                $gazzit_simplepopup_post_css_file = \Elementor\Core\Files\CSS\Post::create( $gazzit_simplepopup_id );
                $gazzit_simplepopup_elementor_css = (string) $gazzit_simplepopup_post_css_file->get_content();
            }
            echo wp_kses_post(\Elementor\Plugin::$instance->frontend->get_builder_content( $gazzit_simplepopup_id ));
        } else {
            echo wp_kses_post( $this->post->post_content );
        }
        ?>
        <?php if ( ! empty( $gazzit_simplepopup_elementor_css ) ) : ?>
            <style><?php echo $gazzit_simplepopup_elementor_css; ?></style>
        <?php endif; ?>
    </div>
</div>