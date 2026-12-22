<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

/**
 * Size, color and label choices that apply on top of an icon set and its
 * button appearance. The default style adds no markup and no stylesheet.
 */
final class ButtonStyle {
	const SIZE_DEFAULT = 'default';
	const SIZE_SMALL   = 'small';
	const SIZE_LARGE   = 'large';
	const COLOR_BRAND  = 'brand';
	const COLOR_MONO   = 'mono';

	private $size;
	private $color;
	private $showLabels;

	public function __construct( $size = self::SIZE_DEFAULT, $color = self::COLOR_BRAND, $showLabels = false ) {
		$this->size       = in_array( $size, array( self::SIZE_SMALL, self::SIZE_LARGE ), true ) ? $size : self::SIZE_DEFAULT;
		$this->color      = self::COLOR_MONO === $color ? self::COLOR_MONO : self::COLOR_BRAND;
		$this->showLabels = (bool) $showLabels;
	}

	public function size() {
		return $this->size;
	}

	public function color() {
		return $this->color;
	}

	public function showLabels() {
		return $this->showLabels;
	}

	/**
	 * Floating rails stay icon-only: labels would cover the page content.
	 *
	 * @return string[]
	 */
	public function modifiers( $isFloating = false ) {
		$modifiers = array();
		if ( self::SIZE_DEFAULT !== $this->size ) {
			$modifiers[] = 'hssb-size--' . $this->size;
		}
		if ( self::COLOR_BRAND !== $this->color ) {
			$modifiers[] = 'hssb-color--' . $this->color;
		}
		if ( $this->showLabels && ! $isFloating ) {
			$modifiers[] = 'hssb-labels';
		}

		return $modifiers;
	}
}
