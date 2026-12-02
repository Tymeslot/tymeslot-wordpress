<?php
/**
 * PHPUnit bootstrap: loads the WordPress test library (as provided by
 * wp-env's tests container, or WP_TESTS_DIR) and the plugin.
 *
 * Run with: npm run test:php
 *
 * @package Tymeslot
 */

$tymeslot_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $tymeslot_tests_dir ) {
	$tymeslot_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $tymeslot_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "Could not find the WordPress test library in {$tymeslot_tests_dir}. Run the tests with `npm run test:php` (wp-env).\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Read by the WordPress test library.

require_once $tymeslot_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__ ) . '/tymeslot.php';
	}
);

require $tymeslot_tests_dir . '/includes/bootstrap.php';
require_once __DIR__ . '/class-tymeslot-test-case.php';
