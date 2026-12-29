<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;

/**
 * WordPress request-state adapter. It is intentionally outside Application so
 * rendering remains independent of globals and WordPress query functions.
 */
final class ShareContextFactory {
	private $permalinks;
	private $extensions;
	private $contentImage;

	/**
	 * @param CurrentPostPermalink|null $permalinks Optional permalink adapter.
	 * @param ExtensionHooks|null        $extensions Optional extension hooks.
	 */
	public function __construct(
		$permalinks = null,
		$extensions = null
	) {
		$this->permalinks = $permalinks ? $permalinks : new CurrentPostPermalink();
		$this->extensions = $extensions ? $extensions : new ExtensionHooks();
		$this->contentImage = new ContentImage();
	}

	public function create( $contextPostId = 0 ) {
		$postId = $this->postId( $contextPostId );
		$title = PostShareDetails::get( $postId, PostShareDetails::TITLE );
		if ( '' === $title ) {
			$title = $postId ? get_the_title( $postId ) : get_the_title();
		}

		return new ShareContext(
			$this->permalink( $postId ),
			$this->extensions->shareTitle( $this->plainText( $title ) ),
			$this->description( $postId ),
			$this->imageUrl( $postId )
		);
	}

	public function permalink( $contextPostId = 0 ) {
		return $this->permalinks->resolve( $contextPostId );
	}

	public function pagePermalink() {
		if ( method_exists( $this->permalinks, 'resolvePage' ) ) {
			return $this->permalinks->resolvePage();
		}

		return $this->permalinks->resolve( 0 );
	}

	public function createPage() {
		$postId = is_singular() ? absint( get_queried_object_id() ) : 0;
		$title = PostShareDetails::get( $postId, PostShareDetails::TITLE );

		return new ShareContext(
			$this->pagePermalink(),
			$this->extensions->shareTitle( '' !== $title ? $this->plainText( $title ) : $this->pageTitle() ),
			$this->description( $postId ),
			PostShareDetails::get( $postId, PostShareDetails::IMAGE )
		);
	}

	/**
	 * The picture to share when a post has no share image and no featured image.
	 *
	 * @return string[] `url` and `alt`, or an empty array.
	 */
	public function contentImage( $postId ) {
		return $this->contentImage->first( $postId );
	}

	private function description( $postId ) {
		$text = PostShareDetails::get( $postId, PostShareDetails::TEXT );

		return $this->plainText( '' !== $text ? $text : get_bloginfo( 'description' ) );
	}

	private function pageTitle() {
		$title = wp_get_document_title();
		if ( '' !== $title ) {
			return $this->plainText( $title );
		}

		return $this->plainText( get_bloginfo( 'name' ) );
	}

	private function plainText( $value ) {
		$text = is_scalar( $value ) ? (string) $value : '';
		if ( '' === $text ) {
			return '';
		}
		if ( function_exists( 'wp_strip_all_tags' ) ) {
			$text = wp_strip_all_tags( $text );
		}

		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	private function postId( $contextPostId ) {
		$postId = absint( $contextPostId );
		if ( ! $postId ) {
			global $post;
			if ( is_object( $post ) && ! empty( $post->ID ) ) {
				$postId = absint( $post->ID );
			}
		}

		return $postId;
	}

	private function imageUrl( $postId ) {
		if ( ! $postId ) {
			return '';
		}
		$custom = PostShareDetails::get( $postId, PostShareDetails::IMAGE );
		if ( '' !== $custom ) {
			return $custom;
		}
		$thumbnailId = get_post_thumbnail_id( $postId );
		$imageUrl = $thumbnailId ? wp_get_attachment_url( $thumbnailId ) : '';
		if ( is_string( $imageUrl ) && '' !== $imageUrl ) {
			return $imageUrl;
		}
		$contentImage = $this->contentImage( $postId );

		return $contentImage ? $contentImage['url'] : '';
	}
}
