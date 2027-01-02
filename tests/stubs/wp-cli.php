<?php
// phpcs:ignoreFile -- In-memory stand-in for the WP-CLI methods the plugin calls.

class WP_CLI {
	public static $commands = array();
	public static $output = array();

	public static function add_command( $name, $callable ) {
		self::$commands[ $name ] = $callable;
	}

	public static function line( $message = '' ) {
		self::$output[] = $message;
	}

	public static function success( $message ) {
		self::$output[] = 'Success: ' . $message;
	}

	public static function confirm( $question, $options = array() ) {
		if ( empty( $options['yes'] ) ) {
			throw new RuntimeException( $question );
		}
	}

	/** The real one ends the program. */
	public static function error( $message ) {
		throw new RuntimeException( 'Error: ' . $message );
	}
}
