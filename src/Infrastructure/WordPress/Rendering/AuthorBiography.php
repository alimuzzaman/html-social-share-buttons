<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering;

/**
 * The biography of an author as the page of that author shows it to visitors.
 */
final class AuthorBiography {
	private function __construct() {
	}

	/**
	 * WordPress shows visitors no biography of a member without a public post, neither in its REST
	 * API nor on the empty page of that author.
	 *
	 * A theme asks for the author of the current post, and filters can tell. A block theme has run
	 * its template by now, so the current post can be one of another author.
	 */
	public static function onPage( \WP_User $author ) {
		if ( 0 === $GLOBALS['wp_query']->post_count ) {
			return '';
		}
		$current = isset( $GLOBALS['authordata'] ) ? $GLOBALS['authordata'] : null;
		$GLOBALS['authordata'] = $author; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The next lines put it back.
		$text = get_the_author_meta( 'description' );
		$GLOBALS['authordata'] = $current; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Its value from before.

		return $text;
	}
}
