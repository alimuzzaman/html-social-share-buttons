<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration;

/**
 * A quote with buttons that share its text together with the link to the page.
 */
final class ShareQuote extends ButtonRow {
	const CSS_CLASS = 'hssb-quote';
	const DEFAULT_NETWORKS = array( 'x', 'bluesky', 'threads', 'whatsapp' );
	/* These share the address of a page and no text with it. */
	const NETWORKS_WITHOUT_TEXT = array( 'facebook', 'linkedin', 'copy' );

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
		// A visual editor leaves a non-breaking space where somebody deleted the text.
		if ( '' === trim( str_replace( "\u{A0}", ' ', $quote ) ) ) {
			return '';
		}
		$citation = $this->plain( $this->line( $attributes, 'citation' ) );
		$icons = isset( $attributes['icons'] ) && is_array( $attributes['icons'] )
			? $attributes['icons']
			: self::DEFAULT_NETWORKS;

		self::enqueueStyles();
		$html = '<blockquote class="wp-block-quote"><p>' . nl2br( esc_html( $quote ) ) . '</p>';
		if ( '' !== $citation ) {
			$html .= '<cite>' . esc_html( $citation ) . '</cite>';
		}
		$html .= '</blockquote>';

		// Each line break is a space in a link, so an empty line would leave two of them.
		$text = preg_replace( '/\s*\n\s*/', "\n", $quote );

		return $html . $this->row(
			array(
				'title'              => '',
				'shared_text'        => '“' . $text . '”' . ( '' !== $citation ? ' — ' . $citation : '' ),
				'icons'              => $icons,
				'profile_links_mode' => 'none',
			),
			$attributes,
			$className,
			$contextPostId
		);
	}

	/**
	 * WordPress loads the look that a theme gives to quotes only for its own quote block. A share quote
	 * asks for the same stylesheets.
	 */
	public static function enqueueStyles() {
		$block = class_exists( 'WP_Block_Type_Registry' )
			? \WP_Block_Type_Registry::get_instance()->get_registered( 'core/quote' )
			: null;
		foreach ( $block && ! empty( $block->style_handles ) ? $block->style_handles : array() as $handle ) {
			wp_enqueue_style( $handle );
		}
		self::enqueueLayoutRule();
	}

	/**
	 * The page asks for this one in its head. The stylesheets of the quote block have to stay where
	 * WordPress puts them, before the styles of the theme.
	 */
	public static function enqueueLayoutRule() {
		if ( wp_register_style( self::CSS_CLASS, false ) ) {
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
	 */
	private function plain( $text ) {
		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
