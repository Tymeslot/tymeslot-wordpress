<?php
/**
 * The plugin's WordPress entry points: shortcode, block, REST route, asset
 * loading, admin screen and uninstall.
 *
 * @package Tymeslot
 */

/**
 * Integration tests.
 */
class Tymeslot_Integration_Test extends Tymeslot_Test_Case {


	public function test_shortcode_is_registered_and_maps_every_attribute() {
		$this->assertTrue( shortcode_exists( 'tymeslot' ) );

		$html = do_shortcode( '[tymeslot page="coaching" type="intro-call" theme="3" color="#ABC" locale="fr" layout="column" height="800" width="900"]' );

		$this->assertStringContainsString(
			'data-username="sarah/coaching" data-meeting-type="intro-call" data-locale="fr" data-theme="3" data-primary-color="#aabbcc" data-layout="column" data-initial-height="800" data-max-width="900"',
			$html
		);
	}

	public function test_shortcode_label_and_mode() {
		$html = do_shortcode( '[tymeslot mode="link" label="Book with me"]' );
		$this->assertSame( '<a href="' . self::INSTANCE . '/sarah">Book with me</a>', $html );
	}

	public function test_shortcode_notice_only_for_editors() {
		$this->save_settings( array( 'username' => '' ) );

		wp_set_current_user( 0 );
		$this->assertSame( '', do_shortcode( '[tymeslot]' ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertStringContainsString( 'tymeslot-shortcode-notice', do_shortcode( '[tymeslot]' ) );
		$this->assertStringContainsString( 'tymeslot-shortcode-notice', do_shortcode( '[tymeslot username="sarah" type="bad slug"]' ) );
	}


	public function test_block_is_registered_with_every_attribute() {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( 'tymeslot/booking' );

		$this->assertNotNull( $type, 'build/block.json must exist and register the block' );
		foreach ( array( 'username', 'page', 'meetingType', 'mode', 'theme', 'primaryColor', 'locale', 'layout', 'initialHeight', 'maxWidth', 'buttonLabel' ) as $attr ) {
			$this->assertArrayHasKey( $attr, $type->attributes, $attr );
		}
	}

	public function test_block_renders_through_the_engine_in_a_wrapper() {
		$html = do_blocks( '<!-- wp:tymeslot/booking {"mode":"popup","page":"coaching","meetingType":"intro-call","primaryColor":"#0ea5e9","buttonLabel":"Book"} /-->' );

		$this->assertStringContainsString( 'class="tymeslot-block wp-block-tymeslot-booking"', $html );
		$this->assertStringContainsString( "TymeslotBooking.open('sarah/coaching', {meetingType: 'intro-call', primaryColor: '#0ea5e9'})", $html );
		$this->assertStringContainsString( 'class="wp-element-button tymeslot-popup-button"', $html );
		$this->assertStringContainsString( '>Book</a>', $html );
	}

	public function test_block_without_username_renders_nothing() {
		$this->save_settings( array( 'username' => '' ) );
		$this->assertSame( '', trim( do_blocks( '<!-- wp:tymeslot/booking /-->' ) ) );
	}

	public function test_built_block_matches_its_source_attributes() {
		$root  = dirname( __DIR__ );
		$src   = json_decode( file_get_contents( $root . '/src/block.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$built = json_decode( file_get_contents( $root . '/build/block.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		$this->assertSame( $src['attributes'], $built['attributes'], 'Run `npm run build`: build/ is stale.' );
		$this->assertSame( $src['version'], $built['version'], 'Run `npm run build`: build/ is stale.' );
	}


	public function test_runtime_and_guard_load_only_for_modes_that_need_them() {
		Tymeslot_Embed::render( 'link', array() );
		$this->assertFalse( wp_script_is( Tymeslot_Assets::HANDLE, 'enqueued' ), 'link needs no runtime' );

		Tymeslot_Embed::render( 'inline', array() );
		$this->assertTrue( wp_script_is( Tymeslot_Assets::HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_script_is( Tymeslot_Assets::GUARD_HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_script_is( Tymeslot_Assets::DETECT_HANDLE, 'registered' ) );
		$this->assertTrue( wp_style_is( Tymeslot_Assets::GUARD_HANDLE, 'enqueued' ) );

		$this->assertSame( self::INSTANCE . '/embed.js', wp_scripts()->registered[ Tymeslot_Assets::HANDLE ]->src );
	}

	public function test_floating_init_is_attached_once_as_inline_script() {
		Tymeslot_Embed::render( 'floating', array() );

		$after = array_values( array_filter( (array) wp_scripts()->get_data( Tymeslot_Assets::HANDLE, 'after' ) ) );
		$this->assertCount( 1, $after );
		$this->assertStringContainsString( "TymeslotBooking.initFloating('sarah')", $after[0] );
	}

	public function test_guard_config_points_at_the_instance_origin() {
		$this->save_settings( array( 'instance_url' => 'https://cal.example.org:8443/sub' ) );
		Tymeslot_Embed::render( 'inline', array() );

		$data = wp_scripts()->get_data( Tymeslot_Assets::GUARD_HANDLE, 'data' );
		$this->assertStringContainsString( '"origin":"https://cal.example.org:8443"', $data );
		$this->assertStringContainsString( '"securityUrl":"https://cal.example.org:8443/sub/dashboard/embed"', $data );
		// wp_localize_script() casts scalars to strings: false is "" (falsy in JS).
		$this->assertStringContainsString( '"isAdmin":""', $data );
	}


	public function test_snippet_route_requires_manage_options() {
		$request = new WP_REST_Request( 'POST', '/tymeslot/v1/snippet' );
		$request->set_param( 'mode', 'inline' );

		wp_set_current_user( 0 );
		$this->assertSame( 401, rest_do_request( $request )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );
	}

	public function test_snippet_route_returns_the_copyable_snippet() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$request = new WP_REST_Request( 'POST', '/tymeslot/v1/snippet' );
		$request->set_body_params(
			array(
				'mode'          => 'popup',
				'username'      => 'sarah',
				'page'          => 'coaching',
				'meeting_type'  => 'intro-call',
				'primary_color' => '#e11d48',
				'locale'        => 'de',
			)
		);
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertSame( 'popup', $data['mode'] );
		$this->assertStringContainsString( "TymeslotBooking.open('sarah/coaching', {meetingType: 'intro-call', locale: 'de', primaryColor: '#e11d48'})", $data['snippet'] );
		$this->assertStringContainsString( '>Termin buchen</a>', $data['snippet'] );
		$this->assertStringContainsString( '/embed.js" async></script>', $data['snippet'] );
		$this->assertStringNotContainsString( 'wp-element-button', $data['snippet'] );
	}


	public function test_admin_page_renders_every_tab_for_admins() {
		// The admin class is only loaded in wp-admin.
		require_once dirname( __DIR__ ) . '/includes/class-tymeslot-admin.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'toplevel_page_tymeslot' );

		foreach ( array( 'setup', 'generator', 'help' ) as $tab ) {
			$_GET['tab'] = $tab;
			ob_start();
			Tymeslot_Admin::render_page();
			$html = ob_get_clean();

			$this->assertStringContainsString( 'assets/img/wordmark.svg', $html, $tab );
			$this->assertStringNotContainsString( '<svg', $html, $tab );
		}
		unset( $_GET['tab'] );

		$this->assertStringContainsString( 'id="tymeslot-gen-meeting-type"', $this->render_tab( 'generator' ) );
		$this->assertStringContainsString( 'name="tymeslot_settings[primary_color]"', $this->render_tab( 'setup' ) );
	}

	/**
	 * Render one admin tab.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	private function render_tab( $tab ) {
		$_GET['tab'] = $tab;
		ob_start();
		Tymeslot_Admin::render_page();
		unset( $_GET['tab'] );

		return ob_get_clean();
	}


	public function test_uninstall_removes_the_option() {
		$this->assertNotSame( 'missing', get_option( Tymeslot_Settings::OPTION, 'missing' ) );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'tymeslot/tymeslot.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core's constant.
		}
		include dirname( __DIR__ ) . '/uninstall.php';

		$this->assertSame( 'missing', get_option( Tymeslot_Settings::OPTION, 'missing' ) );
	}
}
