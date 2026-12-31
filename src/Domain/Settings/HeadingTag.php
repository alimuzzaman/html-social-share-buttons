<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

/**
 * The HTML element of the title above the buttons.
 */
final class HeadingTag {
	const DEFAULT_TAG = 'h3';
	const PLAIN_TEXT  = 'p';
	const TAGS        = array( 'h2', self::DEFAULT_TAG, 'h4', 'h5', 'h6', self::PLAIN_TEXT );

	private function __construct() {
	}

	public static function normalize( $tag ) {
		return in_array( $tag, self::TAGS, true ) ? $tag : self::DEFAULT_TAG;
	}
}
