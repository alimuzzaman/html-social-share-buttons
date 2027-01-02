<?php

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginFactory;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyIconSetAdapter;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\ManifestIconSetProvider;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin\IconSetPayloadBuilder;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

// Elementor is not installed here. These stand in for its classes.
require_once __DIR__ . '/ElementorStorageContractTest.php';

/**
 * @group ajax
 */
final class Release411FeaturesTest extends WP_Ajax_UnitTestCase {
	const GREEN = '#0a7d5a';
	/* The settings of a site with green buttons. */
	const GREEN_SITE = array( 'button_color' => 'own', 'button_own_color' => self::GREEN );
	const FACEBOOK = array( 'facebook' => 'https://www.facebook.com/example' );
	const PLACES = array( 'show_left', 'show_right', 'show_before_post', 'show_after_post' );
	const EDITORS = array( 'hssbShareBlock' => 'zm-sh-social-share-block', 'hssbSocialLinksBlock' => 'zm-sh-social-links-block', 'hssbShareQuoteBlock' => 'hssb-share-quote-block' );
	private $postId;

	protected function setUp(): void {
		parent::setUp();
		set_current_screen( 'front' );
		hssb_test_start_page_view();
		$this->clearEditorData();
		// Another test registers the shortcode with a renderer that has no settings.
		LegacyApi::plugin()->shortcode()->registerHooks();
		$this->postId = self::factory()->post->create();
	}

	protected function tearDown(): void {
		$_POST = array();
		$_REQUEST = array();
		hssb_test_start_page_view();
		$this->clearEditorData();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function clearEditorData() {
		foreach ( self::EDITORS as $handle ) {
			wp_scripts()->add_data( $handle, 'data', '' );
		}
	}

	private function settings( array $settings ) {
		update_option( 'zm_shbt_fld', $settings + array( 'title' => 'Share', 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array( 'facebook' => '1' ) ) );
	}

	private static function colors( $color ) {
		return ( new ButtonStyle( 'default', $color, false, 'default', self::GREEN ) )->iconColors();
	}

	/**
	 * The rule for the Facebook button of a square icon set, as the page has it.
	 */
	private static function rule( $color, $iconSetId = 'flat' ) {
		$plugin = LegacyApi::plugin();
		$iconSet = $plugin->iconSets()->get( $iconSetId );
		$colors = self::colors( $color );
		if ( ! $colors ) {
			return ".zmshbt.{$iconSetId}.square .facebook {background-image:url('" . $plugin->assets()->iconUrl( $iconSet, 'square', 'facebook' ) . "');}";
		}

		return ".zmshbt.hssb-color--{$color}.{$iconSetId}.square .facebook {background-image:url(\"" . $plugin->assets()->paintedIcon( $iconSet, 'square', 'facebook', $colors ) . '");}';
	}

	/**
	 * The rules for the icons that the page has printed so far.
	 */
	private static function rules() {
		return str_replace( array( '<style>', '</style>' ), '', LegacyApi::plugin()->frontend()->assets()->inlineIconStyles( true ) );
	}

	/**
	 * src/js/icon-colors.js has to give the same, see tests/block-preview-smoke.js.
	 */
	public function testTheSharedExamplesGetTheirColors(): void {
		$examples = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/icon-colors.json' ), true );
		$this->assertGreaterThan( 10, count( $examples ) );
		foreach ( $examples as $example ) {
			$colors = ( new ButtonStyle( 'default', $example['color'], false, 'default', $example['ownColor'] ) )->iconColors();
			$this->assertSame( $example['painted'], $colors ? $colors->paint( $example['svg'] ) : null, $example['name'] );
		}
	}

	/**
	 * Each file follows the rule of IconColors: white is the mark, the first other color is the
	 * brand, and a later one is its shade. A new icon that does not would show a mix of colors.
	 */
	public function testEveryIconOfThePluginCanHaveOtherColors(): void {
		$root = dirname( __DIR__, 2 );
		$networks = LegacyApi::plugin()->networks();
		$assets = new IconSetAssetResolver( $root . '/assets/iconsets', 'https://example.test/assets/iconsets' );
		$brands = array();
		$count = 0;
		foreach ( ( new ManifestIconSetProvider( $root . '/resources/iconsets' ) )->createRegistry( $networks )->all() as $iconSet ) {
			$this->assertTrue( $assets->isBundled( $iconSet ) );
			$ids = array_merge( array_keys( $iconSet->iconFiles() ), $iconSet->profileIconIds( $networks ) );
			foreach ( $iconSet->shapes() as $shape ) {
				foreach ( array_unique( $ids ) as $id ) {
					$name = $iconSet->id() . "/{$shape}/{$id}";
					foreach ( array( 'own' => array( self::GREEN, '#ffffff', '#085e44' ), 'white' => array( '#ffffff', '#1d2327', '#bfbfbf' ) ) as $color => $codes ) {
						$picture = $assets->paintedIcon( $iconSet, $shape, $id, self::colors( $color ) );
						// No quote, bracket, backslash or tag that could end the string in the CSS or the style.
						$this->assertMatchesRegularExpression( '~^data:image/svg\+xml,[\w%./:= -]+$~D', $picture, $name );
						$svg = rawurldecode( substr( $picture, strlen( 'data:image/svg+xml,' ) ) );
						$this->assertTrue( ( new DOMDocument() )->loadXML( $svg ), $name );
						preg_match_all( '/\b(?:fill|stroke)="([^"]*)"/', $svg, $used );
						// The gray is the soft shadow below the Prajin icons.
						$this->assertSame( array(), array_diff( $used[1], $codes, array( 'none', 'rgb(31,41,55)' ) ), $name );
						$this->assertSame( array(), array_diff( array_slice( $codes, 0, 2 ), $used[1] ), $name );
						$this->assertDoesNotMatchRegularExpression( '/\b(?:style|class|color|stop-color)=|<(?:style|image|script)\b/', $svg, $name );
						preg_match_all( '/(?:href="|url\()#([^")]+)/', $svg, $links );
						preg_match_all( '/\bid="([^"]+)"/', $svg, $parts );
						$this->assertSame( array(), array_diff( $links[1], $parts[1] ), $name );
						++$count;
					}
					preg_match( '/#(?!fff\b)[0-9a-f]{6}\b/i', (string) file_get_contents( preg_replace( '/\.png$/', '.svg', $assets->iconPath( $iconSet, $shape, $id ) ) ), $brand );
					$brands[ $id ][ strtolower( $brand[0] ) ][] = $name;
				}
			}
		}
		$this->assertGreaterThan( 500, $count );
		// Every icon set shows the same color of a brand, so none has its shade in front.
		$this->assertSame( array(), array_filter( $brands, static function ( array $codes ) { return 1 !== count( $codes ); } ) );
	}

	private function elements() {
		$manager = new class() {
			public $elements = array();

			public function register( $element ) {
				$this->elements[ $element->get_name() ] = $element;
			}
		};
		LegacyApi::plugin()->elementor()->registerWidget( $manager );

		return $manager->elements;
	}

	/**
	 * Each place that can have a choice of its own, with one button or profile link.
	 */
	private function places( array $choices ) {
		$plugin = LegacyApi::plugin();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		$elements = $this->elements();
		$look = $choices + array( 'iconset' => 'flat', 'iconset_type' => 'square' );
		$one = $look + array( 'icons' => array( 'facebook' ) );
		$words = '';
		foreach ( $look as $name => $word ) {
			$words .= " {$name}=\"{$word}\"";
		}
		$links = $look + array( 'profile_links_mode' => 'custom', 'profile_links' => self::FACEBOOK );
		$block = static function ( $name, array $attributes ) {
			return static function () use ( $name, $attributes ) {
				return do_blocks( "<!-- wp:html-social-share/{$name} " . wp_json_encode( $attributes ) . ' /-->' );
			};
		};
		$shortcode = static function ( $content ) {
			return static function () use ( $content ) {
				return do_shortcode( $content );
			};
		};
		$element = static function ( $name, array $settings ) use ( $elements ) {
			return static function () use ( $name, $settings, $elements ) {
				return $elements[ $name ]->contractRender( $settings );
			};
		};

		return array(
			'share block'     => $block( 'social-share', $one ),
			'links block'     => $block( 'social-links', $links ),
			'quote block'     => $block( 'share-quote', $one + array( 'quote' => 'Tea helps.' ) ),
			'shortcode'       => $shortcode( "[zm_sh_btn{$words} icons=\"facebook\"]" ),
			'quote shortcode' => $shortcode( "[hssb_share_quote{$words} icons=\"facebook\"]Tea helps.[/hssb_share_quote]" ),
			'links shortcode' => $shortcode( "[hssb_profile_links{$words} facebook=\"" . self::FACEBOOK['facebook'] . '"]' ),
			'widget'          => static function () use ( $widget, $look ) {
				return get_echo( array( $widget, 'widget' ), array( array(), $look + array( 'icons' => array( 'facebook' => '1' ) ) ) );
			},
			'WPBakery'        => static function () use ( $plugin, $look ) {
				return $plugin->wpBakery()->render( $look + array( 'icons' => 'facebook' ) );
			},
			'Elementor'       => $element( 'zm_social_share', $one ),
			'Elementor quote' => $element( 'hssb_share_quote', $one + array( 'quote' => 'Tea helps.' ) ),
			'Elementor links' => $element( 'hssb_profile_links', $look + array( 'links' => array( array( 'network' => 'facebook', 'address' => self::FACEBOOK['facebook'] ) ) ) ),
			'PHP'             => static function () use ( $one ) {
				return zm_sh_btn( $one + array( 'class' => 'in_php_function' ) );
			},
		);
	}

	public function testEveryPlaceShowsTheColors(): void {
		$cases = array(
			'the color of the site'         => array( self::GREEN_SITE, array(), 'own' ),
			'the color of the site, chosen' => array( array( 'button_own_color' => self::GREEN ), array( 'color' => 'own' ), 'own' ),
			'white on a site in green'      => array( self::GREEN_SITE, array( 'color' => 'white' ), 'white' ),
			'white on the whole site'       => array( array( 'button_color' => 'white' ), array(), 'white' ),
			'brand colors on a green site'  => array( self::GREEN_SITE, array( 'color' => 'brand' ), 'brand' ),
			'gray on a green site'          => array( self::GREEN_SITE, array( 'color' => 'mono' ), 'mono' ),
		);
		$places = 0;
		foreach ( $cases as $case => list( $site, $choices, $color ) ) {
			$this->settings( $site );
			$row = 'brand' === $color ? '' : " hssb-color--{$color}";
			foreach ( $this->places( $choices ) as $place => $print ) {
				$this->go_to( get_permalink( $this->postId ) );
				hssb_test_start_page_view();
				$html = $print();
				$this->assertMatchesRegularExpression( "/ flat square{$row}['\"]>/", $html, "{$case}, {$place}" );
				$this->assertSame( self::rule( $color ), self::rules(), "{$case}, {$place}" );
				++$places;
			}
		}
		$this->assertSame( 72, $places );
	}

	/**
	 * The rails and the rows follow the settings. The head knows their pictures before they are printed.
	 */
	public function testTheAutomaticButtonsHaveTheirColorsInTheHead(): void {
		$frontend = LegacyApi::plugin()->frontend();
		foreach ( array( 'own', 'white' ) as $color ) {
			$this->settings( array( 'button_color' => $color ) + self::GREEN_SITE + array( 'show_in' => array_fill_keys( self::PLACES, '1' ) ) + array_fill_keys( self::PLACES, 'square' ) );
			$this->go_to( get_permalink( $this->postId ) );
			hssb_test_start_page_view();
			$frontend->enqueueHeadStyles();
			$this->assertStringStartsWith( self::rule( $color ), implode( '', wp_styles()->get_data( 'hssb-icons', 'after' ) ) );
			$this->assertContains( 'hssb-button-appearance', wp_styles()->queue );
			the_post();
			$html = $frontend->filterContent( 'Words' ) . get_echo( array( $frontend, 'footer' ) );
			$this->assertSame( 4, preg_match_all( "/class=['\"]zmshbt (?:in_widget|left|right) flat square[^'\"]* hssb-color--{$color}['\" ]/", $html ) );
			$this->assertSame( self::rule( $color ), self::rules() );
			$this->assertFalse( wp_styles()->get_data( 'hssb-icons-2', 'after' ) );
		}
	}

	/**
	 * A block theme prints the buttons of a dark footer beside those of the content.
	 */
	public function testOnePageCanShowSeveralColors(): void {
		$this->settings( self::GREEN_SITE );
		$this->go_to( get_permalink( $this->postId ) );
		foreach ( array( 'white', 'inherit', 'brand', 'mono', 'own', 'white' ) as $color ) {
			do_shortcode( "[zm_sh_btn iconset=\"flat\" iconset_type=\"square\" icons=\"facebook\" color=\"{$color}\"]" );
		}
		do_shortcode( '[zm_sh_btn iconset="default" iconset_type="square" icons="facebook"]' );
		// Gray buttons use the pictures of the brands, and the stylesheet takes their color away.
		$this->assertSame( self::rule( 'white' ) . self::rule( 'own' ) . self::rule( 'brand' ) . self::rule( 'own', 'default' ), self::rules() );
		$this->assertStringContainsString( '.zmshbt.flat.square .facebook {', self::rules() );
	}

	/**
	 * Nobody knows what the pictures of an add-on hold, and how large they are.
	 */
	public function testAnIconSetOfAnAddOnKeepsItsPictures(): void {
		$old = (object) array( 'id' => 'old-411', 'name' => 'Old', 'types' => array( 'square' ), 'icons' => array( 'facebook' => array( 'image' => 'facebook.svg' ) ) );
		$old->dir = get_temp_dir() . 'hssb-old-411/';
		wp_mkdir_p( $old->dir . 'square' );
		$picture = $old->dir . 'square/facebook.svg';
		file_put_contents( $picture, '<svg xmlns="http://www.w3.org/2000/svg"><path fill="#123456" d="M0 0h9v9z"/></svg>' );
		$old->url = 'https://addon.test/icons/';
		$running = LegacyApi::plugin();
		$plugin = ( new PluginFactory() )->create( dirname( __DIR__, 2 ), $running->settings(), array(), null, static function ( IconSetRegistry $iconSets ) {
			$iconSets->register( new IconSet( 'new-411', 'New', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'facebook.svg' ) ) );
		} );
		LegacyApi::register( $plugin );
		try {
			$this->assertTrue( LegacyApi::registerLegacyIconSet( $old ) );
			$this->settings( self::GREEN_SITE );
			$this->go_to( get_permalink( $this->postId ) );
			$editor = $plugin->block()->builderIconSetAssets();
			$screen = array_column( ( new IconSetPayloadBuilder( $plugin->iconSets(), $plugin->networks(), $plugin->assets() ) )->settingsPayload( 'old-411' ), 'paintable', 'id' );
			$this->assertSame( $picture, $plugin->assets()->iconPath( $plugin->iconSets()->get( 'old-411' ), 'square', 'facebook' ) );
			foreach ( array( 'old-411', 'new-411' ) as $id ) {
				$this->assertSame( '', $plugin->assets()->paintedIcon( $plugin->iconSets()->get( $id ), 'square', 'facebook', self::colors( 'own' ) ), $id );
				$outcome = $plugin->renderer()->render( array( 'iconset' => $id, 'icons' => array( 'facebook' ) ) );
				$this->assertStringContainsString( "{$id} square hssb-color--own'", $outcome->html() );
				$this->assertSame( array( $id . "_square\0_facebook" ), array_keys( $outcome->printedIcons() ) );
				$this->assertSame( array( '', '' ), array_values( array_intersect_key( current( $outcome->printedIcons() ), array( 'color_class' => 1, 'painted' => 1 ) ) ) );
				$this->assertSame( array( false, false ), array( $editor[ $id ]['paintable'], $screen[ $id ] ), $id );
			}
			$this->assertSame( array( true, true ), array( $editor['flat']['paintable'], $screen['flat'] ) );
			// Files in another place are not those of this plugin, whatever the name of the icon set.
			$plugin->assets()->registerExternalLocation( 'flat', untrailingslashit( $old->dir ), 'https://addon.test/icons' );
			$this->assertFalse( $plugin->assets()->isBundled( $plugin->iconSets()->get( 'flat' ) ) );
		} finally {
			unlink( $picture );
			rmdir( $old->dir . 'square' );
			rmdir( $old->dir );
			LegacyApi::register( $running );
		}
	}

	/**
	 * An icon that is not there prints no rule, and no empty picture over the one of the brand.
	 */
	public function testAMissingIconPrintsNoEmptyPicture(): void {
		$iconSet = new IconSet( 'flat', 'Flat', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'gone.svg' ), 'iconset/flat' );
		$this->assertSame( '', LegacyApi::plugin()->assets()->paintedIcon( $iconSet, 'square', 'facebook', self::colors( 'own' ) ) );
		$assets = LegacyApi::plugin()->frontend()->assets();
		$icon = array( 'iconset_id' => 'flat', 'iconset_type' => 'square', 'iconset_url' => 'https://example.test/', 'class' => 'facebook', 'image' => 'Facebook.png' );
		$assets->enqueueIconStyles( false, array( $icon, array( 'class' => 'x', 'image' => '' ) + $icon ) );
		$css = implode( '', wp_styles()->get_data( 'hssb-icons', 'after' ) );
		$this->assertStringContainsString( ".facebook {background-image:url('https://example.test/square/Facebook.png');}", $css );
		$this->assertStringNotContainsString( '.x {', $css );
	}

	/**
	 * The export of a site that has saved nothing uses this way to store settings.
	 */
	public function testTheCodecStoresTheColorOnlyWhenItDiffers(): void {
		$codec = new OptionSettingsCodec();
		foreach ( array( self::GREEN => self::GREEN, '#1d2327' => null ) as $color => $expected ) {
			$stored = $codec->encode( $codec->decode( array( 'button_color' => 'own', 'button_own_color' => $color ) ), array( 'button_own_color' => '#123456' ) );
			$this->assertSame( array( 'own', $expected ), array( $stored['button_color'], self::stored( $stored ) ) );
		}
	}

	/**
	 * A color that the settings hold, or null.
	 */
	private static function stored( $option ) {
		return isset( $option['button_own_color'] ) ? $option['button_own_color'] : null;
	}

	public function testTheSettingsStoreACleanColor(): void {
		$running = LegacyApi::plugin();
		$cases = array(
			array( self::GREEN, self::GREEN ),
			array( ' #0A7D5A ', self::GREEN ),
			array( '#FC0', '#ffcc00' ),
			// The default color is not stored, and neither is anything that is no color.
			array( '#1D2327', null ),
			array( '', null ),
			array( '0a7d5a', null ),
			array( '#0a7d5', null ),
			array( "#0a7d5a\n;}", null ),
			array( 'red', null ),
			array( 'url(https://example.org/)', null ),
			array( array( self::GREEN ), null ),
		);
		foreach ( $cases as list( $sent, $expected ) ) {
			$name = wp_json_encode( $sent );
			$this->settings( array( 'button_own_color' => '#123456' ) );
			$fields = array( 'title' => 'Share', 'button_color' => 'own', 'button_own_color' => $sent );
			$this->assertSame( $expected, self::stored( $running->admin()->sanitizeAdmin( $fields ) ), $name );
			update_option( 'zm_shbt_fld', $fields );
			$style = $running->settings()->load()->buttonStyle();
			$this->assertSame( array( 'own', $expected ? $expected : '#1d2327' ), array( $style->color(), $style->ownColor() ), $name );
		}
		foreach ( array( null, 7, true, new stdClass() ) as $broken ) {
			$this->assertSame( '#1d2327', ( new ButtonStyle( 'default', 'own', false, 'default', $broken ) )->ownColor() );
		}
	}

	/**
	 * What the settings screen does when someone clicks Save Changes.
	 */
	public function testTheSettingsScreenSavesTheColor(): void {
		foreach ( array( array( 'own', '#8E44AD', '#8e44ad' ), array( 'white', '#8e44ad', '#8e44ad' ), array( 'brand', '#1d2327', null ) ) as list( $color, $sent, $expected ) ) {
			set_current_screen( 'ajax' );
			$this->_setRole( 'administrator' );
			$_POST = wp_slash( array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ), 'settings' => http_build_query( array( 'zm_shbt_fld' => array( 'title' => 'Share', 'button_color' => $color, 'button_own_color' => $sent ) ) ) ) );
			$_REQUEST = $_POST;
			$this->_last_response = '';
			try {
				$this->_handleAjax( 'zm_sh_save_settings' );
			} catch ( WPAjaxDieContinueException $exception ) {
				unset( $exception );
			}
			$this->assertTrue( json_decode( $this->_last_response, true )['success'] );
			$option = get_option( 'zm_shbt_fld' );
			$this->assertSame( array( 'brand' === $color ? null : $color, $expected ), array( isset( $option['button_color'] ) ? $option['button_color'] : null, self::stored( $option ) ) );
		}
	}

	/**
	 * The last line of a script's data that sets this variable.
	 */
	private static function scriptData( $handle, $variable ) {
		preg_match_all( "/^var {$variable} = (.*);$/m", (string) wp_scripts()->get_data( $handle, 'data' ), $found );

		return json_decode( end( $found[1] ), true );
	}

	public function testTheEditorsKnowTheColorOfTheSite(): void {
		$this->settings( self::GREEN_SITE );
		$plugin = LegacyApi::plugin();
		$plugin->block()->localizeEditorScripts();
		foreach ( self::EDITORS as $variable => $handle ) {
			$data = self::scriptData( $handle, $variable );
			$this->assertSame( array( 'own', self::GREEN ), array( $data['buttonStyle']['color'], $data['buttonStyle']['ownColor'] ), $variable );
			// The block editor does not show the plugin settings, so the words say where the color comes from.
			$this->assertSame(
				array( 'own' => 'Your own color from the plugin settings', 'white' => 'White, for dark backgrounds' ),
				array_intersect_key( $data['styleFields']['color']['options'], array( 'own' => 1, 'white' => 1 ) )
			);
			$this->assertTrue( $data['iconsetAssets']['prajin']['paintable'] );
		}

		set_current_screen( 'settings_page_zm_shbt_opt' );
		$plugin->admin()->enqueueAssets( 'settings_page_zm_shbt_opt' );
		$screen = null;
		foreach ( wp_scripts()->registered as $handle => $script ) {
			if ( isset( $script->extra['data'] ) && false !== strpos( $script->extra['data'], 'var zm_sh_react_settings = ' ) ) {
				$screen = self::scriptData( $handle, 'zm_sh_react_settings' );
			}
		}
		$this->assertSame( array( 'own', self::GREEN ), array( $screen['options']['button_color'], $screen['options']['button_own_color'] ) );
		$this->assertSame(
			array( 'brand' => 'Brand colors', 'mono' => 'Gray, brand color on hover', 'own' => 'Your own color', 'white' => 'White, for dark backgrounds' ),
			array_column( $screen['button_colors'], 'label', 'value' )
		);
		$this->assertTrue( array_column( $screen['iconsets'], 'paintable', 'id' )['flat'] );
	}

	/**
	 * Code from before 3.0 can still print the buttons through the old class.
	 */
	public function testTheOldClassShowsTheColorOfTheSite(): void {
		$this->settings( self::GREEN_SITE + array( 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'square' ) );
		$this->go_to( get_permalink( $this->postId ) );
		$old = new zm_social_share();
		$html = get_echo( array( $old, 'footer' ) );
		$this->assertMatchesRegularExpression( "/zmshbt left flat square[^']* hssb-color--own/", $html );
		$expected = str_replace( array( ' {', ';}' ), array( " {\n\t\t\t\t\t", ";\n\t\t\t}" ), self::rule( 'own' ) );
		$this->assertStringContainsString( "<style>\n\t\t\t" . $expected . "\n", $html );
	}
}
