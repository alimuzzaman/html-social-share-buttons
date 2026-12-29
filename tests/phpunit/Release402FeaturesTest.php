<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

final class Release402FeaturesTest extends WP_UnitTestCase {
	const SETTINGS = array( 'title' => 'Share it', 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array( 'x' => '1', 'copy' => '1' ) );
	const EVERYWHERE = array(
		'show_in'          => array( 'show_left' => '1', 'show_right' => '1', 'show_before_post' => '1', 'show_after_post' => '1' ),
		'show_left'        => 'square',
		'show_right'       => 'square',
		'show_before_post' => 'square',
		'show_after_post'  => 'square',
	);
	const RAIL = '.zmshbt.left{left:0 !important;}.zmshbt.right{right:0 !important;}';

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
	 * All rules that the collected icons need, in the order in which the page used the icons.
	 */
	private function neededRules( $autoHide = false ) {
		return str_replace( array( '<style>', '</style>' ), '', LegacyApi::plugin()->frontend()->assets()->inlineIconStyles( $autoHide ) );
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

	public function testIconsThatComeAfterTheHeadGetTheirOwnRules(): void {
		$rail = array( 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'circle' );
		$share = $this->block( 'social-share', array( 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array( 'x' ) ) );
		$view = $this->view( $this->post(), $rail, $share );
		list( $head ) = $this->iconRules( $view['head'] );
		list( $late ) = $this->iconRules( $view['late'] );

		$this->assertSame( array( 'social-share-flat hssb-icons', 'hssb-icons-2' ), array( $this->styles( $view['head'] ), $this->styles( $view['late'] ) ) );
		$this->assertSame( array( 1, 0 ), array( substr_count( $head, '.zmshbt.flat.square .' ), substr_count( $head, '.zmshbt.flat.circle .' ) ) );
		$this->assertSame( array( 0, 2 ), array( substr_count( $late, '.zmshbt.flat.square .' ), substr_count( $late, '.zmshbt.flat.circle .' ) ) );
		$this->assertSame( $this->neededRules(), str_replace( self::RAIL, '', $head ) . $late . self::RAIL );
		$this->assertStringEndsWith( self::RAIL, $head );

		// The rail has the icons that the head already knows.
		$view = $this->view( $this->post(), array( 'show_left' => 'square', 'icons' => array( 'x' => '1' ) ) + $rail, $share );
		$this->assertStringContainsString( 'zmshbt left', $view['rails'] );
		$this->assertSame( '', $this->styles( $view['late'] ) );

		// Some themes and plugins run the end of the page twice.
		$frontend = LegacyApi::plugin()->frontend();
		$frontend->assets()->enqueueStyles();
		$frontend->assets()->enqueueIconStyles( false );
		$this->assertSame( '', $this->styles( get_echo( 'print_late_styles' ) ) );
	}

	/**
	 * A shortcode without networks prints its heading and has no icons. The first style then holds only the rule for the rails.
	 */
	public function testNoIconRuleIsLostAfterAStyleWithoutIcons(): void {
		foreach ( array( false, true ) as $autoHide ) {
			$view = $this->view( $this->post(), array( 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'square', 'auto_hide_btn' => $autoHide ), '[zm_sh_btn iconset="prajin" icons=""]' );
			$rules = array_merge( $this->iconRules( $view['head'] ), $this->iconRules( $view['late'] ) );
			sort( $rules );

			$this->assertSame( $autoHide ? array( $this->neededRules( true ) ) : array( str_replace( self::RAIL, '', $this->neededRules() ), self::RAIL ), $rules );
			$this->assertSame( 2, substr_count( implode( '', $rules ), 'background-image:url(' ) );
			// A style without any rule is none.
			$this->assertSame( ! $autoHide, wp_style_is( 'hssb-icons-2', 'registered' ) );
		}
	}

	public function testAClassicThemeHasTheStylesheetsInTheHeadAndTheIconsAfterIt(): void {
		$view = $this->view( $this->post(), array( 'button_size' => 'small' ) + self::EVERYWHERE );

		$this->assertSame( 2, substr_count( $view['page'], 'zmshbt in_widget' ) );
		$this->assertSame( 2, preg_match_all( '/zmshbt (left|right) /', $view['rails'] ) );
		$this->assertSame( array( 'social-share-flat hssb-button-appearance', 'hssb-icons' ), array( $this->styles( $view['head'] ), $this->styles( $view['late'] ) ) );
		$this->assertSame( array( $this->neededRules() ), $this->iconRules( $view['late'] ) );
		$this->assertStringNotContainsString( '<style', $view['page'] . $view['rails'] );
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
			'in the trash'       => array( $this->pattern( $share, array( 'post_status' => 'trash' ) ), '' ),
			'with a password'    => array( $this->pattern( $share, array( 'post_password' => 'word' ) ), '' ),
			'no pattern'         => array( $this->pattern( $share, array( 'post_type' => 'post' ) ), '' ),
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
			$this->assertSame( $hasButtons ? 'social-share-flat' : '', $this->styles( $view['head'] ), $name );
			$this->assertSame( $hasButtons ? 'hssb-icons' : '', $this->styles( $view['late'] ), $name );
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
		);
		foreach ( $cases as $name => list( $settings, $rows, $rails ) ) {
			$view = $this->view( $this->post(), $settings );

			$found = array( substr_count( $view['page'], 'Share it' ), substr_count( $view['page'], 'zmshbt in_widget' ), preg_match_all( '/zmshbt (left|right) /', $view['rails'] ) );
			$this->assertSame( array( $rows, $rows, $rails ), $found, $name );
			$this->assertSame( $rows + $rails ? 'social-share-flat hssb-button-appearance' : '', $this->styles( $view['head'] ), $name );
			$this->assertSame( $rows + $rails ? 'hssb-icons' : '', $this->styles( $view['late'] ), $name );
			$this->assertSame( array( ! $rows, ! $rails ), array( 'Words' === $view['page'], '' === $view['rails'] ), $name );
		}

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
		$this->assertStringContainsString( "<h3>Share it</h3><div class='zmshbt", do_shortcode( '[zm_sh_btn title="Share it" icons=""]' ) );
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
