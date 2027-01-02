<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

final class Release391FeaturesTest extends WP_UnitTestCase {
	const BLOCKS = array( 'html-social-share/social-share', 'html-social-share/social-links', 'html-social-share/share-quote' );
	private $wordpressVersion;

	protected function setUp(): void {
		parent::setUp();
		$this->wordpressVersion = $GLOBALS['wp_version'];
		$this->clearEditorData();
	}

	protected function tearDown(): void {
		$GLOBALS['wp_version'] = $this->wordpressVersion;
		$this->clearEditorData();
		wp_styles()->queue = array();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function clearEditorData() {
		foreach ( array( 'zm-sh-social-share-block', 'zm-sh-social-links-block', 'hssb-share-quote-block' ) as $handle ) {
			wp_scripts()->add_data( $handle, 'data', '' );
		}
	}

	private function block( $name, array $attributes ) {
		return '<!-- wp:html-social-share/' . $name . ' ' . wp_json_encode( $attributes ) . ' /-->';
	}

	private function widget() {
		$plugin = LegacyApi::plugin();

		return new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
	}

	/**
	 * What each place prints when it has these choices.
	 */
	private function places( array $choices ) {
		$options = $choices + array( 'title' => 'Share', 'iconset' => 'flat', 'iconset_type' => 'square' );
		$words = '';
		foreach ( $options as $name => $word ) {
			$words .= " {$name}=\"{$word}\"";
		}
		$widget = $this->widget();
		ob_start();
		$widget->widget( array(), $widget->update( $options + array( 'icons' => array( 'x' => '1' ) ), array() ) );
		$sidebar = (string) ob_get_clean();

		return array(
			'share block' => do_blocks( $this->block( 'social-share', $options + array( 'icons' => array( 'x' ) ) ) ),
			'links block' => do_blocks( $this->block( 'social-links', $options + array( 'profile_links_mode' => 'custom', 'profile_links' => array( 'x' => 'https://x.com/example' ) ) ) ),
			'quote block' => do_blocks( $this->block( 'share-quote', $options + array( 'quote' => 'Ship small', 'icons' => array( 'x' ) ) ) ),
			'shortcode'   => do_shortcode( "[zm_sh_btn{$words} icons=\"x\"]" ),
			'quote shortcode' => do_shortcode( "[hssb_share_quote{$words} icons=\"x\"]Ship small[/hssb_share_quote]" ),
			'WPBakery'    => LegacyApi::plugin()->wpBakery()->render( $options + array( 'icons' => 'x' ) ),
			'widget'      => $sidebar,
			'PHP'         => zm_sh_btn( $options + array( 'class' => 'in_php_function', 'icons' => array( 'x' ) ) ),
			'own class'   => do_shortcode( "[zm_sh_btn{$words} icons=\"x\" class=\"box\"]" ),
		);
	}

	public function testEveryPlaceCanDifferFromTheSettings(): void {
		$site = array( 'button_size' => 'small', 'button_color' => 'mono', 'show_labels' => true, 'button_alignment' => 'right' );
		$inherit = array_fill_keys( array_keys( ButtonStyle::CHOICES ), 'inherit' );
		$chosen = array( 'size' => 'large', 'color' => 'mono', 'labels' => 'show', 'alignment' => 'center' );
		$plain = array( 'size' => 'default', 'color' => 'brand', 'labels' => 'hide', 'alignment' => 'left' );
		$siteClasses = ' hssb-size--small hssb-color--mono hssb-labels hssb-align--right';
		$cases = array(
			'untouched'         => array( array(), array(), '', '' ),
			'inherit'           => array( array(), $inherit, '', '' ),
			'chosen'            => array( array(), $chosen, ' hssb-size--large hssb-color--mono hssb-labels hssb-align--center', ' hssb-align--center' ),
			'settings'          => array( $site, array(), $siteClasses, ' hssb-align--right' ),
			'inherit settings'  => array( $site, $inherit, $siteClasses, ' hssb-align--right' ),
			'opposite settings' => array( $site, $plain, ' hssb-align--left', ' hssb-align--left' ),
			'white'             => array( $site, array( 'color' => 'white' ), str_replace( 'mono', 'white', $siteClasses ), ' hssb-align--right' ),
			'own color'         => array( array(), array( 'color' => 'own' ), ' hssb-color--own', '' ),
		);
		foreach ( $cases as $case => list( $settings, $choices, $classes, $headingClass ) ) {
			update_option( 'zm_shbt_fld', $settings );
			foreach ( $this->places( $choices ) as $place => $html ) {
				$this->assertMatchesRegularExpression( "/ flat square{$classes}['\"]>/", $html, "{$case}, {$place}" );
				if ( in_array( $place, array( 'links block', 'shortcode', 'WPBakery' ), true ) ) {
					$this->assertStringContainsString( "<h3 class='hssb-heading{$headingClass}'>Share</h3>", $html, "{$case}, {$place}" );
				}
			}
		}
	}

	public function testOnlyTheTwoRailClassesMakeARail(): void {
		update_option( 'zm_shbt_fld', array( 'show_labels' => true, 'button_alignment' => 'center', 'floating_position' => 'bottom' ) );
		foreach ( array( 'left' => 'left', 'right' => 'right', '' => 'left', 'box' => 'box', 'leftover' => 'leftover', 'left box' => 'box', 'box  wide right' => 'box wide' ) as $class => $printed ) {
			$html = zm_sh_btn( array( 'class' => $class, 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array( 'x' ) ) );
			$classes = in_array( $printed, array( 'left', 'right' ), true ) ? 'hssb-position--bottom' : 'hssb-labels hssb-align--center';
			$this->assertStringStartsWith( "<div class='zmshbt {$printed} flat square {$classes}'>", $html, $class );
		}
	}

	public function testOnlyKnownWordsReplaceASetting(): void {
		$site = array( 'small', 'mono', true, 'right' );
		$cases = array(
			array( array( 'size' => ' Large ', 'color' => 'BRAND', 'labels' => 'No', 'alignment' => 'LEFT' ), array( 'large', 'brand', false, 'left' ) ),
			array( array( 'size' => 'default' ), array( 'default', 'mono', true, 'right' ) ),
			array( array( 'size' => 'huge', 'color' => 'red', 'labels' => 'maybe', 'alignment' => 'default' ), $site ),
			array( array( 'size' => array( 'large' ), 'color' => null, 'labels' => new stdClass(), 'alignment' => '' ), $site ),
			// The names of the stored settings never changed one place, and still do not.
			array( array( 'button_size' => 'large', 'button_color' => 'brand', 'show_labels' => false, 'button_alignment' => 'left' ), $site ),
		);
		foreach ( $cases as list( $words, $expected ) ) {
			$style = ( new ButtonStyle( ...$site ) )->with( $words );
			$this->assertSame( $expected, array( $style->size(), $style->color(), $style->showLabels(), $style->alignment() ), wp_json_encode( $words ) );
		}
		foreach ( array( 'show', 'yes', 'on', 'true', '1', 1, true ) as $word ) {
			$this->assertTrue( ( new ButtonStyle() )->with( array( 'labels' => $word ) )->showLabels() );
		}
		foreach ( array( 'hide', 'no', 'off', 'false', '0', 0, false ) as $word ) {
			$this->assertFalse( ( new ButtonStyle( ...$site ) )->with( array( 'labels' => $word ) )->showLabels() );
		}
	}

	public function testTheAlignmentOfTheSiteMovesContentAndLeavesRails(): void {
		$settings = array(
			'title'            => 'Share this',
			'iconset'          => 'flat',
			'icons'            => array( 'x' => '1' ),
			'show_in'          => array( 'show_left' => '1', 'show_before_post' => '1', 'show_after_post' => '1' ),
			'show_left'        => 'square',
			'show_before_post' => 'square',
			'show_after_post'  => 'square',
		);
		$pages = array();
		foreach ( array( 'theme' => array(), 'center' => array( 'button_alignment' => 'center' ) ) as $name => $alignment ) {
			update_option( 'zm_shbt_fld', $settings + $alignment );
			$this->go_to( get_permalink( self::factory()->post->create() ) );
			the_post();
			$frontend = LegacyApi::plugin()->frontend();
			ob_start();
			$frontend->footer();
			$pages[ $name ] = array( apply_filters( 'the_content', 'Body' ), (string) ob_get_clean() );
		}

		$this->assertStringNotContainsString( 'hssb-align', $pages['theme'][0] );
		$this->assertSame( 2, substr_count( $pages['center'][0], "flat square hssb-align--center'>" ) );
		$this->assertSame(
			array( 2, 2 ),
			array( substr_count( $pages['theme'][0], "<h3 class='hssb-heading'>" ), substr_count( $pages['center'][0], "<h3 class='hssb-heading hssb-align--center'>" ) )
		);
		foreach ( $pages as list( , $footer ) ) {
			$this->assertMatchesRegularExpression( '/class=[\'"]zmshbt left flat square[\'"]/', $footer );
		}
	}

	public function testTheSettingsHoldAnAlignmentOnlyWhenItIsChosen(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$codec = new OptionSettingsCodec();
		$this->assertArrayNotHasKey( 'button_alignment', $codec->encode( SettingsDefaults::create(), array( 'button_alignment' => 'right' ) ) );
		foreach ( array( 'left', 'center', 'right' ) as $alignment ) {
			$stored = LegacyApi::plugin()->admin()->sanitize( array( 'title' => 'Share', 'button_alignment' => $alignment ) );
			$this->assertSame( $alignment, $stored['button_alignment'] );
			update_option( 'zm_shbt_fld', $stored );
			$settings = LegacyApi::plugin()->settings()->load();
			$this->assertSame( $alignment, $settings->buttonStyle()->alignment() );
			$this->assertSame( $alignment, $codec->encode( $settings, array() )['button_alignment'] );
		}
		foreach ( array( 'default', '', 'middle', array( 'center' ) ) as $other ) {
			$this->assertArrayNotHasKey( 'button_alignment', LegacyApi::plugin()->admin()->sanitize( array( 'title' => 'Share', 'button_alignment' => $other ) ) );
		}
	}

	public function testTheWidgetStoresOnlyItsOwnChoices(): void {
		$widget = $this->widget();
		$form = array( 'title' => '', 'icons' => array( 'x' => '1' ), 'iconset_type' => 'square', 'iconset' => 'flat' );
		$other = array( 'size' => 'inherit', 'color' => 'red', 'labels' => array( 'show' ), 'alignment' => '' );
		$chosen = array( 'size' => 'small', 'color' => 'brand', 'labels' => 'hide', 'alignment' => 'right' );

		$this->assertSame( $form, $widget->update( $form + $other, array() ) );
		$this->assertSame( $form + $chosen, $widget->update( $form + $chosen, array() ) );

		foreach ( array( array( $form, array_fill_keys( array_keys( $chosen ), 'inherit' ) ), array( $form + $chosen, $chosen ) ) as list( $instance, $selected ) ) {
			ob_start();
			$widget->form( $instance );
			$html = (string) ob_get_clean();
			foreach ( $selected as $name => $word ) {
				$this->assertMatchesRegularExpression( '/name="[^"]*\[' . $name . '\]">(?:(?!<\/select>).)*value="' . $word . '"\s+selected=/s', $html );
			}
		}
	}

	public function testAWidgetPrintedByCodeKnowsTheWordsOfAShortcode(): void {
		update_option( 'zm_shbt_fld', array( 'button_alignment' => 'center' ) );
		$instance = array( 'title' => 'Share', 'icons' => array( 'x' => '1' ), 'iconset' => 'flat', 'iconset_type' => 'square', 'size' => ' Large ', 'color' => array( 'mono' ) );
		foreach ( array( 'yes', 'SHOW', true, 1 ) as $word ) {
			ob_start();
			$this->widget()->widget( array( 'before_title' => '<h2>', 'after_title' => '</h2>' ), $instance + array( 'labels' => $word ) );
			// The title belongs to the theme, so it has no alignment.
			$this->assertMatchesRegularExpression( "/^<h2>Share<\/h2><div class=['\"]zmshbt in_widget flat square hssb-size--large hssb-labels hssb-align--center['\"]>/", (string) ob_get_clean() );
		}
	}

	/**
	 * A typed list and the settings of an old add-on can hold such names.
	 */
	public function testANameThatNoNetworkCanHaveIsLeftOut(): void {
		$names = array( 'my_network', '123', '-', 'é' );
		$plain = do_shortcode( '[zm_sh_btn icons="x"]' );
		$this->assertStringContainsString( "aria-label='Share on X'", $plain );
		$this->assertSame( $plain, do_shortcode( '[zm_sh_btn icons="my_network,x,123,-,é"]' ) );
		// The row keeps the class of a lost icon set and shows the default icons.
		$this->assertSame( str_replace( ' default ', ' my_set ', $plain ), do_shortcode( '[zm_sh_btn icons="x" iconset="my_set" iconset_type="1_a"]' ) );
		$this->assertSame(
			do_blocks( $this->block( 'social-share', array( 'icons' => array( 'x' ) ) ) ),
			do_blocks( $this->block( 'social-share', array( 'icons' => array_merge( $names, array( 'x' ) ) ) ) )
		);

		$options = array( 'show_in' => array( 'show_left' => '1' ), 'icons' => array( 'x' => '1' ), 'share_templates' => array( 'x' => 'https://example.org/?u=%%permalink%%' ), 'profile_links' => array( 'x' => 'https://x.com/example' ) );
		update_option( 'zm_shbt_fld', $options );
		$plain = LegacyApi::plugin()->frontend()->renderPlacement( Placement::LEFT, 'left' );
		$this->assertStringContainsString( 'https://example.org/?u=', $plain );
		foreach ( array( 'icons', 'share_templates', 'profile_links' ) as $name ) {
			$options[ $name ] += array_fill_keys( $names, 'https://example.org/' );
		}
		update_option( 'zm_shbt_fld', $options );
		$this->assertSame( $plain, LegacyApi::plugin()->frontend()->renderPlacement( Placement::LEFT, 'left' ) );
	}

	/**
	 * The page head loads the styles before the buttons show, so nothing moves when the footer arrives.
	 */
	public function testTheHeadLoadsWhatTheContentPrints(): void {
		$x = array( 'icons' => array( 'x' ) );
		$contents = array(
			'share block'             => $this->block( 'social-share', $x ),
			'large share block'       => $this->block( 'social-share', $x + array( 'size' => 'large' ) ),
			'block with its own set'  => $this->block( 'social-share', $x + array( 'iconset' => 'prajin', 'alignment' => 'center' ) ),
			'block with a lost set'   => $this->block( 'social-share', $x + array( 'iconset' => 'gone', 'labels' => 'show' ) ),
			'block in a group'        => '<!-- wp:group --><div class="wp-block-group">' . $this->block( 'social-share', $x + array( 'color' => 'mono' ) ) . '</div><!-- /wp:group -->',
			'white share block'       => $this->block( 'social-share', $x + array( 'color' => 'white' ) ),
			'links block'             => $this->block( 'social-links', array( 'alignment' => 'right' ) ),
			'quote block'             => $this->block( 'share-quote', $x + array( 'quote' => 'Ship small', 'size' => 'small' ) ),
			'quote of one digit'      => $this->block( 'share-quote', $x + array( 'quote' => '0', 'size' => 'small' ) ),
			'quote without a text'    => $this->block( 'share-quote', $x + array( 'size' => 'small' ) ),
			'quote without a word'    => $this->block( 'share-quote', $x + array( 'quote' => " \n ", 'size' => 'small' ) ),
			'only a quote'            => $this->block( 'share-quote', array( 'quote' => 'Ship small', 'icons' => array(), 'size' => 'small' ) ),
			'shortcode'               => '[zm_sh_btn]',
			'shortcode with a choice' => '[zm_sh_btn alignment=right]',
			'shortcode that inherits' => '[zm_sh_btn iconset="inherit" size="inherit"]',
			'shortcode with a color'  => '[zm_sh_btn iconset="inherit" color="own"]',
			'shortcode with a set'    => '[zm_sh_btn iconset="long-shadows" labels="YES"]',
			'shortcode with a typo'   => '[zm_sh_btn iconset="flat" size="huge"]',
			'shortcode with a text'   => '[zm_sh_btn]Ship small[/zm_sh_btn]',
			'quote shortcode'         => '[hssb_share_quote icons="x"]Ship small[/hssb_share_quote]',
			'quote with choices'      => '[hssb_share_quote iconset="prajin" alignment="center"]Ship small[/hssb_share_quote]',
			'quote without words'     => '[hssb_share_quote size="small"] [/hssb_share_quote]',
			'quote without an end'    => '[hssb_share_quote size="small"]Ship small',
			'shortcode of only that'  => '[hssb_share_quote icons="" size="small"]Ship small[/hssb_share_quote]',
			'links shortcode'         => '[hssb_profile_links]',
			'links with choices'      => '[hssb_profile_links links="x" iconset="flat" size="large"]',
		);
		update_option( 'zm_shbt_fld', array( 'iconset' => 'tabler-outline', 'icons' => array( 'x' => '1' ), 'show_in' => array(), 'profile_links' => array( 'x' => 'https://x.com/example' ) ) );
		foreach ( $contents as $name => $content ) {
			$this->go_to( get_permalink( self::factory()->post->create( array( 'post_content' => wp_slash( $content ) ) ) ) );
			hssb_test_start_page_view();
			LegacyApi::plugin()->frontend()->enqueueHeadStyles();
			$head = wp_styles()->queue;

			the_post();
			$html = apply_filters( 'the_content', get_the_content() );
			preg_match_all( "/class='zmshbt in_\w+ ([\w-]+) /", $html, $sets );
			$printed = false === strpos( $html, 'hssb-quote' ) ? array() : array( 'hssb-quote' );
			foreach ( $sets[1] as $set ) {
				$printed[] = 'social-share-' . $set;
			}
			if ( 1 === preg_match( "/class='zmshbt [^']*hssb-/", $html ) ) {
				$printed[] = 'hssb-button-appearance';
			}
			$this->assertSame( $printed, $head, $name );
			$this->assertSame( false === strpos( $name, 'quote without' ), array() !== $printed, $name );
		}
	}

	public function testTheHeadKnowsThatAFilterCanChangeAShortcode(): void {
		update_option( 'zm_shbt_fld', array( 'profile_links' => array( 'x' => 'https://x.com/example' ) ) );
		foreach ( array( 'zm_sh_btn', 'html-social-share-buttons', 'hssb_share_quote', 'hssb_profile_links' ) as $tag ) {
			$large = static function ( $attributes ) {
				return array( 'size' => 'large' ) + $attributes;
			};
			$this->go_to( get_permalink( self::factory()->post->create( array( 'post_content' => "[{$tag}]Words[/{$tag}]" ) ) ) );
			foreach ( array( false, true ) as $filtered ) {
				if ( $filtered ) {
					add_filter( 'shortcode_atts_' . $tag, $large );
				}
				hssb_test_start_page_view();
				LegacyApi::plugin()->frontend()->enqueueHeadStyles();
				$this->assertSame( $filtered, in_array( 'hssb-button-appearance', wp_styles()->queue, true ), $tag );
				$this->assertSame( $filtered, false !== strpos( do_shortcode( "[{$tag}]Words[/{$tag}]" ), 'hssb-size--large' ), $tag );
			}
			remove_filter( 'shortcode_atts_' . $tag, $large );
		}
	}

	public function testTheEditorOfEachBlockLoadsTheStylesOfThePublicPage(): void {
		foreach ( array( '6.2', $this->wordpressVersion ) as $version ) {
			$GLOBALS['wp_version'] = $version;
			array_map( 'unregister_block_type', self::BLOCKS );
			$plugin = LegacyApi::plugin();
			foreach ( $plugin->iconSets()->all() as $iconSet ) {
				wp_deregister_style( 'social-share-' . $iconSet->id() );
			}
			$plugin->block()->registerBlocks();

			foreach ( self::BLOCKS as $name ) {
				$this->assertSame( array( 'hssb-block-editor' ), WP_Block_Type_Registry::get_instance()->get_registered( $name )->editor_style_handles, $name );
			}
			$styles = wp_styles()->registered;
			$this->assertStringEndsWith( '/assets/frontend/button-appearance.css', $styles['hssb-block-editor']->src );
			$expected = array();
			foreach ( $plugin->iconSets()->all() as $iconSet ) {
				$expected[] = $handle = 'hssb-block-editor-' . $iconSet->id();
				$this->assertSame( $plugin->assets()->stylesheetUrl( $iconSet ), $styles[ $handle ]->src );
				// A theme can still register a stylesheet of its own for the public page.
				$this->assertArrayNotHasKey( 'social-share-' . $iconSet->id(), $styles );
			}
			$this->assertSame( $expected, $styles['hssb-block-editor']->deps );
		}
	}

	public function testTheBlocksOfferTheirChoicesAndKnowTheSettings(): void {
		$names = array_keys( ButtonStyle::CHOICES );
		foreach ( self::BLOCKS as $name ) {
			$attributes = WP_Block_Type_Registry::get_instance()->get_registered( $name )->attributes;
			// Profile links never show a name.
			$expected = 'html-social-share/social-links' === $name ? array_values( array_diff( $names, array( 'labels' ) ) ) : $names;
			$this->assertSame( $expected, array_values( array_intersect( array_keys( $attributes ), $names ) ), $name );
			foreach ( $expected as $choice ) {
				$this->assertSame( array( 'type' => 'string', 'default' => 'inherit' ), $attributes[ $choice ], $name );
			}
			if ( isset( $attributes['icons'] ) ) {
				$this->assertSame( array( 'type' => 'string' ), $attributes['icons']['items'], $name );
			}
		}

		update_option( 'zm_shbt_fld', array( 'button_size' => 'large', 'show_labels' => true, 'button_alignment' => 'center' ) );
		$plugin = LegacyApi::plugin();
		$handle = $plugin->config()->shareQuoteBlockEditorHandle();
		$plugin->block()->localizeEditorScripts();
		$data = json_decode( preg_replace( '/^var hssbShareQuoteBlock = (.*);$/s', '$1', trim( wp_scripts()->get_data( $handle, 'data' ) ) ), true );
		$this->assertSame( array( 'size' => 'large', 'color' => 'brand', 'ownColor' => ButtonStyle::DEFAULT_OWN_COLOR, 'labels' => 'show', 'alignment' => 'center' ), $data['buttonStyle'] );
		$this->assertSame( $names, array_keys( $data['styleFields'] ) );
		foreach ( $data['styleFields'] as $name => $field ) {
			$words = array_keys( $field['options'] );
			$this->assertSame( 'inherit', array_shift( $words ) );
			$this->assertSame( array(), array_diff( $words, array_map( 'strval', array_keys( ButtonStyle::CHOICES[ $name ] ) ) ), $name );
		}
	}

	public function testTheOldImageHelperKeepsTheImagesOfProtectedPosts(): void {
		$content = '<img src="https://example.com/private.jpg" alt="">';
		$open = self::factory()->post->create( array( 'post_content' => $content ) );
		$protected = self::factory()->post->create( array( 'post_content' => $content, 'post_password' => 'secret' ) );
		$GLOBALS['post'] = get_post( $open );
		$filters = new zm_sh_filters();

		$this->assertSame( 'https://example.com/private.jpg', $filters->image_url( home_url( '/?p=' . $open ) ) );
		$this->assertSame( '', $filters->image_url( home_url( '/?p=' . $protected ) ) );
	}
}
