<?php
/**
 * "Send order on WhatsApp" button for the cart page.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\WooCommerce;

use WAChatOrder\Frontend\Assets;
use WAChatOrder\Frontend\Icon;
use WAChatOrder\Settings;
use WAChatOrder\Support\MessageTemplate;
use WAChatOrder\WhatsApp;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the cart button to the classic cart (below "Proceed to checkout")
 * and after the Cart block.
 */
final class CartButton {

	/**
	 * Whether the button was already printed on this request.
	 *
	 * @var bool
	 */
	private $rendered = false;

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_proceed_to_checkout', array( $this, 'render_classic' ), 30 );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'append_to_block' ) );
	}

	/**
	 * Whether the feature is switched on and has a number to send to.
	 *
	 * @return bool
	 */
	private function is_enabled() {
		return (bool) Settings::get( 'cart_enabled' )
			&& '' !== WhatsApp::order_phone()
			&& function_exists( 'WC' )
			&& WC()->cart
			&& ! WC()->cart->is_empty();
	}

	/**
	 * Classic cart: prints the button under "Proceed to checkout".
	 *
	 * The cart totals are re-rendered by WooCommerce after every cart
	 * update, so this link always reflects the current cart.
	 *
	 * @return void
	 */
	public function render_classic() {
		echo $this->html( false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in html().
	}

	/**
	 * Cart block: appends the button after the block. The script rebuilds
	 * the message from the live cart store when the shopper clicks.
	 *
	 * @param string $content Block HTML.
	 * @return string
	 */
	public function append_to_block( $content ) {
		return $content . $this->html( true );
	}

	/**
	 * Template for one cart line. Available placeholders: {quantity}, {name}, {line_total}.
	 *
	 * @return string
	 */
	private function item_template() {
		/**
		 * Filters the template used for each line of {cart_items}.
		 *
		 * @param string $template Line template with {quantity}, {name} and {line_total}.
		 */
		return (string) apply_filters( 'wa_chat_order_cart_item_template', '{quantity} x {name} - {line_total}' );
	}

	/**
	 * Placeholder values for the current cart.
	 *
	 * @return array<string, mixed>
	 */
	private function vars() {
		$cart  = WC()->cart;
		$lines = array();

		foreach ( $cart->get_cart() as $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$name    = MessageTemplate::to_plain_text( $product->get_name() );
			$details = array_filter( array_map( 'trim', explode( "\n", MessageTemplate::to_plain_text( wc_get_formatted_cart_item_data( $item, true ) ) ) ) );
			if ( ! empty( $details ) ) {
				$name .= ' (' . implode( ', ', $details ) . ')';
			}

			$lines[] = MessageTemplate::render(
				$this->item_template(),
				array(
					'quantity'   => $item['quantity'],
					'name'       => $name,
					'line_total' => $cart->get_product_subtotal( $product, $item['quantity'] ),
				)
			);
		}

		$vars = array(
			'cart_items' => implode( "\n", $lines ),
			'cart_total' => $cart->get_total(),
			'site'       => get_bloginfo( 'name' ),
			'url'        => wc_get_cart_url(),
			'product'    => '',
			'variation'  => '',
			'quantity'   => '',
			'price'      => '',
		);

		/**
		 * Filters the placeholder values used for the cart message.
		 *
		 * @param array<string, mixed> $vars Placeholder values (HTML is converted to plain text).
		 * @param \WC_Cart             $cart Cart.
		 */
		return (array) apply_filters( 'wa_chat_order_cart_message_vars', $vars, $cart );
	}

	/**
	 * Button markup.
	 *
	 * @param bool $blocks Whether it follows the Cart block.
	 * @return string
	 */
	private function html( $blocks ) {
		if ( $this->rendered || ! $this->is_enabled() ) {
			return '';
		}

		$phone    = WhatsApp::order_phone();
		$template = (string) Settings::get( 'cart_template' );
		$vars     = $this->vars();
		$url      = WhatsApp::link( $phone, $template, $vars, 'cart' );

		if ( '' === $url ) {
			return '';
		}

		$this->rendered = true;
		Assets::enqueue_order();

		$plain = array();
		foreach ( $vars as $key => $value ) {
			$plain[ $key ] = MessageTemplate::to_plain_text( $value );
		}

		$config = array(
			'context'          => 'cart',
			'blocks'           => $blocks,
			'phone'            => $phone,
			'style'            => Settings::get( 'link_style' ),
			'template'         => $template,
			'itemTemplate'     => $this->item_template(),
			'vars'             => $plain,
			'pricesIncludeTax' => WC()->cart->display_prices_including_tax(),
		);

		return sprintf(
			'<div class="wacho-order wacho-order--cart%1$s"%2$s><a class="wacho-order-button wacho-order-button--cart" href="%3$s"%4$s data-wacho-order="%5$s">%6$s<span>%7$s</span></a></div>',
			$blocks ? ' wacho-order--cart-block' : '',
			Assets::color_style_attribute(),
			WhatsApp::esc_link( $url ),
			WhatsApp::target_attributes(),
			esc_attr( (string) wp_json_encode( $config ) ),
			Icon::chat( 20 ),
			esc_html( (string) Settings::get( 'cart_label' ) )
		);
	}
}
