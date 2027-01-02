<?php

declare( strict_types=1 );

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering;

final class MailLink {
	private function __construct() {
	}

	/**
	 * Whether the text after `mailto:` has a field such as `?cc=`, or a line break. A `?` or `#`
	 * alone can be in the name of a mailbox: version 4.1.1 and older saved it as it is.
	 */
	public static function hasMore( $address ) {
		return 1 === preg_match( '/\?[^@=]+=|%0[ad]/i', (string) $address );
	}

	/**
	 * The link to a mailbox. The name of a mailbox may hold these three characters, but in a
	 * link they have a meaning of their own.
	 */
	public static function to( $address ) {
		$codes = array(
			'%' => '%25',
			'?' => '%3F',
			'#' => '%23',
		);

		return 'mailto:' . strtr( (string) $address, $codes );
	}
}
