<?php
/**
 * "Order on WhatsApp" button for single product pages.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\WooCommerce;

use WAChatOrder\Frontend\Assets;
use WAChatOrder\Frontend\Icon;
use WAChatOrder\Settings;
use WAChatOrder\Support\MessageTemplate;
use WAChatOrder\WhatsApp;
use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the product button and passes the data the browser needs to
 * rebuild the message when a variation or quantity changes.
 */
final class ProductButton {

	/**
	 * Product IDs that already got a button on this request.
	 *
	 * @var array<int, bool>
	 */
	private $rendered = array();

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp', array( $this, 'setup' ) );
	}

	/**
	 * Adds the display hooks once the main query is known.
	 *
	 * @return void
	 */
	public function setup() {
		if ( ! $this->is_enabled() || ! is_product() ) {
			return;
		}

		if ( 'after_summary' === Settings::get( 'product_position' ) ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'render_current' ), 31 );
		} else {
			add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'render_current' ) );
		}

		// Block themes: the Add to Cart form blocks may not run the classic hooks.
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'append_to_block' ), 10, 2 );
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'append_to_block' ), 10, 2 );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );

		if ( Settings::get( 'hide_add_to_cart' ) ) {
			add_filter( 'body_class', array( $this, 'body_class' ) );
		}
	}

	/**
	 * Whether the feature is switched on and has a number to send to.
	 *
	 * @return bool
	 */
	private function is_enabled() {
		return (bool) Settings::get( 'product_enabled' ) && '' !== WhatsApp::order_phone();
	}

	/**
	 * Enqueues the shared button assets.
	 *
	 * @return void
	 */
	public function enqueue() {
		Assets::enqueue_order();
	}

	/**
	 * Marks product pages whose Add to cart button should be hidden.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		$product = wc_get_product( get_queried_object_id() );

		if ( $product && $this->should_show( $product ) ) {
			$classes[] = 'wacho-hide-add-to-cart';
		}

		return $classes;
	}

	/**
	 * Whether the button applies to a product.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private function should_show( WC_Product $product ) {
		// External products are bought on another site.
		$show = ! $product->is_type( 'external' );

		/**
		 * Filters whether the "Order on WhatsApp" button is shown for a product.
		 *
		 * @param bool       $show    Whether to show it.
		 * @param WC_Product $product Product.
		 */
		return (bool) apply_filters( 'wa_chat_order_show_product_button', $show, $product );
	}

	/**
	 * Hook callback: renders the button for the global product.
	 *
	 * @return void
	 */
	public function render_current() {
		global $product;

		if ( $product instanceof WC_Product ) {
			echo $this->html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html().
		}
	}

	/**
	 * Appends the button to an Add to Cart block when the classic hook did not run.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 * @return string
	 */
	public function append_to_block( $content, $block ) {
		unset( $block );

		$product = wc_get_product( get_the_ID() );
		if ( ! $product || false !== strpos( $content, 'wacho-order-button' ) ) {
			return $content;
		}

		return $content . $this->html( $product );
	}

	/**
	 * Placeholder values for a product, before any variation is chosen.
	 *
	 * @param WC_Product $product Product.
	 * @return array<string, mixed>
	 */
	private function vars( WC_Product $product ) {
		if ( $product instanceof \WC_Product_Variable ) {
			$min   = (float) $product->get_variation_price( 'min', true );
			$max   = (float) $product->get_variation_price( 'max', true );
			$price = $min === $max ? wc_price( $min ) : wc_price( $min ) . ' – ' . wc_price( $max );
		} elseif ( $product->is_type( 'grouped' ) ) {
			$price = '';
		} else {
			$price = wc_price( (float) wc_get_price_to_display( $product ) );
		}

		$vars = array(
			'product'    => $product->get_name(),
			'variation'  => '',
			'quantity'   => $product->is_type( 'grouped' ) ? '' : max( 1, (int) $product->get_min_purchase_quantity() ),
			'price'      => '' === (string) $product->get_price() ? '' : $price,
			'url'        => $product->get_permalink(),
			'site'       => get_bloginfo( 'name' ),
			'cart_items' => '',
			'cart_total' => '',
		);

		/**
		 * Filters the placeholder values used for the product message.
		 *
		 * Values may be HTML; they are converted to plain text. When a
		 * variation or the quantity changes, {variation}, {quantity},
		 * {price} and {url} are recomputed in the browser.
		 *
		 * @param array<string, mixed> $vars    Placeholder values.
		 * @param WC_Product           $product Product.
		 */
		return (array) apply_filters( 'wa_chat_order_product_message_vars', $vars, $product );
	}

	/**
	 * Price formatting settings for the browser.
	 *
	 * @return array<string, mixed>
	 */
	private function currency() {
		return array(
			'symbol'    => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'format'    => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
			'decimals'  => wc_get_price_decimals(),
			'decimal'   => wc_get_price_decimal_separator(),
			'thousand'  => wc_get_price_thousand_separator(),
			'trimZeros' => (bool) apply_filters( 'woocommerce_price_trim_zeros', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce filter.
		);
	}

	/**
	 * Button markup for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function html( WC_Product $product ) {
		$id = $product->get_id();

		if ( isset( $this->rendered[ $id ] ) || ! $this->should_show( $product ) ) {
			return '';
		}

		$phone    = WhatsApp::order_phone();
		$template = (string) Settings::get( 'product_template' );
		$vars     = $this->vars( $product );
		$url      = WhatsApp::link( $phone, $template, $vars, 'product' );

		if ( '' === $url ) {
			return '';
		}

		$this->rendered[ $id ] = true;
		Assets::enqueue_order();

		$variable = $product->is_type( 'variable' );
		$plain    = array();
		foreach ( $vars as $key => $value ) {
			$plain[ $key ] = MessageTemplate::to_plain_text( $value );
		}

		$config = array(
			'context'  => 'product',
			'phone'    => $phone,
			'style'    => Settings::get( 'link_style' ),
			'template' => $template,
			'vars'     => $plain,
			'variable' => $variable,
			'currency' => $this->currency(),
		);

		$classes = 'wacho-order-button wacho-order-button--product' . ( $variable ? ' is-disabled' : '' );

		return sprintf(
			'<div class="wacho-order"%1$s><a class="%2$s" href="%3$s"%4$s data-wacho-order="%5$s"%6$s>%7$s<span>%8$s</span></a>%9$s</div>',
			Assets::color_style_attribute(),
			esc_attr( $classes ),
			WhatsApp::esc_link( $url ),
			WhatsApp::target_attributes(),
			esc_attr( (string) wp_json_encode( $config ) ),
			$variable ? ' aria-disabled="true"' : '',
			Icon::chat( 20 ),
			esc_html( (string) Settings::get( 'product_label' ) ),
			$variable ? '<p class="wacho-order-notice" role="status" hidden>' . esc_html__( 'Please choose product options before ordering on WhatsApp.', 'wa-chat-order' ) . '</p>' : ''
		);
	}
}
