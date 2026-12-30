<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconColors;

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
	/* The settings hold one color for the whole site. */
	const COLOR_OWN    = 'own';
	/* White buttons, for a dark background. */
	const COLOR_WHITE  = 'white';
	const COLOR_CLASS  = 'hssb-color--';

	const DEFAULT_OWN_COLOR = IconColors::DARK;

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
			self::COLOR_OWN   => self::COLOR_OWN,
			self::COLOR_WHITE => self::COLOR_WHITE,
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
	private $ownColor;

	/**
	 * @param mixed $ownColor Hex code. Anything else gives the default color.
	 */
	public function __construct(
		$size = self::SIZE_DEFAULT,
		$color = self::COLOR_BRAND,
		$showLabels = false,
		$alignment = self::ALIGN_DEFAULT,
		$ownColor = self::DEFAULT_OWN_COLOR
	) {
		$this->size       = in_array( $size, array( self::SIZE_SMALL, self::SIZE_LARGE ), true ) ? $size : self::SIZE_DEFAULT;
		$this->color      = in_array( $color, self::CHOICES['color'], true ) ? $color : self::COLOR_BRAND;
		$this->showLabels = (bool) $showLabels;
		$this->alignment  = in_array( $alignment, array( self::ALIGN_LEFT, self::ALIGN_CENTER, self::ALIGN_RIGHT ), true ) ? $alignment : self::ALIGN_DEFAULT;
		$this->ownColor   = self::hexCode( $ownColor );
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

		return new self( $values['size'], $values['color'], $values['labels'], $values['alignment'], $this->ownColor );
	}

	public function size() {
		return $this->size;
	}

	public function color() {
		return $this->color;
	}

	/**
	 * The color of the choice "own" as a hex code with six digits. A site has one.
	 */
	public function ownColor() {
		return $this->ownColor;
	}

	/**
	 * What the icons are painted with, or null for icons in the colors of their brands.
	 *
	 * @return IconColors|null
	 */
	public function iconColors() {
		if ( self::COLOR_OWN === $this->color ) {
			return IconColors::own( $this->ownColor );
		}

		return self::COLOR_WHITE === $this->color ? IconColors::white() : null;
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
			$modifiers[] = self::COLOR_CLASS . $this->color;
		}
		if ( $this->showLabels && ! $isFloating ) {
			$modifiers[] = 'hssb-labels';
		}
		if ( self::ALIGN_DEFAULT !== $this->alignment && ! $isFloating ) {
			$modifiers[] = $this->alignmentModifier();
		}

		return $modifiers;
	}

	private static function hexCode( $color ) {
		$color = is_string( $color ) ? strtolower( trim( $color ) ) : '';
		$color = preg_replace( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/D', '#$1$1$2$2$3$3', $color );

		return 1 === preg_match( '/^#[0-9a-f]{6}$/D', $color ) ? $color : self::DEFAULT_OWN_COLOR;
	}
}
