<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<h2><?php echo esc_html_e('Settings', 'gazzit-simple-popup-everywhere') ?> : </h2>
<form method='post' action="<?php echo esc_url($this->url) ?>">

	<div class="w49p">
		<table class="widefat">
			<thead>
			<tr>
				<th class="row-title" colspan="2"><?php echo esc_html_e('Global popup settings', 'gazzit-simple-popup-everywhere') ?></th>
			</tr>
			</thead>



		</table>
	</div>
	<div class="w49p">

	</div>
	<div class="clear"></div>
    <?php submit_button(__('Save', 'gazzit-simple-popup-everywhere')); ?>

</form>