<?php
/**
 * Business hours evaluation.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether a weekly schedule is open at a given moment.
 *
 * Each day has an "enabled" flag plus "open" and "close" times (HH:MM,
 * 24-hour clock, in the site's timezone):
 * - open < close: open from "open" until just before "close".
 * - open > close: the shift runs past midnight into the next day
 *   (e.g. 18:00-02:00).
 * - open = close: open the whole day.
 *
 * The current time is always passed in, which keeps the class
 * deterministic and free of WordPress calls.
 */
final class BusinessHours {

	/**
	 * Day keys in ISO-8601 order (Monday = 1).
	 */
	const DAYS = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

	/**
	 * Normalised schedule: day key => array{enabled: bool, open: int, close: int} (minutes).
	 *
	 * @var array<string, array{enabled: bool, open: int, close: int}>
	 */
	private $schedule = array();

	/**
	 * Timezone the schedule is expressed in.
	 *
	 * @var DateTimeZone
	 */
	private $timezone;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $schedule Day key => array with "enabled", "open" and "close".
	 *                                       Missing or malformed days are treated as closed.
	 * @param DateTimeZone         $timezone Timezone the times are expressed in.
	 */
	public function __construct( array $schedule, DateTimeZone $timezone ) {
		$this->timezone = $timezone;

		foreach ( self::DAYS as $day ) {
			$entry = isset( $schedule[ $day ] ) && is_array( $schedule[ $day ] ) ? $schedule[ $day ] : array();
			$open  = self::parse_time( isset( $entry['open'] ) ? $entry['open'] : '' );
			$close = self::parse_time( isset( $entry['close'] ) ? $entry['close'] : '' );

			$this->schedule[ $day ] = array(
				'enabled' => ! empty( $entry['enabled'] ) && null !== $open && null !== $close,
				'open'    => null === $open ? 0 : $open,
				'close'   => null === $close ? 0 : $close,
			);
		}
	}

	/**
	 * Whether the schedule is open at the given moment.
	 *
	 * @param DateTimeInterface $at Moment to check, in any timezone.
	 * @return bool
	 */
	public function is_open( DateTimeInterface $at ) {
		$local   = DateTimeImmutable::createFromFormat( 'U', (string) $at->getTimestamp() )->setTimezone( $this->timezone );
		$minutes = (int) $local->format( 'G' ) * 60 + (int) $local->format( 'i' );
		$today   = self::DAYS[ (int) $local->format( 'N' ) - 1 ];
		$prev    = self::DAYS[ ( (int) $local->format( 'N' ) + 5 ) % 7 ];

		$day = $this->schedule[ $today ];
		if ( $day['enabled'] ) {
			if ( $day['open'] === $day['close'] ) {
				return true;
			}
			if ( $day['open'] < $day['close'] && $minutes >= $day['open'] && $minutes < $day['close'] ) {
				return true;
			}
			if ( $day['open'] > $day['close'] && $minutes >= $day['open'] ) {
				return true;
			}
		}

		// The tail of yesterday's overnight shift.
		$yesterday = $this->schedule[ $prev ];

		return $yesterday['enabled'] && $yesterday['open'] > $yesterday['close'] && $minutes < $yesterday['close'];
	}

	/**
	 * Whether no day is enabled at all.
	 *
	 * @return bool
	 */
	public function is_always_closed() {
		foreach ( $this->schedule as $day ) {
			if ( $day['enabled'] ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Returns the normalised schedule, times as minutes after midnight.
	 *
	 * @return array<string, array{enabled: bool, open: int, close: int}>
	 */
	public function to_array() {
		return $this->schedule;
	}

	/**
	 * Parses "HH:MM" (24-hour clock) into minutes after midnight.
	 *
	 * @param mixed $time Time string.
	 * @return int|null Minutes, or null when the string is not a valid time.
	 */
	public static function parse_time( $time ) {
		if ( ! is_string( $time ) || 1 !== preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', trim( $time ), $matches ) ) {
			return null;
		}

		return (int) $matches[1] * 60 + (int) $matches[2];
	}

	/**
	 * Whether a string is a valid "HH:MM" time.
	 *
	 * @param mixed $time Time string.
	 * @return bool
	 */
	public static function is_valid_time( $time ) {
		return null !== self::parse_time( $time );
	}
}
