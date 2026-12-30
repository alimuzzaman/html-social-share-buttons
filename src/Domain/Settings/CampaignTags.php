<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;

/**
 * The tags in a shared address that tell statistics tools which button brought a visitor.
 */
final class CampaignTags {
	const MAX_LENGTH = 60;

	/**
	 * Tags of an earlier campaign, and the click IDs of ads. Google Analytics takes a click ID
	 * over the tags, so one from the browser address would hide them. withCampaignTags() in
	 * share-browser-url.js has the same rule.
	 */
	const OLD_TAGS = '/^(?:utm_|(?:gclid|gclsrc|dclid|gbraid|wbraid|msclkid|fbclid|li_fat_id|epik|rdt_cid|ttclid|twclid)$)/iD';

	private function __construct() {}

	/**
	 * A name on one line. An empty name means that share links get no tags.
	 */
	public static function name( $value ) {
		if ( ! is_scalar( $value ) || is_bool( $value ) ) {
			return '';
		}
		// Text that is not valid UTF-8 gives null.
		$name = trim( (string) preg_replace( '/[\s\x00-\x1F\x7F]+/u', ' ', (string) $value ) );

		return 1 === preg_match( '/^.{1,' . self::MAX_LENGTH . '}/u', $name, $start ) ? rtrim( $start[0] ) : '';
	}

	/**
	 * The buttons that work on the page itself get no tags, because nobody knows where a copied address goes.
	 *
	 * @param string $template The template that makes the link, after all filters.
	 * @return string|null Null means that the address has to stay as it is.
	 */
	public static function forNetwork( Network $network, $name, $template ) {
		if ( '' === $name ) {
			return null;
		}
		if ( $network->isPageAction() ) {
			return '';
		}
		// A share template can go on with the address, as in %%permalink%%?ref=share or %%permalink%%amp/.
		// Tags would stand in front of that text and break it, so they need a template where the address ends.
		if ( 1 === preg_match( '/%%permalink%%(?!$|[&#+\s]|%(?:20|0[AD]|23))/i', $template ) ) {
			return null;
		}

		return 'utm_source=' . $network->id() .
			'&utm_medium=' . self::medium( $network ) .
			'&utm_campaign=' . rawurlencode( $name );
	}

	private static function medium( Network $network ) {
		if ( $network->isTextMessage() ) {
			return 'sms';
		}

		return 'mail' === $network->id() ? 'email' : 'social';
	}

	/**
	 * The address with these tags in place of the ones that brought this visitor.
	 */
	public static function apply( $url, $tags ) {
		if ( '' === $url ) {
			return '';
		}
		$parts = explode( '#', $url, 2 );
		$address = explode( '?', $parts[0], 2 );
		$query = array();
		foreach ( explode( '&', isset( $address[1] ) ? $address[1] : '' ) as $argument ) {
			// A name can be encoded, as in utm%5Fsource.
			$name = rawurldecode( explode( '=', $argument, 2 )[0] );
			if ( '' !== $argument && 1 !== preg_match( self::OLD_TAGS, $name ) ) {
				$query[] = $argument;
			}
		}
		if ( '' !== $tags ) {
			$query[] = $tags;
		}

		return $address[0] .
			( $query ? '?' . implode( '&', $query ) : '' ) .
			( isset( $parts[1] ) ? '#' . $parts[1] : '' );
	}
}
