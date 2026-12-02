<?php
/**
 * Shared base for the plugin's tests: a known settings state and helpers.
 *
 * @package Tymeslot
 */

/**
 * Base test case.
 */
abstract class Tymeslot_Test_Case extends WP_UnitTestCase {

	const INSTANCE = 'https://book.example.test';

	/**
	 * Start every test from saved settings with only an instance and a
	 * username, so defaults never leak between tests.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		$this->save_settings( array() );
		$this->reset_scripts();
	}

	/**
	 * Save the option directly (bypassing sanitize) with the given overrides.
	 *
	 * @param array<string,mixed> $overrides Values over the test baseline.
	 * @return void
	 */
	protected function save_settings( array $overrides ) {
		// The Settings API sanitiser would fill blanks with factory defaults;
		// tests need exact values (Tymeslot_Settings_Test covers sanitising).
		remove_all_filters( 'sanitize_option_' . Tymeslot_Settings::OPTION );

		update_option(
			Tymeslot_Settings::OPTION,
			array_merge(
				array(
					'instance_url'   => self::INSTANCE,
					'username'       => 'sarah',
					'theme'          => '',
					'locale'         => '',
					'primary_color'  => '',
					'layout'         => '',
					'initial_height' => '',
					'max_width'      => '',
				),
				$overrides
			)
		);
	}

	/**
	 * Fresh script/style registries and a reset enqueue flag.
	 *
	 * @return void
	 */
	protected function reset_scripts() {
		$GLOBALS['wp_scripts'] = new WP_Scripts();
		$GLOBALS['wp_styles']  = new WP_Styles();

		$flag = new ReflectionProperty( 'Tymeslot_Assets', 'enqueued' );
		$flag->setAccessible( true );
		$flag->setValue( null, false );
	}
}
