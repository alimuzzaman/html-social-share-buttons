<?php

declare( strict_types=1 );

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

/**
 * The share buttons that an automatic placement shows in place of the ones for the whole site.
 */
final class PlacementNetworks {
	private function __construct() {
	}

	/**
	 * A network that the site does not know stays, because its add-on can be off for a while.
	 *
	 * @param array $lists Texts such as "facebook,x,copy" by placement. An empty text means no share button.
	 * @return array[] The network IDs in their order, by placement.
	 */
	public static function normalize( array $lists ) {
		$normalized = array();
		foreach ( array_merge( Placement::all(), array( Placement::PRODUCT_SUMMARY ) ) as $placement ) {
			if ( isset( $lists[ $placement ] ) && is_string( $lists[ $placement ] ) ) {
				$normalized[ $placement ] = self::ids( $lists[ $placement ] );
			}
		}

		return $normalized;
	}

	private static function ids( $text ) {
		$ids = array();
		foreach ( explode( ',', strtolower( $text ) ) as $id ) {
			$id = trim( $id );
			if ( 1 === preg_match( '/^[a-z][a-z0-9-]*$/D', $id ) ) {
				$ids[] = 'twitter' === $id ? 'x' : $id;
			}
		}

		return array_values( array_unique( $ids ) );
	}
}
