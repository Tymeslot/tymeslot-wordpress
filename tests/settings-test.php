<?php
/**
 * Settings sanitisers. These guard what reaches the snippet engine, which
 * interpolates the address raw into inline JavaScript, so the rejection
 * cases are security regressions, not just validation.
 *
 * @package Tymeslot
 */

/**
 * Settings tests.
 */
class Tymeslot_Settings_Test extends Tymeslot_Test_Case {

	/**
	 * Usernames: valid ones normalised, everything else rejected.
	 *
	 * @dataProvider usernames
	 *
	 * @param mixed  $raw      Input.
	 * @param string $expected Sanitised value.
	 */
	public function test_sanitize_username( $raw, $expected ) {
		$this->assertSame( $expected, Tymeslot_Settings::sanitize_username( $raw ) );
	}

	public function usernames() {
		return array(
			'plain'              => array( 'sarah', 'sarah' ),
			'at sign and case'   => array( ' @Sarah ', 'sarah' ),
			'digits, - and _'    => array( 'a1_b-2', 'a1_b-2' ),
			'three chars (min)'  => array( 'abc', 'abc' ),
			'thirty chars (max)' => array( str_repeat( 'a', 30 ), str_repeat( 'a', 30 ) ),
			'too short'          => array( 'ab', '' ),
			'too long'           => array( str_repeat( 'a', 31 ), '' ),
			'leading hyphen'     => array( '-sarah', '' ),
			'slash (an address)' => array( 'sarah/coaching', '' ),
			'single quote'       => array( "sa'rah", '' ),
			'double quote'       => array( 'sa"rah', '' ),
			'backslash'          => array( 'sa\\rah', '' ),
			'angle bracket'      => array( 'sa<rah', '' ),
			'space'              => array( 'sa rah', '' ),
			'non-ascii'          => array( 'sárah', '' ),
			'empty'              => array( '', '' ),
			'null'               => array( null, '' ),
		);
	}

	/**
	 * Booking page and meeting type slugs.
	 *
	 * @dataProvider slugs
	 *
	 * @param mixed  $raw      Input.
	 * @param string $expected Sanitised value.
	 */
	public function test_sanitize_slug( $raw, $expected ) {
		$this->assertSame( $expected, Tymeslot_Settings::sanitize_slug( $raw ) );
	}

	public function slugs() {
		return array(
			'plain'            => array( 'intro-call', 'intro-call' ),
			'one char'         => array( 'a', 'a' ),
			'eighty chars'     => array( str_repeat( 'a', 80 ), str_repeat( 'a', 80 ) ),
			'uppercase folded' => array( 'Coaching', 'coaching' ),
			'too long'         => array( str_repeat( 'a', 81 ), '' ),
			'two segments'     => array( 'a/b', '' ),
			'quote'            => array( "a'b", '' ),
			'script'           => array( '</script>', '' ),
			'leading _'        => array( '_a', '' ),
		);
	}

	/**
	 * Accent colours, normalised as Core does.
	 *
	 * @dataProvider colours
	 *
	 * @param mixed  $raw      Input.
	 * @param string $expected Sanitised value.
	 */
	public function test_sanitize_primary_color( $raw, $expected ) {
		$this->assertSame( $expected, Tymeslot_Settings::sanitize_primary_color( $raw ) );
	}

	public function colours() {
		return array(
			'six digits'          => array( '#14b8a6', '#14b8a6' ),
			'uppercase'           => array( '#A1B2C3', '#a1b2c3' ),
			'three digits expand' => array( '#ABC', '#aabbcc' ),
			'whitespace'          => array( ' #123456 ', '#123456' ),
			'no hash'             => array( '123456', '' ),
			'named colour'        => array( 'red', '' ),
			'four digits'         => array( '#1234', '' ),
			'injection'           => array( "#123456'", '' ),
			'empty'               => array( '', '' ),
		);
	}

	public function test_theme_locale_and_layout_validation() {
		$this->assertSame( '4', Tymeslot_Settings::sanitize_theme( '4' ) );
		$this->assertSame( '', Tymeslot_Settings::sanitize_theme( 'quill' ) );
		$this->assertSame( 'pt-BR', Tymeslot_Settings::sanitize_locale( 'pt-BR' ) );
		$this->assertSame( '', Tymeslot_Settings::sanitize_locale( 'FR' ) );
		$this->assertSame( 'default', Tymeslot_Settings::sanitize_layout( 'default' ) );
		$this->assertSame( 'column', Tymeslot_Settings::sanitize_layout( 'wide' ) );
		$this->assertSame( 'inline', Tymeslot_Settings::sanitize_mode( 'nope' ) );
	}

	public function test_dimensions_are_omitted_not_clamped() {
		$this->assertSame( 200, Tymeslot_Settings::sanitize_int_in_range( '200', 200, 2000 ) );
		$this->assertSame( 2000, Tymeslot_Settings::sanitize_int_in_range( 2000, 200, 2000 ) );
		$this->assertNull( Tymeslot_Settings::sanitize_int_in_range( '199', 200, 2000 ) );
		$this->assertNull( Tymeslot_Settings::sanitize_int_in_range( '2001', 200, 2000 ) );
		$this->assertNull( Tymeslot_Settings::sanitize_int_in_range( '12px', 200, 2000 ) );
		$this->assertSame( 700, Tymeslot_Settings::sanitize_int_in_range( 'x', 200, 2000, 700 ) );
	}

	public function test_offers_every_core_theme_and_booking_language() {
		$this->assertSame( array( '1', '2', '3', '4' ), array_map( 'strval', array_keys( Tymeslot_Settings::themes() ) ) );
		$this->assertSame(
			array( 'cs', 'de', 'en', 'es', 'fr', 'it', 'pl', 'pt', 'uk', 'nl' ),
			array_keys( Tymeslot_Settings::locales() )
		);
	}

	public function test_sanitize_whole_option() {
		$out = Tymeslot_Settings::sanitize(
			array(
				'instance_url'   => 'http://localhost:4000/',
				'username'       => '@Sarah',
				'theme'          => '3',
				'locale'         => 'nl',
				'primary_color'  => '#E11',
				'layout'         => 'bogus',
				'initial_height' => '5000',
				'max_width'      => '800',
				'unexpected'     => 'dropped',
			)
		);

		$this->assertSame(
			array(
				'instance_url'   => 'http://localhost:4000',
				'username'       => 'sarah',
				'theme'          => '3',
				'locale'         => 'nl',
				'layout'         => 'column',
				'primary_color'  => '#ee1111',
				'initial_height' => 700,
				'max_width'      => 800,
			),
			$out
		);
	}

	public function test_saving_through_the_settings_api_sanitises() {
		Tymeslot_Settings::register();
		update_option(
			Tymeslot_Settings::OPTION,
			array(
				'username'      => "x'); alert(1); ('",
				'primary_color' => 'red',
			)
		);

		$saved = get_option( Tymeslot_Settings::OPTION );
		$this->assertSame( '', $saved['username'] );
		$this->assertSame( '', $saved['primary_color'] );
		$this->assertSame( Tymeslot_Settings::DEFAULT_INSTANCE, $saved['instance_url'] );
	}

	public function test_invalid_instance_url_falls_back_to_cloud() {
		$out = Tymeslot_Settings::sanitize( array( 'instance_url' => 'javascript:alert(1)' ) );
		$this->assertSame( Tymeslot_Settings::DEFAULT_INSTANCE, $out['instance_url'] );
	}

	public function test_non_array_input_yields_defaults() {
		$out = Tymeslot_Settings::sanitize( 'nope' );
		$this->assertSame( Tymeslot_Settings::DEFAULT_INSTANCE, $out['instance_url'] );
		$this->assertSame( '', $out['username'] );
	}
}
