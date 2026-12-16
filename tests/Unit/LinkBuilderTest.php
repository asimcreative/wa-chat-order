<?php
/**
 * Tests for the link builder.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WAChatOrder\Support\LinkBuilder;
use WAChatOrder\Support\MessageTemplate;
use WAChatOrder\Support\PhoneNormalizer;

/**
 * @covers \WAChatOrder\Support\LinkBuilder
 */
final class LinkBuilderTest extends TestCase {

	public function test_wa_me_link_without_message() {
		$this->assertSame( 'https://wa.me/923001234567', LinkBuilder::build( '923001234567' ) );
	}

	public function test_wa_me_link_with_message() {
		$this->assertSame(
			'https://wa.me/923001234567?text=Hello%20there%21',
			LinkBuilder::build( '923001234567', 'Hello there!' )
		);
	}

	public function test_api_link_without_message() {
		$this->assertSame(
			'https://api.whatsapp.com/send?phone=923001234567',
			LinkBuilder::build( '923001234567', '', LinkBuilder::STYLE_API )
		);
	}

	public function test_api_link_with_message() {
		$this->assertSame(
			'https://api.whatsapp.com/send?phone=923001234567&text=Hi%20%26%20bye',
			LinkBuilder::build( '923001234567', 'Hi & bye', LinkBuilder::STYLE_API )
		);
	}

	public function test_unknown_style_falls_back_to_wa_me() {
		$this->assertSame( 'https://wa.me/923001234567?text=Hi', LinkBuilder::build( '923001234567', 'Hi', 'bogus' ) );
	}

	public function test_reserved_characters_are_encoded() {
		$url = LinkBuilder::build( '923001234567', 'Price: Rs 1,000 + tax? #1 50% off / now = yes & more' );

		$this->assertSame(
			'https://wa.me/923001234567?text=Price%3A%20Rs%201%2C000%20%2B%20tax%3F%20%231%2050%25%20off%20%2F%20now%20%3D%20yes%20%26%20more',
			$url
		);
		$this->assertSame( 1, substr_count( $url, '?' ), 'Only the query separator may be a literal "?".' );
		$this->assertStringNotContainsString( '&', $url );
		$this->assertStringNotContainsString( '#', $url );
	}

	public function test_newlines_are_normalised_and_encoded() {
		$this->assertSame(
			'https://wa.me/923001234567?text=Line%201%0ALine%202',
			LinkBuilder::build( '923001234567', "Line 1\r\nLine 2" )
		);
	}

	public function test_urdu_and_emoji_are_percent_encoded_as_utf8() {
		$url = LinkBuilder::build( '923001234567', 'سلام 👋' );

		$this->assertSame( 'https://wa.me/923001234567?text=%D8%B3%D9%84%D8%A7%D9%85%20%F0%9F%91%8B', $url );
		$this->assertSame( 'سلام 👋', rawurldecode( substr( $url, strlen( 'https://wa.me/923001234567?text=' ) ) ) );
	}

	public function test_whitespace_only_message_is_omitted() {
		$this->assertSame( 'https://wa.me/923001234567', LinkBuilder::build( '923001234567', " \n " ) );
	}

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public function bad_phones() {
		return array(
			'empty'          => array( '' ),
			'with plus'      => array( '+923001234567' ),
			'with spaces'    => array( '92 300 1234567' ),
			'leading zero'   => array( '03001234567' ),
			'too short'      => array( '1234567' ),
			'too long'       => array( '1234567890123456' ),
			'path injection' => array( '923001234567/../evil' ),
			'query'          => array( '923001234567?x=1' ),
			'null'           => array( null ),
		);
	}

	/**
	 * @dataProvider bad_phones
	 *
	 * @param mixed $phone Phone input.
	 */
	public function test_rejects_numbers_that_are_not_normalised( $phone ) {
		$this->assertSame( '', LinkBuilder::build( $phone, 'Hi' ) );
	}

	public function test_end_to_end_from_raw_number_and_template() {
		$phone   = PhoneNormalizer::normalize( '0300-1234567' );
		$message = MessageTemplate::render(
			"Hi {site}! I'd like to order:\n{quantity} x {product} ({price})",
			array(
				'site'     => 'Asim &amp; Co',
				'quantity' => 2,
				'product'  => 'Kurta',
				'price'    => '<span>Rs&nbsp;2,500</span>',
			)
		);

		$this->assertSame(
			'https://wa.me/923001234567?text=Hi%20Asim%20%26%20Co%21%20I%27d%20like%20to%20order%3A%0A2%20x%20Kurta%20%28Rs%202%2C500%29',
			LinkBuilder::build( $phone, $message )
		);
	}

	public function test_styles_lists_supported_values() {
		$this->assertSame( array( 'wa_me', 'api' ), LinkBuilder::styles() );
	}
}
