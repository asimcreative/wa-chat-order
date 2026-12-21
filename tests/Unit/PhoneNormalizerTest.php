<?php
/**
 * Tests for the phone normaliser.
 *
 * @package WAChatOrder
 */

namespace WAChatOrder\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WAChatOrder\Support\PhoneNormalizer;

/**
 * @covers \WAChatOrder\Support\PhoneNormalizer
 */
final class PhoneNormalizerTest extends TestCase {

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function pakistani_numbers() {
		return array(
			'local mobile'               => array( '03001234567', '923001234567' ),
			'local with dash'            => array( '0300-1234567', '923001234567' ),
			'local with spaces'          => array( '0300 123 4567', '923001234567' ),
			'plus prefix'                => array( '+923001234567', '923001234567' ),
			'plus prefix formatted'      => array( '+92 (300) 123-4567', '923001234567' ),
			'double zero prefix'         => array( '00923001234567', '923001234567' ),
			'bare country code'          => array( '923001234567', '923001234567' ),
			'dots as separators'         => array( '0333.765.4321', '923337654321' ),
			'non-breaking space'         => array( "0321\u{00A0}1234567", '923211234567' ),
			'tabs and newlines'          => array( " 0345\t1234567\n", '923451234567' ),
			'plus prefix with trunk 0'   => array( '+92 0300 1234567', '923001234567' ),
			'plus prefix with (0)'       => array( '+92 (0)300 1234567', '923001234567' ),
			'00 prefix with trunk 0'     => array( '0092-0300-1234567', '923001234567' ),
			'en dash'                    => array( "0300\u{2013}1234567", '923001234567' ),
			'em dash with spaces'        => array( "0300 \u{2014} 1234567", '923001234567' ),
			'non-breaking hyphen'        => array( "+92\u{2011}300\u{2011}1234567", '923001234567' ),
			'minus sign'                 => array( "0300\u{2212}1234567", '923001234567' ),
		);
	}

	/**
	 * @dataProvider pakistani_numbers
	 *
	 * @param string $raw      Input.
	 * @param string $expected Expected output.
	 */
	public function test_pakistani_mobile_numbers( $raw, $expected ) {
		$this->assertSame( $expected, PhoneNormalizer::normalize( $raw ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function international_numbers() {
		return array(
			'uk with plus'           => array( '+44 20 7946 0958', '442079460958' ),
			'us with double zero'    => array( '001 (415) 555-0123', '14155550123' ),
			'uae with plus'          => array( '+971-50-123-4567', '971501234567' ),
			'saudi with plus'        => array( '+966 5 1234 5678', '966512345678' ),
			'already international'  => array( '14155550123', '14155550123' ),
			'pakistani landline +92' => array( '+92 21 3456 7890', '922134567890' ),
			'uk with (0)'            => array( '+44 (0)20 7946 0958', '442079460958' ),
			'german with 00 and (0)' => array( '0049 (0) 151 23456789', '4915123456789' ),
			'landline +92 with (0)'  => array( '+92 (0)21 3456 7890', '922134567890' ),
			'(0) later in a number'  => array( '+44 20 7946 (0)958', '442079460958' ),
		);
	}

	/**
	 * @dataProvider international_numbers
	 *
	 * @param string $raw      Input.
	 * @param string $expected Expected output.
	 */
	public function test_international_numbers( $raw, $expected ) {
		$this->assertSame( $expected, PhoneNormalizer::normalize( $raw ) );
	}

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public function invalid_numbers() {
		return array(
			'empty'                    => array( '' ),
			'only separators'          => array( ' - ( ) . ' ),
			'letters'                  => array( '0300-CALL-NOW' ),
			'local landline'           => array( '021 3456 7890' ),
			'pk mobile missing digit'  => array( '0300123456' ),
			'pk mobile extra digit'    => array( '030012345678' ),
			'ten digits without 0'     => array( '3001234567' ),
			'us national without 1'    => array( '4155550123' ),
			'too short international'  => array( '+1234567' ),
			'plus prefix landline typo' => array( '+92 021 3456 7890' ),
			'too long international'   => array( '+1234567890123456' ),
			'plus then zero'           => array( '+0123456789' ),
			'triple zero'              => array( '000923001234567' ),
			'plus in the middle'       => array( '92+3001234567' ),
			'two plus signs'           => array( '++923001234567' ),
			'html'                     => array( '<b>03001234567</b>' ),
			'null'                     => array( null ),
			'array'                    => array( array( '03001234567' ) ),
			'arabic-indic digits'      => array( '٠٣٠٠١٢٣٤٥٦٧' ),
		);
	}

	/**
	 * @dataProvider invalid_numbers
	 *
	 * @param mixed $raw Input.
	 */
	public function test_invalid_numbers_are_rejected( $raw ) {
		$this->assertSame( '', PhoneNormalizer::normalize( $raw ) );
		$this->assertFalse( PhoneNormalizer::is_valid( $raw ) );
	}

	public function test_integer_input_is_accepted() {
		$this->assertSame( '923001234567', PhoneNormalizer::normalize( 923001234567 ) );
	}

	public function test_is_valid_for_good_number() {
		$this->assertTrue( PhoneNormalizer::is_valid( '0300 1234567' ) );
	}
}
