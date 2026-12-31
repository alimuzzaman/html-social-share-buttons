<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\PlacementNetworks;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

final class Release404FeaturesTest extends WP_UnitTestCase {
	const SETTINGS = array(
		'title'            => 'Share it',
		'iconset'          => 'flat',
		'iconset_type'     => 'square',
		'icons'            => array( 'facebook' => '1', 'x' => '1', 'mail' => '1' ),
		'show_in'          => array( 'show_left' => '1', 'show_right' => '1', 'show_before_post' => '1', 'show_after_post' => '1' ),
		'show_left'        => 'square',
		'show_right'       => 'square',
		'show_before_post' => 'square',
		'show_after_post'  => 'square',
	);
	const OF_SITE = array( 'Share on Facebook', 'Share on X', 'Share by email' );
	const SCRIPTS = array( 'hssb-copy-link', 'hssb-native-share' );

	protected function setUp(): void {
		parent::setUp();
		hssb_test_start_page_view();
	}

	protected function tearDown(): void {
		hssb_test_start_page_view();
		array_map( 'wp_dequeue_script', self::SCRIPTS );
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	/**
	 * What a page view prints around the content and in the footer.
	 */
	private function view( array $settings, $postId = 0 ) {
		update_option( 'zm_shbt_fld', $settings + self::SETTINGS );
		hssb_test_start_page_view();
		array_map( 'wp_dequeue_script', self::SCRIPTS );
		$frontend = LegacyApi::plugin()->frontend();
		$this->go_to( get_permalink( $postId ? $postId : self::factory()->post->create() ) );
		$frontend->enqueueHeadStyles();
		the_post();

		return $frontend->filterContent( '<p>Words</p>' ) . get_echo( array( $frontend, 'footer' ) );
	}

	/**
	 * The names of the links in each group of buttons, from the top of the page to its end.
	 */
	private function groups( $html ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING );
		$groups = array();
		foreach ( $document->getElementsByTagName( 'div' ) as $group ) {
			if ( 0 !== strpos( $group->getAttribute( 'class' ), 'zmshbt ' ) ) {
				continue;
			}
			$names = array();
			foreach ( $group->getElementsByTagName( 'a' ) as $link ) {
				$names[] = $link->getAttribute( 'aria-label' );
			}
			$groups[] = $names;
		}

		return $groups;
	}

	public function testEachPlacementCanHaveButtonsOfItsOwn(): void {
		$own = array(
			'show_before_post' => array( 'x,facebook,copy', array( 'Share on X', 'Share on Facebook', 'Copy link' ) ),
			'show_after_post'  => array( 'reddit', array( 'Share on Reddit' ) ),
			// None of these is on for the whole site.
			'show_left'        => array( 'whatsapp,telegram', array( 'Share on WhatsApp', 'Share on Telegram' ) ),
			'show_right'       => array( 'mail,x', array( 'Share by email', 'Share on X' ) ),
		);
		$places = array_keys( $own );
		$this->assertSame( array_fill( 0, 4, self::OF_SITE ), $this->groups( $this->view( array() ) ) );
		foreach ( $own as $place => list( $list, $names ) ) {
			$groups = $this->groups( $this->view( array( 'placement_icons' => array( $place => $list ) ) ) );
			$expected = array_replace( array_fill_keys( $places, self::OF_SITE ), array( $place => $names ) );
			$this->assertSame( array_values( $expected ), $groups, $place );
		}
		$all = $this->view( array( 'placement_icons' => array_combine( $places, array_column( $own, 0 ) ) ) );
		$this->assertSame( array_column( $own, 1 ), $this->groups( $all ) );

		// The PHP class of older versions follows.
		$older = new zm_social_share();
		$this->assertSame( array_column( $own, 1 ), $this->groups( $older->filter_the_content( 'Words' ) . get_echo( array( $older, 'footer' ) ) ) );
	}

	/**
	 * A shortcode without a list and a new widget offer the same buttons as before.
	 */
	public function testOnlyThePlacementsFollowTheirLists(): void {
		$plugin = LegacyApi::plugin();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		$lists = array_fill_keys( array( 'show_left', 'show_right', 'show_before_post', 'show_after_post', 'product_summary' ), 'reddit' );
		$postId = self::factory()->post->create();
		$others = array();
		foreach ( array( array( self::OF_SITE, array() ), array( array( 'Share on Reddit' ), $lists ) ) as list( $names, $own ) ) {
			$this->assertSame( array_fill( 0, 4, $names ), $this->groups( $this->view( array( 'placement_icons' => $own ), $postId ) ) );
			$others[] = array( do_shortcode( '[zm_sh_btn]' ), get_echo( array( $widget, 'form' ), array( array() ) ) );
		}
		$this->assertSame( $others[0], $others[1] );
		$this->assertStringContainsString( 'facebook', $others[0][1] );
	}

	/**
	 * A list without a share button is a choice too.
	 */
	public function testAPlacementCanShowOnlyProfileLinks(): void {
		$own = array( 'placement_icons' => array( 'show_left' => '', 'show_after_post' => '' ) );
		$this->assertSame( array( self::OF_SITE, self::OF_SITE ), $this->groups( $this->view( $own ) ) );
		$this->assertSame( 1, substr_count( $this->view( $own ), 'Share it' ) );

		$links = array( 'profile_links' => array( 'x' => 'https://x.com/example' ) );
		$profile = array( 'Visit our X profile' );
		$with = array_merge( self::OF_SITE, $profile );
		$this->assertSame( array( $with, $profile, $profile, $with ), $this->groups( $this->view( $own + $links ) ) );
	}

	/**
	 * A visitor gets a script only where its button is.
	 */
	public function testAScriptFollowsTheButtonThatNeedsIt(): void {
		$article = self::factory()->post->create();
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$cases = array(
			'only on the site'   => array( array( 'copy' => '1', 'native' => '1' ), array(), array( 'hssb-copy-link', 'hssb-native-share' ) ),
			'in one placement'   => array( array( 'x' => '1' ), array( 'show_left' => 'x,copy' ), array( 'hssb-copy-link' ) ),
			'in another one'     => array( array( 'x' => '1' ), array( 'show_after_post' => 'native' ), array( 'hssb-native-share' ) ),
			'no placement shows' => array( array( 'copy' => '1', 'native' => '1' ), array_fill_keys( array( 'show_left', 'show_right', 'show_before_post', 'show_after_post' ), 'x' ), array() ),
			'a placement is off' => array( array( 'x' => '1' ), array( 'show_left' => 'copy' ), array(), array( 'show_after_post' => '1' ) ),
		);
		foreach ( $cases as $name => $case ) {
			$settings = array( 'icons' => $case[0], 'placement_icons' => $case[1], 'post_types' => array( 'post' ) );
			$this->view( ( isset( $case[3] ) ? array( 'show_in' => $case[3] ) : array() ) + $settings, $article );
			$this->assertSame( $case[2], array_values( array_filter( self::SCRIPTS, 'wp_script_is' ) ), $name );
			$this->view( $settings, $page );
			$this->assertSame( array(), array_filter( self::SCRIPTS, 'wp_script_is' ), $name );
		}
	}

	public function testTheOptionHoldsOnlyWhatDiffers(): void {
		$codec = new OptionSettingsCodec();
		$chosen = array(
			'show_left'        => 'x,copy',
			'show_right'       => '',
			'show_before_post' => 'facebook',
			'show_after_post'  => 'mail,x',
			'product_summary'  => 'whatsapp',
		);
		$settings = $codec->decode( array( 'placement_icons' => $chosen ) );
		$this->assertSame(
			array(
				Placement::LEFT            => array( 'x', 'copy' ),
				Placement::RIGHT           => array(),
				Placement::BEFORE_CONTENT  => array( 'facebook' ),
				Placement::AFTER_CONTENT   => array( 'mail', 'x' ),
				Placement::PRODUCT_SUMMARY => array( 'whatsapp' ),
			),
			$settings->placementNetworks()
		);
		$this->assertSame( $chosen, $codec->encode( $settings, array() )['placement_icons'] );

		$defaults = SettingsDefaults::create();
		$this->assertArrayNotHasKey( 'placement_icons', $codec->encode( $defaults, array() ) );
		$this->assertArrayNotHasKey( 'placement_icons', $codec->encode( $defaults, array( 'placement_icons' => $chosen ) ) );
		// The keys of an extension are not for this plugin.
		$extension = array( 'extension_slot' => array( 'opaque' ) );
		$this->assertSame( $extension, $codec->encode( $defaults, array( 'placement_icons' => $chosen + $extension ) )['placement_icons'] );
		$this->assertSame( $chosen + $extension, $codec->encode( $settings, array( 'placement_icons' => array( 'show_left' => 'line' ) + $extension ) )['placement_icons'] );
	}

	/**
	 * An older version turns the lists into a yes when a tool saves the option there.
	 */
	public function testAnythingButAListOfNamesMeansNoOwnChoice(): void {
		$codec = new OptionSettingsCodec();
		foreach ( array( true, '1', 'x', null, 7, array(), array( 'x' ), array( 'show_left' => null ), array( 'show_left' => true ), array( 'show_left' => array( 'x' ) ), array( 'left' => 'x' ) ) as $stored ) {
			$settings = $codec->decode( array( 'icons' => array( 'line' => '1' ), 'placement_icons' => $stored ) );
			$name = wp_json_encode( $stored );
			$this->assertSame( array(), $settings->placementNetworks(), $name );
			$this->assertSame( array( 'line' ), array_keys( array_filter( $settings->networksFor( Placement::LEFT ) ) ), $name );
			if ( ! is_array( $stored ) ) {
				$this->assertArrayNotHasKey( 'placement_icons', $codec->encode( $settings, array( 'placement_icons' => $stored ) ), $name );
			}
		}
	}

	public function testAListHoldsEachNetworkOnce(): void {
		$cases = array(
			'x,copy,x,mail'             => 'x,copy,mail',
			'twitter,facebook,x'        => 'x,facebook',
			' Facebook , LINE,'         => 'facebook,line',
			'add-on-2,x'                => 'add-on-2,x',
			'x"><script>,0,-x,x y,é,,x' => 'x',
			','                         => '',
		);
		foreach ( $cases as $text => $expected ) {
			$lists = PlacementNetworks::normalize( array( Placement::LEFT => $text, 'elsewhere' => 'x' ) );
			$this->assertSame( array( Placement::LEFT => array_filter( explode( ',', $expected ) ) ), $lists, $text );
		}
	}

	/**
	 * The add-on of a network can be off for a while, and an icon set can lack an icon.
	 */
	public function testANetworkWithoutAButtonStaysInTheList(): void {
		$html = $this->view( array( 'placement_icons' => array( 'show_left' => 'add-on,x', 'show_right' => 'add-on' ) ) );
		$this->assertSame( array( self::OF_SITE, self::OF_SITE, array( 'Share on X' ) ), $this->groups( $html ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$saved = LegacyApi::plugin()->admin()->sanitize( array( 'title' => 'Share', 'placement_icons' => array( 'show_left' => 'add-on,x' ) ) );
		$this->assertSame( array( 'show_left' => 'add-on,x' ), $saved['placement_icons'] );
		$this->assertArrayNotHasKey( 'placement_icons', LegacyApi::plugin()->admin()->sanitize( array( 'title' => 'Share', 'placement_icons' => array( 'show_left' => array( 'x' ) ) ) ) );
	}
}
