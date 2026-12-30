<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration;

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;

/**
 * A quote with buttons that share its text together with the link to the page.
 */
final class ShareQuote extends ButtonRow {
	const CSS_CLASS = 'hssb-quote';
	const DEFAULT_NETWORKS = array( 'x', 'bluesky', 'threads', 'whatsapp' );
	/* These share the address of a page and no text with it. */
	const NETWORKS_WITHOUT_TEXT = array( 'facebook', 'linkedin', 'xing', 'copy', 'print' );
	/* A page shows these codes as brackets, and WordPress finds no shortcode in them. */
	const BRACKET_CODES = array(
		'[' => '&#091;',
		']' => '&#093;',
	);

	/**
	 * @param array $attributes `quote`, `citation`, `icons` and the choices of the row. An empty list of
	 *                          icons gives the quote without buttons.
	 */
	public function render( array $attributes, $className ) {
		$contents = $this->contents( $attributes, $className );

		return '' === $contents ? '' : '<figure class="' . self::CSS_CLASS . '">' . $contents . '</figure>';
	}

	/**
	 * The quote and its buttons for a caller that prints the figure itself. The quote stays visible when
	 * its buttons are hidden for the visitor.
	 */
	public function contents( array $attributes, $className, $contextPostId = 0 ) {
		$quote = $this->plain( sanitize_textarea_field( isset( $attributes['quote'] ) ? $attributes['quote'] : '' ) );
		$citation = $this->plain( $this->line( $attributes, 'citation' ) );
		// A visual editor leaves a non-breaking space where somebody deleted the text.
		if ( '' === trim( str_replace( "\u{A0}", ' ', $quote ) ) ) {
			return '';
		}
		$html = self::quoteBlock( $quote, $citation );
		// A site can hide a quote with a filter of WordPress. The buttons would still tell its text.
		if ( '' === trim( $html ) ) {
			return '';
		}
		$icons = isset( $attributes['icons'] ) && is_array( $attributes['icons'] )
			? $attributes['icons']
			: self::DEFAULT_NETWORKS;

		// Each line break is a space in a link, so an empty line would leave two of them.
		$text = '“' . preg_replace( '/\s*\n\s*/', "\n", $quote ) . '”' . ( '' !== $citation ? ' — ' . $citation : '' );
		$sharedText = strtr( $text, array_flip( self::BRACKET_CODES ) );
		$buttons = $this->row(
			array(
				'title'              => '',
				'shared_text'        => $sharedText,
				'icons'              => $icons,
				'profile_links_mode' => 'none',
			),
			$attributes,
			$className,
			$contextPostId
		);

		return $html . ( $text === $sharedText ? $buttons : strtr( $buttons, self::BRACKET_CODES ) );
	}

	/**
	 * WordPress prints its own quote block here. So the quote has the look that the theme gives to quotes,
	 * and the page loads every stylesheet that WordPress, the theme or a plugin adds for them.
	 *
	 * This is no place for `do_blocks()`. It turns off `wpautop` for the content that WordPress works on,
	 * and between the shortcodes of a page that is too late: the next post would lose its paragraphs.
	 */
	private static function quoteBlock( $quote, $citation ) {
		$block = '<!-- wp:quote --><blockquote class="wp-block-quote">'
			. '<!-- wp:paragraph --><p>' . nl2br( esc_html( $quote ) ) . '</p><!-- /wp:paragraph -->'
			. ( '' !== $citation ? '<cite>' . esc_html( $citation ) . '</cite>' : '' )
			. '</blockquote><!-- /wp:quote -->';
		$html = render_block( parse_blocks( $block )[0] );
		self::enqueueLayoutRule();

		return $html;
	}

	/**
	 * For a page that gets its quotes later. It has their look when WordPress prints one before the head.
	 */
	public static function enqueueStyles() {
		self::quoteBlock( '', '' );
	}

	/**
	 * The page asks for this one in its head. The stylesheets of the quote block have to stay where
	 * WordPress puts them, before the styles of the theme.
	 */
	public static function enqueueLayoutRule() {
		if ( wp_register_style( self::CSS_CLASS, false, array(), PluginConfig::VERSION ) ) {
			wp_add_inline_style( self::CSS_CLASS, self::layoutRule() );
		}
		wp_enqueue_style( self::CSS_CLASS );
	}

	/**
	 * A constrained layout of WordPress takes the side margins from every block in it, so a quote is as
	 * wide as the text. The quote of this plugin stands in a figure, where the layout does not reach it.
	 * WordPress prints its layouts only for a theme with a theme.json.
	 */
	public static function layoutRule() {
		$hasLayouts = function_exists( 'wp_theme_has_theme_json' )
			&& wp_theme_has_theme_json()
			&& ! current_theme_supports( 'disable-layout-styles' );

		return $hasLayouts
			? '.is-layout-constrained>.' . self::CSS_CLASS . '>blockquote{margin-left:0!important;margin-right:0!important}'
			: '';
	}

	/**
	 * WordPress writes some characters of a sanitized text as entities. Neither the page nor the shared
	 * text may show them.
	 *
	 * Brackets stay codes when the author wrote them so. WordPress runs the shortcodes in a page after its
	 * blocks, and this author wants to show a shortcode, not to run it.
	 */
	private function plain( $text ) {
		return preg_replace_callback(
			'/&[#\w]+;/',
			static function ( array $code ) {
				return strtr( html_entity_decode( $code[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ), self::BRACKET_CODES );
			},
			$text
		);
	}
}
