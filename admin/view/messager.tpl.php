<?php
if (!defined('ABSPATH')) exit;

if (isset($this->errors) && $this->errors) {
    ?>

    <div id="errormessage" class="error">
        <h1><?php echo esc_html(__('Errors', 'gazzit-simple-popup-everywhere')) ?>:</h1>
        <div class="clear">&nbsp;</div>
        <ul style="color: red">
            <?php
            foreach ($this->errors as $gazzit_simplepopup_error) {
                echo '<li>' . esc_html($gazzit_simplepopup_error) . '</li>';
            }
            ?>
        </ul>
    </div>
    <?php
}
?>
<?php
if (isset($this->messages) && $this->messages) {
    ?>
    <div>
    <div id="message" class="notice notice-info">
        <h1><?php echo esc_html(__('Messages', 'gazzit-simple-popup-everywhere')); ?>:</h1>
        <div class="clear">&nbsp;</div>
        <ul style="color: blue">
            <?php
            foreach ($this->messages as $gazzit_simplepopup_message) {
                echo '<li>' . esc_html($gazzit_simplepopup_message) . '</li>';
            }
            ?>
        </ul>
    </div>
    <?php
}
?>