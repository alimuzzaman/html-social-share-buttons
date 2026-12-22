<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering;

/**
 * Optional share title, text and image that an author sets for one post.
 * An empty value means "use the normal source", so nothing is stored for it.
 */
final class PostShareDetails {
	const TITLE = '_hssb_share_title';
	const TEXT  = '_hssb_share_text';
	const IMAGE = '_hssb_share_image';

	private function __construct() {
	}

	public static function get( $postId, $key ) {
		$value = $postId ? get_post_meta( $postId, $key, true ) : '';

		return is_string( $value ) ? trim( $value ) : '';
	}

	public static function save( $postId, $key, $value ) {
		$value = self::IMAGE === $key
			? esc_url_raw( trim( $value ), array( 'http', 'https' ) )
			: sanitize_text_field( $value );
		if ( '' === $value ) {
			delete_post_meta( $postId, $key );

			return;
		}
		// update_post_meta() unslashes the value it is given.
		update_post_meta( $postId, $key, wp_slash( $value ) );
	}
}
