<?php
/**
 * Settings storage, defaults and sanitisation.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder;

use WAChatOrder\Support\BusinessHours;
use WAChatOrder\Support\LinkBuilder;
use WAChatOrder\Support\PhoneNormalizer;

defined( 'ABSPATH' ) || exit;

/**
 * All plugin settings live in a single option array.
 */
final class Settings {

	/**
	 * Option name in wp_options.
	 */
	const OPTION = 'wa_chat_order_settings';

	/**
	 * Settings API group.
	 */
	const GROUP = 'wa_chat_order';

	/**
	 * Maximum number of agents.
	 */
	const MAX_AGENTS = 20;

	/**
	 * Which keys each settings tab owns. Saving a tab only touches its own keys.
	 *
	 * @var array<string, string[]>
	 */
	const TABS = array(
		'chat'        => array( 'enabled', 'phone', 'message', 'link_style', 'new_tab', 'label', 'show_label', 'position', 'offset_x', 'offset_y', 'bg_color', 'icon_color', 'greeting', 'greeting_delay', 'show_desktop', 'show_mobile', 'display_mode', 'post_types', 'page_ids', 'include_front_page' ),
		'agents'      => array( 'agents', 'popup_title', 'popup_intro' ),
		'hours'       => array( 'hours_enabled', 'hours', 'offline_message', 'offline_behavior' ),
		'woocommerce' => array( 'order_phone', 'product_enabled', 'product_label', 'product_position', 'product_template', 'hide_add_to_cart', 'cart_enabled', 'cart_label', 'cart_template' ),
	);

	/**
	 * Keys stored as booleans.
	 *
	 * @var string[]
	 */
	const BOOLEANS = array( 'enabled', 'new_tab', 'show_label', 'show_desktop', 'show_mobile', 'include_front_page', 'hours_enabled', 'product_enabled', 'hide_add_to_cart', 'cart_enabled' );

	/**
	 * Registers the option so every update_option() call is sanitised,
	 * not only saves from the settings screen. Runs on `init`.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		$weekday = array(
			'enabled' => true,
			'open'    => '09:00',
			'close'   => '18:00',
		);
		$weekend = array(
			'enabled' => false,
			'open'    => '10:00',
			'close'   => '16:00',
		);

		return array(
			// Chat button.
			'enabled'            => true,
			'phone'              => '',
			'message'            => __( 'Hello! I have a question about {title}: {url}', 'wa-chat-order' ),
			'link_style'         => LinkBuilder::STYLE_WA_ME,
			'new_tab'            => true,
			'label'              => __( 'Chat with us on WhatsApp', 'wa-chat-order' ),
			'show_label'         => false,
			'position'           => 'right',
			'offset_x'           => 20,
			'offset_y'           => 20,
			'bg_color'           => '#25d366',
			'icon_color'         => '#ffffff',
			'greeting'           => '',
			'greeting_delay'     => 3,
			'show_desktop'       => true,
			'show_mobile'        => true,
			'display_mode'       => 'all',
			'post_types'         => array(),
			'page_ids'           => array(),
			'include_front_page' => false,

			// Agents.
			'agents'             => array(),
			'popup_title'        => __( 'Start a conversation', 'wa-chat-order' ),
			'popup_intro'        => __( 'Choose who you would like to chat with.', 'wa-chat-order' ),

			// Business hours.
			'hours_enabled'      => false,
			'hours'              => array(
				'mon' => $weekday,
				'tue' => $weekday,
				'wed' => $weekday,
				'thu' => $weekday,
				'fri' => $weekday,
				'sat' => $weekend,
				'sun' => $weekend,
			),
			'offline_message'    => __( 'We are offline right now. Leave a message and we will reply when we are back.', 'wa-chat-order' ),
			'offline_behavior'   => 'message',

			// WooCommerce.
			'order_phone'        => '',
			'product_enabled'    => true,
			'product_label'      => __( 'Order on WhatsApp', 'wa-chat-order' ),
			'product_position'   => 'after_button',
			'product_template'   => __( "Hello! I would like to order:\n\n*{product}*\nOption: {variation}\nQuantity: {quantity}\nPrice: {price}\n\n{url}", 'wa-chat-order' ),
			'hide_add_to_cart'   => false,
			'cart_enabled'       => false,
			'cart_label'         => __( 'Send order on WhatsApp', 'wa-chat-order' ),
			'cart_template'      => __( "Hello! I would like to place this order from {site}:\n\n{cart_items}\n\nTotal: {cart_total}", 'wa-chat-order' ),
		);
	}

	/**
	 * Returns every setting, saved values merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$settings = array_merge( self::defaults(), array_intersect_key( $saved, self::defaults() ) );

		/**
		 * Filters the plugin settings after they are loaded.
		 *
		 * @param array<string, mixed> $settings Settings merged over defaults.
		 */
		return (array) apply_filters( 'wa_chat_order_settings', $settings );
	}

	/**
	 * Returns a single setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed|null Null for unknown keys.
	 */
	public static function get( $key ) {
		$settings = self::all();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : null;
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * When the settings form submits a tab, only that tab's keys are
	 * updated (an unchecked checkbox means "off"). Programmatic
	 * update_option() calls without a tab update whatever keys they pass.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input   = is_array( $input ) ? $input : array(); // options.php already unslashes $_POST.
		$current = get_option( self::OPTION, array() );
		$current = array_merge( self::defaults(), is_array( $current ) ? array_intersect_key( $current, self::defaults() ) : array() );

		$tab       = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$from_form = isset( self::TABS[ $tab ] );
		$keys      = $from_form ? self::TABS[ $tab ] : array_keys( array_intersect_key( $input, self::defaults() ) );

		$output = $current;
		foreach ( $keys as $key ) {
			$value          = array_key_exists( $key, $input ) ? $input[ $key ] : null;
			$output[ $key ] = self::sanitize_value( $key, $value, $current[ $key ], $from_form );
		}

		return $output;
	}

	/**
	 * Sanitises one setting.
	 *
	 * @param string $key       Setting key.
	 * @param mixed  $value     Raw value, null when absent from the input.
	 * @param mixed  $previous  Currently stored value.
	 * @param bool   $from_form Whether the value comes from the settings form.
	 * @return mixed
	 */
	private static function sanitize_value( $key, $value, $previous, $from_form ) {
		$defaults = self::defaults();

		if ( in_array( $key, self::BOOLEANS, true ) ) {
			if ( null === $value ) {
				return $from_form ? false : $previous;
			}
			return in_array( $value, array( true, 1, '1', 'yes', 'on', 'true' ), true );
		}

		if ( null === $value && ! in_array( $key, array( 'post_types', 'page_ids', 'agents' ), true ) ) {
			return $previous;
		}

		switch ( $key ) {
			case 'phone':
			case 'order_phone':
				return self::sanitize_phone( $value, $previous, $from_form, 'phone' === $key ? __( 'WhatsApp number', 'wa-chat-order' ) : __( 'Order number', 'wa-chat-order' ) );

			case 'message':
			case 'greeting':
			case 'popup_intro':
			case 'offline_message':
			case 'product_template':
			case 'cart_template':
				return self::clean_text( $value, true );

			case 'label':
			case 'popup_title':
			case 'product_label':
			case 'cart_label':
				$clean = self::clean_text( $value, false );
				return '' === $clean ? $defaults[ $key ] : $clean;

			case 'link_style':
				return in_array( $value, LinkBuilder::styles(), true ) ? $value : $defaults[ $key ];

			case 'position':
				return in_array( $value, array( 'left', 'right' ), true ) ? $value : $defaults[ $key ];

			case 'display_mode':
				return in_array( $value, array( 'all', 'selected' ), true ) ? $value : $defaults[ $key ];

			case 'offline_behavior':
				return in_array( $value, array( 'message', 'hide' ), true ) ? $value : $defaults[ $key ];

			case 'product_position':
				return in_array( $value, array( 'after_button', 'after_summary' ), true ) ? $value : $defaults[ $key ];

			case 'offset_x':
			case 'offset_y':
				return max( 0, min( 200, absint( $value ) ) );

			case 'greeting_delay':
				return max( 0, min( 60, absint( $value ) ) );

			case 'bg_color':
			case 'icon_color':
				$color = sanitize_hex_color( is_string( $value ) ? trim( $value ) : '' );
				return $color ? strtolower( $color ) : $defaults[ $key ];

			case 'post_types':
				$allowed = array_keys( get_post_types( array( 'public' => true ) ) );
				$types   = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();
				return array_values( array_intersect( $types, $allowed ) );

			case 'page_ids':
				$ids = is_array( $value ) ? array_map( 'absint', $value ) : array();
				return array_values( array_unique( array_filter( $ids ) ) );

			case 'agents':
				return self::sanitize_agents( $value, $from_form );

			case 'hours':
				return self::sanitize_hours( $value, $previous );
		}

		return $previous;
	}

	/**
	 * Normalises a phone number, keeping the previous value when invalid.
	 *
	 * @param mixed  $value     Raw value.
	 * @param mixed  $previous  Stored value.
	 * @param bool   $from_form Whether the value comes from the settings form.
	 * @param string $label     Field label for the error message.
	 * @return string
	 */
	private static function sanitize_phone( $value, $previous, $from_form, $label ) {
		$raw = is_scalar( $value ) ? trim( (string) $value ) : '';

		if ( '' === $raw ) {
			return '';
		}

		$normalized = PhoneNormalizer::normalize( $raw );
		if ( '' !== $normalized ) {
			return $normalized;
		}

		// Values saved by code (or a second sanitize pass) may already be digits-only.
		if ( ! $from_form && '' !== LinkBuilder::build( $raw ) ) {
			return $raw;
		}

		if ( $from_form ) {
			add_settings_error(
				self::OPTION,
				'invalid_phone_' . md5( $label ),
				sprintf(
					/* translators: 1: field label, 2: the number that was entered. */
					__( '%1$s "%2$s" is not a valid phone number, so the previous value was kept. Use the international format, e.g. +92 300 1234567.', 'wa-chat-order' ),
					$label,
					$raw
				)
			);
		}

		return is_string( $previous ) ? $previous : '';
	}

	/**
	 * Sanitises the agent list.
	 *
	 * @param mixed $value     Raw list of agents.
	 * @param bool  $from_form Whether the value comes from the settings form.
	 * @return array<int, array{name: string, role: string, phone: string}>
	 */
	private static function sanitize_agents( $value, $from_form ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$agents  = array();
		$skipped = 0;

		foreach ( $value as $agent ) {
			if ( ! is_array( $agent ) ) {
				continue;
			}

			$name  = self::clean_text( isset( $agent['name'] ) ? $agent['name'] : '', false );
			$role  = self::clean_text( isset( $agent['role'] ) ? $agent['role'] : '', false );
			$raw   = isset( $agent['phone'] ) && is_scalar( $agent['phone'] ) ? trim( (string) $agent['phone'] ) : '';
			$phone = PhoneNormalizer::normalize( $raw );

			if ( '' === $phone && ! $from_form && '' !== LinkBuilder::build( $raw ) ) {
				$phone = $raw;
			}

			if ( '' === $name && '' === $role && '' === $raw ) {
				continue; // Empty row.
			}

			if ( '' === $phone ) {
				++$skipped;
				continue;
			}

			$agents[] = array(
				'name'  => $name,
				'role'  => $role,
				'phone' => $phone,
			);

			if ( count( $agents ) >= self::MAX_AGENTS ) {
				break;
			}
		}

		if ( $from_form && $skipped > 0 ) {
			add_settings_error(
				self::OPTION,
				'invalid_agent_phone',
				sprintf(
					/* translators: %d: number of agents that were not saved. */
					_n(
						'%d agent was not saved because the phone number is missing or invalid.',
						'%d agents were not saved because their phone numbers are missing or invalid.',
						$skipped,
						'wa-chat-order'
					),
					$skipped
				)
			);
		}

		return $agents;
	}

	/**
	 * Sanitises the weekly schedule.
	 *
	 * @param mixed $value    Raw schedule.
	 * @param mixed $previous Stored schedule.
	 * @return array<string, array{enabled: bool, open: string, close: string}>
	 */
	private static function sanitize_hours( $value, $previous ) {
		$value    = is_array( $value ) ? $value : array();
		$previous = is_array( $previous ) ? $previous : array();
		$defaults = self::defaults()['hours'];
		$hours    = array();

		foreach ( BusinessHours::DAYS as $day ) {
			$entry = isset( $value[ $day ] ) && is_array( $value[ $day ] ) ? $value[ $day ] : array();
			$prev  = isset( $previous[ $day ] ) && is_array( $previous[ $day ] ) ? $previous[ $day ] : $defaults[ $day ];

			$open  = isset( $entry['open'] ) && BusinessHours::is_valid_time( $entry['open'] ) ? trim( $entry['open'] ) : $prev['open'];
			$close = isset( $entry['close'] ) && BusinessHours::is_valid_time( $entry['close'] ) ? trim( $entry['close'] ) : $prev['close'];

			$hours[ $day ] = array(
				'enabled' => ! empty( $entry['enabled'] ),
				'open'    => $open,
				'close'   => $close,
			);
		}

		return $hours;
	}

	/**
	 * Sanitises free text and stores it as plain text (entities decoded),
	 * because every output context escapes it again.
	 *
	 * @param mixed $value     Raw value.
	 * @param bool  $multiline Keep line breaks.
	 * @return string
	 */
	private static function clean_text( $value, $multiline ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$clean = $multiline ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );

		return html_entity_decode( $clean, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
