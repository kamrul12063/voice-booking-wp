<?php
/**
 * Plain-PHP tests for booking rules:  php tests/test-logic.php
 */

define( 'VBK_TESTING', true );
require __DIR__ . '/../includes/class-logic.php';

use VBK\BookingError;
use VBK\Logic;

$fails = 0;
function check( $name, $cond ) {
	global $fails;
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $name . PHP_EOL;
	$fails += $cond ? 0 : 1;
}

$tz  = new DateTimeZone( 'Asia/Dhaka' );
$now = new DateTimeImmutable( '2026-12-01 09:30', $tz );        // Tuesday
$l   = new Logic( array( 'open' => '10:00', 'close' => '19:00', 'slot' => 30, 'closed' => array( 5 ) ) );

$s = $l->slots( '2026-12-01', 60, array(), $now );
check( '60-min slots run 10:00..18:00', '10:00' === $s[0] && '18:00' === end( $s ) );
check( 'closed on Friday', array() === $l->slots( '2026-12-04', 30, array(), $now ) );

$busy = array( array( new DateTimeImmutable( '2026-12-01 11:00', $tz ), new DateTimeImmutable( '2026-12-01 12:00', $tz ) ) );
$s    = $l->slots( '2026-12-01', 30, $busy, $now );
check( 'overlap removed', ! in_array( '11:00', $s, true ) && ! in_array( '11:30', $s, true ) && in_array( '12:00', $s, true ) );

$late = new DateTimeImmutable( '2026-12-01 15:10', $tz );
check( 'past times not offered', '15:30' === $l->slots( '2026-12-01', 30, array(), $late )[0] );

check( 'phone normalised', '01711000000' === Logic::normalize_phone( '+8801711-000000' ) );
$bad = false;
try {
	Logic::normalize_phone( '12345' );
} catch ( BookingError $e ) {
	$bad = true;
}
check( 'bad phone rejected', $bad );
check( 'reference format', (bool) preg_match( '/^A[0-9A-F]{4}$/', Logic::new_ref() ) );

exit( $fails ? 1 : 0 );
