<?php
/*
Plugin Name: HTML Social Share Buttons
Plugin URI: https://wordpress.org/plugins/html-social-share-buttons/
Description: Lightweight HTML & CSS social share & follow buttons for Blocks, Elementor & WPBakery. Local icons, Copy link, Native share — zero frontend JS by default.
Author: Alimuzzaman Alim
Version: 3.12.0
Author URI: https://alim.dev
Text Domain: html-social-share-buttons
Domain Path: /languages
Requires at least: 5.3
Requires PHP: 7.0
License: GPLv2
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Canonical installation constants.  Legacy zm_sh_* names are compatibility
 * aliases supplied after the canonical kernel is composed.
 */
if ( ! defined( 'HSSB_PLUGIN_FILE' ) ) {
	define( 'HSSB_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'HSSB_PLUGIN_DIR' ) ) {
	define( 'HSSB_PLUGIN_DIR', plugin_dir_path( HSSB_PLUGIN_FILE ) );
}
if ( ! defined( 'HSSB_PLUGIN_URL' ) ) {
	define( 'HSSB_PLUGIN_URL', plugin_dir_url( HSSB_PLUGIN_FILE ) );
}
if ( ! defined( 'HSSB_ASSETS_URL' ) ) {
	define( 'HSSB_ASSETS_URL', HSSB_PLUGIN_URL . 'assets/' );
}

$hssb_autoload = __DIR__ . '/vendor/autoload.php';
if ( ! is_readable( $hssb_autoload ) ) {
	if ( ! function_exists( 'hssb_missing_autoloader_message' ) ) {
		function hssb_missing_autoloader_message() {
			return __( 'HTML Social Share Buttons is missing its required production dependencies. Install a packaged release, or run Composer before activating this source checkout.', 'html-social-share-buttons' );
		}
	}

	if ( ! function_exists( 'hssb_fail_missing_autoloader_activation' ) ) {
		function hssb_fail_missing_autoloader_activation() {
			wp_die(
				esc_html( hssb_missing_autoloader_message() ),
				esc_html__( 'HTML Social Share Buttons cannot be activated', 'html-social-share-buttons' ),
				array( 'back_link' => true )
			);
		}
	}

	if ( ! function_exists( 'hssb_missing_autoloader_admin_notice' ) ) {
		function hssb_missing_autoloader_admin_notice() {
			echo '<div class="notice notice-error"><p>' .
				esc_html( hssb_missing_autoloader_message() ) .
				'</p></div>';
		}
	}

	register_activation_hook( __FILE__, 'hssb_fail_missing_autoloader_activation' );
	add_action( 'admin_notices', 'hssb_missing_autoloader_admin_notice' );
	add_action( 'network_admin_notices', 'hssb_missing_autoloader_admin_notice' );
	unset( $hssb_autoload );

	return;
}
require_once $hssb_autoload;
unset( $hssb_autoload );

/*
 * The canonical kernel owns service construction and operational hooks. The
 * compatibility API is registered only after that graph exists, so old global
 * functions/classes can delegate without becoming another bootstrap path.
 */
\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApiRegistrar::prepare(
	HSSB_PLUGIN_FILE
);

/*
 * Boot at widgets_init priority 1 (invoked by core wp_widgets_init at init:1)
 * with an init:1 fallback so add-ons hooking plugins_loaded, after_setup_theme,
 * or init:0 register zm_sh_add_iconset callbacks before composition, bundled
 * translations load before ShareWidget::__construct(), and widgets register at
 * widgets_init:10 before wp_widgets_init finishes.
 */
$hssb_bootstrap = function () {
	static $hssb_booted = false;
	if ( $hssb_booted ) {
		return;
	}
	$hssb_booted = true;

	$hssb_settings = new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsRepository(
		\Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig::OPTION_NAME,
		new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec()
	);
	$hssb_plugin = ( new \Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginFactory() )->create(
		rtrim( HSSB_PLUGIN_DIR, '/\\' ),
		$hssb_settings,
		array(),
		null,
		array(
			'\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApiRegistrar',
			'importThirdPartyIconSets',
		)
	);
	$hssb_plugin->boot();
	\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApiRegistrar::register(
		$hssb_plugin,
		HSSB_PLUGIN_FILE
	);
};
add_action( 'widgets_init', $hssb_bootstrap, 1 );
add_action( 'init', $hssb_bootstrap, 1 );
unset( $hssb_bootstrap );
