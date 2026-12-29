<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering;

/**
 * The first picture in the saved content of a post that cannot be hidden from visitors.
 * Shortcodes, blocks and `the_content` filters do not run.
 */
final class ContentImage {
	/**
	 * Blocks of WordPress that hold pictures, besides its blocks for text.
	 */
	const PICTURE_BLOCKS = array( 'core/cover', 'core/gallery', 'core/image' );

	/**
	 * Between the quotation marks of an attribute, a `>` does not end the tag.
	 */
	const TAG = '/<img\b(?:[^=>]++|=\s*+(?:"[^"]*+"|\'[^\']*+\')|=)*+>/i';

	private $found = array();

	/**
	 * @return string[] `url` and `alt`, or an empty array.
	 */
	public function first( $postId ) {
		$post = get_post( $postId );
		if ( ! $post || '' !== $post->post_password || false === stripos( $post->post_content, '<img' ) ) {
			return array();
		}
		// Every Pinterest link on a page asks for it. Two sites of a network can use the same post ID.
		$key = get_current_blog_id() . ':' . $post->ID . ':' . md5( $post->post_content );
		if ( ! isset( $this->found[ $key ] ) ) {
			// A plugin that splits posts into pages can run the content for it, and with it more buttons.
			$this->found[ $key ] = array();
			$this->found[ $key ] = $this->find( $post );
		}

		return $this->found[ $key ];
	}

	private function find( $post ) {
		$html = VisibleContent::html( $post, self::PICTURE_BLOCKS );

		return $this->inHtml( $this->withoutShortcodes( $html ), get_permalink( $post ) );
	}

	/**
	 * The caption shortcode of WordPress only frames a picture. Others may hide theirs from visitors.
	 */
	private function withoutShortcodes( $html ) {
		return (string) preg_replace_callback(
			'/' . get_shortcode_regex() . '/',
			function ( $shortcode ) {
				return in_array( $shortcode[2], array( 'caption', 'wp_caption' ), true ) ? $this->withoutShortcodes( $shortcode[5] ) : '';
			},
			// Like WordPress, look past brackets inside a tag. With `true` this runs no shortcode.
			do_shortcodes_in_html_tags( $html, true, array() )
		);
	}

	private function inHtml( $html, $pageUrl ) {
		// The content may have been cut inside a comment or a script.
		preg_match_all( self::TAG, (string) preg_replace( '/<!--.*?(?:-->|\z)|<script\b.*?(?:<\/script\b[^>]*>|\z)/is', '', $html ), $tags );
		foreach ( $tags[0] as $tag ) {
			$attributes = $this->attributes( rtrim( substr( $tag, 4, -1 ), '/ ' ) );
			if ( empty( $attributes['src'] ) || $this->isSmall( $attributes ) ) {
				continue;
			}
			$url = html_entity_decode( $attributes['src'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			// A shortcode in the address did not run. Older versions of WordPress never finish with `v1../a.jpg`.
			if ( preg_match( '#\[|\.\./#', $pageUrl . $url ) ) {
				continue;
			}
			$url = esc_url_raw( \WP_Http::make_absolute_url( $url, $pageUrl ), array( 'http', 'https' ) );
			if ( '' !== $url ) {
				return array(
					'url' => $url,
					'alt' => isset( $attributes['alt'] ) ? $attributes['alt'] : '',
				);
			}
		}

		return array();
	}

	/**
	 * Like browsers, this needs no space between two attributes and takes the first of two with one name.
	 */
	private function attributes( $tag ) {
		preg_match_all( '/([^\s=\/"\'>]++)(?:\s*+=\s*+(?:"([^"]*+)"|\'([^\']*+)\'|([^\s"\'>][^\s>]*+)))?+/', $tag, $found, PREG_SET_ORDER );
		$attributes = array();
		foreach ( $found as $attribute ) {
			$attributes += array( strtolower( $attribute[1] ) => isset( $attribute[2] ) ? end( $attribute ) : '' );
		}

		return $attributes;
	}

	/**
	 * Icons, smileys and counters are under 100 pixels.
	 */
	private function isSmall( array $attributes ) {
		$attributes += array(
			'width'  => '',
			'height' => '',
			'style'  => '',
		);
		$styles = "width:$attributes[width];height:$attributes[height];$attributes[style]";

		return 1 === preg_match( '/(?:^|[;\s])(?:width|height)\s*:\s*0*\d{1,2}(?:\.\d+)?(?:px)?\s*(?:[;!]|$)/i', $styles );
	}
}
