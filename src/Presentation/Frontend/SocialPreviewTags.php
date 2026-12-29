<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\WooCommerce;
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
		// WooCommerce asks for this template when visitors get its "Coming soon" page instead.
		add_filter( 'coming-soon_template', array( $this, 'describeNothing' ) );
	}

	/**
	 * The tags would tell what the page behind this address says, and visitors may not read it yet.
	 */
	public function describeNothing( $template ) {
		remove_action( 'wp_head', array( $this, 'output' ), 5 );

		return $template;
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
		$post = $this->post();
		$isHome = is_front_page();
		$listing = $post ? array() : $this->listOfPosts();
		if ( ! $post && ! $listing && ! ( $isHome && is_home() ) ) {
			return array();
		}

		$image = $this->image( $post, $listing );
		$tags = array_merge(
			array(
				'og:type'        => $isHome || is_page() || ! is_singular() ? 'website' : 'article',
				'og:site_name'   => $this->text( get_bloginfo( 'name' ) ),
				'og:title'       => $listing ? $this->text( $listing['title'] ) : $this->title( $post, $isHome ),
				'og:description' => $listing ? $this->firstWords( $listing['text'] ) : $this->description( $post, $isHome ),
				'og:url'         => $listing ? $listing['url'] : $this->url( $post ),
			),
			$image,
			array( 'twitter:card' => $image ? 'summary_large_image' : 'summary' )
		);

		return $this->extensions->socialPreviewTags( $tags, $post );
	}

	/**
	 * The post that the page shows, or the page chosen for the latest posts or for the shop.
	 */
	private function post() {
		$post = is_singular() || is_home() ? get_queried_object() : null;
		$shopId = WooCommerce::shopPageId();
		if ( $shopId ) {
			$post = get_post( $shopId );
		}

		return $post instanceof \WP_Post && $this->isPublic( $post ) ? $post : null;
	}

	/**
	 * WordPress still lists the latest posts when the page chosen for them is a
	 * draft or private, so the current page is not always one visitors may read.
	 */
	private function isPublic( $post ) {
		$status = 0 < $post->ID ? get_post_status_object( (string) get_post_status( $post ) ) : null;

		return $status && $status->public;
	}

	/**
	 * What a category, an author or another list says about itself. The results of a search, the
	 * posts of one day, month or year, and those of one author inside another list have nothing to
	 * say and no address that fits.
	 *
	 * @return array `title`, `text`, `url` and `image` (attachment ID), or an empty array.
	 */
	private function listOfPosts() {
		$object = get_queried_object();
		if ( is_search() || is_date() || ( is_author() && ! $object instanceof \WP_User ) ) {
			return array();
		}
		$title = '';
		$url = '';
		$imageId = 0;
		if ( $object instanceof \WP_Term && ( is_category() || is_tag() || is_tax() ) ) {
			$title = single_term_title( '', false );
			$url = get_term_link( $object );
			// WooCommerce keeps the picture of a category or a brand here.
			$imageId = (int) get_term_meta( $object->term_id, 'thumbnail_id', true );
		} elseif ( $object instanceof \WP_Post_Type && is_post_type_archive() ) {
			$title = post_type_archive_title( '', false );
			$url = get_post_type_archive_link( $object->name );
		} elseif ( $object instanceof \WP_User && is_author() ) {
			$title = $object->display_name;
			$url = get_author_posts_url( $object->ID );
		}

		return is_string( $url ) && '' !== $url
			? array(
				'title' => $title,
				'text'  => $this->aboutList( $object ),
				'url'   => $url,
				'image' => $imageId,
			)
			: array();
	}

	/**
	 * The description as a theme prints it. A filter of the site can take out words that visitors
	 * should not read. A block theme has run its template by now, and the current author can be the
	 * one of any post in it, so the ID names the right one.
	 */
	private function aboutList( $queried ) {
		if ( $queried instanceof \WP_User ) {
			$text = get_the_author_meta( 'description', $queried->ID );
		} else {
			$text = $queried instanceof \WP_Term ? term_description( $queried->term_id ) : get_the_post_type_description();
		}

		// phpcs:ignore WordPress.NamingConventions -- WordPress has this filter in get_the_archive_description().
		return (string) apply_filters( 'get_the_archive_description', $text );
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
		// The page chosen for the latest posts or for the shop does not always show its own content.
		if ( '' !== $excerpt || ! is_singular() ) {
			return $excerpt;
		}

		return $this->firstWords( VisibleContent::html( $post ) );
	}

	/**
	 * The text can stop inside a script or a style. Without an end, its code would count as text.
	 */
	private function firstWords( $html ) {
		return wp_trim_words( $this->text( strip_shortcodes( $html ) . '</script></style>' ), 30, '…' );
	}

	private function image( $post, array $listing ) {
		$shareImage = $post ? PostShareDetails::get( $post->ID, PostShareDetails::IMAGE ) : '';
		if ( '' !== $shareImage ) {
			return array( 'og:image' => $shareImage );
		}
		$imageId = $listing ? $listing['image'] : 0;
		if ( $post ) {
			$imageId = $this->contexts->imageId( $post->ID );
		}
		$source = $imageId ? wp_get_attachment_image_src( $imageId, 'large' ) : false;
		if ( is_array( $source ) && ! empty( $source[0] ) ) {
			$image = array( 'og:image' => $source[0] );
			if ( ! empty( $source[1] ) && ! empty( $source[2] ) ) {
				$image['og:image:width'] = (int) $source[1];
				$image['og:image:height'] = (int) $source[2];
			}
			$image['og:image:alt'] = $this->text( get_post_meta( $imageId, '_wp_attachment_image_alt', true ) );

			return $image;
		}
		// The page chosen for the latest posts or for the shop does not always show its own content.
		$contentImage = $post && is_singular() ? $this->contexts->contentImage( $post->ID ) : array();
		if ( $contentImage ) {
			return array(
				'og:image'     => $contentImage['url'],
				'og:image:alt' => $this->text( $contentImage['alt'] ),
			);
		}

		return array_filter( array( 'og:image' => $this->contexts->defaultImage() ) );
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
