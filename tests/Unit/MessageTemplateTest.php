<?php
/**
 * Tests for the message template renderer.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WAChatOrder\Support\MessageTemplate;

/**
 * @covers \WAChatOrder\Support\MessageTemplate
 */
final class MessageTemplateTest extends TestCase {

	public function test_replaces_all_documented_placeholders() {
		$template = "{site}: {quantity} x {product} ({variation}) @ {price}\n{url}\n{cart_items}\nTotal: {cart_total}";
		$vars     = array(
			'site'       => 'Asim Store',
			'product'    => 'Kurta',
			'variation'  => 'Size: M',
			'quantity'   => 2,
			'price'      => 'Rs 2,500',
			'url'        => 'https://example.com/product/kurta/',
			'cart_items' => '2 x Kurta',
			'cart_total' => 'Rs 5,000',
		);

		$this->assertSame(
			"Asim Store: 2 x Kurta (Size: M) @ Rs 2,500\nhttps://example.com/product/kurta/\n2 x Kurta\nTotal: Rs 5,000",
			MessageTemplate::render( $template, $vars )
		);
	}

	public function test_unknown_placeholders_are_left_alone() {
		$this->assertSame(
			'Hello {name}, about Kurta',
			MessageTemplate::render( 'Hello {name}, about {product}', array( 'product' => 'Kurta' ) )
		);
	}

	public function test_replacement_is_single_pass() {
		$rendered = MessageTemplate::render(
			'{product} costs {price}',
			array(
				'product' => 'The {price} mug',
				'price'   => '{product}',
			)
		);

		$this->assertSame( 'The {price} mug costs {product}', $rendered );
	}

	public function test_placeholders_are_case_sensitive() {
		$this->assertSame( '{Product}', MessageTemplate::render( '{Product}', array( 'product' => 'Kurta' ) ) );
	}

	public function test_lines_with_only_empty_placeholders_are_dropped() {
		$template = "Product: {product}\nVariation: {variation}\nQty: {quantity}";

		$this->assertSame(
			"Product: Mug\nQty: 1",
			MessageTemplate::render(
				$template,
				array(
					'product'   => 'Mug',
					'variation' => '',
					'quantity'  => '1',
				)
			)
		);
	}

	public function test_line_is_kept_when_one_placeholder_has_a_value() {
		$this->assertSame(
			"Mug - ()\nThanks",
			MessageTemplate::render( "{product} - ({variation})\nThanks", array( 'product' => 'Mug', 'variation' => '' ) )
		);
	}

	public function test_lines_without_placeholders_and_blank_lines_are_kept() {
		$this->assertSame(
			"Hello!\n\nI want Mug",
			MessageTemplate::render( "Hello!\r\n\r\nI want {product}", array( 'product' => 'Mug' ) )
		);
	}

	public function test_html_is_stripped_and_entities_decoded() {
		$price = '<span class="woocommerce-Price-amount amount"><bdi><span class="woocommerce-Price-currencySymbol">&#8360;</span>&nbsp;1,250.00</bdi></span>';

		$this->assertSame(
			'Tom & Jerry’s mug: ₨ 1,250.00',
			MessageTemplate::render( '{product}: {price}', array( 'product' => 'Tom &amp; Jerry&#8217;s mug', 'price' => $price ) )
		);
	}

	public function test_script_contents_are_removed() {
		$this->assertSame(
			'Mug',
			MessageTemplate::render( '{product}', array( 'product' => 'Mug<script>alert("x")</script>' ) )
		);
	}

	public function test_sale_price_markup_keeps_only_the_current_price() {
		$price = '<del aria-hidden="true"><span class="amount">Rs&nbsp;3,000</span></del> <span class="screen-reader-text">Original price was: Rs 3,000.</span><ins><span class="amount">Rs&nbsp;2,500</span></ins><span class="screen-reader-text">Current price is: Rs 2,500.</span>';

		$this->assertSame( 'Rs 2,500', MessageTemplate::to_plain_text( $price ) );
	}

	public function test_screen_reader_text_is_dropped_from_price_ranges() {
		$range = '<span class="woocommerce-Price-amount amount">Rs&nbsp;1,800</span> &ndash; <span class="woocommerce-Price-amount amount">Rs&nbsp;2,300</span><span class=\'screen-reader-text\'>Price range: Rs 1,800 through Rs 2,300</span>';

		$this->assertSame( 'Rs 1,800 – Rs 2,300', MessageTemplate::to_plain_text( $range ) );
	}

	public function test_urdu_text_and_emoji_survive_untouched() {
		$template = "السلام علیکم! 👋\nمجھے {product} چاہیے ({quantity} عدد) 🛒";

		$this->assertSame(
			"السلام علیکم! 👋\nمجھے لان کا سوٹ 🌸 چاہیے (۲ عدد) 🛒",
			MessageTemplate::render(
				$template,
				array(
					'product'  => 'لان کا سوٹ 🌸',
					'quantity' => '۲',
				)
			)
		);
	}

	public function test_multi_line_values_keep_their_line_breaks() {
		$items = "1 x Mug - Rs 500\r\n2 x Kurta - Rs 5,000";

		$this->assertSame(
			"Order:\n1 x Mug - Rs 500\n2 x Kurta - Rs 5,000",
			MessageTemplate::render( "Order:\n{cart_items}", array( 'cart_items' => $items ) )
		);
	}

	public function test_whitespace_inside_values_is_collapsed() {
		$this->assertSame( 'Blue Shirt', MessageTemplate::to_plain_text( "  Blue \t\u{00A0} Shirt  " ) );
	}

	public function test_non_scalar_values_render_empty() {
		$this->assertSame(
			'ok [] [] []',
			MessageTemplate::render(
				'{ok} [{a}] [{b}] [{c}]',
				array(
					'ok' => 'ok',
					'a'  => array( 'x' ),
					'b'  => null,
					'c'  => true,
				)
			)
		);
	}

	public function test_numbers_are_rendered() {
		$this->assertSame( '3 x 9.5', MessageTemplate::render( '{quantity} x {price}', array( 'quantity' => 3, 'price' => 9.5 ) ) );
	}

	public function test_invalid_placeholder_keys_are_ignored() {
		$this->assertSame( '{Bad Key}', MessageTemplate::render( '{Bad Key}', array( 'Bad Key' => 'x' ) ) );
	}

	public function test_invalid_utf8_is_cleaned_instead_of_breaking() {
		$this->assertSame( 'Mug ok', MessageTemplate::render( "{product} ok", array( 'product' => "Mug\xC3" ) ) );
	}

	public function test_placeholders_lists_unique_names_in_order() {
		$this->assertSame(
			array( 'product', 'price', 'url' ),
			MessageTemplate::placeholders( '{product} {price} {product} {url} {Not_this}' )
		);
	}
}
