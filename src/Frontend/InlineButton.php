<?php
/**
 * Inline WhatsApp button: [wa_chat_button] shortcode and the block.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Frontend;

use WAChatOrder\Settings;
use WAChatOrder\Support\PhoneNormalizer;
use WAChatOrder\WhatsApp;

defined( 'ABSPATH' ) || exit;

/**
 * Renders inline chat buttons placed in content.
 */
final class InlineButton {

	const SHORTCODE = 'wa_chat_button';

	/**
	 * Registers the shortcode and the block.
	 *
	 * @return void
	 */
	public static function register() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ), 20 );
	}

	/**
	 * Registers the server-rendered block from its block.json.
	 *
	 * @return void
	 */
	public static function register_block() {
		register_block_type( WA_CHAT_ORDER_DIR . 'blocks/button' );
	}

	/**
	 * Default attributes shared by the shortcode and the block.
	 *
	 * @return array<string, string>
	 */
	public static function defaults() {
		return array(
			'number'  => '',
			'agent'   => '',
			'message' => '',
			'label'   => '',
			'align'   => '',
			'class'   => '',
		);
	}

	/**
	 * Shortcode callback.
	 *
	 * Usage: [wa_chat_button number="+92 300 1234567" agent="Ayesha"
	 * message="Hi! I am interested in {title}" label="Ask us" align="center"]
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( self::defaults(), is_array( $atts ) ? $atts : array(), self::SHORTCODE );

		$classes = array( 'wacho-inline' );
		if ( in_array( $atts['align'], array( 'left', 'center', 'right' ), true ) ) {
			$classes[] = 'align' . $atts['align'];
		}
		foreach ( preg_split( '/\s+/', (string) $atts['class'] ) as $class ) {
			$class = sanitize_html_class( $class );
			if ( '' !== $class ) {
				$classes[] = $class;
			}
		}

		$wrapper = 'class="' . esc_attr( implode( ' ', $classes ) ) . '"' . Assets::color_style_attribute();

		return self::render( $atts, $wrapper );
	}

	/**
	 * Resolves which number a button should use.
	 *
	 * @param array<string, string> $atts Attributes.
	 * @return string Digits only, or "".
	 */
	private static function resolve_phone( array $atts ) {
		if ( '' !== trim( (string) $atts['number'] ) ) {
			return PhoneNormalizer::normalize( (string) $atts['number'] );
		}

		$agent = trim( (string) $atts['agent'] );
		if ( '' !== $agent ) {
			$agents = WhatsApp::agents();

			// A 1-based position ("2") or a name ("Ayesha", case-insensitive).
			if ( ctype_digit( $agent ) ) {
				$index = (int) $agent - 1;
				return isset( $agents[ $index ] ) ? (string) $agents[ $index ]['phone'] : '';
			}
			foreach ( $agents as $candidate ) {
				if ( 0 === strcasecmp( $candidate['name'], $agent ) ) {
					return (string) $candidate['phone'];
				}
			}
			return '';
		}

		return WhatsApp::chat_phone();
	}

	/**
	 * Builds the button markup.
	 *
	 * @param array<string, mixed> $atts    Attributes (see defaults()).
	 * @param string               $wrapper Escaped attributes for the wrapper element.
	 * @return string
	 */
	public static function render( array $atts, $wrapper ) {
		$atts     = array_merge( self::defaults(), array_map( 'strval', array_intersect_key( $atts, self::defaults() ) ) );
		$phone    = self::resolve_phone( $atts );
		$template = '' !== trim( $atts['message'] ) ? $atts['message'] : (string) Settings::get( 'message' );
		$url      = '' === $phone ? '' : WhatsApp::link( $phone, $template, WhatsApp::page_vars() + array( 'agent' => '' ), 'inline' );

		if ( '' === $url ) {
			// Only people who can fix it see why nothing shows up.
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="wacho-inline-error">' . esc_html__( 'WhatsApp button: no valid number. Set one under Settings > WA Chat & Order or pass number="+92 300 1234567".', 'wa-chat-order' ) . '</p>';
			}
			return '';
		}

		Assets::enqueue_buttons();

		$label = '' !== trim( $atts['label'] ) ? $atts['label'] : __( 'Chat on WhatsApp', 'wa-chat-order' );

		return sprintf(
			'<div %1$s><a class="wacho-inline-button" href="%2$s"%3$s>%4$s<span>%5$s</span></a></div>',
			$wrapper,
			WhatsApp::esc_link( $url ),
			WhatsApp::target_attributes(),
			Icon::chat( 20 ),
			esc_html( $label )
		);
	}
}
