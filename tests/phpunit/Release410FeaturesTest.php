<?php

use Alimuzzaman\HtmlSocialShareButtons\Application\Rendering\BuildShareButtons;
use Alimuzzaman\HtmlSocialShareButtons\Application\Rendering\ResolveShareUrl;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginFactory;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyIconSetAdapter;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderPlacement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderRequest;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\HookedShareUrlResolver;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

// Elementor is not installed here. These stand in for its classes.
require_once __DIR__ . '/ElementorStorageContractTest.php';

/**
 * @group ajax
 */
final class Release410FeaturesTest extends WP_Ajax_UnitTestCase {
	/* The new buttons in the usual order, with the name that a screen reader says. */
	const BUTTONS = array(
		'tumblr'     => 'Share on Tumblr',
		'flipboard'  => 'Share on Flipboard',
		'hackernews' => 'Share on Hacker News',
		'xing'       => 'Share on XING',
		'print'      => 'Print this page',
		'sms'        => 'Share by text message',
	);
	const PROFILES = array(
		'mastodon'   => 'https://mastodon.social/@example',
		'tumblr'     => 'https://example.tumblr.com',
		'flipboard'  => 'https://flipboard.com/@example',
		'hackernews' => 'https://news.ycombinator.com/user?id=example',
		'xing'       => 'https://www.xing.com/pages/example',
	);
	const PLACES = array( 'show_left', 'show_right', 'show_before_post', 'show_after_post' );
	const REL = 'noopener noreferrer';
	const SCRIPT = 'hssb-print-page';
	private $postId;

	protected function setUp(): void {
		parent::setUp();
		set_current_screen( 'front' );
		hssb_test_start_page_view();
		wp_dequeue_script( self::SCRIPT );
		// Another test registers the shortcode with a renderer that has no settings.
		LegacyApi::plugin()->shortcode()->registerHooks();
		$this->postId = self::factory()->post->create( array( 'post_title' => 'Tea & cake: 50% off?', 'post_content' => 'Body' ) );
	}

	protected function tearDown(): void {
		$_POST = array();
		$_REQUEST = array();
		hssb_test_start_page_view();
		wp_dequeue_script( self::SCRIPT );
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private static function switchedOn( array $ids ) {
		return array_fill_keys( $ids, '1' );
	}

	private function settings( array $settings = array() ) {
		$settings += array_fill_keys( self::PLACES, 'square' ) + array(
			'title'   => 'Share',
			'iconset' => 'flat',
			'icons'   => self::switchedOn( array_keys( self::BUTTONS ) ),
			'show_in' => self::switchedOn( self::PLACES ),
		);
		update_option( 'zm_shbt_fld', $settings );

		return $settings;
	}

	private function ajax( $action, array $data ) {
		set_current_screen( 'ajax' );
		$this->_setRole( 'administrator' );
		$_POST = wp_slash( $data + array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) ) );
		$_REQUEST = $_POST;
		$this->_last_response = '';
		try {
			$this->_handleAjax( $action );
		} catch ( WPAjaxDieContinueException $exception ) {
			unset( $exception );
		}
		set_current_screen( 'front' );

		return json_decode( $this->_last_response, true );
	}

	/**
	 * What the settings screen does when someone clicks Save Changes.
	 */
	private function save( array $fields ) {
		$response = $this->ajax( 'zm_sh_save_settings', array( 'settings' => http_build_query( array( 'zm_shbt_fld' => $fields ) ) ) );
		$this->assertTrue( $response['success'] );

		return get_option( 'zm_shbt_fld' );
	}

	/**
	 * The attributes of the links in a piece of HTML, by the first class: share buttons or profile links.
	 */
	private function links( $html, $ofProfiles = false ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
		$links = array();
		foreach ( $document->getElementsByTagName( 'a' ) as $link ) {
			$attributes = array_fill_keys( array( 'target', 'rel', 'data-hssb-print', 'data-hssb-browser-descriptor' ), '' );
			foreach ( $link->attributes as $attribute ) {
				$attributes[ $attribute->name ] = $attribute->value;
			}
			if ( $ofProfiles === isset( $attributes['data-zmshbt-kind'] ) ) {
				$links[ strtok( $attributes['class'], ' ' ) ] = $attributes;
			}
		}

		return $links;
	}

	private function visitThePost() {
		$this->go_to( get_permalink( $this->postId ) );
		the_post();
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
	 * These buttons in every place where the plugin prints some.
	 */
	private function places( array $icons ) {
		$plugin = LegacyApi::plugin();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		$list = implode( ',', $icons );
		$this->visitThePost();

		return array(
			'rails'     => get_echo( array( $plugin->frontend(), 'footer' ) ),
			'rows'      => $plugin->frontend()->filterContent( '<p>Words</p>' ),
			'shortcode' => do_shortcode( "[zm_sh_btn iconset=\"flat\" icons=\"{$list}\"]" ),
			'block'     => $plugin->block()->renderShareBlock( array( 'iconset' => 'flat', 'icons' => $icons ) ),
			'widget'    => get_echo( array( $widget, 'widget' ), array( array(), array( 'iconset' => 'flat', 'icons' => self::switchedOn( $icons ) ) ) ),
			'WPBakery'  => $plugin->wpBakery()->render( array( 'iconset' => 'flat', 'icons' => $list ) ),
			'Elementor' => $this->elements()['zm_social_share']->contractRender( array( 'iconset' => 'flat', 'icons' => $icons ) ),
			'PHP'       => zm_sh_btn( array( 'class' => 'in_php_function', 'iconset' => 'flat', 'icons' => $icons ) ),
		);
	}

	public function testEveryPlacePrintsTheNewButtons(): void {
		$this->settings();
		$address = get_permalink( $this->postId );
		$url = rawurlencode( $address );
		$title = rawurlencode( 'Tea & cake: 50% off?' );
		$addresses = array(
			'tumblr'     => "https://www.tumblr.com/widgets/share/tool?posttype=link&canonicalUrl={$url}&title={$title}&content={$url}",
			'flipboard'  => "https://share.flipboard.com/bookmarklet/popout?v=2&title={$title}&url={$url}",
			'hackernews' => "https://news.ycombinator.com/submitlink?u={$url}&t={$title}",
			'xing'       => "https://www.xing.com/social/share/spi?url={$url}",
			'print'      => $address,
			'sms'        => "sms:?&body={$title}%20{$url}",
		);
		$expected = array();
		foreach ( self::BUTTONS as $id => $name ) {
			// The last two leave the page where it is.
			$expected[ 'print' === $id ? 'hssb-print' : $id ] = array( $addresses[ $id ], $name, in_array( $id, array( 'print', 'sms' ), true ) ? '' : '_blank', self::REL, 'print' === $id ? '1' : '' );
		}
		foreach ( $this->places( array_keys( self::BUTTONS ) ) as $place => $html ) {
			$found = array();
			foreach ( $this->links( $html ) as $class => $link ) {
				$found[ $class ] = array( $link['href'], $link['aria-label'], $link['target'], $link['rel'], $link['data-hssb-print'] );
			}
			$this->assertSame( $expected, $found, $place );
		}
	}

	public function testTheNameCanStandBesideTheIcon(): void {
		$this->settings( array( 'show_labels' => true ) );
		$this->visitThePost();
		preg_match_all( "/<span class='hssb-label'>(.*?)<\/span>/", do_shortcode( '[zm_sh_btn icons="' . implode( ',', array_keys( self::BUTTONS ) ) . '"]' ), $names );
		$this->assertSame( array( 'Tumblr', 'Flipboard', 'Hacker News', 'XING', 'Print', 'Text message' ), $names[1] );
	}

	/**
	 * Visitors print what they see, also where the other buttons share something else.
	 */
	public function testThePrintButtonIsAboutThePageInFrontOfTheVisitor(): void {
		$this->settings( array( 'use_browser_url' => true ) );
		$this->visitThePost();
		$links = $this->links( do_shortcode( '[zm_sh_btn icons="hackernews,print,sms" url="https://example.org/other/"]' ) );
		$other = rawurlencode( 'https://example.org/other/' );
		$this->assertSame( array( true, get_permalink( $this->postId ), true ), array( false !== strpos( $links['hackernews']['href'], $other ), $links['hssb-print']['href'], false !== strpos( $links['sms']['href'], $other ) ) );

		// With this option a script puts the address of the browser into the links. The print link needs none.
		$links = $this->links( LegacyApi::plugin()->frontend()->filterContent( 'Words' ) );
		$this->assertSame( '', $links['hssb-print']['data-hssb-browser-descriptor'] );
		foreach ( array( 'hackernews' => 'https://news.ycombinator.com/submitlink?u=%%permalink%%&t=', 'sms' => 'sms:?&body=' ) as $class => $start ) {
			$descriptor = json_decode( $links[ $class ]['data-hssb-browser-descriptor'], true );
			$this->assertStringStartsWith( $start, $descriptor['template'] );
			$this->assertStringContainsString( '%%permalink%%', $descriptor['template'] );
		}
	}

	/**
	 * So a page with this button alone does not load the script for the address of the browser.
	 */
	public function testThePrintButtonNeedsNoAddressOfTheBrowser(): void {
		$plugin = LegacyApi::plugin();
		$request = new RenderRequest( 'flat', 'square', RenderPlacement::SHORTCODE, '', array( 'copy', 'print' ), array(), '', false, array(), false, 'legacy', false, true );
		foreach ( array( new ResolveShareUrl(), new HookedShareUrlResolver( new ResolveShareUrl(), new ExtensionHooks() ) ) as $resolver ) {
			$result = ( new BuildShareButtons( $plugin->networks(), $plugin->iconSets(), $resolver ) )->build( $request, new ShareContext( 'https://example.org/oats/', 'Oats' ) );
			list( $copy, $print ) = $result->buttons();
			$this->assertSame( array( ResolveShareUrl::copyDescriptor(), array() ), array( $copy->browserUrlDescriptor(), $print->browserUrlDescriptor() ), get_class( $resolver ) );
		}

		$this->settings( array( 'use_browser_url' => true ) );
		$this->visitThePost();
		foreach ( array( 'print' => array( 'print_page' ), 'xing,print' => array( 'browser_url', 'print_page' ) ) as $icons => $features ) {
			$outcome = $plugin->renderer()->render( array( 'class' => 'in_widget', 'iconset' => 'flat', 'icons' => explode( ',', $icons ), 'browser_url_eligible' => true, 'browser_url_source' => 'automatic_singular' ), $this->postId );
			$this->assertSame( $features, $outcome->frontendFeatures(), $icons );
		}
	}

	/**
	 * A visitor gets the script only on a page with the button.
	 */
	public function testThePrintScriptFollowsItsButton(): void {
		$shortcode = '[zm_sh_btn icons="print"]';
		$cases = array(
			'on the site'        => array( array( 'x', 'print' ), array(), 'Body', true ),
			'other buttons'      => array( array( 'x', 'copy', 'native', 'sms' ), array(), 'Body', false ),
			'in one placement'   => array( array( 'x' ), array( 'show_left' => 'print' ), 'Body', true ),
			'no placement'       => array( array( 'print' ), array_fill_keys( self::PLACES, 'x' ), 'Body', false ),
			'in the content'     => array( array( 'x' ), array(), $shortcode, true ),
			'a shortcode as code' => array( array( 'x' ), array(), '[' . $shortcode . ']', false ),
		);
		$frontend = LegacyApi::plugin()->frontend();
		foreach ( $cases as $name => list( $icons, $own, $content, $loads ) ) {
			$this->settings( array( 'icons' => self::switchedOn( $icons ), 'placement_icons' => $own ) );
			$this->go_to( get_permalink( self::factory()->post->create( array( 'post_content' => $content ) ) ) );
			hssb_test_start_page_view();
			wp_dequeue_script( self::SCRIPT );
			$frontend->enqueueHeadStyles();
			the_post();
			$this->assertFalse( wp_script_is( self::SCRIPT ), $name );
			$html = do_shortcode( $frontend->filterContent( get_the_content() ) ) . get_echo( array( $frontend, 'footer' ) );
			$this->assertSame( array( $loads, $loads ), array( isset( $this->links( $html )['hssb-print'] ), wp_script_is( self::SCRIPT ) ), $name );
		}

		$this->settings( array( 'icons' => self::switchedOn( array( 'print' ) ) ) );
		$this->places( array( 'print' ) );
		$frontend->assets()->enqueueScripts();
		$script = get_echo( 'wp_print_scripts', array( array( self::SCRIPT ) ) );
		$this->assertStringContainsString( '/build/print-page.js?', $script );
		// Rocket Loader would run it too late for a quick click.
		$this->assertStringContainsString( ' data-cfasync="false" data-noptimize="1"', $script );
	}

	/**
	 * A text message and the print dialog leave the page open, so they need no window and no announcement.
	 */
	public function testTwoNewButtonsOpenNoWindow(): void {
		$this->settings( array( 'open_in_popup' => true, 'announce_new_tab' => true ) );
		$this->visitThePost();
		foreach ( array( 'print,sms' => false, 'xing,print,sms' => true ) as $icons => $opensWindow ) {
			$html = do_shortcode( "[zm_sh_btn icons=\"{$icons}\"]" );
			$this->assertSame( $opensWindow, false !== strpos( $html, 'data-hssb-popup' ), $icons );
			$expected = array( 'Print this page', 'Share by text message' );
			$this->assertSame( $opensWindow ? array_merge( array( 'Share on XING (opens in a new window)' ), $expected ) : $expected, array_column( $this->links( $html ), 'aria-label' ) );
		}
	}

	/**
	 * Mastodon marks the address of a site as verified when the site links to the profile with rel="me".
	 */
	public function testMastodonCanVerifyTheSite(): void {
		$this->settings( array( 'icons' => self::switchedOn( array( 'mastodon' ) ), 'profile_links' => self::PROFILES ) );
		$rel = array( 'mastodon' => 'me ' . self::REL ) + array_fill_keys( array_keys( self::PROFILES ), self::REL );
		$places = $this->places( array( 'mastodon' ) );
		foreach ( $places as $place => $html ) {
			$this->assertSame( self::REL, $this->links( $html )['mastodon']['rel'], $place );
		}
		$places['links shortcode'] = do_shortcode( '[hssb_profile_links]' );
		$places['links block'] = LegacyApi::plugin()->block()->renderSocialLinksBlock( array() );
		$places['Elementor links'] = $this->elements()['hssb_profile_links']->contractRender( array() );
		foreach ( $places as $place => $html ) {
			$links = $this->links( $html, true );
			$this->assertSame( self::PROFILES, array_map( static function ( array $link ) { return $link['href']; }, $links ), $place );
			$this->assertSame( $rel, array_map( static function ( array $link ) { return $link['rel']; }, $links ), $place );
		}
		$this->settings( array( 'nofollow' => true, 'profile_links' => self::PROFILES ) );
		$links = $this->links( do_shortcode( '[hssb_profile_links]' ), true );
		$this->assertSame( 'me nofollow ' . self::REL, $links['mastodon']['rel'] );
	}

	public function testTheSettingsStoreTheNewNetworks(): void {
		$own = array(
			'xing' => 'https://www.xing.com/social/share/spi?url=%%permalink%%&from=tea',
			'sms'  => 'sms:?&body=Read%20%%permalink%%',
		);
		// A print button shares nothing, so it has neither a template nor a profile.
		$stored = $this->save(
			array(
				'share_templates' => $own + array( 'print' => 'https://example.org/?u=%%permalink%%' ),
				'profile_links'   => self::PROFILES + array( 'print' => 'https://example.org/print' ),
			) + $this->settings()
		);
		$this->assertSame( self::switchedOn( array_keys( self::BUTTONS ) ), $stored['icons'] );
		$this->assertEquals( $own, $stored['share_templates'] );
		$this->assertEquals( self::PROFILES, $stored['profile_links'] );
		$this->visitThePost();
		$url = rawurlencode( get_permalink( $this->postId ) );
		$links = $this->links( do_shortcode( '[zm_sh_btn icons="xing,sms"]' ) );
		$this->assertSame( array( "https://www.xing.com/social/share/spi?url={$url}&from=tea", "sms:?&body=Read%20{$url}" ), array_column( $links, 'href' ) );

		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		update_option( 'zm_shbt_fld', array( 'icons' => array( 'facebook' => '1' ) ) );
		$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $file ) ) )['success'] );
		$this->assertEquals( $stored, get_option( 'zm_shbt_fld' ) );
	}

	public function testTheNewNetworksAreOffUntilSomeoneChoosesThem(): void {
		delete_option( 'zm_shbt_fld' );
		$this->assertSame( array(), array_intersect_key( LegacyApi::plugin()->settings()->load()->networkStates(), self::BUTTONS ) );
		foreach ( array( false, '0', 'off', 'maybe', array( 'on' ) ) as $value ) {
			$this->settings( array( 'icons' => array( 'facebook' => '1' ) + array_fill_keys( array_keys( self::BUTTONS ), $value ) ) );
			$this->visitThePost();
			$this->assertSame( array( 'facebook' ), array_keys( $this->links( LegacyApi::plugin()->frontend()->filterContent( 'Words' ) ) ), wp_json_encode( $value ) );
		}
	}

	/**
	 * What the script of the settings screen gets from this plugin.
	 */
	private function settingsScreen( $plugin ) {
		set_current_screen( 'settings_page_zm_shbt_opt' );
		$plugin->admin()->enqueueAssets( 'settings_page_zm_shbt_opt' );
		$scripts = '';
		foreach ( wp_scripts()->registered as $script ) {
			$scripts .= isset( $script->extra['data'] ) ? $script->extra['data'] . "\n" : '';
		}
		set_current_screen( 'front' );
		$this->assertGreaterThan( 0, preg_match_all( '/^var zm_sh_react_settings = (.*);$/m', $scripts, $found ) );

		return json_decode( end( $found[1] ), true );
	}

	public function testTheSettingsScreenKnowsWhatEachButtonDoes(): void {
		$screen = $this->settingsScreen( LegacyApi::plugin() );
		$others = array( 'copy' => 'copy', 'print' => 'print', 'native' => 'native', 'sms' => 'message' );
		$this->assertCount( 5, $screen['iconsets'] );
		foreach ( $screen['iconsets'] as $iconSet ) {
			$kinds = array_column( $iconSet['icons'], 'kind', 'id' );
			$this->assertSame( $others, array_diff( $kinds, array( 'share' ) ), $iconSet['id'] );
			$this->assertSame( array( 'Tumblr', 'Hacker News', 'Print', 'Text message' ), array_values( array_intersect_key( array_column( $iconSet['icons'], 'name', 'id' ), array_flip( array( 'tumblr', 'hackernews', 'print', 'sms' ) ) ) ) );
		}
		$this->assertSame( array( 'id' => 'print_page', 'setting' => 'icons.print', 'requires_frontend_js' => true ), $screen['frontend_features']['print_page'] );
	}

	public function testTheSettingsCanTryTheAddressOfATextMessage(): void {
		$sample = rawurlencode( 'Example title & café' ) . '%20' . rawurlencode( 'https://example.com/sample-post/?a=1&b=2' );
		$cases = array(
			array( '', 'sms:?&body=' . $sample, array( 'content_tokens' ) ),
			array( 'sms:?&body=%%title%%%20%%permalink%%', 'sms:?&body=' . $sample, array( 'content_tokens' ) ),
			array( 'tel:%%title%%%20%%permalink%%', 'tel:' . $sample, array( 'content_tokens', 'unusual_scheme' ) ),
		);
		foreach ( $cases as list( $template, $address, $codes ) ) {
			$result = $this->ajax( 'hssb_preview_share_template', array( 'network' => 'sms', 'template' => $template ) );
			$this->assertSame( array( $address, $codes ), array( $result['data']['resolved_url'], array_column( $result['data']['diagnostics'], 'code' ) ), $template );
		}
	}

	/**
	 * The networks of an add-on, with addresses and CSS classes of its own.
	 */
	private static function ownNetworks( array $ids ) {
		$networks = array();
		foreach ( $ids as $id ) {
			$networks[ $id ] = new Network( $id, 'Own ' . $id, 'own-' . $id, 'https://addon.test/' . $id . '?u=%%permalink%%', array( '%%permalink%%' ), false );
		}

		return $networks;
	}

	/**
	 * An icon set in the old form. It brings the address of each network along.
	 */
	private static function oldIconSet( $name, array $ids, $withAddress = true ) {
		$icons = array();
		foreach ( $ids as $id ) {
			$icons[ $id ] = array( 'image' => $id . '.png' ) + ( $withAddress ? array( 'name' => 'Own ' . $id, 'class' => 'own-' . $id, 'url' => 'https://addon.test/' . $id . '?u=%%permalink%%' ) : array() );
		}

		return (object) array( 'id' => $name, 'name' => ucfirst( $name ), 'types' => array( 'square' ), 'icons' => $icons );
	}

	/**
	 * Start the plugin once more, now with an add-on. The test case puts all hooks back at its end.
	 */
	private function startWith( $networks, $iconSets = null, $configure = null ) {
		if ( $networks ) {
			add_filter( ExtensionHooks::NETWORKS, $networks );
		}
		if ( $iconSets ) {
			add_filter( ExtensionHooks::ICON_SETS, $iconSets );
		}
		$running = LegacyApi::plugin();
		$plugin = ( new PluginFactory() )->create( dirname( __DIR__, 2 ), $running->settings(), array(), null, $configure );
		// The running plugin removes what it does not know from the option.
		remove_action( 'admin_init', array( $running->admin(), 'registerSettings' ) );
		remove_all_filters( 'sanitize_option_zm_shbt_fld' );
		foreach ( array( 'zm_sh_save_settings', 'hssb_export_settings', 'hssb_import_settings' ) as $action ) {
			remove_all_actions( 'wp_ajax_' . $action );
		}
		$plugin->admin()->registerHooks();

		return $plugin;
	}

	/**
	 * @return array Name => a function that starts the plugin with an add-on that has these networks.
	 */
	private function addOns( array $ids ) {
		return array(
			'hssb/networks'  => function () use ( $ids ) {
				return $this->startWith(
					static function ( NetworkRegistry $networks ) use ( $ids ) {
						array_map( array( $networks, 'register' ), self::ownNetworks( $ids ) );

						return $networks;
					},
					static function ( IconSetRegistry $iconSets ) use ( $ids ) {
						$iconSets->register( new IconSet( 'community', 'Community', 'style.css', 'preview.png', array( 'square' ), array_fill_keys( $ids, 'icon.png' ) ) );

						return $iconSets;
					}
				);
			},
			'an old icon set' => function () use ( $ids ) {
				return $this->startWith(
					null,
					null,
					static function ( IconSetRegistry $iconSets, NetworkRegistry $networks ) use ( $ids ) {
						( new LegacyIconSetAdapter() )->register( self::oldIconSet( 'community', $ids ), $iconSets, $networks );
					}
				);
			},
		);
	}

	/**
	 * An update must not change the buttons of a site that had them from an add-on.
	 */
	public function testAnAddOnKeepsItsOwnNetworks(): void {
		// The plugin got LINE and Teams in 3.7.0.
		$ids = array_merge( array( 'line', 'teams' ), array_keys( self::BUTTONS ) );
		$order = LegacyApi::plugin()->networks()->ids();
		wp_dequeue_script( self::SCRIPT );
		foreach ( $this->addOns( $ids ) as $way => $start ) {
			$this->settings();
			$plugin = $start();
			$this->assertSame( $order, $plugin->networks()->ids(), $way );
			$this->assertSame( array( 'copy', 'native' ), $plugin->networks()->pageActionIds(), $way );
			$this->visitThePost();
			$url = rawurlencode( get_permalink( $this->postId ) );
			$expected = array();
			foreach ( $ids as $id ) {
				$expected[ 'own-' . $id ] = array( "https://addon.test/{$id}?u={$url}", 'Share on Own ' . $id, '_blank' );
			}
			foreach ( array( 'community', 'flat' ) as $iconSet ) {
				$links = $this->links( $plugin->shortcode()->render( array( 'iconset' => $iconSet, 'icons' => implode( ',', $ids ) ) ) );
				$found = array_map( static function ( array $link ) { return array( $link['href'], $link['aria-label'], $link['target'] ); }, $links );
				$this->assertEquals( $expected, $found, "{$way}, {$iconSet}" );
			}
			$this->assertFalse( wp_script_is( self::SCRIPT ), $way );

			// This print button is a share link with a template, and it can have a profile.
			$fields = array( 'share_templates' => array( 'print' => 'https://addon.test/other?u=%%permalink%%' ), 'profile_links' => array( 'print' => 'https://addon.test/me' ) );
			$stored = $this->save( $fields + $this->settings() );
			$this->assertSame( $fields, array( 'share_templates' => $stored['share_templates'], 'profile_links' => $stored['profile_links'] ), $way );
			$kinds = array_column( $this->settingsScreen( $plugin )['iconsets'], 'icons', 'id' );
			$this->assertSame( array( 'copy' => 'copy', 'native' => 'native' ), array_diff( array_column( $kinds['flat'], 'kind', 'id' ), array( 'share' ) ), $way );
		}
	}

	/**
	 * What belongs to an add-on does not leave the site and is not replaced.
	 */
	public function testAFileLeavesOutTheNetworksThatAnAddOnTook(): void {
		$ids = array( 'line', 'tumblr', 'print' );
		$ways = $this->addOns( $ids ) + array(
			'a registry of its own' => function () use ( $ids ) {
				return $this->startWith(
					static function ( NetworkRegistry $networks ) use ( $ids ) {
						$own = new NetworkRegistry();
						foreach ( array_merge( array_diff_key( array_combine( $networks->ids(), $networks->all() ), array_flip( $ids ) ), self::ownNetworks( $ids ) ) as $network ) {
							$own->register( $network );
						}

						return $own;
					}
				);
			},
		);
		foreach ( $ways as $way => $start ) {
			$this->settings();
			$start();
			$own = array(
				'icons'           => array( 'line' => '1', 'tumblr' => '1' ),
				'share_templates' => array( 'tumblr' => 'https://addon.test/?key=source' ),
				'profile_links'   => array( 'tumblr' => 'https://addon.test/me' ),
			);
			$ours = array( 'icons' => array( 'facebook' => '1', 'xing' => '1' ), 'share_templates' => array( 'xing' => 'https://example.org/?u=%%permalink%%' ) );
			update_option( 'zm_shbt_fld', array_merge_recursive( array( 'title' => 'Source' ), $ours, $own ) );
			$file = $this->ajax( 'hssb_export_settings', array() )['data'];
			$this->assertEquals( $ours, array_intersect_key( $file['settings'], $ours ), $way );
			$this->assertSame( array(), isset( $file['settings']['profile_links'] ) ? $file['settings']['profile_links'] : array(), $way );

			$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => '{"plugin":"html-social-share-buttons","settings":{"title":"Other","icons":{"x":"1","tumblr":"1","print":"1"}}}' ) )['success'], $way );
			$stored = get_option( 'zm_shbt_fld' );
			$this->assertEquals( array( 'x' => '1' ) + $own['icons'], $stored['icons'], $way );
			$this->assertSame( array( $own['share_templates'], $own['profile_links'] ), array( $stored['share_templates'], $stored['profile_links'] ), $way );
		}
	}

	/**
	 * An old icon set can also come after the start of the plugin, and it can bring pictures only.
	 */
	public function testAnOldIconSetWithoutAnAddressUsesTheOneOfThePlugin(): void {
		$plugin = $this->startWith( null );
		$running = LegacyApi::plugin();
		LegacyApi::register( $plugin );
		$this->assertTrue( LegacyApi::registerLegacyIconSet( self::oldIconSet( 'pictures-410', array( 'tumblr', 'print', 'sms' ), false ) ) );
		$this->visitThePost();
		$render = function ( $iconSet ) use ( $plugin ) {
			return array_map( static function ( array $link ) { return $link['href']; }, $this->links( $plugin->shortcode()->render( array( 'iconset' => $iconSet, 'icons' => 'tumblr,print,sms' ) ) ) );
		};
		$links = $render( 'pictures-410' );
		$this->assertSame( array( 'tumblr', 'hssb-print', 'sms' ), array_keys( $links ) );
		$this->assertSame( $render( 'flat' ), $links );

		$this->assertTrue( LegacyApi::registerLegacyIconSet( self::oldIconSet( 'late-410', array( 'tumblr', 'facebook' ) ) ) );
		LegacyApi::register( $running );
		$url = rawurlencode( get_permalink( $this->postId ) );
		$this->assertSame( array( 'own-tumblr' => "https://addon.test/tumblr?u={$url}" ), $render( 'late-410' ) );
		// Facebook always belonged to this plugin.
		$this->assertSame( 'https://www.facebook.com/sharer/sharer.php?u=%%permalink%%', $plugin->networks()->get( 'facebook' )->defaultShareTemplate() );
	}

	/**
	 * An icon set for LINE and Teams with a class that this plugin cannot use worked since 3.7.0.
	 */
	public function testAnOldIconSetWithAnUnusableClassStopsNoPage(): void {
		$iconSet = self::oldIconSet( 'capitals', array( 'line', 'xing' ) );
		$iconSet->icons['line']['class'] = 'Own Line';
		$iconSet->icons['xing']['name'] = '';
		$plugin = $this->startWith(
			null,
			null,
			static function ( IconSetRegistry $iconSets, NetworkRegistry $networks ) use ( $iconSet ) {
				( new LegacyIconSetAdapter() )->register( $iconSet, $iconSets, $networks );
			}
		);
		$this->visitThePost();
		$links = $this->links( $plugin->shortcode()->render( array( 'iconset' => 'capitals', 'icons' => 'line,xing' ) ) );
		$this->assertSame( $links, $this->links( do_shortcode( '[zm_sh_btn icons="line,xing"]' ) ) );
		$this->assertSame( array( 'line', 'xing' ), array_keys( $links ) );

		// A network that nobody knows has nothing to fall back on.
		$iconSet->id = 'capitals-again';
		$iconSet->icons = array( 'unknown' => array( 'image' => 'a.png', 'class' => 'Own Class', 'url' => 'https://addon.test/' ) );
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'Network CSS classes must be safe identifiers.' );
		( new LegacyIconSetAdapter() )->register( $iconSet, new IconSetRegistry( $plugin->networks() ), $plugin->networks() );
	}

	/**
	 * An add-on can answer with a list of its own that lacks the networks of a later version.
	 */
	public function testAnAddOnCanLeaveNetworksOut(): void {
		$plugin = $this->startWith(
			static function ( NetworkRegistry $networks ) {
				$own = new NetworkRegistry();
				foreach ( array( 'x', 'facebook' ) as $id ) {
					$own->register( $networks->get( $id ) );
				}

				return $own;
			}
		);
		$this->assertSame( LegacyApi::plugin()->iconSets()->ids(), $plugin->iconSets()->ids() );
		foreach ( $plugin->iconSets()->all() as $iconSet ) {
			$this->assertEqualsCanonicalizing( array( 'x', 'facebook' ), array_keys( $iconSet->iconFiles() ), $iconSet->id() );
		}
		$this->visitThePost();
		$this->assertSame( array( 'facebook', 'twitter' ), array_keys( $this->links( $plugin->shortcode()->render( array( 'icons' => 'facebook,x,xing' ) ) ) ) );
	}

	/**
	 * A text message can carry a quote. XING takes only the address, and paper has no use for a button.
	 */
	public function testATextMessageCanShareAQuote(): void {
		$this->visitThePost();
		$link = $this->links( do_shortcode( '[hssb_share_quote icons="sms"]Tea helps.[/hssb_share_quote]' ) )['sms']['href'];
		$this->assertSame( 'sms:?&body=' . rawurlencode( '“Tea helps.”' ) . '%20' . rawurlencode( get_permalink( $this->postId ) ), $link );

		// The address of Native share has no place for a text, but its script hands the text over.
		$takeText = array();
		foreach ( LegacyApi::plugin()->networks()->all() as $network ) {
			if ( $network->isNativeAction() || false !== strpos( $network->defaultShareTemplate(), '%%title%%' ) ) {
				$takeText[] = $network->id();
			}
		}
		$controls = array_column( $this->elements()['hssb_share_quote']->contractControls(), 'controls' );
		$this->assertEqualsCanonicalizing( $takeText, array_keys( array_column( $controls, 'icons' )[0]['options'] ) );
	}
}
