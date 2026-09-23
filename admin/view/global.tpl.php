<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="gazzit_simplepopup gazzit_simplepopup_main">
    <h1 class="wp-heading-inline"><?php esc_html_e('Simple Popups', 'gazzit-simple-popup-everywhere');?></h1>

    <hr class="wp-header-end">

    <?php echo wp_kses_post($this->render('messager.tpl.php'))?>

    <div class="gazzit_simplepopup_content">
        <?php echo wp_kses_post($this->_global_content);?>
    </div>
</div>