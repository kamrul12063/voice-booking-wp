<?php
defined( 'ABSPATH' ) || exit;
$s    = \VBK\Store::settings();
$days = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
?>
<div class="wrap vbk">
	<h1>Booking Settings</h1>
	<form method="post" action="options.php">
		<?php settings_fields( 'vbk_settings' ); ?>
		<table class="form-table">
			<tr><th>Business name</th><td><input type="text" class="regular-text" name="vbk_settings[business]" value="<?php echo esc_attr( $s['business'] ); ?>"></td></tr>
			<tr><th>Opening hours</th><td>
				<input type="time" name="vbk_settings[open]" value="<?php echo esc_attr( $s['open'] ); ?>"> to
				<input type="time" name="vbk_settings[close]" value="<?php echo esc_attr( $s['close'] ); ?>">
			</td></tr>
			<tr><th>Slot step (minutes)</th><td><input type="number" min="5" step="5" name="vbk_settings[slot]" value="<?php echo esc_attr( $s['slot'] ); ?>"></td></tr>
			<tr><th>Closed on</th><td>
				<?php foreach ( $days as $i => $d ) : ?>
					<label><input type="checkbox" name="vbk_settings[closed][]" value="<?php echo esc_attr( $i ); ?>" <?php checked( in_array( $i, array_map( 'intval', (array) $s['closed'] ), true ) ); ?>> <?php echo esc_html( $d ); ?></label>&nbsp;
				<?php endforeach; ?>
			</td></tr>
			<tr><th>API key</th><td>
				<input type="text" class="regular-text" name="vbk_settings[api_key]" value="<?php echo esc_attr( $s['api_key'] ); ?>">
				<p class="description">The voice agent sends this in the <code>X-Api-Key</code> header. Keep it secret.</p>
			</td></tr>
		</table>
		<?php submit_button(); ?>
	</form>
	<p>API base: <code><?php echo esc_html( rest_url( \VBK\Rest::NS ) ); ?></code> · Timezone: <?php echo esc_html( wp_timezone_string() ); ?> (Settings → General)</p>
</div>
