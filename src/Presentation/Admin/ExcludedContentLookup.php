<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Application\Content\ExcludedContentPolicy;

final class ExcludedContentLookup {
	private $policy;

	public function __construct( ExcludedContentPolicy $policy ) {
		$this->policy = $policy;
	}

	public function resolve( $excludedContent ) {
		$items = array();
		$custom = array();

		foreach ( $this->policy->identifiers( $excludedContent ) as $identifier ) {
			$post = $this->findPublishedPost( $identifier );
			if ( $post ) {
				$items[] = $this->toItem( $post );
			} else {
				$custom[] = $identifier;
			}
		}

		return array(
			'items'      => $items,
			'has_custom' => ! empty( $custom ),
			'custom'     => $custom,
		);
	}

	public function search( $query ) {
		$posts = get_posts(
			array(
				'post_type'              => $this->supportedPostTypes(),
				'post_status'            => 'publish',
				'posts_per_page'         => 20,
				's'                      => $query,
				'orderby'                => 'relevance',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		return array_map( array( $this, 'toItem' ), $posts );
	}

	public function toItem( $post ) {
		return array(
			'id'    => (string) $post->ID,
			'token' => sprintf( '#%d - %s (%s)', $post->ID, get_the_title( $post ), $post->post_type ),
		);
	}

	private function findPublishedPost( $identifier ) {
		$identifier = (string) $identifier;
		if ( 1 === preg_match( '/\A[0-9]+\z/', $identifier ) ) {
			$post = get_post( absint( $identifier ) );

			return $this->isSupportedPublishedPost( $post ) ? $post : null;
		}

		$postTypes = $this->supportedPostTypes();
		$sanitizedSlug = sanitize_title( $identifier );
		$slugMatches = get_posts(
			array(
				'post_type'      => $postTypes,
				'post_status'    => 'publish',
				'name'           => $sanitizedSlug,
				'posts_per_page' => 2,
				'no_found_rows'  => true,
			)
		);
		$matchedBySlug = array();
		foreach ( $slugMatches as $match ) {
			if (
				( 0 === strcasecmp( $identifier, $match->post_name ) || 0 === strcasecmp( $sanitizedSlug, $match->post_name ) ) &&
				$this->isSupportedPublishedPost( $match )
			) {
				$matchedBySlug[] = $match;
			}
		}
		if ( 1 === count( $matchedBySlug ) ) {
			return $matchedBySlug[0];
		}
		if ( count( $matchedBySlug ) > 1 ) {
			// Ambiguous bare slug across multiple posts: preserve the original token.
			return null;
		}

		$matches = get_posts(
			array(
				'post_type'      => $postTypes,
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				's'              => $identifier,
				'no_found_rows'  => true,
			)
		);
		$matchedBySearch = array();
		foreach ( $matches as $match ) {
			if (
				( 0 === strcasecmp( $identifier, $match->post_name ) || 0 === strcasecmp( $sanitizedSlug, $match->post_name ) || 0 === strcasecmp( $identifier, $match->post_title ) ) &&
				$this->isSupportedPublishedPost( $match )
			) {
				$matchedBySearch[] = $match;
			}
		}

		return 1 === count( $matchedBySearch ) ? $matchedBySearch[0] : null;
	}

	private function isSupportedPublishedPost( $post ) {
		return $post && in_array( $post->post_type, $this->supportedPostTypes(), true ) && 'publish' === $post->post_status;
	}

	private function supportedPostTypes() {
		if ( ! function_exists( 'get_post_types' ) ) {
			return array( 'post', 'page' );
		}
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );

		return empty( $types ) ? array( 'post', 'page' ) : array_values( $types );
	}
}
