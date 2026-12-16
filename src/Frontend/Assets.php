<?php
/**
 * Shared front-end assets for inline and order buttons.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Frontend;

use WAChatOrder\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the button stylesheet and order script, and enqueues them on demand.
 */
final class Assets {

	const STYLE_HANDLE  = 'wa-chat-order-buttons';
	const SCRIPT_HANDLE = 'wa-chat-order-order';

	/**
	 * Registers handles. Runs on `init` so blocks can reference the style.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_style( self::STYLE_HANDLE, WA_CHAT_ORDER_URL . 'assets/css/buttons.css', array(), WA_CHAT_ORDER_VERSION );
		wp_register_script(
			self::SCRIPT_HANDLE,
			WA_CHAT_ORDER_URL . 'assets/js/order.js',
			array(),
			WA_CHAT_ORDER_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Enqueues the stylesheet used by inline, product and cart buttons.
	 *
	 * @return void
	 */
	public static function enqueue_buttons() {
		wp_enqueue_style( self::STYLE_HANDLE );
	}

	/**
	 * Enqueues the stylesheet and the script used by order buttons.
	 *
	 * @return void
	 */
	public static function enqueue_order() {
		wp_enqueue_style( self::STYLE_HANDLE );
		wp_enqueue_script( self::SCRIPT_HANDLE );
	}

	/**
	 * The configured button colours as CSS custom properties.
	 *
	 * @return string CSS declarations (unescaped), or "" when a colour is invalid.
	 */
	public static function color_css() {
		$bg = sanitize_hex_color( (string) Settings::get( 'bg_color' ) );
		$fg = sanitize_hex_color( (string) Settings::get( 'icon_color' ) );

		return ( $bg && $fg ) ? '--wacho-bg:' . $bg . ';--wacho-fg:' . $fg . ';' : '';
	}

	/**
	 * A style attribute carrying the configured button colours.
	 *
	 * @return string Attribute with a leading space, or "".
	 */
	public static function color_style_attribute() {
		$css = self::color_css();

		return '' === $css ? '' : ' style="' . esc_attr( $css ) . '"';
	}
}
