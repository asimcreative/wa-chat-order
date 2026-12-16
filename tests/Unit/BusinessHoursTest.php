<?php
/**
 * Tests for the business hours logic.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use WAChatOrder\Support\BusinessHours;

/**
 * Every test uses a fixed clock. 2026-12-14 is a Monday.
 *
 * @covers \WAChatOrder\Support\BusinessHours
 */
final class BusinessHoursTest extends TestCase {

	/**
	 * Builds a moment in Asia/Karachi (UTC+5, no DST).
	 *
	 * @param string $time "Y-m-d H:i".
	 * @return DateTimeImmutable
	 */
	private function karachi( $time ) {
		return new DateTimeImmutable( $time, new DateTimeZone( 'Asia/Karachi' ) );
	}

	/**
	 * Monday-Friday 09:00-18:00, Saturday 10:00-14:00, Sunday closed.
	 *
	 * @return BusinessHours
	 */
	private function office_hours() {
		$weekday = array(
			'enabled' => true,
			'open'    => '09:00',
			'close'   => '18:00',
		);

		return new BusinessHours(
			array(
				'mon' => $weekday,
				'tue' => $weekday,
				'wed' => $weekday,
				'thu' => $weekday,
				'fri' => $weekday,
				'sat' => array(
					'enabled' => true,
					'open'    => '10:00',
					'close'   => '14:00',
				),
				'sun' => array(
					'enabled' => false,
					'open'    => '09:00',
					'close'   => '18:00',
				),
			),
			new DateTimeZone( 'Asia/Karachi' )
		);
	}

	/**
	 * @return array<string, array{0: string, 1: bool}>
	 */
	public function office_moments() {
		return array(
			'monday before opening' => array( '2026-12-14 08:59', false ),
			'monday at opening'     => array( '2026-12-14 09:00', true ),
			'monday midday'         => array( '2026-12-14 13:30', true ),
			'monday last minute'    => array( '2026-12-14 17:59', true ),
			'monday at closing'     => array( '2026-12-14 18:00', false ),
			'wednesday night'       => array( '2026-12-16 23:00', false ),
			'saturday morning'      => array( '2026-12-19 10:15', true ),
			'saturday afternoon'    => array( '2026-12-19 14:00', false ),
			'sunday midday'         => array( '2026-12-20 12:00', false ),
			'midnight'              => array( '2026-12-15 00:00', false ),
		);
	}

	/**
	 * @dataProvider office_moments
	 *
	 * @param string $moment   Local Karachi time.
	 * @param bool   $expected Whether it should be open.
	 */
	public function test_office_hours( $moment, $expected ) {
		$this->assertSame( $expected, $this->office_hours()->is_open( $this->karachi( $moment ) ) );
	}

	public function test_moments_in_other_timezones_are_converted() {
		$hours = $this->office_hours();

		// 04:30 UTC = 09:30 in Karachi (open); 03:30 UTC = 08:30 (closed).
		$this->assertTrue( $hours->is_open( new DateTimeImmutable( '2026-12-14 04:30', new DateTimeZone( 'UTC' ) ) ) );
		$this->assertFalse( $hours->is_open( new DateTimeImmutable( '2026-12-14 03:30', new DateTimeZone( 'UTC' ) ) ) );

		// Sunday 20:00 in New York is Monday 06:00 in Karachi: closed.
		$this->assertFalse( $hours->is_open( new DateTimeImmutable( '2026-12-13 20:00', new DateTimeZone( 'America/New_York' ) ) ) );
		// Sunday 23:30 in New York is Monday 09:30 in Karachi: open.
		$this->assertTrue( $hours->is_open( new DateTimeImmutable( '2026-12-13 23:30', new DateTimeZone( 'America/New_York' ) ) ) );
	}

	public function test_fixed_offset_timezone() {
		$hours = new BusinessHours(
			array(
				'mon' => array(
					'enabled' => true,
					'open'    => '09:00',
					'close'   => '17:00',
				),
			),
			new DateTimeZone( '+05:30' )
		);

		// 03:30 UTC = 09:00 at +05:30.
		$this->assertTrue( $hours->is_open( new DateTimeImmutable( '2026-12-14 03:30', new DateTimeZone( 'UTC' ) ) ) );
		$this->assertFalse( $hours->is_open( new DateTimeImmutable( '2026-12-14 03:29', new DateTimeZone( 'UTC' ) ) ) );
	}

	public function test_daylight_saving_is_respected() {
		$hours = new BusinessHours(
			array(
				'mon' => array(
					'enabled' => true,
					'open'    => '09:00',
					'close'   => '17:00',
				),
			),
			new DateTimeZone( 'Europe/London' )
		);

		// 08:30 UTC is 08:30 in London in winter (closed) but 09:30 in summer (open).
		$this->assertFalse( $hours->is_open( new DateTimeImmutable( '2026-12-14 08:30', new DateTimeZone( 'UTC' ) ) ) );
		$this->assertTrue( $hours->is_open( new DateTimeImmutable( '2026-06-15 08:30', new DateTimeZone( 'UTC' ) ) ) );
	}

	/**
	 * @return array<string, array{0: string, 1: bool}>
	 */
	public function overnight_moments() {
		return array(
			'friday before shift'   => array( '2026-12-18 19:59', false ),
			'friday shift start'    => array( '2026-12-18 20:00', true ),
			'friday late'           => array( '2026-12-18 23:59', true ),
			'saturday after 00:00'  => array( '2026-12-19 00:00', true ),
			'saturday 01:59'        => array( '2026-12-19 01:59', true ),
			'saturday 02:00'        => array( '2026-12-19 02:00', false ),
			'saturday midday'       => array( '2026-12-19 12:00', false ),
			'thursday after 00:00'  => array( '2026-12-17 00:30', false ),
			'sunday night is off'   => array( '2026-12-20 21:00', false ),
			'monday tail of sunday' => array( '2026-12-21 01:00', false ),
		);
	}

	/**
	 * Friday and Saturday 20:00-02:00 only.
	 *
	 * @dataProvider overnight_moments
	 *
	 * @param string $moment   Local Karachi time.
	 * @param bool   $expected Whether it should be open.
	 */
	public function test_overnight_shift( $moment, $expected ) {
		$night = array(
			'enabled' => true,
			'open'    => '20:00',
			'close'   => '02:00',
		);
		$hours = new BusinessHours(
			array(
				'fri' => $night,
				'sat' => $night,
			),
			new DateTimeZone( 'Asia/Karachi' )
		);

		$this->assertSame( $expected, $hours->is_open( $this->karachi( $moment ) ) );
	}

	public function test_overnight_shift_wraps_from_sunday_to_monday() {
		$hours = new BusinessHours(
			array(
				'sun' => array(
					'enabled' => true,
					'open'    => '22:00',
					'close'   => '03:00',
				),
			),
			new DateTimeZone( 'Asia/Karachi' )
		);

		$this->assertTrue( $hours->is_open( $this->karachi( '2026-12-20 22:30' ) ) );
		$this->assertTrue( $hours->is_open( $this->karachi( '2026-12-21 02:59' ) ) );
		$this->assertFalse( $hours->is_open( $this->karachi( '2026-12-21 03:00' ) ) );
	}

	public function test_equal_open_and_close_means_all_day() {
		$hours = new BusinessHours(
			array(
				'tue' => array(
					'enabled' => true,
					'open'    => '00:00',
					'close'   => '00:00',
				),
			),
			new DateTimeZone( 'Asia/Karachi' )
		);

		$this->assertTrue( $hours->is_open( $this->karachi( '2026-12-15 00:00' ) ) );
		$this->assertTrue( $hours->is_open( $this->karachi( '2026-12-15 23:59' ) ) );
		$this->assertFalse( $hours->is_open( $this->karachi( '2026-12-16 00:00' ) ) );
	}

	public function test_malformed_days_are_closed() {
		$hours = new BusinessHours(
			array(
				'mon' => array(
					'enabled' => true,
					'open'    => '9am',
					'close'   => '18:00',
				),
				'tue' => 'always',
				'wed' => array(
					'enabled' => true,
					'open'    => '24:00',
					'close'   => '25:00',
				),
			),
			new DateTimeZone( 'Asia/Karachi' )
		);

		$this->assertFalse( $hours->is_open( $this->karachi( '2026-12-14 12:00' ) ) );
		$this->assertFalse( $hours->is_open( $this->karachi( '2026-12-15 12:00' ) ) );
		$this->assertFalse( $hours->is_open( $this->karachi( '2026-12-16 12:00' ) ) );
		$this->assertTrue( $hours->is_always_closed() );
	}

	public function test_is_always_closed_is_false_with_an_enabled_day() {
		$this->assertFalse( $this->office_hours()->is_always_closed() );
	}

	public function test_to_array_exposes_minutes() {
		$schedule = $this->office_hours()->to_array();

		$this->assertSame(
			array(
				'enabled' => true,
				'open'    => 540,
				'close'   => 1080,
			),
			$schedule['mon']
		);
		$this->assertFalse( $schedule['sun']['enabled'] );
		$this->assertSame( BusinessHours::DAYS, array_keys( $schedule ) );
	}

	/**
	 * @return array<string, array{0: mixed, 1: int|null}>
	 */
	public function times() {
		return array(
			'midnight'       => array( '00:00', 0 ),
			'morning'        => array( '09:05', 545 ),
			'last minute'    => array( '23:59', 1439 ),
			'padded'         => array( ' 18:30 ', 1110 ),
			'hour 24'        => array( '24:00', null ),
			'minute 60'      => array( '12:60', null ),
			'single digit'   => array( '9:00', null ),
			'with seconds'   => array( '09:00:00', null ),
			'twelve hour'    => array( '9:00 PM', null ),
			'empty'          => array( '', null ),
			'not a string'   => array( 900, null ),
		);
	}

	/**
	 * @dataProvider times
	 *
	 * @param mixed    $input    Time input.
	 * @param int|null $expected Minutes or null.
	 */
	public function test_parse_time( $input, $expected ) {
		$this->assertSame( $expected, BusinessHours::parse_time( $input ) );
		$this->assertSame( null !== $expected, BusinessHours::is_valid_time( $input ) );
	}
}
