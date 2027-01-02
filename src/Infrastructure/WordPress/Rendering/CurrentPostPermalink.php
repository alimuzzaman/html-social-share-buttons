<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering;

use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\WooCommerce;

final class CurrentPostPermalink {
	public function resolve( $contextPostId = 0 ) {
		$postId = absint( $contextPostId );

		if ( ! $postId ) {
			global $post;

			if ( is_object( $post ) && ! empty( $post->ID ) ) {
				$postId = absint( $post->ID );
			}
		}

		if ( ! $postId && function_exists( 'get_queried_object' ) ) {
			$queriedObject = get_queried_object();
			if ( $queriedObject instanceof \WP_Post ) {
				$postId = absint( $queriedObject->ID );
			}
		}

		if ( ! $postId && $this->isAjaxRequest() ) {
			foreach ( array( 'post_id', 'editor_post_id', 'post' ) as $requestKey ) {
				if ( ! isset( $_REQUEST[ $requestKey ] ) || ! is_scalar( $_REQUEST[ $requestKey ] ) ) {
					continue;
				}

				$postId = absint( wp_unslash( $_REQUEST[ $requestKey ] ) );
				if ( $postId ) {
					break;
				}
			}
		}

		if ( $postId ) {
			$permalink = get_permalink( $postId );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return esc_url_raw( $permalink );
			}
		}

		return self::resolveRequestUrl();
	}

	/**
	 * Resolve the current request itself, without treating the global loop post
	 * as the page source. This is used only by page-level floating controls on
	 * archive, search, and other non-singular requests.
	 */
	public function resolvePage() {
		return self::resolveRequestUrl();
	}

	/**
	 * Sanitize REQUEST_URI without stripping percent-encoded UTF-8 slugs or
	 * query values, and avoid duplicating subdirectory home paths.
	 */
	public static function resolveRequestUrl() {
		if ( WooCommerce::isCustomerPage() ) {
			// The address of the request can hold the key that opens an order, in its query string or its path.
			$page = get_queried_object();

			return $page instanceof \WP_Post ? esc_url_raw( get_permalink( $page ) ) : home_url( '/' );
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] )
			? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			: '/';
		if ( function_exists( 'wp_check_invalid_utf8' ) ) {
			$uri = wp_check_invalid_utf8( $uri );
		}
		$uri = (string) preg_replace( '/[\x00-\x1F\x7F]+/', '', $uri );
		$uri = trim( $uri );
		if ( '' === $uri ) {
			$uri = '/';
		}

		$homePath = function_exists( 'wp_parse_url' )
			? (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH )
			: '';
		$homePrefix = rtrim( $homePath, '/' );
		if ( '' !== $homePrefix && 0 === strpos( $uri, $homePrefix ) ) {
			$suffix = substr( $uri, strlen( $homePrefix ) );
			if ( '' === $suffix || '/' === $suffix[0] || '?' === $suffix[0] ) {
				$uri = '' !== $suffix ? $suffix : '/';
			}
		}

		return esc_url_raw( home_url( $uri ) );
	}

	private function isAjaxRequest() {
		return wp_doing_ajax();
	}
}
