<?php
/**
 * @package VoiceBooking
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}vbk_services, {$wpdb->prefix}vbk_appointments" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
delete_option( 'vbk_settings' );
