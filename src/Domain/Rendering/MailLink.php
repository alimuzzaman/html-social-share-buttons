<?php

declare( strict_types=1 );

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering;

final class MailLink {
	private function __construct() {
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
