<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$gazzit_simplepopup_id = $this->post->ID;
$gazzit_simplepopup_css_class = $gazzit_simplepopup_id == 27 ? 'popup_style_1' : '';
$gazzit_simplepopup_custom_class = get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_class', true );

if ( gazzit_simplepopupIsElementorActive() && \Elementor\Plugin::$instance->documents->get( $gazzit_simplepopup_id )->is_built_with_elementor() ) {
    $gazzit_simplepopup_page_settings_manager = \Elementor\Core\Settings\Manager::get_settings_managers( 'page' );
    $gazzit_simplepopup_page_settings_model   = $gazzit_simplepopup_page_settings_manager->get_model( $gazzit_simplepopup_id );

    $gazzit_simplepopup_background_curtain      = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_background_curtain' );
    $gazzit_simplepopup_background              = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_background' );
    $gazzit_simplepopup_width_settings          = $gazzit_simplepopup_page_settings_model->get_settings( 'gazzit_simplepopup_width' );
    $gazzit_simplepopup_width                   = $gazzit_simplepopup_width_settings ? $gazzit_simplepopup_width_settings['size'] . $gazzit_simplepopup_width_settings['unit'] : false;

    $gazzit_simplepopup_dynamic_css = '';

    if ( ! empty( $gazzit_simplepopup_background_curtain ) ) {
        $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .splash { background-color: " . esc_attr( $gazzit_simplepopup_background_curtain ) . "; }";
    }
    if ( ! empty( $gazzit_simplepopup_background ) ) {
        $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { background-color: " . esc_attr( $gazzit_simplepopup_background ) . "; }";
    }
    if ( $gazzit_simplepopup_width ) {
        $gazzit_simplepopup_dynamic_css .= ".gazzit_simplepopup_{$gazzit_simplepopup_id} .popup { width: " . esc_attr( $gazzit_simplepopup_width ) . "; }";
    }
    if ( ! empty( $gazzit_simplepopup_dynamic_css ) ) {
        wp_add_inline_style( $this->fileNameToKey('public_global.css'), $gazzit_simplepopup_dynamic_css );
    }
}

$gazzit_simplepopup_script_data = sprintf(
        "
        if (typeof simplePopupSettingsGlobal === 'undefined') { var simplePopupSettingsGlobal = {}; }
        simplePopupSettingsGlobal[%d] = {
            'closeClass' : 'close',
            'closeOnce' : true,
            'appearDelay' : '%s',
            'splashClose' : '%s'
        };
        ",
        absint( $gazzit_simplepopup_id ),
        esc_js( get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_delay', true ) ),
        esc_js( get_post_meta( $gazzit_simplepopup_id, 'settings_gazzit_simplepopup_splash_close', true ) )
);

wp_add_inline_script( $this->fileNameToKey('public_global.js'), $gazzit_simplepopup_script_data, 'before' );
?>
<div class="gazzit_simplepopup gazzit_simplepopup_<?php echo esc_attr( $gazzit_simplepopup_id ); ?> <?php echo esc_attr( $gazzit_simplepopup_css_class ); ?> <?php echo esc_attr( $gazzit_simplepopup_custom_class ); ?>"
     rel="<?php echo esc_attr( $gazzit_simplepopup_id ); ?>"
     style="display: none"
>
    <div class="splash"></div>
    <div class="popup">
        <div class="close"><?php esc_html_e( 'Close', 'gazzit-simple-popup-everywhere' ); ?></div>

        <?php
        if ( gazzit_simplepopupIsElementorActive() && \Elementor\Plugin::$instance->documents->get( $gazzit_simplepopup_id )->is_built_with_elementor() ) {
            echo wp_kses_post(\Elementor\Plugin::$instance->frontend->get_builder_content( $gazzit_simplepopup_id ));
        } else {
            echo wp_kses_post( $this->post->post_content );
        }
        ?>
    </div>
</div>