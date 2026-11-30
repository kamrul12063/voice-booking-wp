<?php
/**
 * Tables, settings and booking operations used by REST and admin.
 *
 * @package VoiceBooking
 */

namespace VBK;

defined( 'ABSPATH' ) || exit;

class Store {

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'vbk_' . $name;
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$s = self::t( 'services' );
		$a = self::t( 'appointments' );
		dbDelta(
			"CREATE TABLE $s (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(80) NOT NULL,
				minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
				price DECIMAL(10,2) NOT NULL DEFAULT 0,
				active TINYINT(1) NOT NULL DEFAULT 1,
				PRIMARY KEY  (id),
				UNIQUE KEY name (name)
			) $c;"
		);
		dbDelta(
			"CREATE TABLE $a (
				ref VARCHAR(8) NOT NULL,
				name VARCHAR(100) NOT NULL,
				phone VARCHAR(11) NOT NULL,
				service VARCHAR(80) NOT NULL,
				start_at DATETIME NOT NULL,
				end_at DATETIME NOT NULL,
				status VARCHAR(12) NOT NULL DEFAULT 'booked',
				source VARCHAR(12) NOT NULL DEFAULT 'voice',
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (ref),
				KEY start_at (start_at),
				KEY phone (phone)
			) $c;"
		);
		if ( ! $wpdb->get_var( "SELECT COUNT(*) FROM $s" ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( array( array( 'consultation', 30 ), array( 'repair check', 60 ), array( 'follow-up', 30 ) ) as $row ) {
				$wpdb->insert( $s, array( 'name' => $row[0], 'minutes' => $row[1] ) );
			}
		}
	}

	public static function settings() {
		return wp_parse_args(
			get_option( 'vbk_settings', array() ),
			array(
				'business' => get_bloginfo( 'name' ),
				'open'     => '10:00',
				'close'    => '19:00',
				'slot'     => 30,
				'closed'   => array( 5 ),
				'api_key'  => '',
			)
		);
	}

	public static function logic() {
		return new Logic( self::settings() );
	}

	public static function now() {
		return new \DateTimeImmutable( 'now', wp_timezone() );
	}

	public static function services( $only_active = true ) {
		global $wpdb;
		$s     = self::t( 'services' );
		$where = $only_active ? 'WHERE active = 1' : '';
		return $wpdb->get_results( "SELECT * FROM $s $where ORDER BY name", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function service_minutes( $name ) {
		foreach ( self::services() as $s ) {
			if ( strtolower( $s['name'] ) === strtolower( trim( $name ) ) ) {
				return (int) $s['minutes'];
			}
		}
		$names = implode( ', ', wp_list_pluck( self::services(), 'name' ) );
		throw new BookingError( "We offer: $names. Which one do you need?" );
	}

	private static function busy( $day ) {
		global $wpdb;
		$a    = self::t( 'appointments' );
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT start_at, end_at FROM $a WHERE status = 'booked' AND DATE(start_at) = %s", $day ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$tz   = wp_timezone();
		return array_map(
			function ( $r ) use ( $tz ) {
				return array( new \DateTimeImmutable( $r['start_at'], $tz ), new \DateTimeImmutable( $r['end_at'], $tz ) );
			},
			$rows
		);
	}

	public static function available( $day, $service ) {
		return self::logic()->slots( $day, self::service_minutes( $service ), self::busy( $day ), self::now() );
	}

	/**
	 * Times are stored in the site's local time (like WP post dates).
	 */
	public static function book( $name, $phone, $service, $day, $time, $source = 'voice' ) {
		global $wpdb;
		$name = sanitize_text_field( $name );
		if ( '' === $name ) {
			throw new BookingError( 'May I have your name, please?' );
		}
		$phone   = Logic::normalize_phone( $phone );
		$minutes = self::service_minutes( $service );
		if ( ! in_array( $time, self::available( $day, $service ), true ) ) {
			throw new BookingError( "$time on $day is not available. Shall I suggest other times?" );
		}
		$start = new \DateTimeImmutable( "$day $time", wp_timezone() );
		$ref   = Logic::new_ref();
		$wpdb->insert(
			self::t( 'appointments' ),
			array(
				'ref'        => $ref,
				'name'       => $name,
				'phone'      => $phone,
				'service'    => strtolower( $service ),
				'start_at'   => $start->format( 'Y-m-d H:i:s' ),
				'end_at'     => $start->modify( "+$minutes minutes" )->format( 'Y-m-d H:i:s' ),
				'source'     => $source,
				'created_at' => self::now()->format( 'Y-m-d H:i:s' ),
			)
		);
		do_action( 'vbk_booked', $ref );
		return $ref;
	}

	public static function find( $phone ) {
		global $wpdb;
		$a = self::t( 'appointments' );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ref, name, service, start_at FROM $a WHERE phone = %s AND status = 'booked' AND start_at >= %s ORDER BY start_at", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				Logic::normalize_phone( $phone ),
				self::now()->format( 'Y-m-d H:i:s' )
			),
			ARRAY_A
		);
	}

	public static function cancel( $ref, $phone = null ) {
		global $wpdb;
		$where = array(
			'ref'    => strtoupper( str_replace( ' ', '', $ref ) ),
			'status' => 'booked',
		);
		if ( null !== $phone ) {
			$where['phone'] = Logic::normalize_phone( $phone );
		}
		$n = $wpdb->update( self::t( 'appointments' ), array( 'status' => 'cancelled' ), $where );
		if ( ! $n ) {
			throw new BookingError( "I couldn't find a booking with that reference and phone number." );
		}
	}

	public static function list_for( $from, $to ) {
		global $wpdb;
		$a = self::t( 'appointments' );
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM $a WHERE start_at >= %s AND start_at < %s ORDER BY start_at", "$from 00:00:00", "$to 00:00:00" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
	}
}
