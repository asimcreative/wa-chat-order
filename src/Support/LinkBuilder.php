<?php
/**
 * WhatsApp click-to-chat link builder.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Builds WhatsApp "click to chat" URLs.
 *
 * Two documented formats are supported:
 * - https://wa.me/<digits>?text=<urlencoded>
 * - https://api.whatsapp.com/send?phone=<digits>&text=<urlencoded>
 *
 * This class is free of WordPress calls so it can be unit tested.
 */
final class LinkBuilder {

	const STYLE_WA_ME = 'wa_me';
	const STYLE_API   = 'api';

	/**
	 * Builds a click-to-chat URL.
	 *
	 * @param string $phone   Digits-only international number (see PhoneNormalizer).
	 * @param string $message Optional plain-text message to prefill.
	 * @param string $style   One of the STYLE_* constants. Unknown values fall back to wa.me.
	 * @return string The URL, or an empty string when the number is not digits-only.
	 */
	public static function build( $phone, $message = '', $style = self::STYLE_WA_ME ) {
		$phone = (string) $phone;

		if ( 1 !== preg_match( '/^[1-9]\d{7,14}$/', $phone ) ) {
			return '';
		}

		$message = trim( str_replace( array( "\r\n", "\r" ), "\n", (string) $message ) );
		$text    = '' === $message ? '' : rawurlencode( $message );

		if ( self::STYLE_API === $style ) {
			$url = 'https://api.whatsapp.com/send?phone=' . $phone;

			return '' === $text ? $url : $url . '&text=' . $text;
		}

		$url = 'https://wa.me/' . $phone;

		return '' === $text ? $url : $url . '?text=' . $text;
	}

	/**
	 * Lists the supported link styles.
	 *
	 * @return string[]
	 */
	public static function styles() {
		return array( self::STYLE_WA_ME, self::STYLE_API );
	}
}
