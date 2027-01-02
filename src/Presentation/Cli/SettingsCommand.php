<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Cli;

use Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin\SettingsAjaxController;
use WP_CLI;

/**
 * `wp hssb`: the same export, import and reset as on the settings page.
 */
final class SettingsCommand {
	private $settings;
	private $name;

	public function __construct( SettingsAjaxController $settings, $name ) {
		$this->settings = $settings;
		$this->name = (string) $name;
	}

	public function registerHooks() {
		foreach ( array( 'export', 'import', 'reset' ) as $action ) {
			WP_CLI::add_command( $this->name . ' ' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Prints the saved settings as JSON, in the form that the settings page exports.
	 *
	 * ## EXAMPLES
	 *
	 *     wp hssb export > settings.json
	 */
	public function export() {
		WP_CLI::line( (string) wp_json_encode( $this->settings->backup(), JSON_PRETTY_PRINT ) );
	}

	/**
	 * Replaces the settings with those of a file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : A file from "wp hssb export" or from the settings page. Use - to read standard input.
	 *
	 * ## EXAMPLES
	 *
	 *     wp hssb import settings.json
	 */
	public function import( $args ) {
		$file = '-' === $args[0] ? 'php://stdin' : $args[0];
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The person at the command line names a local file, and gets an own message when it cannot be read.
		$json = function_exists( 'file_get_contents' ) ? @file_get_contents( $file ) : false;
		if ( false === $json ) {
			WP_CLI::error( sprintf( 'Cannot read %s.', $args[0] ) );
		}
		$this->finish( $this->settings->restore( $json ) );
	}

	/**
	 * Gives every setting the value it has on a new site. Posts, widgets and blocks keep their own choices.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Do not ask first.
	 *
	 * ## EXAMPLES
	 *
	 *     wp hssb reset --yes
	 */
	public function reset( $args, $options ) {
		WP_CLI::confirm( 'Reset all settings of HTML Social Share Buttons?', $options );
		$this->finish( $this->settings->restoreDefaults() );
	}

	private function finish( array $result ) {
		list( $status, $message ) = $result;
		if ( 200 !== $status ) {
			WP_CLI::error( $message );
		}
		WP_CLI::success( $message );
	}
}
