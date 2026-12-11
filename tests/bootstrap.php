<?php
/**
 * Bootstrap the WordPress test suite and load StyleSwitch as an MU plugin.
 */

$tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! is_string( $tests_dir ) || '' === $tests_dir || ! file_exists( $tests_dir . '/includes/functions.php' ) ) {
	throw new RuntimeException( 'Set WP_TESTS_DIR to a WordPress test suite directory.' );
}

// The WP Core bootstrap reads the PHPUnit Polyfills location only from a constant, never from the environment.
$polyfills_path = getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' );
if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) && is_string( $polyfills_path ) && '' !== $polyfills_path ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $polyfills_path );
}

require_once $tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require dirname( __DIR__ ) . '/style-switch.php';
	}
);

require $tests_dir . '/includes/bootstrap.php';
