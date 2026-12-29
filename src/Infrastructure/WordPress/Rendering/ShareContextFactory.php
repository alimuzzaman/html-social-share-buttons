<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;

/**
 * WordPress request-state adapter. It is intentionally outside Application so
 * rendering remains independent of globals and WordPress query functions.
 */
final class ShareContextFactory {
	private $permalinks;
	private $extensions;
	private $settings;
	private $contentImage;

	/**
	 * @param CurrentPostPermalink|null $permalinks Optional permalink adapter.
	 * @param ExtensionHooks|null        $extensions Optional extension hooks.
	 * @param SettingsRepository|null    $settings Optional settings, for the default share image.
	 */
	public function __construct(
		$permalinks = null,
		$extensions = null,
		$settings = null
	) {
		$this->permalinks = $permalinks ? $permalinks : new CurrentPostPermalink();
		$this->extensions = $extensions ? $extensions : new ExtensionHooks();
		$this->settings = $settings instanceof SettingsRepository ? $settings : null;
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
			function () use ( $postId ) {
				return $this->imageUrl( $postId );
			}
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
			$postId ? PostShareDetails::get( $postId, PostShareDetails::IMAGE ) : $this->defaultImage()
		);
	}

	/**
	 * The featured image of a post. The page of a picture in the media library shows that picture.
	 * Themes can hide the image of a post with a password, so nothing names that one.
	 *
	 * @return int Attachment ID, or 0.
	 */
	public function imageId( $postId ) {
		$post = get_post( $postId );
		if ( ! $post || '' !== $post->post_password ) {
			return 0;
		}

		return 'attachment' === $post->post_type && wp_attachment_is_image( $post )
			? (int) $post->ID
			: (int) get_post_thumbnail_id( $post );
	}

	/**
	 * The picture to share when a post has no share image and no featured image.
	 *
	 * @return string[] `url` and `alt`, or an empty array.
	 */
	public function contentImage( $postId ) {
		return $this->contentImage->first( $postId );
	}

	/**
	 * The address of the picture for a page that has none of its own, or ''.
	 */
	public function defaultImage() {
		return $this->settings ? $this->settings->load()->defaultShareImage() : '';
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
			return $this->defaultImage();
		}
		$custom = PostShareDetails::get( $postId, PostShareDetails::IMAGE );
		if ( '' !== $custom ) {
			return $custom;
		}
		$imageId = $this->imageId( $postId );
		$imageUrl = $imageId ? wp_get_attachment_url( $imageId ) : '';
		if ( is_string( $imageUrl ) && '' !== $imageUrl ) {
			return $imageUrl;
		}
		$contentImage = $this->contentImage( $postId );

		return $contentImage ? $contentImage['url'] : $this->defaultImage();
	}
}
