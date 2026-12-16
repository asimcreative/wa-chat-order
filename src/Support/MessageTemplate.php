<?php
/**
 * Message template rendering.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Renders plain-text WhatsApp messages from templates such as
 * "Hi, I'd like {quantity} x {product} ({price})".
 *
 * Output is plain text, never HTML: values are stripped of markup and
 * HTML entities are decoded. URL encoding is the job of LinkBuilder and
 * HTML escaping is the job of whoever prints the final link.
 *
 * This class is free of WordPress calls so it can be unit tested.
 */
final class MessageTemplate {

	/**
	 * Replaces {placeholders} in a template.
	 *
	 * - Replacement happens in a single pass, so a value that itself
	 *   contains "{price}" is never expanded a second time.
	 * - Unknown placeholders are left untouched.
	 * - A line whose known placeholders all resolve to an empty value is
	 *   dropped, so "Variation: {variation}" disappears for simple products.
	 *
	 * @param string               $template Template text.
	 * @param array<string, mixed> $vars     Placeholder values keyed by name, without braces.
	 * @return string
	 */
	public static function render( $template, array $vars ) {
		$template = self::normalize_newlines( self::to_utf8( (string) $template ) );

		$map = array();
		foreach ( $vars as $key => $value ) {
			$key = (string) $key;
			if ( '' === $key || 1 !== preg_match( '/^[a-z0-9_]+$/', $key ) ) {
				continue;
			}
			$map[ '{' . $key . '}' ] = self::to_plain_text( $value );
		}

		$lines = array();
		foreach ( explode( "\n", $template ) as $line ) {
			if ( self::line_has_only_empty_placeholders( $line, $map ) ) {
				continue;
			}
			$lines[] = strtr( $line, $map );
		}

		return trim( implode( "\n", $lines ) );
	}

	/**
	 * Converts a value (possibly HTML, e.g. a formatted WooCommerce price)
	 * into clean plain text.
	 *
	 * @param mixed $value Value to convert. Scalars only; anything else becomes "".
	 * @return string
	 */
	public static function to_plain_text( $value ) {
		if ( is_bool( $value ) || ! is_scalar( $value ) ) {
			return '';
		}

		$text = self::to_utf8( (string) $value );

		// Drop the contents of script/style elements, struck-through prices
		// (<del>, e.g. the regular price next to a sale price) and
		// screen-reader-only text, then every remaining tag.
		$text = (string) preg_replace( '@<(script|style|del)\b[^>]*>.*?</\\1>@si', '', $text );
		$text = (string) preg_replace( '@<(span|div|p)\b[^>]*\bclass=(["\'])[^"\']*\bscreen-reader-text\b[^"\']*\2[^>]*>.*?</\\1>@si', '', $text );
		$text = strip_tags( $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- WordPress-free class; script/style contents are removed above.
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = self::normalize_newlines( $text );

		// Non-breaking and other horizontal spaces become a plain space.
		$text = (string) preg_replace( '/[\h]+/u', ' ', $text );
		$text = (string) preg_replace( '/ *\n */', "\n", $text );
		$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );

		return trim( $text );
	}

	/**
	 * Lists the placeholder names used in a template, in order of appearance.
	 *
	 * @param string $template Template text.
	 * @return string[]
	 */
	public static function placeholders( $template ) {
		preg_match_all( '/\{([a-z0-9_]+)\}/', (string) $template, $matches );

		return array_values( array_unique( $matches[1] ) );
	}

	/**
	 * Whether a line contains at least one known placeholder and every known
	 * placeholder in it maps to an empty string.
	 *
	 * @param string                $line Template line.
	 * @param array<string, string> $map  Placeholder map ("{name}" => value).
	 * @return bool
	 */
	private static function line_has_only_empty_placeholders( $line, array $map ) {
		$found = false;

		foreach ( self::placeholders( $line ) as $name ) {
			$token = '{' . $name . '}';
			if ( ! array_key_exists( $token, $map ) ) {
				continue;
			}
			if ( '' !== $map[ $token ] ) {
				return false;
			}
			$found = true;
		}

		return $found;
	}

	/**
	 * Converts CRLF / CR line endings to LF.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function normalize_newlines( $text ) {
		return str_replace( array( "\r\n", "\r" ), "\n", $text );
	}

	/**
	 * Removes invalid UTF-8 byte sequences so the /u regexes never fail.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function to_utf8( $text ) {
		if ( 1 === preg_match( '//u', $text ) ) {
			return $text;
		}

		// Keep well-formed UTF-8 sequences and drop stray bytes.
		preg_match_all( '/[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2}/', $text, $matches );

		return implode( '', $matches[0] );
	}
}
