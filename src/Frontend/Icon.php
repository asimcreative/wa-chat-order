<?php
/**
 * Inline SVG icons.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * A generic chat-bubble icon drawn for this plugin. It deliberately is
 * not the WhatsApp logo, which is a trademark of its owner.
 */
final class Icon {

	/**
	 * Chat bubble with three dots. Decorative: hidden from assistive tech.
	 *
	 * @param int    $size      Width and height in pixels.
	 * @param string $css_class Extra class.
	 * @return string SVG markup.
	 */
	public static function chat( $size = 24, $css_class = '' ) {
		$size = max( 8, (int) $size );

		return sprintf(
			'<svg class="wacho-icon %1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. '<path d="M5 4h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-7l-5 4v-4H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/>'
			. '<path d="M8 10.5h.01M12 10.5h.01M16 10.5h.01" stroke-width="2.75"/>'
			. '</svg>',
			esc_attr( $css_class ),
			$size
		);
	}

	/**
	 * A small "x" used on close buttons.
	 *
	 * @return string SVG markup.
	 */
	public static function close() {
		return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>';
	}
}
