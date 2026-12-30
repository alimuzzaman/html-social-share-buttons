<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet;

/**
 * Two colors in place of the brand colors of an icon: one for its ground, one for the mark on it.
 *
 * Every icon file of this plugin is written for one rule. `#fff` is the mark, the first other hex
 * code is the ground, and any later one is a shade of the ground. src/js/icon-colors.js paints the
 * previews by the same rule, and both have to give what tests/fixtures/icon-colors.json holds.
 */
final class IconColors {
	const LIGHT = '#ffffff';
	const DARK  = '#1d2327';

	private $ground;
	private $mark;

	private function __construct( $ground, $mark ) {
		$this->ground = $ground;
		$this->mark   = $mark;
	}

	/**
	 * One color for every button. The mark is white, or dark where nobody could see white. WCAG
	 * asks for a contrast of 3 to 1 between a symbol and what is around it.
	 *
	 * @param string $color Hex code with six digits.
	 */
	public static function own( $color ) {
		return new self( $color, 1.05 / ( self::luminance( $color ) + 0.05 ) >= 3 ? self::LIGHT : self::DARK );
	}

	/**
	 * White buttons for a dark background.
	 */
	public static function white() {
		return new self( self::LIGHT, self::DARK );
	}

	/**
	 * The text of an SVG file with these colors.
	 */
	public function paint( $svg ) {
		$brand = '';

		return (string) preg_replace_callback(
			'/#(?:[0-9a-f]{6}|fff)\b/i',
			function ( array $code ) use ( &$brand ) {
				if ( '#fff' === strtolower( $code[0] ) ) {
					return $this->mark;
				}
				$brand = '' === $brand ? $code[0] : $brand;

				return $brand === $code[0] ? $this->ground : $this->shade();
			},
			(string) $svg
		);
	}

	/**
	 * The ground with a quarter less light, for the shadow in the Long Shadows icons.
	 */
	private function shade() {
		$code = '#';
		foreach ( self::channels( $this->ground ) as $channel ) {
			$code .= sprintf( '%02x', (int) round( $channel * 0.75 ) );
		}

		return $code;
	}

	/**
	 * Relative luminance of WCAG, from 0 for black to 1 for white.
	 */
	private static function luminance( $color ) {
		list( $red, $green, $blue ) = array_map(
			static function ( $channel ) {
				$channel /= 255;

				return $channel > 0.04045 ? pow( ( $channel + 0.055 ) / 1.055, 2.4 ) : $channel / 12.92;
			},
			self::channels( $color )
		);

		return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
	}

	private static function channels( $color ) {
		return array_map( 'hexdec', str_split( substr( $color, 1 ), 2 ) );
	}
}
