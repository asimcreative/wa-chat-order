<?php
/**
 * Phone number normalisation.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Turns human-typed phone numbers into the digits-only international
 * format that wa.me links expect (country code + number, no "+").
 *
 * This class is free of WordPress calls so it can be unit tested.
 */
final class PhoneNormalizer {

	/**
	 * Shortest number accepted after normalisation (country code included).
	 */
	const MIN_DIGITS = 8;

	/**
	 * Longest number allowed by ITU-T E.164.
	 */
	const MAX_DIGITS = 15;

	/**
	 * Shortest bare digit string (no "+" or "00") treated as international.
	 * Ten digits or fewer is far more likely a national number typed
	 * without its country code (e.g. 3001234567 or a US 4155550123).
	 */
	const MIN_BARE_DIGITS = 11;

	/**
	 * Pakistani mobile numbers in any of the common local or international
	 * spellings: 03001234567, +923001234567, 00923001234567, 923001234567.
	 */
	const PAKISTAN_MOBILE = '/^(?:\+92|0092|92|0)(3\d{9})$/';

	/**
	 * A frequent typo: the country code followed by the local trunk zero,
	 * e.g. +92 0300 1234567. WhatsApp would reject the extra zero.
	 */
	const PAKISTAN_MOBILE_WITH_TRUNK_ZERO = '/^(?:\+92|0092|92)0(3\d{9})$/';

	/**
	 * The trunk zero in brackets after a country code, as printed on many
	 * business cards: +44 (0)20 7946 0958. It is only dialled inside the
	 * country, so it must not end up in the link.
	 */
	const BRACKETED_TRUNK_ZERO = '/^((?:\+|00)[1-9]\d{0,2})\(0\)/';

	/**
	 * Normalises a phone number.
	 *
	 * Rules, in order:
	 * 1. Whitespace (including non-breaking spaces), hyphens and other
	 *    dashes (en dash, em dash, minus sign, ...) and "." are removed,
	 *    then a "(0)" right after an international country code, then all
	 *    other brackets.
	 * 2. Pakistani mobile numbers (local "03xx..." or with +92 / 0092 / 92,
	 *    including the "+92 0300..." typo) become "92" followed by the
	 *    ten-digit mobile number.
	 * 3. Any other number written with a "+" or "00" international prefix
	 *    is reduced to its digits, prefix removed.
	 * 4. A bare string of 11+ digits that does not start with 0 is treated
	 *    as already being in international format.
	 *
	 * Anything else, or a result outside 8-15 digits, is rejected.
	 *
	 * @param string $raw Number as typed by a person.
	 * @return string Digits only, or an empty string when the input is not a usable number.
	 */
	public static function normalize( $raw ) {
		if ( ! is_string( $raw ) && ! is_int( $raw ) ) {
			return '';
		}

		$number = preg_replace( '/[\s\p{Pd}\x{2212}.]+/u', '', (string) $raw );

		if ( null === $number ) {
			return '';
		}

		$number = (string) preg_replace( self::BRACKETED_TRUNK_ZERO, '$1', $number );
		$number = str_replace( array( '(', ')' ), '', $number );

		if ( '' === $number ) {
			return '';
		}

		if ( 1 === preg_match( self::PAKISTAN_MOBILE, $number, $matches )
			|| 1 === preg_match( self::PAKISTAN_MOBILE_WITH_TRUNK_ZERO, $number, $matches ) ) {
			return '92' . $matches[1];
		}

		if ( 1 === preg_match( '/^(?:\+|00)(\d+)$/', $number, $matches ) ) {
			return self::within_length( $matches[1] );
		}

		if ( 1 === preg_match( '/^[1-9]\d*$/', $number ) && strlen( $number ) >= self::MIN_BARE_DIGITS ) {
			return self::within_length( $number );
		}

		return '';
	}

	/**
	 * Whether the input can be normalised into a usable number.
	 *
	 * @param string $raw Number as typed by a person.
	 * @return bool
	 */
	public static function is_valid( $raw ) {
		return '' !== self::normalize( $raw );
	}

	/**
	 * Returns the digits when their count is plausible for a phone number.
	 *
	 * @param string $digits Digits only.
	 * @return string
	 */
	private static function within_length( $digits ) {
		$length = strlen( $digits );

		if ( $length < self::MIN_DIGITS || $length > self::MAX_DIGITS ) {
			return '';
		}

		// Country codes never start with 0, and Pakistani numbers never
		// keep the trunk 0 after +92 (the mobile case is fixed up earlier).
		if ( '0' === $digits[0] || 0 === strpos( $digits, '920' ) ) {
			return '';
		}

		return $digits;
	}
}
