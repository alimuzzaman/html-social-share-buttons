<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering;

/**
 * Reads the saved content of a post and leaves out everything that may be hidden from visitors.
 * No block, shortcode or content filter runs. The block parser is the one the page itself uses.
 */
final class VisibleContent {
	/**
	 * The blocks that WordPress uses for its own excerpts, and its shortcode block, where a shortcode
	 * around other blocks starts and ends. They show everyone what is saved in them.
	 */
	const TEXT_BLOCKS = array(
		'core/column',
		'core/columns',
		'core/freeform',
		'core/group',
		'core/heading',
		'core/html',
		'core/list',
		'core/list-item',
		'core/media-text',
		'core/paragraph',
		'core/preformatted',
		'core/pullquote',
		'core/quote',
		'core/shortcode',
		'core/table',
		'core/verse',
	);

	/**
	 * Block settings of WordPress that change how a block looks and never hide it, with the groups
	 * of its `style` setting. Custom CSS and styles for one screen size are not among them.
	 */
	const SAFE_SETTINGS = array(
		'align',
		'allowedBlocks',
		'allowedVideoProviders',
		'allowResize',
		'alt',
		'anchor',
		'ariaLabel',
		'aspectRatio',
		'background',
		'backgroundColor',
		'backgroundType',
		'border',
		'borderColor',
		'categories',
		'color',
		'columns',
		'contentPosition',
		'customBackgroundColor',
		'customFontSize',
		'customGradient',
		'customOverlayColor',
		'customTextColor',
		'dimensions',
		'dimRatio',
		'direction',
		'dropCap',
		'elements',
		'fitText',
		'fixedHeight',
		'focalPoint',
		'fontFamily',
		'fontSize',
		'gradient',
		'hasFixedLayout',
		'hasParallax',
		'height',
		'id',
		'ids',
		'imageCrop',
		'imageFill',
		'isDark',
		'isDecorative',
		'isRepeated',
		'isStackedOnMobile',
		'isUserOverlayColor',
		'layout',
		'level',
		'levelOptions',
		'lightbox',
		'linkDestination',
		'linkTarget',
		'linkTo',
		'lock',
		'mediaId',
		'mediaLink',
		'mediaPosition',
		'mediaSizeSlug',
		'mediaType',
		'mediaWidth',
		'minHeight',
		'minHeightUnit',
		'name',
		'navigationButtonType',
		'noteId',
		'ordered',
		'overlayColor',
		'patternName',
		'placeholder',
		'position',
		'randomOrder',
		'reversed',
		'scale',
		'shadow',
		'shortCodeTransforms',
		'sizeSlug',
		'spacing',
		'start',
		'tagName',
		'templateLock',
		'textAlign',
		'textColor',
		'textShadow',
		'type',
		'typography',
		'url',
		'useFeaturedImage',
		'verticalAlignment',
		'width',
	);

	/**
	 * CSS classes of the block styles that come with WordPress.
	 */
	const SAFE_CLASS = '/^is-style-(?:default|large|plain|regular|rounded|solid-color|stripes)$/';

	private function __construct() {
	}

	/**
	 * Of a post with page breaks this is the first page. A link to the post opens that page, and
	 * WordPress runs the blocks and shortcodes of each page on their own.
	 *
	 * The shortcodes are still in the HTML, because WordPress runs them after the blocks, on the
	 * text of all blocks together.
	 *
	 * @param string[] $moreBlocks Names of blocks to read besides the ones above.
	 */
	public static function html( $post, array $moreBlocks = array() ) {
		$data = generate_postdata( $post );
		$blocks = parse_blocks( $data ? $data['pages'][0] : '' );
		$readable = array_merge( self::TEXT_BLOCKS, $moreBlocks );
		$names = implode( '|', array_map( 'preg_quote', array_keys( $GLOBALS['shortcode_tags'] ) ) );
		preg_match_all( "/\[\/($names)\]/", self::saved( $blocks ), $ends );
		if ( ! $ends[1] ) {
			return self::read( $blocks, $readable );
		}
		// Only a shortcode with an end encloses text. In a block that is left out it can start or end
		// around text that is not. Then only the text before the first one is safe.
		$names = implode( '|', array_map( 'preg_quote', array_unique( $ends[1] ) ) );
		$html = self::read( $blocks, $readable, "/\[\/?(?:$names)(?![\w-])/" );

		return false === strpos( $html, "\0" ) ? $html : preg_split( "/\\0|\[(?:$names)(?![\w-])/", $html, 2 )[0];
	}

	/**
	 * @param string $shortcode Regular expression. A block that is left out becomes a zero byte if it matches.
	 */
	private static function read( array $blocks, array $readable, $shortcode = '' ) {
		$html = '';
		foreach ( $blocks as $block ) {
			// Text between two blocks has no name.
			if ( null !== $block['blockName'] && ( ! in_array( $block['blockName'], $readable, true ) || self::mayBeHidden( $block['attrs'] ) ) ) {
				if ( $shortcode && preg_match( $shortcode, self::saved( array( $block ) ) ) ) {
					$html .= "\0";
				}
				continue;
			}
			$innerBlocks = $block['innerBlocks'];
			foreach ( $block['innerContent'] as $part ) {
				// Each part that is not text stands for the next inner block.
				$html .= is_string( $part ) ? $part : self::read( array( array_shift( $innerBlocks ) ), $readable, $shortcode );
			}
		}

		return $html;
	}

	/**
	 * All that is saved in these blocks and in the synced patterns they use, as one text to search. A
	 * shortcode can start in a pattern and end in the post, or the other way round. An end that is
	 * overlooked shows the text before it, so this search reads every pattern, shown or not.
	 */
	private static function saved( array $blocks ) {
		return maybe_serialize( array( $blocks, self::patterns( $blocks, '__return_true' ) ) );
	}

	/**
	 * The synced patterns that the page shows with these blocks, also those inside each other.
	 *
	 * @return array[] Blocks of the synced patterns by post ID.
	 */
	public static function shownPatterns( array $blocks ) {
		return self::patterns(
			$blocks,
			// The conditions of render_block_core_block(). For WordPress "0" is no password.
			static function ( $pattern ) {
				return 'wp_block' === $pattern->post_type && 'publish' === $pattern->post_status && empty( $pattern->post_password );
			}
		);
	}

	/**
	 * @param callable $isRead Whether to read a pattern, and the patterns inside it.
	 */
	private static function patterns( array $blocks, $isRead, array $found = array() ) {
		foreach ( $blocks as $block ) {
			$id = 'core/block' === $block['blockName'] && isset( $block['attrs']['ref'] ) ? absint( $block['attrs']['ref'] ) : 0;
			$pattern = $id && ! isset( $found[ $id ] ) ? get_post( $id ) : null;
			if ( $pattern && call_user_func( $isRead, $pattern ) ) {
				$found[ $id ] = parse_blocks( $pattern->post_content );
				$found = self::patterns( $found[ $id ], $isRead, $found );
			}
			$found = self::patterns( $block['innerBlocks'], $isRead, $found );
		}

		return $found;
	}

	/**
	 * WordPress, themes and other plugins hide a block by one of its settings or by a CSS class.
	 * They decide when the block runs, and running it early could print or load something. So a
	 * block with any other setting is left out, whether it is hidden or not.
	 */
	private static function mayBeHidden( $settings ) {
		$metadata = isset( $settings['metadata'] ) ? $settings['metadata'] : array();
		$style = isset( $settings['style'] ) ? $settings['style'] : array();
		if ( ! is_array( $settings ) || ! is_array( $metadata ) || ! is_array( $style ) ) {
			return true;
		}
		if ( isset( $settings['className'] ) && is_string( $settings['className'] ) && preg_match( self::SAFE_CLASS, $settings['className'] ) ) {
			unset( $settings['className'] );
		}
		unset( $settings['metadata'], $settings['style'] );

		return array() !== array_diff( array_keys( $settings + $metadata + $style ), self::SAFE_SETTINGS );
	}
}
