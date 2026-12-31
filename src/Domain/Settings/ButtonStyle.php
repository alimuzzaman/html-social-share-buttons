<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

/**
 * Size, color, label and alignment choices that apply on top of an icon set and
 * its button appearance. The default style adds no markup and no stylesheet.
 */
final class ButtonStyle {
	const SIZE_DEFAULT = 'default';
	const SIZE_SMALL   = 'small';
	const SIZE_LARGE   = 'large';
	const COLOR_BRAND  = 'brand';
	const COLOR_MONO   = 'mono';
	/* The theme decides where the row stands. */
	const ALIGN_DEFAULT = 'default';
	const ALIGN_LEFT    = 'left';
	const ALIGN_CENTER  = 'center';
	const ALIGN_RIGHT   = 'right';

	/**
	 * The words that one block, shortcode or builder element can use. Any other
	 * word keeps the plugin setting.
	 */
	const CHOICES = array(
		'size'      => array(
			self::SIZE_DEFAULT => self::SIZE_DEFAULT,
			self::SIZE_SMALL   => self::SIZE_SMALL,
			self::SIZE_LARGE   => self::SIZE_LARGE,
		),
		'color'     => array(
			self::COLOR_BRAND => self::COLOR_BRAND,
			self::COLOR_MONO  => self::COLOR_MONO,
		),
		'labels'    => array(
			'show'  => true,
			'yes'   => true,
			'on'    => true,
			'true'  => true,
			'1'     => true,
			'hide'  => false,
			'no'    => false,
			'off'   => false,
			'false' => false,
			'0'     => false,
		),
		'alignment' => array(
			self::ALIGN_LEFT   => self::ALIGN_LEFT,
			self::ALIGN_CENTER => self::ALIGN_CENTER,
			self::ALIGN_RIGHT  => self::ALIGN_RIGHT,
		),
	);

	private $size;
	private $color;
	private $showLabels;
	private $alignment;

	public function __construct( $size = self::SIZE_DEFAULT, $color = self::COLOR_BRAND, $showLabels = false, $alignment = self::ALIGN_DEFAULT ) {
		$this->size       = in_array( $size, array( self::SIZE_SMALL, self::SIZE_LARGE ), true ) ? $size : self::SIZE_DEFAULT;
		$this->color      = self::COLOR_MONO === $color ? self::COLOR_MONO : self::COLOR_BRAND;
		$this->showLabels = (bool) $showLabels;
		$this->alignment  = in_array( $alignment, array( self::ALIGN_LEFT, self::ALIGN_CENTER, self::ALIGN_RIGHT ), true ) ? $alignment : self::ALIGN_DEFAULT;
	}

	/**
	 * Only the entries that can change the style, so an integration can add them
	 * to its render options.
	 */
	public static function choicesIn( array $source ) {
		return array_intersect_key( $source, self::CHOICES );
	}

	/**
	 * This style with the choices of one block, shortcode or builder element.
	 */
	public function with( array $source ) {
		$values = array(
			'size'      => $this->size,
			'color'     => $this->color,
			'labels'    => $this->showLabels,
			'alignment' => $this->alignment,
		);
		foreach ( self::choicesIn( $source ) as $name => $word ) {
			if ( ! is_scalar( $word ) ) {
				continue;
			}
			$word = is_bool( $word ) ? (string) (int) $word : strtolower( trim( (string) $word ) );
			if ( isset( self::CHOICES[ $name ][ $word ] ) ) {
				$values[ $name ] = self::CHOICES[ $name ][ $word ];
			}
		}

		return new self( $values['size'], $values['color'], $values['labels'], $values['alignment'] );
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

	public function alignment() {
		return $this->alignment;
	}

	/**
	 * The class for the row and its heading.
	 */
	public function alignmentModifier() {
		return self::ALIGN_DEFAULT === $this->alignment ? '' : 'hssb-align--' . $this->alignment;
	}

	/**
	 * Floating rails stay icon-only, because labels would cover the page content,
	 * and stand at the side of the screen whatever the alignment.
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
		if ( self::ALIGN_DEFAULT !== $this->alignment && ! $isFloating ) {
			$modifiers[] = $this->alignmentModifier();
		}

		return $modifiers;
	}
}
