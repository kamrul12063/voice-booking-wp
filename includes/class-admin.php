<?php
/**
 * Admin: Appointments (day view), Services, Settings.
 *
 * @package VoiceBooking
 */

namespace VBK;

defined( 'ABSPATH' ) || exit;

class Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_vbk_cancel', array( __CLASS__, 'handle_cancel' ) );
		add_action( 'admin_post_vbk_book', array( __CLASS__, 'handle_book' ) );
		add_action( 'admin_post_vbk_service', array( __CLASS__, 'handle_service' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_menu_page( 'Appointments', 'Appointments', 'manage_options', 'vbk', array( __CLASS__, 'page_appointments' ), 'dashicons-calendar-alt', 27 );
		add_submenu_page( 'vbk', 'Appointments', 'Appointments', 'manage_options', 'vbk', array( __CLASS__, 'page_appointments' ) );
		add_submenu_page( 'vbk', 'Services', 'Services', 'manage_options', 'vbk-services', array( __CLASS__, 'page_services' ) );
		add_submenu_page( 'vbk', 'Settings', 'Settings', 'manage_options', 'vbk-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function assets( $hook ) {
		if ( false !== strpos( $hook, 'vbk' ) ) {
			wp_enqueue_style( 'vbk-admin', VBK_URL . 'assets/admin.css', array(), VBK_VERSION );
		}
	}

	private static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg = isset( $_GET['vbk_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['vbk_msg'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$err = isset( $_GET['vbk_err'] ) ? sanitize_text_field( wp_unslash( $_GET['vbk_err'] ) ) : '';
		if ( $msg ) {
			printf( '<div class="notice notice-success"><p>%s</p></div>', esc_html( $msg ) );
		}
		if ( $err ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $err ) );
		}
	}

	private static function back( $page, $key, $text ) {
		$args = array( 'page' => $page, $key => rawurlencode( $text ) );
		// Stay on the day the staff member was looking at.
		$day = isset( $_POST['day'] ) ? sanitize_text_field( wp_unslash( $_POST['day'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
			$args['day'] = $day;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function page_appointments() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$day   = isset( $_GET['day'] ) ? sanitize_text_field( wp_unslash( $_GET['day'] ) ) : Store::now()->format( 'Y-m-d' );
		$next  = ( new \DateTimeImmutable( $day ) )->modify( '+1 day' )->format( 'Y-m-d' );
		$rows  = Store::list_for( $day, $next );
		$items = Store::services();
		include VBK_DIR . 'admin/views/appointments.php';
	}

	public static function page_services() {
		$items = Store::services( false );
		include VBK_DIR . 'admin/views/services.php';
	}

	public static function page_settings() {
		include VBK_DIR . 'admin/views/settings.php';
	}

	public static function register_settings() {
		register_setting(
			'vbk_settings',
			'vbk_settings',
			array(
				'sanitize_callback' => function ( $in ) {
					$time = function ( $v, $d ) {
						return preg_match( '/^\d{2}:\d{2}$/', (string) $v ) ? $v : $d;
					};
					return array(
						'business' => sanitize_text_field( $in['business'] ?? '' ),
						'open'     => $time( $in['open'] ?? '', '10:00' ),
						'close'    => $time( $in['close'] ?? '', '19:00' ),
						'slot'     => max( 5, (int) ( $in['slot'] ?? 30 ) ),
						'closed'   => array_map( 'intval', (array) ( $in['closed'] ?? array() ) ),
						'api_key'  => sanitize_text_field( $in['api_key'] ?? '' ),
					);
				},
			)
		);
	}

	public static function handle_cancel() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'vbk_cancel' );
		try {
			Store::cancel( sanitize_text_field( wp_unslash( $_POST['ref'] ?? '' ) ) );
			self::back( 'vbk', 'vbk_msg', 'Appointment cancelled.' );
		} catch ( BookingError $e ) {
			self::back( 'vbk', 'vbk_err', $e->getMessage() );
		}
	}

	public static function handle_book() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'vbk_book' );
		$p = wp_unslash( $_POST );
		try {
			$ref = Store::book( $p['name'] ?? '', $p['phone'] ?? '', sanitize_text_field( $p['service'] ?? '' ), sanitize_text_field( $p['day'] ?? '' ), sanitize_text_field( $p['time'] ?? '' ), 'staff' );
			self::back( 'vbk', 'vbk_msg', "Booked. Reference $ref." );
		} catch ( BookingError $e ) {
			self::back( 'vbk', 'vbk_err', $e->getMessage() );
		}
	}

	public static function handle_service() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'vbk_service' );
		$p    = wp_unslash( $_POST );
		$data = array(
			'name'    => strtolower( sanitize_text_field( $p['name'] ?? '' ) ),
			'minutes' => max( 5, absint( $p['minutes'] ?? 30 ) ),
			'price'   => max( 0, (float) ( $p['price'] ?? 0 ) ),
			'active'  => empty( $p['active'] ) ? 0 : 1,
		);
		if ( '' === $data['name'] ) {
			self::back( 'vbk-services', 'vbk_err', 'Service name is required.' );
		}
		$id = absint( $p['id'] ?? 0 );
		if ( $id ) {
			$wpdb->update( Store::t( 'services' ), $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( Store::t( 'services' ), $data );
		}
		self::back( 'vbk-services', 'vbk_msg', 'Service saved.' );
	}
}
