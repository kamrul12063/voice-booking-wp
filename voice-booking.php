<?php
/**
 * Plugin Name:       Voice Booking
 * Description:       Appointment backend for an AI voice receptionist: services, opening hours, day view, and a REST API the voice agent calls to check, book and cancel.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Kamrul Hasan
 * License:           GPL-2.0-or-later
 * Text Domain:       voice-booking
 *
 * @package VoiceBooking
 */

defined( 'ABSPATH' ) || exit;

define( 'VBK_VERSION', '1.0.0' );
define( 'VBK_DIR', plugin_dir_path( __FILE__ ) );
define( 'VBK_URL', plugin_dir_url( __FILE__ ) );

require_once VBK_DIR . 'includes/class-logic.php';
require_once VBK_DIR . 'includes/class-store.php';
require_once VBK_DIR . 'includes/class-rest.php';
require_once VBK_DIR . 'includes/class-admin.php';

register_activation_hook(
	__FILE__,
	function () {
		\VBK\Store::install();
		$s = get_option( 'vbk_settings', array() );
		if ( empty( $s['api_key'] ) ) {
			$s['api_key'] = wp_generate_password( 32, false );
			update_option( 'vbk_settings', $s );
		}
	}
);

add_action( 'rest_api_init', array( '\VBK\Rest', 'register' ) );
if ( is_admin() ) {
	\VBK\Admin::init();
}
