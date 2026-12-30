<?php

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginFactory;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\BuiltInNetworkProvider;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\ManifestIconSetProvider;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;

final class Release402FeaturesTest extends WP_UnitTestCase {
	const SETTINGS = array( 'title' => 'Share it', 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array( 'x' => '1', 'copy' => '1' ) );
	const EVERYWHERE = array(
		'show_in'          => array( 'show_left' => '1', 'show_right' => '1', 'show_before_post' => '1', 'show_after_post' => '1' ),
		'show_left'        => 'square',
		'show_right'       => 'square',
		'show_before_post' => 'square',
		'show_after_post'  => 'square',
	);
	const PAPER = '@media print{.zmshbt[class],.hssb-heading,.widget_html_share_button_widget{display:none!important}}';
	const ONCE = '.zmshbt.left{left:0 !important;}.zmshbt.right{right:0 !important;}' . self::PAPER;

	protected function setUp(): void {
		parent::setUp();
		// WordPress takes this old function away before it prints a head.
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		hssb_test_start_page_view();
	}

	protected function tearDown(): void {
		hssb_test_start_page_view();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function post( $content = 'Words', array $values = array() ) {
		return self::factory()->post->create( $values + array( 'post_content' => $content ) );
	}

	private function block( $name, array $attributes ) {
		return '<!-- wp:html-social-share/' . $name . ' ' . wp_json_encode( $attributes ) . ' /-->';
	}

	private function pattern( $content, array $values = array() ) {
		return '<!-- wp:block {"ref":' . $this->post( $content, $values + array( 'post_type' => 'wp_block' ) ) . '} /-->';
	}

	/**
	 * What one page view prints in the head, in the page and after it.
	 *
	 * @param int|string $page     A post, or the address of another page.
	 * @param string     $template What a block theme renders before the head.
	 */
	private function view( $page, array $settings = array(), $template = '' ) {
		update_option( 'zm_shbt_fld', $settings + self::SETTINGS );
		hssb_test_start_page_view();
		$frontend = LegacyApi::plugin()->frontend();
		$this->go_to( is_int( $page ) ? get_permalink( $page ) : $page );
		$before = do_blocks( do_shortcode( $template ) );
		$frontend->enqueueHeadStyles();
		$view = array( 'head' => get_echo( 'wp_print_styles' ) );
		the_post();
		$content = get_the_content();
		$view['page'] = $before . $frontend->filterContent( do_shortcode( do_blocks( $content ) ) );
		$view['rails'] = get_echo( array( $frontend, 'footer' ) );
		$view['late'] = get_echo( 'print_late_styles' );

		return $view;
	}

	/**
	 * The names of this plugin's styles in a part of a page.
	 */
	private function styles( $html ) {
		preg_match_all( '/<(?:link|style)\b[^>]*?\bid=["\']((?:social-share|hssb)-[\w-]+?)(?:-inline)?-css["\']/', $html, $found );

		return implode( ' ', $found[1] );
	}

	/**
	 * The rules for the icons in a part of a page, one for each line of a style.
	 */
	private function iconRules( $html ) {
		preg_match_all( '/<style\b[^>]*?\bid=["\']hssb-icons[\w-]*?-inline-css["\'][^>]*>(.*?)<\/style>/s', $html, $found );

		// WordPress 6.9 and later add a comment with the name of the style.
		return array_map( 'trim', preg_replace( '/\/\*# sourceURL=.*?\*\//', '', $found[1] ) );
	}

	/**
	 * All rules that the collected icons need, in the order in which the page used the icons, and those for the whole page.
	 */
	private function neededRules( $autoHide = false ) {
		return str_replace( array( '<style>', '</style>' ), '', LegacyApi::plugin()->frontend()->assets()->inlineIconStyles( $autoHide ) ) . self::PAPER;
	}

	private function eachRule( $css ) {
		return preg_split( '/(?<=})/', $css, -1, PREG_SPLIT_NO_EMPTY );
	}

	/**
	 * The stylesheets of the buttons that the page rendered, with the names WordPress has for them.
	 */
	private function neededStyles() {
		return array_map(
			static function ( $id ) { return 'hssb-button-appearance' === $id ? $id : 'social-share-' . $id; },
			array_keys( LegacyApi::plugin()->frontend()->assets()->stylesheets() )
		);
	}

	private function assertSameItems( $expected, $found, $name = '' ) {
		$expected = is_array( $expected ) ? $expected : array_filter( explode( ' ', $expected ) );
		$found = is_array( $found ) ? $found : array_filter( explode( ' ', $found ) );
		sort( $expected );
		sort( $found );
		$this->assertSame( $expected, $found, $name );
	}

	/**
	 * A block theme renders its template before the head. WordPress runs the shortcodes in it first.
	 */
	public function testABlockThemeHasEveryStyleInTheHead(): void {
		$links = $this->block( 'social-links', array( 'iconset' => 'tabler-outline', 'iconset_type' => 'square', 'profile_links_mode' => 'custom', 'profile_links' => array( 'x' => 'https://x.com/example' ) ) );
		$quote = $this->block( 'share-quote', array( 'quote' => 'Tea helps.', 'iconset' => 'long-shadows', 'icons' => array( 'x' ) ) );
		$share = $this->block( 'social-share', array( 'iconset' => 'prajin', 'iconset_type' => 'square', 'icons' => array( 'facebook', 'native' ), 'size' => 'large' ) );
		$cases = array(
			'header'         => array( $links, 'social-share-tabler-outline' ),
			'synced pattern' => array( $this->pattern( $this->pattern( $share ) ), 'social-share-prajin hssb-button-appearance social-share-hssb-native-share' ),
			'shortcode'      => array( '[zm_sh_btn iconset="bootstrap-solid" iconset_type="square" icons="x"]', 'social-share-bootstrap-solid' ),
			'share quote'    => array( $quote, 'social-share-long-shadows' ),
		);
		$cases['all of them'] = array( implode( '', array_column( $cases, 0 ) ), implode( ' ', array_column( $cases, 1 ) ) );
		foreach ( $cases as $name => list( $template, $expected ) ) {
			$view = $this->view( $this->post(), array(), $template );

			$this->assertStringContainsString( 'zmshbt', $view['page'], $name );
			$this->assertSameItems( $expected . ' hssb-icons', $this->styles( $view['head'] ), $name );
			$this->assertSameItems( $this->neededStyles(), array_diff( explode( ' ', $this->styles( $view['head'] ) ), array( 'hssb-icons' ) ), $name );
			$this->assertSame( array( $this->neededRules() ), $this->iconRules( $view['head'] ), $name );
			$this->assertStringContainsString( 'background-image:url(', $this->neededRules(), $name );
			$this->assertSame( array( '', '' ), array( $view['rails'], $this->styles( $view['late'] ) ), $name );
		}
		// The shared stylesheets correct those of the icon sets, so they stand after them.
		$this->assertStringEndsWith( ' hssb-button-appearance social-share-hssb-native-share hssb-icons', $this->styles( $view['head'] ) );
	}

	/**
	 * The settings alone say what the rails and the rows print. So the head has their icons on every
	 * theme, and no late style is left for WordPress to move.
	 */
	public function testTheHeadHasTheIconsOfTheAutomaticButtons(): void {
		$links = array( 'profile_links' => array( 'x' => 'https://x.com/example', 'instagram' => 'https://www.instagram.com/example/' ) );
		$cases = array(
			'one shape'                => array( 'button_size' => 'small' ),
			'two shapes'               => array( 'show_right' => 'circle', 'show_after_post' => 'circle' ),
			'profile links'            => $links,
			'profile links in a rail'  => $links + array( 'show_left' => 'circle', 'profile_link_placements' => array( 'show_right' => 'none', 'show_before_post' => 'none', 'show_after_post' => 'none' ) ),
			'a Share button'           => array( 'icons' => array( 'native' => '1', 'x' => '1' ) ),
			'an icon set that is gone' => array( 'iconset' => 'gone' ),
			'a network that is gone'   => array( 'icons' => array( 'gone' => '1', 'x' => '1' ) ),
			'lists of their own'       => array( 'placement_icons' => array( 'show_right' => 'reddit', 'show_after_post' => 'native,line' ) ),
			'one color'                => $links + array( 'button_color' => 'own', 'button_own_color' => '#0a7d5a', 'show_right' => 'circle' ),
			'white buttons'            => $links + array( 'button_color' => 'white', 'iconset' => 'default' ),
		);
		foreach ( $cases as $name => $settings ) {
			// A classic theme prints the buttons after the head, a block theme can have some before it.
			foreach ( array( '', $this->block( 'social-share', array( 'iconset' => 'prajin', 'iconset_type' => 'square', 'icons' => array( 'x' ) ) ) ) as $template ) {
				$view = $this->view( $this->post(), $settings + self::EVERYWHERE, $template );

				$this->assertSame( array( 2, 2 ), array( substr_count( $view['page'], 'zmshbt in_widget' ), preg_match_all( '/zmshbt (left|right) /', $view['rails'] ) ), $name );
				$this->assertSameItems( array_merge( $this->neededStyles(), array( 'hssb-icons' ) ), $this->styles( $view['head'] ), $name );
				$this->assertSameItems( $this->eachRule( $this->neededRules() ), $this->eachRule( implode( '', $this->iconRules( $view['head'] ) ) ), $name );
				$this->assertSame( '', $this->styles( $view['late'] ), $name );
				$this->assertStringNotContainsString( '<style', $view['page'] . $view['rails'], $name );
			}
		}
	}

	/**
	 * A template without the content of the post has no rows, although the settings ask for them.
	 */
	public function testRowsThatThePageLeavesOutLoadNothingMore(): void {
		update_option( 'zm_shbt_fld', array( 'show_in' => array( 'show_after_post' => '1' ), 'show_after_post' => 'square' ) + self::SETTINGS );
		$frontend = LegacyApi::plugin()->frontend();
		$this->go_to( get_permalink( $this->post() ) );
		$frontend->enqueueHeadStyles();
		$this->assertSame( 'social-share-flat hssb-icons', $this->styles( get_echo( 'wp_print_styles' ) ) );
		$this->assertSame( array( '', '' ), array( get_echo( array( $frontend, 'footer' ) ), $this->styles( get_echo( 'print_late_styles' ) ) ) );
	}

	/**
	 * The head asks for the icons of a group that no page has printed yet. It must get the same answer.
	 */
	public function testTheIconsOfAGroupAreKnownBeforeItIsPrinted(): void {
		$root = dirname( __DIR__, 2 );
		$networks = ( new BuiltInNetworkProvider() )->createRegistry();
		$iconSets = ( new ManifestIconSetProvider( $root . '/resources/iconsets' ) )->createRegistry( $networks );
		$iconSets->register( new IconSet( 'few-icons', 'Few icons', 'style.css', 'preview.png', array( 'circle' ), array( 'x' => 'x.png' ), 'iconset/few' ) );
		$facade = new RenderFacade( $networks, $iconSets, new IconSetAssetResolver( $root, 'https://example.test/plugin' ) );
		$links = array( 'x' => 'https://x.com/example', 'instagram' => 'https://www.instagram.com/example/', 'gone' => 'https://example.org/', 'facebook' => 'no address' );
		$counts = array();
		$painted = array();
		foreach ( array( 'flat', 'default', 'few-icons', 'gone' ) as $iconSet ) {
			foreach ( array( 'square', 'circle', 'gone', '' ) as $shape ) {
				foreach ( array( array( 'x' => '1', 'copy' => false, 'native' => false ), array( 'native' => '1', 'gone' => '1', 'twitter' => '1' ), array( 'gone' => '1' ), array( 'mail' ), array() ) as $icons ) {
					foreach ( array( array(), array( 'profile_links' => $links ), array( 'profile_links' => $links, 'profile_links_mode' => 'none', 'color' => 'mono' ), array( 'profile_links' => $links, 'color' => 'own' ), array( 'color' => 'white' ) ) as $choices ) {
						$options = $choices + array( 'iconset' => $iconSet, 'iconset_type' => $shape, 'icons' => $icons );
						$expected = $facade->iconsFor( $options );

						$this->assertSame( $facade->render( $options )->printedIcons(), $expected, wp_json_encode( $options ) );
						$counts[] = count( $expected );
						$color = isset( $choices['color'] ) ? $choices['color'] : 'brand';
						foreach ( $expected as $icon ) {
							$painted[ $icon['iconset_id'] ][ $color ][ '' !== $icon['painted'] ? $icon['color_class'] : '-' ] = 1;
						}
					}
				}
			}
		}
		$counts = array_unique( $counts );
		sort( $counts );
		$this->assertSame( array( 0, 1, 2, 3 ), $counts );
		// The files of the third icon set are missing, so it keeps the addresses that it names.
		$usual = array( 'brand' => array( '-' => 1 ), 'mono' => array( '-' => 1 ) );
		$colored = $usual + array( 'own' => array( 'hssb-color--own' => 1 ), 'white' => array( 'hssb-color--white' => 1 ) );
		$this->assertEquals( array( 'flat' => $colored, 'default' => $colored, 'few-icons' => $usual + array( 'own' => array( '-' => 1 ), 'white' => array( '-' => 1 ) ) ), $painted );
	}

	/**
	 * Which icons a block or a shortcode has is known when the page prints it. On a classic theme that is after the head.
	 */
	public function testIconsThatComeAfterTheHeadGetTheirOwnRules(): void {
		$rail = array( 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'circle' );
		$share = $this->block( 'social-share', array( 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array( 'x' ) ) );
		$view = $this->view( $this->post( $share ), $rail );
		list( $head ) = $this->iconRules( $view['head'] );
		list( $late ) = $this->iconRules( $view['late'] );

		$this->assertSame( array( 'social-share-flat hssb-icons', 'hssb-icons-2' ), array( $this->styles( $view['head'] ), $this->styles( $view['late'] ) ) );
		$this->assertSame( array( 0, 2 ), array( substr_count( $head, '.zmshbt.flat.square .' ), substr_count( $head, '.zmshbt.flat.circle .' ) ) );
		$this->assertSame( array( 1, 0 ), array( substr_count( $late, '.zmshbt.flat.square .' ), substr_count( $late, '.zmshbt.flat.circle .' ) ) );
		$this->assertSame( $this->neededRules(), $late . $head );
		$this->assertStringEndsWith( self::ONCE, $head );
		// Some themes and plugins run the end of the page twice.
		$endAgain = function () {
			LegacyApi::plugin()->frontend()->assets()->enqueueStyles();
			LegacyApi::plugin()->frontend()->assets()->enqueueIconStyles( false );

			return $this->styles( get_echo( 'print_late_styles' ) );
		};
		$this->assertSame( '', $endAgain() );

		// The block has the icons that the head already knows.
		$view = $this->view( $this->post( $share ), array( 'show_left' => 'square', 'icons' => array( 'x' => '1' ) ) + $rail );
		$this->assertStringContainsString( 'zmshbt left', $view['rails'] );
		$this->assertSame( array( '', '' ), array( $this->styles( $view['late'] ), $endAgain() ) );
	}

	/**
	 * An add-on can replace a network after the head. Its link then has another class.
	 */
	public function testAnIconWithANewClassGetsItsOwnRule(): void {
		update_option( 'zm_shbt_fld', array( 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'square', 'icons' => array( 'line' => '1', 'x' => '1' ) ) + self::SETTINGS );
		$plugin = ( new PluginFactory() )->create( dirname( __DIR__, 2 ), LegacyApi::plugin()->settings() );
		$this->go_to( get_permalink( $this->post() ) );
		$plugin->frontend()->enqueueHeadStyles();
		$plugin->networks()->register( new Network( 'line', 'LINE', 'own-line', 'https://line.example/?u=%%permalink%%', array( '%%permalink%%' ), false ) );
		list( $head ) = $this->iconRules( get_echo( 'wp_print_styles' ) );
		$rail = get_echo( array( $plugin->frontend(), 'footer' ) );
		list( $late ) = $this->iconRules( get_echo( 'print_late_styles' ) );

		$this->assertMatchesRegularExpression( '/<a [^>]*class=["\']own-line["\'][^>]*https:\/\/line\.example\/|<a [^>]*https:\/\/line\.example\/[^>]*class=["\']own-line["\']/', $rail );
		$this->assertSame( array( 1, 1 ), array( substr_count( $head, '.zmshbt.flat.square .line {' ), substr_count( $head, '.zmshbt.flat.square .twitter {' ) ) );
		$this->assertCount( 1, $this->eachRule( $late ) );
		$this->assertStringStartsWith( '.zmshbt.flat.square .own-line {background-image:url(', $late );
	}

	/**
	 * A shortcode without networks prints its heading and has no icons. The first style then holds only the rules for the whole page.
	 */
	public function testNoIconRuleIsLostAfterAStyleWithoutIcons(): void {
		$content = '[zm_sh_btn iconset="flat" iconset_type="square" icons="x,copy"]';
		foreach ( array( false, true ) as $autoHide ) {
			$view = $this->view( $this->post( $content ), array( 'auto_hide_btn' => $autoHide ), '[zm_sh_btn iconset="prajin" icons=""]' );
			$rules = array_merge( $this->iconRules( $view['head'] ), $this->iconRules( $view['late'] ) );

			$once = $autoHide ? self::PAPER : self::ONCE;
			$this->assertSame( array( $once, str_replace( $once, '', $this->neededRules( $autoHide ) ) ), $rules );
			$this->assertSame( 2, substr_count( implode( '', $rules ), 'background-image:url(' ) );
		}
	}

	/**
	 * A classic theme prints its head before the content. The styles for a synced pattern are known when WordPress shows the pattern.
	 */
	public function testAClassicThemeFindsTheSyncedPatternsOfAPost(): void {
		$share = $this->block( 'social-share', array( 'iconset' => 'prajin', 'iconset_type' => 'square', 'icons' => array( 'facebook', 'native' ), 'size' => 'large' ) );
		$styles = 'social-share-prajin hssb-button-appearance social-share-hssb-native-share';
		$group = '<!-- wp:group --><div class="wp-block-group">%s</div><!-- /wp:group -->';
		$itself = $this->post( '', array( 'post_type' => 'wp_block' ) );
		wp_update_post( array( 'ID' => $itself, 'post_content' => wp_slash( $share . '<!-- wp:block {"ref":' . $itself . '} /-->' ) ) );
		$twice = $this->pattern( $share );
		$cases = array(
			'pattern'            => array( $this->pattern( $share ), $styles ),
			'in a group'         => array( sprintf( $group, $this->pattern( sprintf( $group, $share ) ) ), $styles ),
			'pattern in another' => array( $this->pattern( '<!-- wp:paragraph --><p>Words</p><!-- /wp:paragraph -->' . $this->pattern( $share ) ), $styles ),
			'pattern in itself'  => array( '<!-- wp:block {"ref":' . $itself . '} /-->', $styles ),
			'links'              => array( $this->pattern( $this->block( 'social-links', array( 'iconset' => 'tabler-outline', 'profile_links_mode' => 'custom', 'profile_links' => array( 'x' => 'https://x.com/example' ) ) ) ), 'social-share-tabler-outline' ),
			'share quote'        => array( $this->pattern( $this->block( 'share-quote', array( 'quote' => 'Tea helps.', 'iconset' => 'long-shadows', 'icons' => array( 'x' ) ) ) ), 'social-share-long-shadows' ),
			'shortcode'          => array( $this->pattern( '<!-- wp:shortcode -->[zm_sh_btn iconset="bootstrap-solid" iconset_type="square" icons="x"]<!-- /wp:shortcode -->' ), 'social-share-bootstrap-solid' ),
			'beside a block'     => array( $this->block( 'social-share', array( 'iconset' => 'tabler-outline', 'iconset_type' => 'square', 'icons' => array( 'x' ) ) ) . $this->pattern( $share ), 'social-share-tabler-outline ' . $styles ),
			// WordPress shows none of these.
			'draft'              => array( $this->pattern( $share, array( 'post_status' => 'draft' ) ), '' ),
			'draft and visible'  => array( $this->pattern( $twice, array( 'post_status' => 'draft' ) ) . $twice, $styles ),
			'in the trash'       => array( $this->pattern( $share, array( 'post_status' => 'trash' ) ), '' ),
			'with a password'    => array( $this->pattern( $share, array( 'post_password' => 'word' ) ), '' ),
			// For WordPress this is no password.
			'the password 0'     => array( $this->pattern( $share, array( 'post_password' => '0' ) ), $styles ),
			'no pattern'         => array( $this->pattern( $share, array( 'post_type' => 'post' ) ), '' ),
			'in a draft'         => array( $this->pattern( $this->pattern( $share ), array( 'post_status' => 'draft' ) ), '' ),
			'in a private one'   => array( $this->pattern( $this->pattern( $share ), array( 'post_status' => 'private' ) ), '' ),
			'behind a password'  => array( $this->pattern( $this->pattern( $share ), array( 'post_password' => 'word' ) ), '' ),
			'in no pattern'      => array( $this->pattern( $this->pattern( $share ), array( 'post_type' => 'page' ) ), '' ),
			'deleted'            => array( '<!-- wp:block {"ref":987654} /-->', '' ),
			'nothing of ours'    => array( $this->pattern( '<!-- wp:paragraph --><p>Words</p><!-- /wp:paragraph -->' ), '' ),
		);
		foreach ( $cases as $name => list( $content, $expected ) ) {
			$view = $this->view( $this->post( $content ) );

			$this->assertSameItems( $expected, $this->styles( $view['head'] ), $name );
			$this->assertSameItems( $this->neededStyles(), $this->styles( $view['head'] ), $name );
			$this->assertSame( '' === $expected ? '' : 'hssb-icons', $this->styles( $view['late'] ), $name );
		}
	}

	/**
	 * A post with a password shows a form until the visitor has typed it.
	 */
	public function testALockedPostLoadsNothingForTheButtonsInIt(): void {
		$share = $this->block( 'social-share', array( 'iconset' => 'prajin', 'iconset_type' => 'square', 'icons' => array( 'x' ) ) );
		$contents = array(
			'block'     => $share,
			'pattern'   => $this->pattern( $share, array( 'post_password' => '0' ) ),
			'shortcode' => '<!-- wp:shortcode -->[zm_sh_btn iconset="prajin" iconset_type="square" icons="x"]<!-- /wp:shortcode -->',
		);
		foreach ( $contents as $name => $content ) {
			$postId = $this->post( $content, array( 'post_password' => 'word' ) );
			$view = $this->view( $postId );
			$this->assertStringContainsString( 'post-password-form', $view['page'], $name );
			$this->assertSame( '', $this->styles( implode( '', $view ) ), $name );

			add_filter( 'post_password_required', '__return_false' );
			$view = $this->view( $postId );
			$this->assertStringContainsString( 'zmshbt', $view['page'], $name );
			$this->assertSame( 'social-share-prajin', $this->styles( $view['head'] ), $name );
			remove_filter( 'post_password_required', '__return_false' );
		}
	}

	/**
	 * WooCommerce prints the text of its shop page above the products and asks for no password there.
	 */
	public function testAListShowsTheTextOfItsLockedPage(): void {
		$pageId = $this->post( '[zm_sh_btn iconset="prajin" iconset_type="square" icons="x"]', array( 'post_type' => 'page', 'post_password' => 'word' ) );
		$this->post();
		$asList = static function ( $query ) use ( $pageId ) {
			$query->queried_object = get_post( $pageId );
			$query->queried_object_id = $pageId;
		};
		add_action( 'pre_get_posts', $asList );
		$view = $this->view( home_url( '/' ) );
		remove_action( 'pre_get_posts', $asList );

		$this->assertFalse( is_singular() );
		$this->assertTrue( post_password_required( get_queried_object() ) );
		$this->assertSame( 'social-share-prajin', $this->styles( $view['head'] ) );
	}

	/**
	 * A shortcode around text can end in a synced pattern. The preview must not show the text, whatever the pattern is.
	 */
	public function testThePreviewFindsTheEndOfAShortcodeInEveryPattern(): void {
		add_shortcode( 'members', '__return_empty_string' );
		$secret = '<!-- wp:paragraph --><p>SECRET</p><!-- /wp:paragraph --><!-- wp:image --><figure class="wp-block-image"><img src="https://example.org/secret.jpg" alt=""/></figure><!-- /wp:image -->';
		$end = '<!-- wp:shortcode -->[/members]<!-- /wp:shortcode -->';
		$patterns = array(
			'published'      => array(),
			'the password 0' => array( 'post_password' => '0' ),
			'a password'     => array( 'post_password' => 'word' ),
			'a draft'        => array( 'post_status' => 'draft' ),
			'no pattern'     => array( 'post_type' => 'post' ),
		);
		foreach ( $patterns as $name => $values ) {
			foreach ( array( $this->pattern( $end, $values ), $this->pattern( $this->pattern( $end ), $values ) ) as $pattern ) {
				$view = $this->view( $this->post( '<!-- wp:paragraph --><p>Teaser</p><!-- /wp:paragraph --><!-- wp:shortcode -->[members]<!-- /wp:shortcode -->' . $secret . $pattern, array( 'post_excerpt' => '' ) ), array( 'social_preview_tags' => true ) );
				$tags = get_echo( array( LegacyApi::plugin()->service( 'preview' ), 'output' ) );

				// WordPress runs the shortcode where it shows its end.
				$this->assertSame( in_array( $name, array( 'published', 'the password 0' ), true ), false === strpos( $view['page'], 'SECRET' ), $name );
				$this->assertMatchesRegularExpression( '/property=["\']og:description["\'] content=["\']Teaser["\']/', $tags, $name );
				$this->assertStringNotContainsString( 'og:image', $tags, $name );
			}
		}
		remove_shortcode( 'members' );
	}

	/**
	 * The settings can keep the automatic buttons off a page. Its head then has nothing for them.
	 */
	public function testAPageWithoutAutomaticButtonsHasNoStyles(): void {
		$rows = array( 'show_in' => array( 'show_before_post' => '1' ), 'show_before_post' => 'square' );
		$postId = $this->post();
		$excluded = $this->post();
		update_post_meta( $excluded, '_zm_sh_disable_share', 'on' );
		$cases = array(
			'post'                   => array( $postId, self::EVERYWHERE, true ),
			'post with rows'         => array( $postId, $rows, true ),
			'list with rails'        => array( home_url( '/' ), self::EVERYWHERE, true ),
			'list without rails'     => array( home_url( '/' ), $rows, false ),
			'post without buttons'   => array( $excluded, self::EVERYWHERE, false ),
			'buttons for some users' => array( $postId, array( 'show_for_logged_out_user' => false ) + self::EVERYWHERE, false ),
		);
		foreach ( $cases as $name => list( $page, $settings, $hasButtons ) ) {
			$view = $this->view( $page, $settings );

			$this->assertSame( $hasButtons, false !== strpos( $view['page'] . $view['rails'], 'zmshbt' ), $name );
			$this->assertSame( $hasButtons ? 'social-share-flat hssb-icons' : '', $this->styles( $view['head'] ), $name );
			$this->assertSame( '', $this->styles( $view['late'] ), $name );
		}
	}

	/**
	 * With every network off, the heading alone would announce buttons that are not there.
	 */
	public function testAPlacementWithoutButtonsPrintsAndLoadsNothing(): void {
		$none = array( 'icons' => array(), 'button_size' => 'small', 'floating_position' => 'top' ) + self::EVERYWHERE;
		$link = array( 'profile_links' => array( 'x' => 'https://x.com/example' ) );
		$cases = array(
			'no buttons'            => array( $none, 0, 0 ),
			'links not shown'       => array( $none + $link + array( 'profile_link_placements' => array_fill_keys( array( 'show_left', 'show_right', 'show_before_post', 'show_after_post' ), 'none' ) ), 0, 0 ),
			'a profile link'        => array( $none + $link, 2, 2 ),
			'links only in rows'    => array( $none + $link + array( 'profile_link_placements' => array( 'show_left' => 'none', 'show_right' => 'none' ) ), 2, 0 ),
			'links only in rails'   => array( $none + $link + array( 'profile_link_placements' => array( 'show_before_post' => 'none', 'show_after_post' => 'none' ) ), 0, 2 ),
			'a button'              => array( array( 'icons' => array( 'x' => '1' ) ) + $none, 2, 2 ),
			'a button that is gone' => array( array( 'icons' => array( 'gone' => '1' ) ) + $none, 0, 0 ),
			'a link that is gone'   => array( $none + array( 'profile_links' => array( 'gone' => 'https://example.org/' ) ), 0, 0 ),
			'a list of its own'     => array( array( 'placement_icons' => array( 'show_before_post' => 'x' ) ) + $none, 1, 0 ),
			'empty lists'           => array( array( 'icons' => array( 'x' => '1' ), 'placement_icons' => array( 'show_left' => '', 'show_right' => '', 'show_after_post' => '' ) ) + $none, 1, 0 ),
		);
		foreach ( $cases as $name => list( $settings, $rows, $rails ) ) {
			$view = $this->view( $this->post(), $settings );

			$found = array( substr_count( $view['page'], 'Share it' ), substr_count( $view['page'], 'zmshbt in_widget' ), preg_match_all( '/zmshbt (left|right) /', $view['rails'] ) );
			$this->assertSame( array( $rows, $rows, $rails ), $found, $name );
			$this->assertSame( $rows + $rails ? 'social-share-flat hssb-button-appearance hssb-icons' : '', $this->styles( $view['head'] ), $name );
			$this->assertSame( '', $this->styles( $view['late'] ), $name );
			$this->assertSame( array( ! $rows, ! $rails ), array( 'Words' === $view['page'], '' === $view['rails'] ), $name );
		}

		// The place of the rails on the screen needs a stylesheet only where a rail is.
		$view = $this->view( $this->post(), array( 'button_size' => 'default' ) + $cases['links only in rows'][0] );
		$this->assertSame( array( 'social-share-flat hssb-icons', '' ), array( $this->styles( $view['head'] ), $view['rails'] ) );
		$view = $this->view( $this->post(), array( 'button_size' => 'default' ) + $cases['links only in rails'][0] );
		$this->assertSame( array( 'social-share-flat hssb-button-appearance hssb-icons', 'Words' ), array( $this->styles( $view['head'] ), $view['page'] ) );

		// The PHP class of older versions follows.
		update_option( 'zm_shbt_fld', $none + self::SETTINGS );
		$older = new zm_social_share();
		$this->assertSame( array( 'Words', '' ), array( $older->filter_the_content( 'Words' ), get_echo( array( $older, 'footer' ) ) ) );
		update_option( 'zm_shbt_fld', self::EVERYWHERE + self::SETTINGS );
		$older = new zm_social_share();
		$this->assertSame( array( 2, 2 ), array( substr_count( $older->filter_the_content( 'Words' ), 'zmshbt in_widget' ), preg_match_all( '/zmshbt (left|right) /', get_echo( array( $older, 'footer' ) ) ) ) );
	}

	/**
	 * Someone put these on the page by hand. An update takes nothing away there.
	 */
	public function testAGroupPlacedByHandStays(): void {
		update_option( 'zm_shbt_fld', self::EVERYWHERE + self::SETTINGS );
		$this->go_to( get_permalink( $this->post() ) );
		$plugin = LegacyApi::plugin();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		$this->assertStringContainsString( "<h3 class='hssb-heading'>Share it</h3><div class='zmshbt", do_shortcode( '[zm_sh_btn title="Share it" icons=""]' ) );
		$this->assertStringContainsString( "<div class='zmshbt", zm_sh_btn( array( 'title' => 'Share it', 'icons' => array() ) ) );
		$this->assertStringContainsString( 'Share it', get_echo( array( $widget, 'widget' ), array( array(), array( 'title' => 'Share it', 'icons' => array() ) ) ) );
	}

	/**
	 * Finding the picture of a post can read its whole content. Most links have no place for a picture.
	 */
	public function testOnlyALinkWithAPictureLooksForOne(): void {
		$calls = 0;
		$find = static function () use ( &$calls ) {
			++$calls;

			return 'https://example.org/a b.jpg';
		};
		$context = new ShareContext( 'https://example.org/', 'Tea & milk', '50% off', $find );
		$this->assertSame( 'https://a.example/?t=Tea%20%26%20milk&d=50%25%20off&u=%%permalink%%', $context->fill( 'https://a.example/?t=%%title%%&d=%%description%%&u=%%permalink%%' ) );
		$this->assertSame( 0, $calls );
		$this->assertSame( 'm=https%3A%2F%2Fexample.org%2Fa%20b.jpg&t=Tea%20%26%20milk', $context->fill( 'm=%%imageurl%%&t=%%title%%' ) );
		$this->assertSame( 'https://example.org/a b.jpg', $context->imageUrl() );
		$this->assertSame( 1, $calls );
		// An address is only text, also when a function has that name.
		$this->assertSame( 'm=time', ( new ShareContext( '', '', '', 'time' ) )->fill( 'm=%%imageurl%%' ) );

		$postId = $this->post( '<!-- wp:image --><figure class="wp-block-image"><img src="https://example.org/a.jpg" alt=""/></figure><!-- /wp:image -->' );
		$asked = 0;
		add_filter(
			'get_post_metadata',
			static function ( $value, $id, $key ) use ( &$asked ) {
				$asked += '_thumbnail_id' === $key ? 1 : 0;

				return $value;
			},
			10,
			3
		);
		$own = array( 'share_templates' => array( 'x' => 'https://a.example/?u=%%permalink%%&m=%%imageurl%%' ) );
		$rail = array( 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'square' );
		$cases = array(
			'no picture'          => array( array( 'icons' => array_fill_keys( array( 'facebook', 'x', 'linkedin', 'mail', 'copy', 'native' ), '1' ) ), 0 ),
			'Pinterest'           => array( array( 'icons' => array( 'x' => '1', 'pinterest' => '1' ) ), 1 ),
			'own share address'   => array( $own, 1 ),
		);
		foreach ( $cases as $name => list( $settings, $pictures ) ) {
			// With the address of the browser, the script finds two more copies of each link.
			foreach ( array( false, true ) as $useBrowserUrl ) {
				$asked = 0;
				$html = $this->view( $postId, $settings + $rail + array( 'use_browser_url' => $useBrowserUrl ) )['rails'];

				$this->assertStringContainsString( 'zmshbt left', $html, $name );
				$this->assertSame( ( $useBrowserUrl ? 3 : 1 ) * $pictures, substr_count( $html, rawurlencode( 'https://example.org/a.jpg' ) ), $name );
				$this->assertSame( $pictures, $asked, $name );
			}
		}

		// A plugin can change the address of one button.
		add_filter( 'hssb/share_template', static function ( $template ) { return $template . '&m=%%imageurl%%'; } );
		$this->assertSame( 2, substr_count( $this->view( $postId, $rail + array( 'icons' => array( 'x' => '1', 'facebook' => '1' ) ) )['rails'], rawurlencode( 'https://example.org/a.jpg' ) ) );
	}

	/**
	 * Elementor prints the stylesheets of a page in the order of its elements, so an icon set can
	 * come after the rules that all icon sets share.
	 */
	public function testTheFocusRingDoesNotNeedAnOrderOfTheStylesheets(): void {
		$css = file_get_contents( dirname( __DIR__, 2 ) . '/assets/frontend/button-appearance.css' );
		$this->assertGreaterThan( 10, preg_match_all( '/^\s*(\.zmshbt\S* a[^,{]*:focus[^,{]*)/m', $css, $rules ) );
		$this->assertSame( array(), preg_grep( '/^\.zmshbt\[class\]/', $rules[1], PREG_GREP_INVERT ) );
	}
}
