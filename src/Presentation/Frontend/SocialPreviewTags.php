<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\PostShareDetails;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ShareContextFactory;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\VisibleContent;

/**
 * Optional Open Graph and X card tags. Networks such as Facebook and LinkedIn
 * ignore the text in a share link and read these from the shared page.
 */
final class SocialPreviewTags {
	/**
	 * Plugins that print their own tags, by a constant each one defines on load.
	 */
	const PROVIDERS = array(
		'WPSEO_VERSION'             => 'Yoast SEO',
		'RANK_MATH_VERSION'         => 'Rank Math',
		'AIOSEO_FILE'               => 'All in One SEO',
		'SEOPRESS_VERSION'          => 'SEOPress',
		'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework',
		'SLIM_SEO_VER'              => 'Slim SEO',
		'SQ_VERSION'                => 'Squirrly SEO',
		'SURERANK_VERSION'          => 'SureRank',
		'WEBDADOS_FB_VERSION'       => 'Open Graph and Twitter Card Tags',
	);

	private $settings;
	private $contexts;
	private $extensions;

	public function __construct( SettingsRepository $settings, ShareContextFactory $contexts, ExtensionHooks $extensions ) {
		$this->settings = $settings;
		$this->contexts = $contexts;
		$this->extensions = $extensions;
	}

	public function registerHooks() {
		// Jetpack decides at priority 1 whether it will print its own tags.
		add_action( 'wp_head', array( $this, 'output' ), 5 );
	}

	/**
	 * The active plugin that already prints these tags, or ''.
	 */
	public static function activeProvider() {
		foreach ( self::PROVIDERS as $constant => $name ) {
			if ( defined( $constant ) ) {
				return $name;
			}
		}

		return has_action( 'wp_head', 'jetpack_og_tags' ) ? 'Jetpack' : '';
	}

	public function output() {
		if ( ! $this->settings->load()->socialPreviewTags() || '' !== self::activeProvider() ) {
			return;
		}

		foreach ( $this->tags() as $name => $content ) {
			if ( ! is_scalar( $content ) || '' === trim( (string) $content ) ) {
				continue;
			}
			$isUrl = in_array( $name, array( 'og:url', 'og:image' ), true );
			printf(
				'<meta %1$s="%2$s" content="%3$s" />' . "\n",
				0 === strpos( (string) $name, 'twitter:' ) ? 'name' : 'property',
				esc_attr( $name ),
				$isUrl ? esc_url( (string) $content ) : esc_attr( (string) $content )
			);
		}
	}

	private function tags() {
		$object = is_singular() || is_home() ? get_queried_object() : null;
		$post = $object instanceof \WP_Post && $this->isPublic( $object ) ? $object : null;
		$isHome = is_front_page();
		if ( ! $post && ! ( $isHome && is_home() ) ) {
			return array();
		}

		$image = $post ? $this->image( $post ) : array();
		$tags = array_merge(
			array(
				'og:type'        => $isHome || is_home() || is_page() ? 'website' : 'article',
				'og:site_name'   => $this->text( get_bloginfo( 'name' ) ),
				'og:title'       => $this->title( $post, $isHome ),
				'og:description' => $this->description( $post, $isHome ),
				'og:url'         => $this->url( $post ),
			),
			$image,
			array( 'twitter:card' => $image ? 'summary_large_image' : 'summary' )
		);

		return $this->extensions->socialPreviewTags( $tags, $post );
	}

	/**
	 * WordPress still lists the latest posts when the page chosen for them is a
	 * draft or private, so the current page is not always one visitors may read.
	 */
	private function isPublic( $post ) {
		$status = 0 < $post->ID ? get_post_status_object( (string) get_post_status( $post ) ) : null;

		return $status && $status->public;
	}

	private function title( $post, $isHome ) {
		if ( $isHome && ( ! $post || '' === PostShareDetails::get( $post->ID, PostShareDetails::TITLE ) ) ) {
			return $this->text( get_bloginfo( 'name' ) );
		}

		return $this->contexts->create( $post->ID )->title();
	}

	private function description( $post, $isHome ) {
		$shareText = $post ? PostShareDetails::get( $post->ID, PostShareDetails::TEXT ) : '';
		if ( '' !== $shareText ) {
			return $this->text( $shareText );
		}
		$tagline = $isHome ? $this->text( get_bloginfo( 'description' ) ) : '';
		// A visitor who knows the password gets the same tags, so a page cache cannot leak more.
		if ( '' !== $tagline || ! $post || '' !== $post->post_password ) {
			return $tagline;
		}
		$excerpt = $this->text( strip_shortcodes( $post->post_excerpt ) );
		// The page chosen for the latest posts does not show its own content.
		if ( '' !== $excerpt || is_home() ) {
			return $excerpt;
		}

		// The content can stop inside a script or a style. Without an end, its code would count as text.
		return wp_trim_words( $this->text( strip_shortcodes( VisibleContent::html( $post ) ) . '</script></style>' ), 30, '…' );
	}

	private function image( $post ) {
		$shareImage = PostShareDetails::get( $post->ID, PostShareDetails::IMAGE );
		if ( '' !== $shareImage ) {
			return array( 'og:image' => $shareImage );
		}
		$imageId = '' !== $post->post_password ? 0 : (int) get_post_thumbnail_id( $post );
		$source = $imageId ? wp_get_attachment_image_src( $imageId, 'large' ) : false;
		if ( ! is_array( $source ) || empty( $source[0] ) ) {
			// The page chosen for the latest posts does not show its own content.
			$contentImage = is_home() ? array() : $this->contexts->contentImage( $post->ID );
			if ( ! $contentImage ) {
				return array();
			}

			return array(
				'og:image'     => $contentImage['url'],
				'og:image:alt' => $this->text( $contentImage['alt'] ),
			);
		}
		$image = array( 'og:image' => $source[0] );
		if ( ! empty( $source[1] ) && ! empty( $source[2] ) ) {
			$image['og:image:width'] = (int) $source[1];
			$image['og:image:height'] = (int) $source[2];
		}
		$image['og:image:alt'] = $this->text( get_post_meta( $imageId, '_wp_attachment_image_alt', true ) );

		return $image;
	}

	private function url( $post ) {
		if ( ! $post ) {
			return home_url( '/' );
		}
		$canonical = wp_get_canonical_url( $post );

		return $canonical ? $canonical : get_permalink( $post );
	}

	private function text( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		// Keep the words of neighbouring blocks, list items and lines apart.
		$value = preg_replace( '#</(?:p|div|li|h[1-6]|blockquote|figcaption|td|th|tr|dt|dd|pre)>|<br\b[^>]*>#i', '$0 ', $value );

		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}
}
