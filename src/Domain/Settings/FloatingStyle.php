<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

/**
 * Where the left and right rails stand, and what they do on small screens.
 */
final class FloatingStyle {
	const POSITION_TOP     = 'top';
	const POSITION_DEFAULT = 'upper';
	const POSITION_MIDDLE  = 'middle';
	const POSITION_BOTTOM  = 'bottom';
	const MOBILE_DEFAULT   = 'inline';
	const MOBILE_BAR       = 'fixed_bottom';
	const MOBILE_HIDDEN    = 'hidden';

	private function __construct() {
	}

	public static function position( $value ) {
		return in_array( $value, array( self::POSITION_TOP, self::POSITION_MIDDLE, self::POSITION_BOTTOM ), true )
			? $value
			: self::POSITION_DEFAULT;
	}

	public static function mobile( $value ) {
		return in_array( $value, array( self::MOBILE_BAR, self::MOBILE_HIDDEN ), true )
			? $value
			: self::MOBILE_DEFAULT;
	}

	/**
	 * Wrapper classes of a rail. The icon sets cover the default style, so it has none.
	 *
	 * @return string[]
	 */
	public static function modifiers( $autoHide, $mobile, $position ) {
		$modifiers = array();
		if ( $autoHide ) {
			$modifiers[] = 'hssb-rail--auto-hide';
		}
		if ( self::MOBILE_DEFAULT !== self::mobile( $mobile ) ) {
			$modifiers[] = 'hssb-mobile--' . str_replace( '_', '-', $mobile );
		}
		if ( self::POSITION_DEFAULT !== self::position( $position ) ) {
			$modifiers[] = 'hssb-position--' . $position;
		}

		return $modifiers;
	}
}
