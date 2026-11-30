<?php
/**
 * @var array $items
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap vbk">
	<h1>Services</h1>
	<?php self::notice(); ?>
	<table class="widefat striped">
		<thead><tr><th>Name</th><th>Minutes</th><th>Price</th><th>Active</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $items as $s ) : ?>
			<tr><td colspan="5">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="vbk-form">
					<?php wp_nonce_field( 'vbk_service' ); ?>
					<input type="hidden" name="action" value="vbk_service">
					<input type="hidden" name="id" value="<?php echo esc_attr( $s['id'] ); ?>">
					<input type="text" name="name" value="<?php echo esc_attr( $s['name'] ); ?>">
					<input type="number" name="minutes" min="5" step="5" value="<?php echo esc_attr( $s['minutes'] ); ?>">
					<input type="number" name="price" min="0" step="1" value="<?php echo esc_attr( $s['price'] ); ?>">
					<label><input type="checkbox" name="active" value="1" <?php checked( $s['active'], 1 ); ?>> active</label>
					<button class="button">Save</button>
				</form>
			</td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<h2>Add service</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="vbk-form">
		<?php wp_nonce_field( 'vbk_service' ); ?>
		<input type="hidden" name="action" value="vbk_service">
		<input type="hidden" name="active" value="1">
		<input type="text" name="name" placeholder="e.g. eye test" required>
		<input type="number" name="minutes" min="5" step="5" value="30">
		<input type="number" name="price" min="0" step="1" placeholder="Price">
		<button class="button button-primary">Add</button>
	</form>
</div>
