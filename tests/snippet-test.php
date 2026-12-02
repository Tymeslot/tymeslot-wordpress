<?php
/**
 * Snippet engine behaviour beyond the golden file: addresses, defaults from
 * settings, labels, live-only markup, and injection attempts.
 *
 * @package Tymeslot
 */

/**
 * Snippet engine tests.
 */
class Tymeslot_Snippet_Test extends Tymeslot_Test_Case {

	public function test_no_username_renders_nothing() {
		$this->save_settings( array( 'username' => '' ) );

		foreach ( array_keys( Tymeslot_Settings::modes() ) as $mode ) {
			$this->assertSame( '', Tymeslot_Snippet::render( $mode, array() ), $mode );
			$this->assertNull( Tymeslot_Snippet::render_live( $mode, array() ), $mode );
		}
	}

	public function test_saved_username_is_the_fallback() {
		$html = Tymeslot_Snippet::render( 'inline', array() );
		$this->assertStringContainsString( 'data-username="sarah"', $html );
	}

	public function test_page_joins_the_address_and_type_is_separate() {
		$html = Tymeslot_Snippet::render(
			'inline',
			array(
				'page'         => 'coaching',
				'meeting_type' => 'intro-call',
			)
		);
		$this->assertStringContainsString( 'data-username="sarah/coaching" data-meeting-type="intro-call"', $html );

		$link = Tymeslot_Snippet::render(
			'link',
			array(
				'page'         => 'coaching',
				'meeting_type' => 'intro-call',
			)
		);
		$this->assertStringContainsString( 'href="' . self::INSTANCE . '/sarah/coaching/intro-call"', $link );
	}

	public function test_type_alone_opens_on_the_main_page() {
		$html = Tymeslot_Snippet::render( 'popup', array( 'meeting_type' => 'intro-call' ) );
		$this->assertStringContainsString( "TymeslotBooking.open('sarah', {meetingType: 'intro-call'})", $html );
		$this->assertStringContainsString( 'href="' . self::INSTANCE . '/sarah/intro-call"', $html );
	}

	/**
	 * A segment given but invalid must void the embed rather than silently
	 * open the main page (or any other page) instead.
	 *
	 * @dataProvider invalid_segments
	 *
	 * @param string $key   Attribute.
	 * @param string $value Invalid value.
	 */
	public function test_invalid_page_or_type_renders_nothing( $key, $value ) {
		foreach ( array_keys( Tymeslot_Settings::modes() ) as $mode ) {
			$this->assertSame( '', Tymeslot_Snippet::render( $mode, array( $key => $value ) ), "$mode $key" );
		}
	}

	public function invalid_segments() {
		return array(
			'page with slash'  => array( 'page', 'a/b' ),
			'page with quote'  => array( 'page', "x');alert(1);('" ),
			'type with quote'  => array( 'meeting_type', "x');alert(1);('" ),
			'type with markup' => array( 'meeting_type', '"><script>alert(1)</script>' ),
			'type with space'  => array( 'meeting_type', 'intro call' ),
			'page too long'    => array( 'page', str_repeat( 'a', 81 ) ),
		);
	}

	/**
	 * Hostile values in every free-text field must never reach the output
	 * unescaped, in any mode.
	 */
	public function test_hostile_input_never_reaches_output() {
		$payload = "\"'><script>alert(1)</script>\\";
		$args    = array(
			'username'       => $payload,
			'theme'          => $payload,
			'locale'         => $payload,
			'primary_color'  => $payload,
			'layout'         => $payload,
			'initial_height' => $payload,
			'max_width'      => $payload,
			'label'          => $payload,
		);

		// Once with the hostile username, once with the saved (valid) one so
		// the other fields are actually rendered.
		$with_valid_username = $args;
		unset( $with_valid_username['username'] );

		foreach ( array( $args, $with_valid_username ) as $set ) {
			foreach ( array_keys( Tymeslot_Settings::modes() ) as $mode ) {
				$html = Tymeslot_Snippet::render( $mode, $set );
				$this->assertStringNotContainsString( '<script>alert', $html, $mode );
				$this->assertStringNotContainsString( "'>", $html, $mode );
			}
		}
		$this->assertSame( '', Tymeslot_Snippet::render( 'popup', $args ) );

		// A hostile label with a valid username is shown as text, escaped.
		$html = Tymeslot_Snippet::render( 'popup', array( 'label' => '<b>Book</b> "now"' ) );
		$this->assertStringContainsString( '>Book &quot;now&quot;</a>', $html );
	}

	public function test_popup_is_a_link_with_no_native_alert() {
		$html = Tymeslot_Snippet::render( 'popup', array() );

		$this->assertStringStartsWith( "<!-- Tymeslot Popup -->\n<a href=\"" . self::INSTANCE . '/sarah" target="_blank" rel="noopener"', $html );
		$this->assertStringContainsString( 'event.preventDefault();TymeslotBooking.open', $html );
		$this->assertStringNotContainsString( 'alert(', $html );
		$this->assertStringNotContainsString( '<button', $html );
	}

	public function test_live_popup_gets_button_styling_but_the_snippet_does_not() {
		$live = Tymeslot_Snippet::render_live( 'popup', array() );
		$this->assertStringContainsString( '<a class="wp-element-button tymeslot-popup-button" href=', $live['markup'] );

		$this->assertStringNotContainsString( 'wp-element-button', Tymeslot_Snippet::render( 'popup', array() ) );
		$this->assertStringNotContainsString( 'wp-element-button', Tymeslot_Snippet::render_live( 'link', array() )['markup'] );
	}

	public function test_live_markup_never_carries_a_script_tag() {
		foreach ( array_keys( Tymeslot_Settings::modes() ) as $mode ) {
			$live = Tymeslot_Snippet::render_live( $mode, array() );
			$this->assertStringNotContainsString( '<script', $live['markup'], $mode );
		}

		$floating = Tymeslot_Snippet::render_live( 'floating', array() );
		$this->assertStringContainsString( "TymeslotBooking.initFloating('sarah')", $floating['inline_js'] );
		$this->assertStringNotContainsString( '<script', $floating['inline_js'] );
	}

	public function test_copyable_snippet_loads_embed_js_from_the_instance() {
		foreach ( array( 'inline', 'popup', 'floating' ) as $mode ) {
			$this->assertStringContainsString( '<script src="' . self::INSTANCE . '/embed.js" async></script>', Tymeslot_Snippet::render( $mode, array() ), $mode ); // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Expected snippet text, not a script tag.
		}
		$this->assertStringNotContainsString( 'embed.js', Tymeslot_Snippet::render( 'link', array() ) );
	}

	public function test_self_hosted_instance_is_used_and_cloud_is_never_hard_coded() {
		$this->save_settings( array( 'instance_url' => 'https://cal.example.org/' ) );

		foreach ( array_keys( Tymeslot_Settings::modes() ) as $mode ) {
			$html = Tymeslot_Snippet::render( $mode, array() );
			$this->assertStringNotContainsString( 'tymeslot.app', $html, $mode );
		}
		$this->assertStringContainsString( 'href="https://cal.example.org/sarah"', Tymeslot_Snippet::render( 'link', array() ) );
	}

	/**
	 * A segment given but invalid voids the embed.
	 *
	 * @dataProvider labels
	 *
	 * @param string $locale Locale.
	 * @param string $popup  Popup label.
	 * @param string $link   Link label.
	 */
	public function test_default_labels_follow_the_embed_language( $locale, $popup, $link ) {
		$this->assertStringContainsString( '>' . $popup . '</a>', Tymeslot_Snippet::render( 'popup', array( 'locale' => $locale ) ) );
		$this->assertStringContainsString( '>' . $link . '</a>', Tymeslot_Snippet::render( 'link', array( 'locale' => $locale ) ) );
	}

	public function labels() {
		return array(
			'auto'                           => array( '', 'Book a Meeting', 'Schedule a meeting' ),
			'french'                         => array( 'fr', 'Réserver une réunion', 'Planifier une réunion' ),
			'german'                         => array( 'de', 'Termin buchen', 'Termin vereinbaren' ),
			'dutch'                          => array( 'nl', 'Afspraak boeken', 'Plan een afspraak' ),
			'regional falls back to English' => array( 'pt-BR', 'Book a Meeting', 'Schedule a meeting' ),
		);
	}

	public function test_custom_label_wins_over_the_default() {
		$this->assertStringContainsString(
			'>Réserver</a>',
			Tymeslot_Snippet::render(
				'popup',
				array(
					'locale' => 'fr',
					'label'  => 'Réserver',
				)
			)
		);
	}

	public function test_site_defaults_apply_and_per_embed_values_override_them() {
		$this->save_settings(
			array(
				'theme'          => '3',
				'primary_color'  => '#14b8a6',
				'locale'         => 'de',
				'layout'         => 'column',
				'initial_height' => 700,
				'max_width'      => 1000,
			)
		);

		$this->assertStringContainsString(
			'data-username="sarah" data-locale="de" data-theme="3" data-primary-color="#14b8a6" data-layout="column" data-initial-height="700" data-max-width="1000"',
			Tymeslot_Snippet::render( 'inline', array() )
		);

		$this->assertStringContainsString(
			'data-locale="fr" data-theme="4" data-primary-color="#e11d48" data-initial-height="900"',
			Tymeslot_Snippet::render(
				'inline',
				array(
					'theme'          => '4',
					'primary_color'  => '#E11D48',
					'locale'         => 'fr',
					'layout'         => 'default',
					'initial_height' => '900',
				)
			)
		);
	}

	public function test_page_and_type_are_never_taken_from_settings() {
		$this->save_settings(
			array(
				'page'         => 'coaching',
				'meeting_type' => 'intro-call',
			)
		);

		$this->assertStringContainsString( 'data-username="sarah"></div>', Tymeslot_Snippet::render( 'inline', array() ) );
	}
}
