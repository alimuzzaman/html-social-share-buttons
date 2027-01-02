<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering;

final class CssClasses {
	private function __construct() {
	}

	/**
	 * Cleans each class of a list on its own, so that two names do not become one. Alone,
	 * `left` and `right` make a floating rail. A list with another class in it is a row, so
	 * these two do not count there.
	 *
	 * @return string[]
	 */
	public static function split( $value ) {
		$names = preg_split( '/\s+/', is_scalar( $value ) ? (string) $value : '', -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $names ) {
			return array();
		}
		$names = function_exists( 'sanitize_html_class' )
			? array_map( 'sanitize_html_class', $names )
			: preg_replace( '/[^A-Za-z0-9_-]/', '', $names );

		$names = array_values( array_diff( $names, array( '' ) ) );
		$others = array_values( array_diff( $names, array( 'left', 'right' ) ) );

		return $others ? $others : array_slice( $names, 0, 1 );
	}

	public static function clean( $value ) {
		return implode( ' ', self::split( $value ) );
	}
}
