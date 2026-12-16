<?php
/**
 * Plugin bootstrap.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components into WordPress.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Registers every hook the plugin needs. Runs on `plugins_loaded`.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'init', array( Settings::class, 'register' ) );
		add_action( 'init', array( Frontend\Assets::class, 'register' ) );

		Frontend\InlineButton::register();

		if ( is_admin() ) {
			( new Admin\SettingsPage() )->register();
		} else {
			( new Frontend\FloatingButton() )->register();
		}

		if ( class_exists( 'WooCommerce' ) ) {
			( new WooCommerce\ProductButton() )->register();
			( new WooCommerce\CartButton() )->register();
		}
	}

	/**
	 * Declares compatibility with WooCommerce features. The plugin never
	 * reads or writes order data, so High-Performance Order Storage is
	 * safe, and it does not alter the Cart or Checkout blocks.
	 *
	 * @return void
	 */
	public static function declare_woocommerce_compatibility() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WA_CHAT_ORDER_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WA_CHAT_ORDER_FILE, true );
		}
	}

	/**
	 * Loads translations shipped in the plugin's languages folder.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'wa-chat-order', false, dirname( plugin_basename( WA_CHAT_ORDER_FILE ) ) . '/languages' );
	}
}
