<?php
/**
 * WordPress-aware helpers for numbers, messages and links.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder;

use WAChatOrder\Support\LinkBuilder;
use WAChatOrder\Support\MessageTemplate;

defined( 'ABSPATH' ) || exit;

/**
 * Glue between the settings, the pure Support classes and the public filters.
 */
final class WhatsApp {

	/**
	 * Agents with a usable number.
	 *
	 * @return array<int, array{name: string, role: string, phone: string}>
	 */
	public static function agents() {
		$agents = Settings::get( 'agents' );
		$agents = is_array( $agents ) ? $agents : array();

		/**
		 * Filters the agents offered in the chat popup.
		 *
		 * @param array<int, array{name: string, role: string, phone: string}> $agents Agents with digits-only phone numbers.
		 */
		$agents = (array) apply_filters( 'wa_chat_order_agents', $agents );

		return array_values(
			array_filter(
				$agents,
				static function ( $agent ) {
					return is_array( $agent ) && ! empty( $agent['phone'] ) && '' !== LinkBuilder::build( (string) $agent['phone'] );
				}
			)
		);
	}

	/**
	 * Number used by the chat button, shortcode and block: the main
	 * number, or the first agent when no main number is set.
	 *
	 * @return string Digits only, or "" when nothing is configured.
	 */
	public static function chat_phone() {
		$phone = (string) Settings::get( 'phone' );

		if ( '' === $phone ) {
			$agents = self::agents();
			$phone  = empty( $agents ) ? '' : (string) $agents[0]['phone'];
		}

		return $phone;
	}

	/**
	 * Number that receives WooCommerce orders.
	 *
	 * @return string Digits only, or "" when nothing is configured.
	 */
	public static function order_phone() {
		$phone = (string) Settings::get( 'order_phone' );

		return '' === $phone ? self::chat_phone() : $phone;
	}

	/**
	 * Placeholder values describing the current page: {site}, {url}, {title}.
	 *
	 * @return array<string, string>
	 */
	public static function page_vars() {
		return array(
			'site'  => get_bloginfo( 'name' ),
			'url'   => self::current_url(),
			'title' => self::current_title(),
		);
	}

	/**
	 * URL of the page being viewed.
	 *
	 * @return string
	 */
	public static function current_url() {
		if ( is_singular() ) {
			$url = get_permalink( get_queried_object_id() );
			if ( $url ) {
				return $url;
			}
		}

		global $wp;
		$path = ( $wp instanceof \WP ) ? $wp->request : '';

		return home_url( user_trailingslashit( $path ) );
	}

	/**
	 * Title of the page being viewed.
	 *
	 * @return string
	 */
	public static function current_title() {
		if ( is_singular() ) {
			return get_the_title( get_queried_object_id() );
		}

		return wp_get_document_title();
	}

	/**
	 * Renders a template, runs the public filters and builds the link.
	 *
	 * @param string               $phone    Digits-only number.
	 * @param string               $template Message template.
	 * @param array<string, mixed> $vars     Placeholder values.
	 * @param string               $context  Where the link is used: "chat", "agent", "inline", "product" or "cart".
	 * @return string URL, or "" when the number is unusable.
	 */
	public static function link( $phone, $template, array $vars, $context ) {
		$message = MessageTemplate::render( (string) $template, $vars );

		/**
		 * Filters the plain-text message before it is put into a WhatsApp link.
		 *
		 * @param string               $message Rendered message.
		 * @param string               $context "chat", "agent", "inline", "product" or "cart".
		 * @param array<string, mixed> $vars    Placeholder values used to render it.
		 */
		$message = (string) apply_filters( 'wa_chat_order_message', $message, $context, $vars );

		$url = LinkBuilder::build( $phone, $message, (string) Settings::get( 'link_style' ) );

		/**
		 * Filters the final WhatsApp URL.
		 *
		 * @param string $url     https://wa.me/... or https://api.whatsapp.com/send?... ("" if the number is unusable).
		 * @param string $phone   Digits-only number.
		 * @param string $message Plain-text message.
		 * @param string $context "chat", "agent", "inline", "product" or "cart".
		 */
		return (string) apply_filters( 'wa_chat_order_whatsapp_url', $url, $phone, $message, $context );
	}

	/**
	 * Escapes a WhatsApp URL for an href attribute.
	 *
	 * WordPress' esc_url() strips encoded line breaks (%0A), which would
	 * flatten every multi-line message. Links produced by LinkBuilder contain nothing but
	 * the WhatsApp origin and percent-encoded text, so for those esc_attr()
	 * is enough. Anything else (e.g. a URL changed through a filter) still
	 * goes through esc_url().
	 *
	 * @param string $url URL.
	 * @return string Escaped URL.
	 */
	public static function esc_link( $url ) {
		$url = (string) $url;

		if ( 1 === preg_match( '#^https://(?:wa\.me/\d+|api\.whatsapp\.com/send\?phone=\d+)(?:[?&]text=[A-Za-z0-9\-_.~%]*)?$#', $url ) ) {
			return esc_attr( $url );
		}

		return esc_url( $url );
	}

	/**
	 * Attributes for links that should open in a new tab, when enabled.
	 *
	 * @return string Ready-to-print attribute string (leading space included) or "".
	 */
	public static function target_attributes() {
		return Settings::get( 'new_tab' ) ? ' target="_blank" rel="noopener noreferrer"' : ' rel="noopener noreferrer"';
	}
}
