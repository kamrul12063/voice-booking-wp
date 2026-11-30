<?php
/**
 * Pure booking rules (no WordPress calls, unit tested).
 *
 * @package VoiceBooking
 */

namespace VBK;

defined( 'ABSPATH' ) || defined( 'VBK_TESTING' ) || exit;

class BookingError extends \Exception {}

class Logic {

	/** @var array open (H:i), close (H:i), slot (min), closed (weekday numbers 0=Sun..6=Sat) */
	private $cfg;

	public function __construct( array $cfg ) {
		$this->cfg = array_merge(
			array(
				'open'   => '10:00',
				'close'  => '19:00',
				'slot'   => 30,
				'closed' => array( 5 ),
			),
			$cfg
		);
	}

	public static function normalize_phone( $phone ) {
		$digits = preg_replace( '/[^\d+]/', '', (string) $phone );
		if ( ! preg_match( '/^(?:\+?88)?01[3-9]\d{8}$/', $digits ) ) {
			throw new BookingError( "That phone number doesn't look right. Please say the 11-digit mobile number." );
		}
		return substr( $digits, -11 );
	}

	/**
	 * Free start times.
	 *
	 * @param string             $day      Y-m-d.
	 * @param int                $minutes  service duration.
	 * @param array              $busy     list of [start, end] as DateTimeImmutable.
	 * @param \DateTimeImmutable $now      current time in the business timezone.
	 * @return string[] H:i
	 */
	public function slots( $day, $minutes, array $busy, \DateTimeImmutable $now ) {
		$tz    = $now->getTimezone();
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d', $day, $tz );
		if ( ! $date ) {
			throw new BookingError( 'Please tell me the date again.' );
		}
		if ( in_array( (int) $date->format( 'w' ), array_map( 'intval', $this->cfg['closed'] ), true ) ) {
			return array();
		}
		$slot  = new \DateTimeImmutable( "$day {$this->cfg['open']}", $tz );
		$close = new \DateTimeImmutable( "$day {$this->cfg['close']}", $tz );
		$step  = new \DateInterval( 'PT' . (int) $this->cfg['slot'] . 'M' );
		$dur   = new \DateInterval( 'PT' . (int) $minutes . 'M' );
		$out   = array();
		while ( $slot->add( $dur ) <= $close ) {
			$end  = $slot->add( $dur );
			$free = $slot > $now;
			foreach ( $busy as $b ) {
				if ( $slot < $b[1] && $end > $b[0] ) {
					$free = false;
					break;
				}
			}
			if ( $free ) {
				$out[] = $slot->format( 'H:i' );
			}
			$slot = $slot->add( $step );
		}
		return $out;
	}

	public static function new_ref() {
		return 'A' . strtoupper( bin2hex( random_bytes( 2 ) ) );
	}
}
