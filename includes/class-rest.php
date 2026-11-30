<?php
/**
 * REST API for the voice agent: /wp-json/voice-booking/v1/...
 * Auth: header X-Api-Key (Settings → API key). Admins may also use cookie + nonce.
 *
 * @package VoiceBooking
 */

namespace VBK;

defined( 'ABSPATH' ) || exit;

class Rest {

	const NS = 'voice-booking/v1';

	public static function register() {
		$routes = array(
			'/config'       => array( 'GET', 'config' ),
			'/availability' => array( 'GET', 'availability' ),
			'/appointments' => array( 'GET', 'find' ),
			'/book'         => array( 'POST', 'book' ),
			'/cancel'       => array( 'POST', 'cancel' ),
		);
		foreach ( $routes as $path => $r ) {
			register_rest_route(
				self::NS,
				$path,
				array(
					'methods'             => $r[0],
					'callback'            => array( __CLASS__, $r[1] ),
					'permission_callback' => array( __CLASS__, 'allowed' ),
				)
			);
		}
	}

	public static function allowed( \WP_REST_Request $req ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$key = Store::settings()['api_key'];
		return '' !== $key && hash_equals( $key, (string) $req->get_header( 'x-api-key' ) );
	}

	private static function wrap( callable $fn ) {
		try {
			return $fn();
		} catch ( BookingError $e ) {
			// Booking rule broken: 422 with a sentence the agent can read out.
			return new \WP_REST_Response( array( 'error' => $e->getMessage() ), 422 );
		}
	}

	public static function config() {
		$s = Store::settings();
		return array(
			'business' => $s['business'],
			'open'     => $s['open'],
			'close'    => $s['close'],
			'closed'   => array_map( 'intval', (array) $s['closed'] ),
			'services' => array_map(
				function ( $r ) {
					return array( 'name' => $r['name'], 'minutes' => (int) $r['minutes'], 'price' => (float) $r['price'] );
				},
				Store::services()
			),
			'now'      => Store::now()->format( 'Y-m-d H:i' ),
		);
	}

	public static function availability( \WP_REST_Request $req ) {
		return self::wrap(
			function () use ( $req ) {
				return array( 'slots' => Store::available( sanitize_text_field( $req['day'] ), sanitize_text_field( $req['service'] ) ) );
			}
		);
	}

	public static function find( \WP_REST_Request $req ) {
		return self::wrap(
			function () use ( $req ) {
				return array( 'appointments' => Store::find( sanitize_text_field( $req['phone'] ) ) );
			}
		);
	}

	public static function book( \WP_REST_Request $req ) {
		return self::wrap(
			function () use ( $req ) {
				$ref = Store::book(
					(string) $req['name'],
					(string) $req['phone'],
					sanitize_text_field( $req['service'] ),
					sanitize_text_field( $req['day'] ),
					sanitize_text_field( $req['time'] )
				);
				return array( 'ref' => $ref );
			}
		);
	}

	public static function cancel( \WP_REST_Request $req ) {
		return self::wrap(
			function () use ( $req ) {
				Store::cancel( sanitize_text_field( $req['ref'] ), (string) $req['phone'] );
				return array( 'ok' => true );
			}
		);
	}
}
