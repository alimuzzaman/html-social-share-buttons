<?php

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginFactory;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ShareQuote;

final class Release405FeaturesTest extends WP_UnitTestCase {
	/* In the usual order of the networks. */
	const LINKS = array(
		'facebook' => 'https://www.facebook.com/example',
		'x'        => 'https://x.com/example',
		'youtube'  => 'https://www.youtube.com/@example',
		'mail'     => 'mailto:site@example.org',
	);
	const LOOK_OF_QUOTES = array( 'wp-block-quote', 'wp-block-quote-theme' );
	private $styles;
	private $lookOfQuotes;

	protected function setUp(): void {
		parent::setUp();
		$this->styles = wp_styles()->registered;
		// Which of these WordPress knows depends on its version and on the theme.
		$this->lookOfQuotes = self::quoteOfWordPress()->style_handles;
		self::quoteOfWordPress()->style_handles = self::LOOK_OF_QUOTES;
		foreach ( self::LOOK_OF_QUOTES as $handle ) {
			wp_register_style( $handle, false );
		}
		hssb_test_start_page_view();
		unset( $GLOBALS['hssb_wpbakery_definitions'] );
		$this->settings();
		$this->go_to( get_permalink( self::factory()->post->create( array( 'post_title' => 'Name of the post' ) ) ) );
		the_post();
	}

	protected function tearDown(): void {
		self::quoteOfWordPress()->style_handles = $this->lookOfQuotes;
		wp_styles()->registered = $this->styles;
		hssb_test_start_page_view();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	/**
	 * WordPress prints its layouts for a theme with a theme.json. It remembers the answer by the name.
	 */
	private function themeHasLayouts( $hasLayouts ) {
		add_filter(
			'stylesheet',
			static function () use ( $hasLayouts ) {
				return $hasLayouts ? 'hssb-with-layouts' : 'hssb-without-layouts';
			}
		);
		add_filter(
			'theme_file_path',
			static function ( $path, $file ) use ( $hasLayouts ) {
				return 'theme.json' !== $file ? $path : ( $hasLayouts ? ABSPATH . WPINC . '/theme.json' : '' );
			},
			10,
			2
		);
	}

	private static function quoteOfWordPress() {
		return WP_Block_Type_Registry::get_instance()->get_registered( 'core/quote' );
	}

	/**
	 * What WordPress prints for a Quote block with this text.
	 */
	private static function printedByWordPress( $text, $citation = '' ) {
		return do_blocks(
			'<!-- wp:quote --><blockquote class="wp-block-quote"><!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->'
			. ( '' !== $citation ? "<cite>{$citation}</cite>" : '' ) . '</blockquote><!-- /wp:quote -->'
		);
	}

	private function settings( array $settings = array() ) {
		update_option( 'zm_shbt_fld', $settings + array( 'iconset' => 'flat', 'show_in' => array(), 'profile_links' => self::LINKS ) );
	}

	private function quote( $text, $choices = '' ) {
		return do_shortcode( "[hssb_share_quote {$choices}]{$text}[/hssb_share_quote]" );
	}

	private function profileLinks( $choices = '' ) {
		return do_shortcode( "[hssb_profile_links {$choices}]" );
	}

	private function block( $name, array $attributes ) {
		return do_blocks( '<!-- wp:html-social-share/' . $name . ' ' . wp_json_encode( $attributes ) . ' /-->' );
	}

	private function elements( $plugin = null ) {
		$manager = new class() {
			public $elements = array();

			public function register( $element ) {
				$this->elements[ $element->get_name() ] = $element;
			}
		};
		( $plugin ? $plugin : LegacyApi::plugin() )->elementor()->registerWidget( $manager );

		return $manager->elements;
	}

	/**
	 * What WPBakery offers for an element, by the name of the field.
	 */
	private function fields( $base ) {
		LegacyApi::plugin()->wpBakery()->registerElement();

		return array_column( $GLOBALS['hssb_wpbakery_definitions'][ $base ]['params'], null, 'param_name' );
	}

	/**
	 * The addresses in a row by their network, in the order of printing.
	 */
	private function addresses( $html ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
		$addresses = array();
		foreach ( $document->getElementsByTagName( 'a' ) as $link ) {
			$network = strtok( $link->getAttribute( 'class' ), ' ' );
			$addresses[ 'twitter' === $network ? 'x' : $network ] = $link->getAttribute( 'href' );
		}

		return $addresses;
	}

	/**
	 * The text that each share link takes along, without the address of the post. The button for the
	 * share menu of a phone has no such link.
	 */
	private function sharedTexts( $html ) {
		return array_map(
			static function ( $address ) {
				parse_str( (string) wp_parse_url( $address, PHP_URL_QUERY ), $query );

				return trim( str_replace( get_permalink(), '', $query['text'] ) );
			},
			array_diff_key( $this->addresses( $html ), array( 'native' => '' ) )
		);
	}

	private function visibleText( $html ) {
		$this->assertSame( 1, preg_match( '#<blockquote class="wp-block-quote[^"]*"><p[^>]*>(.*?)</p>#s', $html, $found ), $html );

		return $found[1];
	}

	/**
	 * The stylesheets of this plugin that a printed part of the page asked for.
	 */
	private function collected() {
		return array_keys( LegacyApi::plugin()->frontend()->assets()->stylesheets() );
	}

	public function testAShortcodePrintsTheQuoteOfTheBlock(): void {
		$html = $this->quote( 'Tea helps.', 'citation="Ada"' );
		$this->assertStringStartsWith( '<figure class="hssb-quote">' . self::printedByWordPress( 'Tea helps.', 'Ada' ) . "<div class='zmshbt in_shortcode flat square'>", $html );
		$this->assertStringEndsWith( '</div></figure>', $html );
		$this->assertSame( array_fill_keys( array( 'x', 'bluesky', 'threads', 'whatsapp' ), '“Tea helps.” — Ada' ), $this->sharedTexts( $html ) );
		$this->assertStringNotContainsString( 'Name of the post', $html );

		$block = $this->block( 'share-quote', array( 'quote' => 'Tea helps.', 'citation' => 'Ada' ) );
		$this->assertSame( $html, str_replace( array( ' wp-block-html-social-share-share-quote', 'in_block' ), array( '', 'in_shortcode' ), $block ) );
		$element = $this->elements()['hssb_share_quote']->contractRender( array( 'quote' => 'Tea helps.', 'citation' => 'Ada' ) );
		$this->assertSame( wp_kses_post( str_replace( 'in_shortcode', 'in_elementor', $html ) ), $element );
		// PHP code can print the block with nothing but its text.
		$block = LegacyApi::plugin()->block()->renderShareQuoteBlock( array( 'quote' => 'Tea helps.', 'citation' => 'Ada' ) );
		$this->assertStringContainsString( str_replace( 'in_shortcode', 'in_block', substr( $html, strlen( '<figure class="hssb-quote">' ) ) ), $block );
	}

	/**
	 * WordPress and its editors change what somebody writes between the tags.
	 */
	public function testAQuoteIsWhatTheAuthorWrote(): void {
		add_shortcode( 'hssb_test_word', static function () { return '<em>always</em>'; } );
		$cases = array(
			// Between the tags, on the page, in a link.
			array( 'I &lt;3 tea &amp; cake', 'I &lt;3 tea &amp; cake', 'I <3 tea & cake' ),
			array( 'Tea <strong>really</strong> <a href="https://example.org">helps</a>.', 'Tea really helps.', 'Tea really helps.' ),
			array( 'Tea [hssb_test_word] helps.', 'Tea always helps.', 'Tea always helps.' ),
			array( "\nTea helps.\n", 'Tea helps.', 'Tea helps.' ),
			array( "One line\nand another", "One line<br />\nand another", 'One line and another' ),
			array( 'One line<br/>and another<BR>and the last', "One line<br />\nand another<br />\nand the last", 'One line and another and the last' ),
			array( "One paragraph\n\nand another", "One paragraph<br />\n<br />\nand another", 'One paragraph and another' ),
			array( 'Tea &quot;really&quot; helps, it&#039;s true.', 'Tea &quot;really&quot; helps, it&#039;s true.', 'Tea "really" helps, it\'s true.' ),
			array( '0', '0', '0' ),
		);
		foreach ( $cases as list( $written, $visible, $shared ) ) {
			foreach ( array( $this->quote( $written ), apply_filters( 'the_content', "Before\n\n[hssb_share_quote]{$written}[/hssb_share_quote]\n\nAfter" ) ) as $html ) {
				$this->assertSame( $visible, $this->visibleText( $html ), $written );
				$this->assertSame( array_fill_keys( ShareQuote::DEFAULT_NETWORKS, '“' . $shared . '”' ), $this->sharedTexts( $html ), $written );
			}
		}
		remove_shortcode( 'hssb_test_word' );

		// The attributes of a block hold the characters themselves.
		foreach ( array( $this->quote( 'I &lt;3 "tea" &amp; cake', 'citation="Tom &amp; Jerry"' ), $this->block( 'share-quote', array( 'quote' => 'I <3 "tea" & cake', 'citation' => 'Tom & Jerry' ) ) ) as $html ) {
			$this->assertStringContainsString( self::printedByWordPress( 'I &lt;3 &quot;tea&quot; &amp; cake', 'Tom &amp; Jerry' ), $html );
			$this->assertSame( '“I <3 "tea" & cake” — Tom & Jerry', $this->sharedTexts( $html )['x'] );
		}
		$this->assertStringContainsString( '</p><cite>Ada, by letter</cite></blockquote>', $this->quote( 'Tea helps.', 'citation=" <em>Ada</em>, by letter "' ) );
		// The share menu of a phone keeps the lines.
		$this->assertStringContainsString( "data-hssb-native-title='“One\nTwo”'", $this->quote( "One\n \nTwo", 'icons="native"' ) );
	}

	/**
	 * WordPress runs the shortcodes in a page after its blocks, also inside the attributes of a tag.
	 */
	public function testBracketsAsCodesShowAShortcode(): void {
		add_shortcode( 'hssb_test_word', static function () { return 'always'; } );
		$codes = '&#91;hssb_test_word&#93;';
		$page = static function ( $content ) { return apply_filters( 'the_content', $content ); };
		$block = static function ( array $attributes ) use ( $page ) {
			return $page( '<!-- wp:html-social-share/share-quote ' . wp_json_encode( $attributes + array( 'icons' => array( 'x', 'native' ) ) ) . ' /-->' );
		};
		$cases = array(
			array( $block( array( 'quote' => "Write {$codes}.", 'citation' => $codes ) ), 'Write [hssb_test_word].', '“Write [hssb_test_word].” — [hssb_test_word]' ),
			array( $page( '[hssb_share_quote icons="x,native"]Write ' . $codes . '.[/hssb_share_quote]' ), 'Write [hssb_test_word].', '“Write [hssb_test_word].”' ),
			// Each bracket counts for itself, however the author wrote its code.
			array( $block( array( 'quote' => "[sic] Write {$codes}, &lbrack;hssb_test_word&rsqb; or &#x5B;hssb_test_word&#x5d;." ) ), '[sic] Write [hssb_test_word], [hssb_test_word] or [hssb_test_word].', '“[sic] Write [hssb_test_word], [hssb_test_word] or [hssb_test_word].”' ),
			array( $block( array( 'quote' => 'Write [hssb_test_word&#93;.' ) ), 'Write [hssb_test_word].', '“Write [hssb_test_word].”' ),
			array( $block( array( 'quote' => 'Tea [hssb_test_word] helps.', 'citation' => $codes ) ), 'Tea always helps.', '“Tea [hssb_test_word] helps.” — [hssb_test_word]' ),
			// An author who types the brackets runs the shortcode, as in every version.
			array( $block( array( 'quote' => 'Tea [hssb_test_word] helps.' ) ), 'Tea always helps.', '“Tea always helps.”' ),
			array( $block( array( 'quote' => 'Tea helps.', 'citation' => '[hssb_test_word]' ) ), 'Tea helps.', '“Tea helps.” — always' ),
		);
		remove_shortcode( 'hssb_test_word' );
		foreach ( $cases as list( $html, $visible, $shared ) ) {
			$this->assertSame( $visible, html_entity_decode( $this->visibleText( $html ) ) );
			$this->assertSame( 1, preg_match( '/data-hssb-native-title=([\'"])(.*?)\1/', $html, $title ), $html );
			$this->assertSame( $shared, html_entity_decode( $title[2] ) );
			// A link has codes of its own for the brackets. WordPress finds no shortcode in it.
			$this->assertSame( str_replace( 'always', '[hssb_test_word]', $shared ), $this->sharedTexts( $html )['x'] );
		}
	}

	/**
	 * WPBakery stores these characters in an attribute as marks of its own.
	 */
	public function testAShortcodeReadsWhatWpbakeryWrites(): void {
		$stored = '`{```Ada```}`, ``Countess`` of L. `{`1815`}`';
		$title = '["Ada"], "Countess" of L. [1815]';
		$html = $this->quote( 'Tea helps.', "citation=\"{$stored}\"" );
		$this->assertStringContainsString( self::printedByWordPress( 'Tea helps.', esc_html( $title ) ), $html );
		$this->assertSame( '“Tea helps.” — ' . $title, $this->sharedTexts( $html )['x'] );
		foreach ( array( "[hssb_profile_links title=\"{$stored}\"]", "[zm_sh_btn title=\"{$stored}\"]" ) as $shortcode ) {
			$this->assertStringContainsString( "class='hssb-heading'>" . esc_html( $title ) . '</h3>', do_shortcode( $shortcode ), $shortcode );
		}
		// WPBakery never writes the longer name, and PHP code knows no such marks.
		$shortcodes = LegacyApi::plugin()->shortcode();
		foreach ( array( do_shortcode( "[html-social-share-buttons title=\"{$stored}\"]" ), $shortcodes->render( array( 'title' => $stored ) ) ) as $html ) {
			$this->assertStringContainsString( "class='hssb-heading'>" . esc_html( $stored ) . '</h3>', $html );
		}
		// PHP code calls the oldest shortcode with other things than text, also under its name.
		foreach ( array( '', 'zm_sh_btn' ) as $tag ) {
			$this->assertSame( $shortcodes->render(), $shortcodes->render( array( 'iconset' => null, 'title' => array( 'Links' ), 'url' => new stdClass(), 'icons' => array( 'facebook' => 'on', 'x' => 'on', 'linkedin' => 'on', 'pinterest' => 'on', 'mail' => 'on' ) ), null, $tag ) );
		}
		// Older versions of WordPress send an empty text when a shortcode has no attributes.
		$this->assertSame( $shortcodes->render(), $shortcodes->render( '' ) );
		$this->assertSame( $shortcodes->renderShareQuote( array(), 'Tea helps.' ), $shortcodes->renderShareQuote( '', 'Tea helps.' ) );
		$this->assertSame( $shortcodes->renderProfileLinks(), $shortcodes->renderProfileLinks( '' ) );
	}

	/**
	 * The paragraphs of a post without blocks come before its shortcodes.
	 */
	public function testAQuoteLeavesTheParagraphsOfAPageAlone(): void {
		$text = "One\n\nTwo";
		$expected = "<p>One</p>\n<p>Two</p>\n";
		$this->assertSame( $expected, apply_filters( 'the_content', $text ) );
		$this->assertStringContainsString( 'hssb-quote', apply_filters( 'the_content', '[hssb_share_quote]Tea helps.[/hssb_share_quote]' ) );
		$this->assertSame( $expected, apply_filters( 'the_content', $text ) );
	}

	/**
	 * A Text widget prints after the head of a page. Its styles come with it.
	 */
	public function testATextWidgetRunsBothShortcodes(): void {
		$print = static function ( $text ) {
			ob_start();
			the_widget( 'WP_Widget_Text', array( 'text' => $text, 'filter' => true, 'visual' => true ) );

			return ob_get_clean();
		};
		$html = $print( '[hssb_share_quote iconset="prajin"]Tea helps.[/hssb_share_quote]' );
		$this->assertStringContainsString( self::printedByWordPress( 'Tea helps.' ), $html );
		$this->assertSame( ShareQuote::DEFAULT_NETWORKS, array_keys( $this->sharedTexts( $html ) ) );
		$this->assertSame( array( 'prajin' ), $this->collected() );
		$html = $print( "Our links:\n\n[hssb_profile_links title=\"Follow us\"]" );
		$this->assertStringContainsString( '<p>Our links:</p>', $html );
		$this->assertStringContainsString( $this->profileLinks( 'title="Follow us"' ), $html );
		$this->assertSame( array( 'prajin', 'flat' ), $this->collected() );
	}

	public function testAQuoteWithoutWordsPrintsNothing(): void {
		foreach ( array( '', ' ', "\n", '&nbsp;', "<p>&nbsp;</p>\n<p> </p>", '<strong></strong>', '&#160; &nbsp;' ) as $text ) {
			$this->assertSame( '', $this->quote( $text, 'citation="Ada"' ), wp_json_encode( $text ) );
			$this->assertSame( '', $this->block( 'share-quote', array( 'quote' => html_entity_decode( wp_strip_all_tags( $text ) ), 'citation' => 'Ada' ) ), wp_json_encode( $text ) );
		}
		$this->assertSame( ' without an end', do_shortcode( '[hssb_share_quote citation="Ada"] without an end' ) );
		$this->assertSame( array( array(), array() ), array( $this->collected(), wp_styles()->queue ) );
	}

	/**
	 * A site can take the quotes of WordPress away from some readers. The links of the buttons hold the text.
	 */
	public function testAQuoteThatTheSiteHidesHasNoButtons(): void {
		add_filter( 'pre_render_block', static function ( $html, $block ) { return 'core/quote' === $block['blockName'] ? '' : $html; }, 10, 2 );
		$this->assertSame( '', $this->quote( 'Tea helps.' ) );
		$this->assertSame( '', $this->block( 'share-quote', array( 'quote' => 'Tea helps.' ) ) );
		$this->assertSame( '', $this->elements()['hssb_share_quote']->contractRender( array( 'quote' => 'Tea helps.' ) ) );
	}

	public function testTheChoicesOfAQuote(): void {
		$html = $this->quote( 'Tea helps.', 'icons="whatsapp, twitter,whatsapp,gone" iconset="prajin" iconset_type="circle" size="large" color="mono" labels="show" alignment="center"' );
		$this->assertStringContainsString( "<div class='zmshbt in_shortcode prajin circle hssb-size--large hssb-color--mono hssb-labels hssb-align--center'>", $html );
		$this->assertSame( array( 'whatsapp', 'x' ), array_keys( $this->addresses( $html ) ) );
		$this->assertSame( array( 'prajin', 'hssb-button-appearance' ), $this->collected() );

		// Unlike the oldest shortcode, this one names only an icon set that is there.
		$this->assertStringContainsString( "class='zmshbt in_shortcode default square'", $this->quote( 'Tea helps.', 'iconset="gone"' ) );
		$this->settings( array( 'iconset' => 'gone' ) );
		$this->assertStringContainsString( "class='zmshbt in_shortcode default square'", $this->quote( 'Tea helps.' ) );
	}

	public function testAQuoteCanStandWithoutButtons(): void {
		$plain = '<figure class="hssb-quote">' . self::printedByWordPress( 'Tea helps.' ) . '</figure>';
		$element = $this->elements()['hssb_share_quote'];
		foreach ( array( '', ' , ', 'gone', 'youtube' ) as $icons ) {
			$this->assertSame( $plain, $this->quote( 'Tea helps.', "icons=\"{$icons}\"" ), $icons );
			$this->assertSame( $plain, $element->contractRender( array( 'quote' => 'Tea helps.', 'icons' => array_filter( explode( ',', $icons ) ) ) ), $icons );
		}
		// The owner can hide all buttons from visitors.
		$this->settings( array( 'show_for_logged_out_user' => false ) );
		$this->assertSame( $plain, $this->quote( 'Tea helps.' ) );
		$this->assertSame( $plain, $element->contractRender( array( 'quote' => 'Tea helps.' ) ) );
		$this->assertSame( '', $this->profileLinks( 'title="Follow us"' ) );
		$this->assertSame( array(), $this->collected() );
	}

	/**
	 * Authors who may not write scripts can use shortcodes, so no attribute may bring markup of its own.
	 */
	public function testNoAttributeBringsMarkup(): void {
		$tags = static function ( $html ) {
			$document = new DOMDocument();
			$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
			$tags = array();
			foreach ( ( new DOMXPath( $document ) )->query( '//body//*' ) as $tag ) {
				$tags[] = $tag->nodeName;
				foreach ( $tag->attributes as $attribute ) {
					$tags[] = $tag->nodeName . ' ' . $attribute->nodeName;
				}
			}

			return array_unique( $tags );
		};
		$shortcodes = LegacyApi::plugin()->shortcode();
		$print = array(
			'quote' => static function ( array $attributes, $text ) use ( $shortcodes ) { return $shortcodes->renderShareQuote( $attributes, $text ); },
			'links' => static function ( array $attributes ) use ( $shortcodes ) { return $shortcodes->renderProfileLinks( $attributes ); },
		);
		$names = array(
			'quote' => array( 'citation', 'icons', 'iconset', 'iconset_type', 'size', 'color', 'labels', 'alignment' ),
			'links' => array( 'title', 'links', 'iconset', 'iconset_type', 'size', 'color', 'alignment', 'x', 'mail', 'youtube' ),
		);
		$known = array(
			'quote' => $tags( $this->quote( 'One<br>two', 'citation="Ada" labels="show" icons="x,native"' ) ),
			'links' => $tags( $this->profileLinks( 'title="Links"' ) ),
		);
		$hostile = array(
			'<script>bad()</script>',
			'<img src=x onerror=bad()>',
			'&lt;img src=x onerror=bad()&gt;',
			'&amp;lt;img src=x onerror=bad()&amp;gt;',
			'" onmouseover="bad()',
			"' onmouseover='bad()",
			'&quot; onmouseover=&quot;bad()',
			'&#039; onmouseover=&#039;bad()',
			'javascript:bad()',
			"https://example.org/' onmouseover='bad()",
			'https://example.org/" onmouseover="bad()',
			'mailto:"onmouseover=bad()"@example.org',
			"mailto:'onmouseover=bad()'@example.org",
			// WPBakery writes a quotation mark and square brackets in this way.
			'`` onmouseover=``bad()',
			'`{`hssb_share_quote`}`<script>bad()</script>`{`/hssb_share_quote`}`',
		);
		foreach ( $names as $shortcode => $attributes ) {
			foreach ( $hostile as $text ) {
				foreach ( $attributes as $name ) {
					$html = $print[ $shortcode ]( array( $name => $text ), 'Tea helps.' );
					$this->assertSame( array(), array_values( array_diff( $tags( $html ), $known[ $shortcode ] ) ), "{$name}={$text}" );
					$this->assertSame( array(), preg_grep( '#^(https://|mailto:)#', $this->addresses( $html ), PREG_GREP_INVERT ), "{$name}={$text}" );
				}
			}
		}
		// The button for the share menu of a phone holds the text as well.
		foreach ( $hostile as $text ) {
			$html = $print['quote']( array( 'icons' => 'x,native', 'citation' => $text ), 'Tea' . $text );
			$this->assertSame( array(), array_values( array_diff( $tags( $html ), $known['quote'] ) ), $text );
		}
	}

	/**
	 * WordPress prints the look of a quote only on a page that asks for it.
	 */
	public function testAQuoteAsksForTheLookThatTheThemeGivesToQuotes(): void {
		$element = $this->elements()['hssb_share_quote'];
		$places = array(
			'block'     => function ( $text ) { return $this->block( 'share-quote', array( 'quote' => $text ) ); },
			'no button' => function ( $text ) { return $this->block( 'share-quote', array( 'quote' => $text, 'icons' => array() ) ); },
			'shortcode' => function ( $text ) { return $this->quote( $text ); },
			'Elementor' => static function ( $text ) use ( $element ) { return $element->contractRender( array( 'quote' => $text ) ); },
		);
		$loads = static function ( callable $print ) {
			wp_styles()->queue = array();
			$print( 'Tea helps.' );

			return wp_styles()->queue;
		};
		$check = function ( array $expected ) use ( $places, $loads ) {
			$look = $loads( static function ( $text ) { self::printedByWordPress( $text ); } );
			$this->assertSame( $expected, array_values( array_diff( $look, array( 'wp-block-paragraph' ) ) ) );
			$look[] = 'hssb-quote';
			foreach ( $places as $place => $print ) {
				$this->assertSame( $look, $loads( $print ), $place );
				$this->assertSame( 'Tea helps.', $this->visibleText( $print( 'Tea helps.' ) ), $place );
				$this->assertSame( array(), $loads( function () use ( $print, $place ) { $this->assertSame( '', $print( ' ' ), $place ); } ), $place );
			}
			// Elementor adds the elements to the page inside its editor when the head is already there.
			$this->assertSame( $look, $loads( static function () { do_action( 'elementor/preview/init' ); } ) );
		};
		$check( self::LOOK_OF_QUOTES );

		// A theme or a plugin can add a stylesheet that loads only with a quote.
		add_filter( 'should_load_separate_core_block_assets', '__return_true' );
		add_filter( 'should_load_block_assets_on_demand', '__return_true' );
		wp_enqueue_block_style( 'core/quote', array( 'handle' => 'hssb-test-quotes', 'src' => 'https://example.org/quotes.css' ) );
		$check( array_merge( self::LOOK_OF_QUOTES, array( 'hssb-test-quotes' ) ) );

		// WordPress 5.3 does not know its quote block in PHP, and an add-on can take it away.
		$block = self::quoteOfWordPress();
		unregister_block_type( 'core/quote' );
		try {
			$check( array( 'hssb-test-quotes' ) );
		} finally {
			WP_Block_Type_Registry::get_instance()->register( $block );
		}
	}

	/**
	 * A layout of WordPress takes the side margins of a quote in it, but not those of a quote in a figure.
	 */
	public function testAQuoteIsAsWideAsTheTextInALayoutOfWordPress(): void {
		$rule = '.is-layout-constrained>.hssb-quote>blockquote{margin-left:0!important;margin-right:0!important}';
		$rules = function () {
			array_map( 'wp_deregister_style', array( 'hssb-quote', 'hssb-block-editor' ) );
			array_map( 'unregister_block_type', preg_grep( '#^html-social-share/#', array_keys( WP_Block_Type_Registry::get_instance()->get_all_registered() ) ) );
			LegacyApi::plugin()->block()->registerBlocks();
			$this->quote( 'Tea helps.' );
			$this->block( 'share-quote', array( 'quote' => 'So does cake.' ) );

			return array(
				'page'   => wp_styles()->get_data( 'hssb-quote', 'after' ),
				'editor' => wp_styles()->get_data( 'hssb-block-editor', 'after' ),
			);
		};
		$none = array( 'page' => false, 'editor' => false );

		$this->themeHasLayouts( false );
		$this->assertSame( $none, $rules() );
		$this->themeHasLayouts( true );
		$this->assertSame( array( 'page' => array( $rule ), 'editor' => array( $rule ) ), $rules() );
		add_theme_support( 'disable-layout-styles' );
		$withoutLayouts = $rules();
		remove_theme_support( 'disable-layout-styles' );
		$this->assertSame( $none, $withoutLayouts );
	}

	/**
	 * Many themes print the head before the content. A rule that comes after a quote would move it.
	 */
	public function testTheHeadKnowsTheWidthOfAQuote(): void {
		$pattern = static function ( $content ) {
			$id = self::factory()->post->create( array( 'post_type' => 'wp_block', 'post_content' => $content ) );

			return '<!-- wp:block {"ref":' . $id . '} /-->';
		};
		$block = '<!-- wp:html-social-share/share-quote {"quote":"Tea helps.","iconset":"prajin"} /-->';
		$quotes = array(
			$block . $pattern( 'So does cake.' ),
			$pattern( $block ),
			'[hssb_share_quote iconset="prajin"]Tea helps.[/hssb_share_quote]',
		);
		$head = function ( $content, $password = '' ) {
			$this->go_to( get_permalink( self::factory()->post->create( array( 'post_content' => $content, 'post_password' => $password ) ) ) );
			hssb_test_start_page_view();
			LegacyApi::plugin()->frontend()->enqueueHeadStyles();

			return wp_styles()->queue;
		};

		$this->assertSame( array(), $head( 'Tea helps.' ) );
		foreach ( $quotes as $content ) {
			$this->assertSame( array( 'hssb-quote', 'social-share-prajin' ), $head( $content ), $content );
			$this->assertSame( array(), $head( $content, 'secret' ), $content );
		}
		$this->assertSame( array( 'hssb-quote' ), $head( '[hssb_share_quote icons=""]Tea helps.[/hssb_share_quote]' ) );
		// The owner can hide the buttons from visitors. The quote stays.
		$this->settings( array( 'show_for_logged_out_user' => false ) );
		$this->assertSame( array(), $head( 'Tea helps.' ) );
		foreach ( $quotes as $content ) {
			$this->assertSame( array( 'hssb-quote' ), $head( $content ), $content );
		}
	}

	public function testAShortcodeShowsTheProfileLinksOfTheSite(): void {
		$row = $this->profileLinks();
		$this->assertStringStartsWith( "<div class='zmshbt in_shortcode flat square'>", $row );
		$this->assertSame( self::LINKS, $this->addresses( $row ) );
		$html = $this->profileLinks( 'title="<b>Fish</b> &amp; chips"' );
		$this->assertSame( "<h3 class='hssb-heading'>Fish &amp; chips</h3>" . $row, $html );

		// The order in the database means nothing.
		$this->settings( array( 'profile_links' => array_reverse( self::LINKS ) ) );
		$this->assertSame( $row, $this->profileLinks() );

		$block = $this->block( 'social-links', array( 'title' => 'Fish & chips' ) );
		$this->assertSame( '<div class="wp-block-html-social-share-social-links">' . str_replace( 'in_shortcode', 'in_block', $html ) . '</div>', $block );
		$element = $this->elements()['hssb_profile_links']->contractRender( array( 'title' => 'Fish & chips', 'links' => array() ) );
		$this->assertSame( wp_kses_post( str_replace( 'in_shortcode', 'in_elementor', $html ) ), $element );

		$chosen = $this->profileLinks( 'iconset="prajin" iconset_type="circle" size="large" color="mono" alignment="center" labels="show" title="Links"' );
		$this->assertSame( "<h3 class='hssb-heading hssb-align--center'>Links</h3><div class='zmshbt in_shortcode prajin circle hssb-size--large hssb-color--mono hssb-align--center'>", substr( $chosen, 0, strpos( $chosen, '<a ' ) ) );

		$this->settings( array( 'profile_links' => array() ) );
		$this->assertSame( '', $this->profileLinks( 'title="Follow us"' ) );
		$this->assertSame( '', $this->elements()['hssb_profile_links']->contractRender( array( 'title' => 'Follow us' ) ) );
	}

	public function testAShortcodeNamesTheLinksItShows(): void {
		$own = array( 'x' => 'https://x.com/me', 'github' => 'https://github.com/me' );
		$site = self::LINKS;
		$cases = array(
			// The list gives the order. Without an address of its own a link has the one in the settings.
			'links="mail,youtube, x"'                       => array( 'mail' => $site['mail'], 'youtube' => $site['youtube'], 'x' => $site['x'] ),
			'links="twitter"'                               => array( 'x' => $site['x'] ),
			'links="github,x" github="https://github.com/me"' => array( 'github' => $own['github'], 'x' => $site['x'] ),
			'links="youtube,x" x="https://x.com/me" github="https://github.com/me"' => array( 'youtube' => $site['youtube'], 'x' => $own['x'] ),
			'links="youtube,twitter" twitter="https://x.com/me"' => array( 'youtube' => $site['youtube'], 'x' => $own['x'] ),
			// Only addresses: these links and no others, in the order of writing.
			'x="https://x.com/me" github="https://github.com/me"' => $own,
			'github="https://github.com/me" title="Links" x="https://x.com/me"' => array_reverse( $own ),
			'twitter="https://x.com/me"'                    => array( 'x' => $own['x'] ),
			'mail="me@example.org"'                         => array( 'mail' => 'mailto:me@example.org' ),
			'mail="mailto:me@example.org"'                  => array( 'mail' => 'mailto:me@example.org' ),
			'mail="mailto:me%2Btea@example.org"'            => array( 'mail' => 'mailto:me+tea@example.org' ),
			// A mailbox may have a character that has a meaning in a link.
			'mail="mailto:team%23ops@example.org"'          => array( 'mail' => 'mailto:team%23ops@example.org' ),
			'mail="team#ops@example.org"'                   => array( 'mail' => 'mailto:team%23ops@example.org' ),
			'mail="me+tea@example.org"'                     => array( 'mail' => 'mailto:me+tea@example.org' ),
			'mail="me%0Acc=you@example.org"'                => array( 'mail' => 'mailto:me%250Acc=you@example.org' ),
			'mail="mailto:me%250Acc=you@example.org"'       => array( 'mail' => 'mailto:me%250Acc=you@example.org' ),
			'mail="me?cc=you@example.org"'                  => array( 'mail' => 'mailto:me%3Fcc=you@example.org' ),
			'x=" https://x.com/a b "'                       => array( 'x' => 'https://x.com/a%20b' ),
			// Newer versions of WordPress complete an address, and this one looks like that of a mailbox.
			'x="www.x.com/@first.last"'                     => preg_grep( '#^https:#', array( 'x' => esc_url_raw( 'www.x.com/@first.last', array( 'https' ) ) ) ),
			// A link that cannot work is left out.
			'links="github,youtube"'                        => array( 'youtube' => $site['youtube'] ),
			'links="x,youtube" x="http://x.com/me"'         => array( 'youtube' => $site['youtube'] ),
			'links="github"'                                => array(),
			'links="copy,native,gone,0"'                    => array(),
			'x="http://x.com/me"'                           => array(),
			'x="javascript:alert(1)"'                       => array(),
			'x="/me"'                                       => array(),
			'x="mailto:me@example.org"'                     => array(),
			'mail="https://example.org/"'                   => array(),
			'mail="me@example.org?cc=you@example.org"'      => array(),
			'mail="mailto:me@example.org?cc=you@example.org"' => array(),
			'mail="mailto:me?cc=you@example.org"'           => array(),
			'mail="mailto:me%0Acc=you@example.org"'         => array(),
			// Nothing here names a link.
			'links="" x="" gone="https://example.org/"'     => $site,
			'links=","'                                     => $site,
			'x'                                             => $site,
		);
		foreach ( $cases as $choices => $expected ) {
			$html = $this->profileLinks( $choices );
			$this->assertSame( $expected, $this->addresses( $html ), $choices );
			$this->assertSame( array() === $expected, '' === $html, $choices );
		}

		add_filter( 'shortcode_atts_hssb_profile_links', static function ( $attributes ) { return array( 'github' => 'https://github.com/me' ) + $attributes; } );
		$this->assertSame( array( 'github' => $own['github'] ), $this->addresses( $this->profileLinks() ) );
		$this->assertSame( $own, $this->addresses( $this->profileLinks( 'x="https://x.com/me"' ) ) );
	}

	/**
	 * An add-on can bring a network with any ID.
	 */
	public function testANetworkCanHaveTheNameOfAChoice(): void {
		add_filter(
			'hssb/networks',
			static function ( NetworkRegistry $networks ) {
				$networks->register( new Network( 'size', 'Size #> 10', 'size', 'https://size.example/?u=%%permalink%%', array( '%%permalink%%' ), false ) );

				return $networks;
			}
		);
		add_filter(
			'hssb/icon_sets',
			static function ( IconSetRegistry $iconSets ) {
				$iconSets->register( new IconSet( 'sizes', 'Sizes', 'style.css', 'preview.png', array( 'square' ), array( 'size' => 'size.png', 'x' => 'x.png' ) ) );

				return $iconSets;
			}
		);
		$links = array( 'x' => self::LINKS['x'], 'size' => 'https://size.example/me' );
		$this->settings( array( 'iconset' => 'sizes', 'profile_links' => $links ) );
		$plugin = ( new PluginFactory() )->create( dirname( __DIR__, 2 ), LegacyApi::plugin()->settings() );
		$print = $plugin->shortcode();

		$html = $print->renderProfileLinks( array( 'size' => 'large' ) );
		$this->assertStringContainsString( 'hssb-size--large', $html );
		$this->assertSame( $links, $this->addresses( $html ) );
		$html = $print->renderProfileLinks( array( 'links' => 'size,x', 'x' => 'https://x.com/me', 'size' => 'small' ) );
		$this->assertStringContainsString( 'hssb-size--small', $html );
		$this->assertSame( array( 'size' => $links['size'], 'x' => 'https://x.com/me' ), $this->addresses( $html ) );

		$plugin->wpBakery()->registerElement();
		$fields = $GLOBALS['hssb_wpbakery_definitions']['hssb_profile_links']['params'];
		$names = array_column( $fields, 'param_name' );
		$this->assertSame( array_unique( $names ), $names );
		$this->assertSame( 'dropdown', array_column( $fields, 'type', 'param_name' )['size'] );
		$this->assertContains( 'size', array_column( $fields, 'value', 'param_name' )['links'] );

		// The template of Elementor for the list of links ends at the first of these.
		$elements = $this->elements( $plugin );
		$title = $elements['hssb_profile_links']->contractControls()['content_section']['controls']['links']['title_field'];
		$this->assertSame( 1, substr_count( $title, '#>' ), $title );
		$this->assertSame( 1, preg_match( '/var names = (.*); #>/', $title, $names ) );
		$this->assertSame( 'Size #> 10', json_decode( $names[1], true )['size'] );
		LegacyApi::plugin()->elementor()->registerWidget( new class() { public function register() {} } );
	}

	/**
	 * A block can come from a pattern or an import with anything in it.
	 */
	public function testABlockLeavesOutLinksThatCannotWork(): void {
		$links = array(
			'mail'      => 'mailto:me%2Btea@example.org',
			'youtube'   => array( 'https://www.youtube.com/@me' ),
			'facebook'  => 'http://www.facebook.com/me',
			'instagram' => 'https://www.instagram.com/a b',
			'twitter'   => ' https://x.com/me ',
			'gone'      => 'https://example.org/',
			'github'    => '',
		);
		$html = $this->block( 'social-links', array( 'profile_links_mode' => 'custom', 'profile_links' => $links ) );
		$this->assertSame( array( 'x' => 'https://x.com/me', 'instagram' => 'https://www.instagram.com/a%20b', 'mail' => 'mailto:me+tea@example.org' ), $this->addresses( $html ) );
		foreach ( array( array( 'facebook' => $links['facebook'] ), array(), 'x' ) as $nothing ) {
			$attributes = array( 'title' => 'Follow us', 'profile_links_mode' => 'custom', 'profile_links' => $nothing );
			$this->assertSame( '', $this->block( 'social-links', $attributes ) );
			$this->assertSame( '', LegacyApi::plugin()->block()->renderSocialLinksBlock( $attributes ) );
		}
	}

	/**
	 * In a list of posts a block stands once for each of them.
	 */
	public function testABlockInAListBelongsToItsPost(): void {
		$author = self::factory()->user->create( array( 'role' => 'editor' ) );
		$post = self::factory()->post->create( array( 'post_author' => $author ) );
		$inList = (object) array( 'context' => array( 'postId' => $post ) );
		$block = LegacyApi::plugin()->block();
		foreach ( array( get_permalink( $post ) => $inList, get_permalink() => null ) as $address => $place ) {
			$html = $block->renderShareQuoteBlock( array( 'quote' => 'Tea helps.' ), '', $place );
			parse_str( wp_parse_url( $this->addresses( $html )['x'], PHP_URL_QUERY ), $query );
			$this->assertSame( $address, $query['url'] );
		}

		// The owner can hide the buttons of a post from its author.
		$this->settings( array( 'show_for_current_user' => false ) );
		wp_set_current_user( $author );
		$this->assertSame( '', $block->renderSocialLinksBlock( array(), '', $inList ) );
		$this->assertNotSame( '', $block->renderSocialLinksBlock( array() ) );
	}

	/**
	 * The page finds its styles in the head, but only for links that show.
	 */
	public function testLinksWithoutAnAddressLoadNothing(): void {
		$this->settings( array( 'profile_links' => array() ) );
		$cases = array(
			'[hssb_profile_links title="Follow us"]'              => array(),
			'[hssb_profile_links links="x,mail" x="" iconset="prajin"]' => array(),
			'[hssb_profile_links x="https://x.com/me"]'           => array( 'social-share-flat' ),
			'[hssb_profile_links mail="me@example.org" size="large"]' => array( 'social-share-flat', 'hssb-button-appearance' ),
		);
		foreach ( $cases as $content => $expected ) {
			$this->go_to( get_permalink( self::factory()->post->create( array( 'post_content' => $content ) ) ) );
			hssb_test_start_page_view();
			LegacyApi::plugin()->frontend()->enqueueHeadStyles();
			$this->assertSame( $expected, array_values( preg_grep( '/^(social-share-|hssb-button)/', wp_styles()->queue ) ), $content );
			$this->assertSame( array() === $expected, '' === do_shortcode( $content ), $content );
		}

		// A filter can give a shortcode what it does not name itself.
		add_filter( 'shortcode_atts_hssb_profile_links', static function ( $attributes ) { return array( 'x' => 'https://x.com/me' ) + $attributes; } );
		add_filter( 'shortcode_atts_hssb_share_quote', static function ( $attributes ) { return array( 'icons' => 'x' ) + $attributes; } );
		foreach ( array( '[hssb_profile_links]', '[hssb_share_quote icons=""]Tea helps.[/hssb_share_quote]' ) as $content ) {
			$this->go_to( get_permalink( self::factory()->post->create( array( 'post_content' => $content ) ) ) );
			hssb_test_start_page_view();
			LegacyApi::plugin()->frontend()->enqueueHeadStyles();
			$this->assertContains( 'social-share-flat', wp_styles()->queue, $content );
			$this->assertSame( array( 'x' ), array_keys( $this->addresses( do_shortcode( $content ) ) ), $content );
		}
		$this->go_to( get_permalink( self::factory()->post->create( array( 'post_content' => '[hssb_share_quote] [/hssb_share_quote]' ) ) ) );
		hssb_test_start_page_view();
		LegacyApi::plugin()->frontend()->enqueueHeadStyles();
		$this->assertSame( array(), wp_styles()->queue );
	}

	/**
	 * An icon set of an add-on can have icons for a few networks only.
	 */
	public function testNothingStandsAroundARowWithoutAnIcon(): void {
		add_filter(
			'hssb/icon_sets',
			static function ( IconSetRegistry $iconSets ) {
				$iconSets->register( new IconSet( 'small', 'Small', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'facebook.png' ) ) );

				return $iconSets;
			}
		);
		$plugin = ( new PluginFactory() )->create( dirname( __DIR__, 2 ), LegacyApi::plugin()->settings() );
		$small = array( 'iconset' => 'small', 'title' => 'Follow us' );
		$ownLink = array( 'profile_links_mode' => 'custom', 'profile_links' => array( 'x' => self::LINKS['x'] ) );

		$this->assertSame( '', $plugin->block()->renderSocialLinksBlock( $small + $ownLink ) );
		$this->assertSame( '', $plugin->shortcode()->renderProfileLinks( $small + array( 'links' => 'x,mail' ) ) );
		$quote = self::printedByWordPress( 'Tea helps.' ) . '</figure>';
		$this->assertStringEndsWith( $quote, $plugin->block()->renderShareQuoteBlock( $small + array( 'quote' => 'Tea helps.' ) ) );
		$this->assertStringEndsWith( $quote, $plugin->shortcode()->renderShareQuote( $small, 'Tea helps.' ) );
		$this->assertSame( array(), $plugin->frontend()->assets()->stylesheets() );

		$this->assertSame( array( 'facebook' => self::LINKS['facebook'] ), $this->addresses( $plugin->shortcode()->renderProfileLinks( $small ) ) );
		$this->assertSame( array( 'small' ), array_keys( $plugin->frontend()->assets()->stylesheets() ) );
	}

	/**
	 * In a classic theme the margins of the browser can be all that marks a quote.
	 */
	public function testAQuoteInElementorFillsItsElementInABlockTheme(): void {
		$rules = array( 'default' => '', 'block-theme' => '.elementor-widget-hssb_share_quote .hssb-quote>blockquote{margin-top:0;margin-left:0;margin-right:0}' );
		foreach ( $rules as $theme => $rule ) {
			switch_theme( $theme );
			$this->assertSame( '' !== $rule, wp_is_block_theme() );
			wp_deregister_style( 'hssb-quote-element' );
			// Elementor can ask for its elements more than once.
			$this->elements();
			$element = $this->elements()['hssb_share_quote'];
			$this->assertSame( $rule, implode( (array) wp_styles()->get_data( 'hssb-quote-element', 'after' ) ), $theme );
			// The page inside the editor asks the element that has no settings yet.
			$this->assertContains( 'hssb-quote-element', $element->get_style_depends(), $theme );
		}
		switch_theme( 'default' );
	}

	public function testElementorOffersAQuote(): void {
		$element = $this->elements()['hssb_share_quote'];
		$this->assertSame( array( 'HTML Share Quote', 'eicon-blockquote', array( 'general' ) ), array( $element->get_title(), $element->get_icon(), $element->get_categories() ) );
		$sections = $element->contractControls();
		$fields = $sections['content_section']['controls'];
		$this->assertSame( array( 'quote', 'citation', 'iconset', 'iconset_type', 'icons' ), array_keys( $fields ) );
		$this->assertSame( array( 'size', 'color', 'labels', 'alignment' ), array_keys( $sections['style_section']['controls'] ) );
		$this->assertSame( array( 'textarea', 'text', 'select', 'select', 'select2' ), array_column( $fields, 'type' ) );
		$this->assertSame( array( 'Write the quote…', '', 'inherit', 'square', ShareQuote::DEFAULT_NETWORKS ), array_column( $fields, 'default' ) );
		$this->assertSame( array( 'inherit', 'bootstrap-solid' ), array_slice( array_keys( $fields['iconset']['options'] ), 0, 2 ) );
		// These share no text.
		$this->assertSame( array( 'copy', 'facebook', 'linkedin', 'print', 'xing' ), self::sorted( array_diff( LegacyApi::plugin()->networks()->ids(), array_keys( $fields['icons']['options'] ) ) ) );
		$this->assertSame( ShareQuote::DEFAULT_NETWORKS, array_keys( array_intersect_key( array_fill_keys( ShareQuote::DEFAULT_NETWORKS, '' ), $fields['icons']['options'] ) ) );

		$html = $element->contractRender( array( 'quote' => "I <3 tea\n& cake", 'icons' => array( 'whatsapp', 'twitter', 'gone' ), 'iconset' => 'prajin', 'iconset_type' => 'circle', 'size' => 'large' ) );
		// WordPress 7.2 writes a line break without the slash.
		$this->assertSame( "I &lt;3 tea<br>\n&amp; cake", str_replace( '<br />', '<br>', $this->visibleText( $html ) ) );
		$this->assertSame( array( 'whatsapp' => '“I <3 tea & cake”', 'x' => '“I <3 tea & cake”' ), $this->sharedTexts( $html ) );
		$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt in_elementor prajin circle hssb-size--large[\'"]/', $html );
	}

	public function testElementorOffersProfileLinks(): void {
		$element = $this->elements()['hssb_profile_links'];
		$this->assertSame( array( 'HTML Social Links', 'eicon-social-icons', array( 'general' ) ), array( $element->get_title(), $element->get_icon(), $element->get_categories() ) );
		$sections = $element->contractControls();
		$fields = $sections['content_section']['controls'];
		$this->assertSame( array( 'title', 'links', 'links_help', 'iconset', 'iconset_type' ), array_keys( $fields ) );
		// Profile links have no names to show.
		$this->assertSame( array( 'size', 'color', 'alignment' ), array_keys( $sections['style_section']['controls'] ) );
		$this->assertSame( 'Follow us', $fields['title']['default'] );
		$this->assertSame( array( 'repeater', array(), false ), array( $fields['links']['type'], $fields['links']['default'], $fields['links']['prevent_empty'] ) );
		$this->assertSame( array( 'raw_html', 'Without a link here, all profile links in the plugin settings show.' ), array( $fields['links_help']['type'], $fields['links_help']['raw'] ) );
		$link = $fields['links']['fields'];
		$this->assertSame( array( 'network', 'address' ), array_keys( $link ) );
		$this->assertSame( array_keys( LegacyApi::plugin()->networks()->forProfileLinks() ), array_keys( $link['network']['options'] ) );
		$this->assertSame( array( 'facebook', '' ), array_column( $link, 'default' ) );
		$this->assertStringContainsString( '"github":"GitHub"', $fields['links']['title_field'] );

		$links = array(
			array( 'network' => 'github', 'address' => 'https://github.com/me' ),
			array( 'network' => 'youtube', 'address' => '' ),
			array( 'network' => 'mail', 'address' => 'me@example.org' ),
			array( 'network' => 'github', 'address' => 'https://github.com/second' ),
			// Elementor does not store the first network of the list.
			array( '_id' => 'abc1234' ),
			array( 'network' => 'x', 'address' => 'http://x.com/me' ),
		);
		$expected = array( 'github' => 'https://github.com/me', 'youtube' => self::LINKS['youtube'], 'mail' => 'mailto:me@example.org', 'facebook' => self::LINKS['facebook'] );
		$html = $element->contractRender( array( 'title' => 'Links', 'links' => $links, 'iconset' => 'prajin', 'color' => 'mono' ) );
		$this->assertSame( $expected, $this->addresses( $html ) );
		$this->assertMatchesRegularExpression( '/^<h3 class=[\'"]hssb-heading[\'"]>Links<\/h3><div class=[\'"]zmshbt in_elementor prajin square hssb-color--mono[\'"]>/', $html );
		$this->assertSame( self::LINKS, $this->addresses( $element->contractRender( array() ) ) );
		$this->assertSame( '', $element->contractRender( array( 'title' => 'Links', 'links' => array( array( 'network' => 'github' ) ) ) ) );
	}

	public function testBrokenElementSettingsDoNotStopThePage(): void {
		$elements = $this->elements();
		$broken = array( 'iconset' => new stdClass(), 'iconset_type' => array( 'circle' ), 'size' => array( 'large' ), 'citation' => array( 'Ada' ), 'title' => array( 'Links' ) );
		$this->assertSame( '', $elements['hssb_share_quote']->contractRender( $broken + array( 'quote' => array( 'Tea' ) ) ) );
		$this->assertSame( '', $elements['hssb_share_quote']->contractRender( $broken ) );
		$html = $elements['hssb_share_quote']->contractRender( $broken + array( 'quote' => 'Tea helps.', 'icons' => 'x' ) );
		$this->assertSame( ShareQuote::DEFAULT_NETWORKS, array_keys( $this->addresses( $html ) ) );
		$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt in_elementor flat square[\'"]/', $html );
		$html = $elements['hssb_profile_links']->contractRender( $broken + array( 'links' => 'x' ) );
		$this->assertSame( self::LINKS, $this->addresses( $html ) );
		$html = $elements['hssb_profile_links']->contractRender( $broken + array( 'links' => array( array( 'network' => 'x', 'address' => array( 'https://x.com/me' ) ), array( 'network' => 'youtube' ), array( 'network' => array( 'mail' ) ), 'mail', null ) ) );
		$this->assertSame( array( 'x' => self::LINKS['x'], 'youtube' => self::LINKS['youtube'], 'facebook' => self::LINKS['facebook'] ), $this->addresses( $html ) );
	}

	/**
	 * Elementor keeps these names with the page and loads the styles in the head.
	 */
	public function testAnElementNamesItsStyles(): void {
		$site = array( 'hssb-site-icon-set', 'hssb-site-appearance' );
		$quote = array( 'hssb-quote-element' );
		$own = array( 'iconset' => 'prajin', 'size' => 'large' );
		$ownStyles = array( 'social-share-prajin', 'hssb-site-appearance', 'hssb-button-appearance' );
		$cases = array(
			array( 'hssb_share_quote', array(), array_merge( $site, $quote ) ),
			array( 'hssb_share_quote', array( 'quote' => '0' ) + $own, array_merge( $ownStyles, $quote ) ),
			array( 'hssb_share_quote', array( 'icons' => array( 'x', 'native' ) ), array_merge( $site, array( 'social-share-hssb-native-share' ), $quote ) ),
			// The icon set of an add-on can leave. The element then follows the settings.
			array( 'hssb_share_quote', array( 'iconset' => 'gone' ), array_merge( $site, $quote ) ),
			array( 'hssb_profile_links', array( 'iconset' => 'gone' ), $site ),
			array( 'hssb_share_quote', array( 'quote' => ' ' ), array() ),
			array( 'hssb_share_quote', array( 'icons' => array() ), $quote ),
			array( 'hssb_share_quote', array( 'icons' => array( 'gone' ) ), $quote ),
			array( 'hssb_profile_links', array(), $site ),
			array( 'hssb_profile_links', array( 'links' => array( array( 'network' => 'x' ) ) ) + $own, $ownStyles ),
		);
		// The site can get its profile links after the page.
		foreach ( array( self::LINKS, array() ) as $links ) {
			$this->settings( array( 'profile_links' => $links ) );
			$elements = $this->elements();
			foreach ( $cases as list( $name, $settings, $styles ) ) {
				$class = get_class( $elements[ $name ] );
				$element = new $class( array( 'id' => 'abc1234', 'elType' => 'widget', 'widgetType' => $name, 'settings' => $settings ), array() );
				$this->assertSame( $styles, $element->get_style_depends(), $name . wp_json_encode( $settings ) );
				if ( isset( $settings['iconset'] ) && $links ) {
					hssb_test_start_page_view();
					$html = $element->contractRender( $settings + array( 'quote' => 'Tea helps.' ) );
					$iconSet = 'gone' === $settings['iconset'] ? 'flat' : 'prajin';
					$this->assertMatchesRegularExpression( "/class=['\"]zmshbt in_elementor {$iconSet} square/", $html, $name );
					$this->assertSame( $iconSet, $this->collected()[0], $name );
				}
			}
		}
	}

	/**
	 * WPBakery saves the shortcodes and leaves out what still has its default value.
	 */
	public function testWpbakeryWritesTheTwoShortcodes(): void {
		$quote = $this->fields( 'hssb_share_quote' );
		$links = $this->fields( 'hssb_profile_links' );
		$profiles = array_keys( LegacyApi::plugin()->networks()->forProfileLinks() );
		$this->assertSame( array( 'content', 'citation', 'icons', 'iconset', 'iconset_type', 'size', 'color', 'labels', 'alignment' ), array_keys( $quote ) );
		$this->assertSame( array_merge( array( 'title', 'links', 'iconset', 'iconset_type', 'size', 'color', 'alignment' ), $profiles ), array_keys( $links ) );
		$this->assertSame( array( 'HTML Share Quote', 'HTML Social Links' ), array_column( array_slice( $GLOBALS['hssb_wpbakery_definitions'], 1 ), 'name' ) );

		// Only the text of this type goes between the tags.
		$this->assertSame( 'textarea_html', $quote['content']['type'] );
		$this->assertSame( 'Write the quote…', $this->visibleText( $this->quote( $quote['content']['value'] ) ) );
		// An element without a network saves an empty list, not the default one.
		$this->assertTrue( $quote['icons']['save_always'] );
		$this->assertSame( ShareQuote::DEFAULT_NETWORKS, explode( ',', $quote['icons']['std'] ) );
		$this->assertSame( array(), array_diff( ShareQuote::DEFAULT_NETWORKS, $quote['icons']['value'] ) );
		$this->assertSame( array(), array_intersect( array( 'facebook', 'linkedin', 'copy', 'youtube' ), $quote['icons']['value'] ) );
		$this->assertSame( array( 'Follow us', true ), array( $links['title']['value'], $links['title']['save_always'] ) );
		$this->assertSame( $profiles, array_values( $links['links']['value'] ) );
		$this->assertSame( array_fill_keys( $profiles, 'Addresses' ), array_column( $links, 'group', 'param_name' ) );

		foreach ( array( 'hssb_share_quote' => $quote, 'hssb_profile_links' => $links ) as $shortcode => $fields ) {
			$default = do_shortcode( "[{$shortcode}]Tea helps.[/{$shortcode}]" );
			foreach ( $fields as $name => $field ) {
				if ( empty( $field['save_always'] ) && 'content' !== $name ) {
					$value = isset( $field['std'] ) ? $field['std'] : ( isset( $field['value'] ) && is_string( $field['value'] ) ? $field['value'] : '' );
					$this->assertSame( $default, do_shortcode( "[{$shortcode} {$name}=\"{$value}\"]Tea helps.[/{$shortcode}]" ), "{$shortcode}, {$name}" );
				}
				if ( 'dropdown' === $field['type'] ) {
					$this->assertContains( $field['std'], $field['value'], $name );
				}
			}
		}
	}

	private static function sorted( array $list ) {
		sort( $list );

		return $list;
	}
}
