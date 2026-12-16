<?php
/**
 * Plugin Name:       WA Chat & Order
 * Plugin URI:        https://github.com/asimcreative/wa-chat-order
 * Description:       Floating WhatsApp chat button with agents and business hours, plus "Order on WhatsApp" buttons for WooCommerce products and the cart.
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Muhammad Asim Saleem
 * Author URI:        https://www.asimsaleem.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wa-chat-order
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package WAChatOrder
 */

defined( 'ABSPATH' ) || exit;

define( 'WA_CHAT_ORDER_VERSION', '1.0.1' );
define( 'WA_CHAT_ORDER_FILE', __FILE__ );
define( 'WA_CHAT_ORDER_DIR', plugin_dir_path( __FILE__ ) );
define( 'WA_CHAT_ORDER_URL', plugin_dir_url( __FILE__ ) );

require_once WA_CHAT_ORDER_DIR . 'src/autoload.php';

// Hooked from the main file, as WooCommerce recommends, so it is in place early.
add_action( 'before_woocommerce_init', array( \WAChatOrder\Plugin::class, 'declare_woocommerce_compatibility' ) );
add_action( 'plugins_loaded', array( \WAChatOrder\Plugin::class, 'boot' ) );
