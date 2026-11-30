<?php
/**
 * @var string $day
 * @var array  $rows
 * @var array  $items services
 */
defined( 'ABSPATH' ) || exit;
$prev = ( new DateTimeImmutable( $day ) )->modify( '-1 day' )->format( 'Y-m-d' );
?>
<div class="wrap vbk">
	<h1>📞 Appointments</h1>
	<?php self::notice(); ?>
	<div class="vbk-bar">
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=vbk&day=' . $prev ) ); ?>">‹</a>
		<form method="get"><input type="hidden" name="page" value="vbk"><input type="date" name="day" value="<?php echo esc_attr( $day ); ?>" onchange="this.form.submit()"></form>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=vbk&day=' . $next ) ); ?>">›</a>
		<span class="vbk-count"><?php echo esc_html( count( wp_list_filter( $rows, array( 'status' => 'booked' ) ) ) ); ?> booked</span>
	</div>
	<table class="widefat striped">
		<thead><tr><th>Time</th><th>Name</th><th>Phone</th><th>Service</th><th>Ref</th><th>Source</th><th>Status</th><th></th></tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="8">No appointments on this day.</td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : ?>
			<tr class="vbk-<?php echo esc_attr( $r['status'] ); ?>">
				<td><?php echo esc_html( substr( $r['start_at'], 11, 5 ) . '–' . substr( $r['end_at'], 11, 5 ) ); ?></td>
				<td><?php echo esc_html( $r['name'] ); ?></td>
				<td><?php echo esc_html( $r['phone'] ); ?></td>
				<td><?php echo esc_html( $r['service'] ); ?></td>
				<td><code><?php echo esc_html( $r['ref'] ); ?></code></td>
				<td><?php echo esc_html( $r['source'] ); ?></td>
				<td><?php echo esc_html( $r['status'] ); ?></td>
				<td>
				<?php if ( 'booked' === $r['status'] ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'vbk_cancel' ); ?>
						<input type="hidden" name="action" value="vbk_cancel">
						<input type="hidden" name="ref" value="<?php echo esc_attr( $r['ref'] ); ?>">
						<input type="hidden" name="day" value="<?php echo esc_attr( $day ); ?>">
						<button class="button-link-delete">Cancel</button>
					</form>
				<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<h2>Add a booking (phone / walk-in)</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="vbk-form">
		<?php wp_nonce_field( 'vbk_book' ); ?>
		<input type="hidden" name="action" value="vbk_book">
		<input type="text" name="name" placeholder="Name" required>
		<input type="tel" name="phone" placeholder="01XXXXXXXXX" required>
		<select name="service">
			<?php foreach ( $items as $s ) : ?>
				<option value="<?php echo esc_attr( $s['name'] ); ?>"><?php echo esc_html( $s['name'] . ' (' . $s['minutes'] . ' min)' ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="date" name="day" value="<?php echo esc_attr( $day ); ?>" required>
		<input type="time" name="time" step="300" required>
		<button class="button button-primary">Book</button>
	</form>
</div>
