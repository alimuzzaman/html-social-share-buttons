<?php

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}
}

$plugin_root = getenv( 'HSSB_TEST_PLUGIN_ROOT' );
if ( false === $plugin_root || '' === $plugin_root ) {
	$plugin_root = dirname( __DIR__, 2 );
}
if ( ! is_file( $plugin_root . '/html-social-share.php' ) || ! is_file( $plugin_root . '/vendor/autoload.php' ) ) {
	throw new RuntimeException( 'HSSB_TEST_PLUGIN_ROOT must contain the installed candidate and production autoloader.' );
}
$plugin_file = $plugin_root . '/html-social-share.php';
$autoload    = $plugin_root . '/vendor/autoload.php';
$tests_dir   = getenv( 'WP_TESTS_DIR' );

if ( is_file( $autoload ) ) {
	require_once $autoload;
}

if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
	$_SERVER['REQUEST_URI'] = '/';
}

if ( ! is_string( $tests_dir ) || ! is_dir( $tests_dir . '/includes' ) ) {
	$message = "WP_TESTS_DIR must point to the WordPress test library. Run this suite through Sandbox.\n";
	if ( defined( 'STDERR' ) ) {
		fwrite( STDERR, $message );
	} else {
		echo $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed CLI diagnostic.
	}
	exit( 1 );
}

if ( ! function_exists( 'tests_add_filter' ) ) {
	require_once $tests_dir . '/includes/functions.php';
}

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $plugin_file ) {
		global $zm_sh_default_options;

		require $plugin_file;
	}
);

// The Ajax tests of WordPress run admin_init, and without this each of them asks WordPress.org for updates.
tests_add_filter(
	'wp_loaded',
	static function () {
		foreach ( array( 'core', 'plugins', 'themes' ) as $type ) {
			remove_action( 'admin_init', '_maybe_update_' . $type );
		}
	}
);

tests_add_filter(
	'plugins_loaded',
	static function () {
		add_action(
			'zm_sh_add_iconset',
			static function () {
				$GLOBALS['hssb_test_plugins_loaded_iconset_hook'] = true;
			}
		);
	}
);

/**
 * A page view starts without collected assets and printed styles. All tests share one process.
 */
function hssb_test_start_page_view() {
	$assets = \Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->frontend()->assets();
	Closure::bind(
		function () {
			foreach ( get_object_vars( $this->fresh() ) as $name => $value ) {
				$this->$name = $value;
			}
		},
		$assets,
		get_class( $assets )
	)();
	foreach ( array_keys( wp_styles()->registered ) as $handle ) {
		if ( 0 === strpos( $handle, 'hssb-icons' ) ) {
			wp_deregister_style( $handle );
		}
	}
	wp_styles()->queue = array();
	wp_styles()->done  = array();
}

require $tests_dir . '/includes/bootstrap.php';
