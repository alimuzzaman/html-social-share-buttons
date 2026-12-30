<?php

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginFactory;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyIconSetAdapter;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsSchema;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\BuiltInNetworkProvider;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\ManifestIconSetProvider;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsRequestMapper;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\SettingsRequestSanitizer;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin\IconSetPayloadBuilder;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;

/**
 * @group ajax
 */
final class Release400FeaturesTest extends WP_Ajax_UnitTestCase {
	const SITE = array(
		'title'           => 'Share',
		'iconset'         => 'flat',
		'show_in'         => array( 'show_left' => '1', 'show_after_post' => '1' ),
		'show_left'       => 'square',
		'show_after_post' => 'square',
		'icons'           => array( 'facebook' => '1' ),
	);
	const LINKS = array(
		'instagram' => 'https://www.instagram.com/example/',
		'youtube'   => 'https://www.youtube.com/@example',
		'tiktok'    => 'https://www.tiktok.com/@example',
		'github'    => 'https://github.com/example',
		'rss'       => 'https://example.com/feed/',
	);
	const LABELS = array(
		'instagram' => 'Visit our Instagram profile',
		'youtube'   => 'Visit our YouTube profile',
		'tiktok'    => 'Visit our TikTok profile',
		'github'    => 'Visit our GitHub profile',
		'rss'       => 'Subscribe to our RSS feed',
	);

	protected function setUp(): void {
		parent::setUp();
		$this->_setRole( 'administrator' );
	}

	protected function tearDown(): void {
		$_POST = array();
		$_REQUEST = array();
		foreach ( array( 'zm-sh-social-share-block', 'zm-sh-social-links-block', 'hssb-share-quote-block' ) as $handle ) {
			wp_scripts()->add_data( $handle, 'data', '' );
		}
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function ajax( $action, array $data ) {
		$_POST = wp_slash( $data + array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) ) );
		$_REQUEST = $_POST;
		$this->_last_response = '';
		try {
			$this->_handleAjax( $action );
		} catch ( WPAjaxDieContinueException $exception ) {
			unset( $exception );
		}

		return json_decode( $this->_last_response, true );
	}

	/**
	 * What the settings screen does when someone clicks Save Changes.
	 */
	private function save( array $fields ) {
		$response = $this->ajax( 'zm_sh_save_settings', array( 'settings' => http_build_query( array( 'zm_shbt_fld' => $fields + self::SITE ) ) ) );
		$this->assertTrue( $response['success'] );

		return get_option( 'zm_shbt_fld' );
	}

	/**
	 * The links in a piece of HTML by the first class: address and label of a profile
	 * link, and nothing more than the class of a share button.
	 */
	private function links( $html ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>' );
		$found = array( 'share' => array(), 'profile' => array() );
		foreach ( $document->getElementsByTagName( 'a' ) as $link ) {
			$class = strtok( $link->getAttribute( 'class' ), ' ' );
			if ( 'profile' === $link->getAttribute( 'data-zmshbt-kind' ) ) {
				$found['profile'][ $class ] = array( $link->getAttribute( 'href' ), $link->getAttribute( 'aria-label' ) );
			} else {
				$found['share'][] = $class;
			}
		}

		return $found;
	}

	private function expectedProfiles( array $ids ) {
		$expected = array();
		foreach ( $ids as $id ) {
			$expected[ $id ] = array( self::LINKS[ $id ], self::LABELS[ $id ] );
		}

		return $expected;
	}

	/**
	 * The buttons in the rail and the row that the plugin adds to a post.
	 */
	private function assertThePagePrints( array $share, array $profile ) {
		$this->go_to( get_permalink( self::factory()->post->create() ) );
		the_post();
		$places = array(
			'row'  => apply_filters( 'the_content', 'Body' ),
			'rail' => get_echo( array( LegacyApi::plugin()->frontend(), 'footer' ) ),
		);
		set_current_screen( 'ajax' );
		foreach ( $places as $place => $html ) {
			$this->assertSame( array( 'share' => $share, 'profile' => $profile ), $this->links( $html ), $place );
		}
	}

	/**
	 * What a script of the editor or the settings screen receives.
	 */
	private function sentTo( $variable ) {
		$scripts = '';
		foreach ( wp_scripts()->registered as $script ) {
			$scripts .= isset( $script->extra['data'] ) ? $script->extra['data'] . "\n" : '';
		}
		// A script that gets its data twice holds both. The last one counts.
		$this->assertGreaterThan( 0, preg_match_all( '/^var ' . $variable . ' = (.*);$/m', $scripts, $found ) );

		return json_decode( end( $found[1] ), true );
	}

	public function testASavedLinkShowsBesideTheShareButtons(): void {
		$stored = $this->save( array( 'profile_links' => self::LINKS + array( 'mail' => '', 'facebook' => '' ) ) );

		$this->assertSame( self::LINKS, $stored['profile_links'] );
		$this->assertThePagePrints( array( 'facebook' ), $this->expectedProfiles( array_keys( self::LINKS ) ) );

		// Someone clears one field. The rest stays.
		$stored = $this->save( array( 'profile_links' => array( 'youtube' => '' ) + self::LINKS ) );
		$this->assertSame( array_diff_key( self::LINKS, array( 'youtube' => 1 ) ), $stored['profile_links'] );
		$this->assertThePagePrints( array( 'facebook' ), $this->expectedProfiles( array( 'instagram', 'tiktok', 'github', 'rss' ) ) );

		$this->assertArrayNotHasKey( 'profile_links', $this->save( array( 'profile_links' => array_fill_keys( array_keys( self::LINKS ), '' ) ) ) );
		$this->assertThePagePrints( array( 'facebook' ), array() );
	}

	public function testTheNewLinksStandBehindTheNetworksAndBeforeEmail(): void {
		$this->save(
			array(
				'profile_links' => array( 'mail' => 'mailto:hello@example.com', 'rss' => self::LINKS['rss'], 'teams' => 'https://example.com/teams', 'facebook' => 'https://www.facebook.com/example' ),
			)
		);
		$html = do_shortcode( '[zm_sh_btn icons="facebook"]' );

		$this->assertSame( array( 'facebook', 'teams', 'rss', 'mail' ), array_keys( $this->links( $html )['profile'] ) );
	}

	public function testOnlyASecureAddressIsStored(): void {
		$stored = $this->save(
			array(
				'profile_links' => array(
					'instagram' => 'http://www.instagram.com/example/',
					'youtube'   => 'javascript:alert(1)',
					'tiktok'    => '//www.tiktok.com/@example',
					'github'    => ' https://github.com/example ',
					'rss'       => 'feed://example.com/feed/',
					'unknown'   => 'https://example.com/unknown',
				),
			)
		);

		$this->assertSame( array( 'github' => 'https://github.com/example' ), $stored['profile_links'] );
	}

	public function testANetworkWithoutAShareAddressIsNeverAShareButton(): void {
		$stored = $this->save(
			array(
				'icons'           => array( 'facebook' => '1', 'youtube' => '1' ),
				'share_templates' => array( 'youtube' => 'https://example.com/?u=%%permalink%%' ),
			)
		);
		$this->assertSame( array( 'facebook' => '1' ), $stored['icons'] );
		$this->assertSame( array(), $stored['share_templates'] );

		// Written by hand.
		update_option( 'zm_shbt_fld', array( 'icons' => array( 'youtube' => '1', 'facebook' => '1' ) ) + self::SITE );
		$this->assertThePagePrints( array( 'facebook' ), array() );
		$plugin = LegacyApi::plugin();
		$icons = array( 'youtube', 'facebook' );
		$widget = $plugin->widgets()->update( array( 'icons' => array( 'youtube' => '1', 'facebook' => '1' ) ), array() );
		$places = array(
			'shortcode'   => do_shortcode( '[zm_sh_btn icons="youtube,facebook"]' ),
			'share block' => $plugin->block()->renderShareBlock( array( 'icons' => $icons ) ),
			'quote block' => $plugin->block()->renderShareQuoteBlock( array( 'quote' => 'Ship small', 'icons' => $icons ) ),
			'quote shortcode' => do_shortcode( '[hssb_share_quote icons="youtube,facebook"]Ship small[/hssb_share_quote]' ),
			'WPBakery'    => $plugin->wpBakery()->render( array( 'icons' => 'youtube,facebook' ) ),
			'widget'      => get_echo( array( $plugin->widgets(), 'render' ), array( array(), $widget ) ),
			'function'    => zm_sh_btn( array( 'icons' => array( 'youtube' => '1', 'facebook' => '1' ) ) ),
		);
		foreach ( $places as $place => $html ) {
			$this->assertSame( array( 'facebook' ), $this->links( $html )['share'], $place );
		}
		$this->assertStringNotContainsString( 'youtube', get_echo( array( $plugin->widgets(), 'form' ), array( $widget ) ) );
		$this->assertFalse( $this->ajax( 'hssb_preview_share_template', array( 'network' => 'youtube', 'template' => 'https://example.com/?u=%%permalink%%' ) )['success'] );
	}

	public function testASaveKeepsTheButtonOfAnInactiveAddOn(): void {
		// The add-on had a YouTube button of its own.
		$template = array( 'youtube' => 'https://addon.test/?u=%%permalink%%' );
		update_option( 'zm_shbt_fld', array( 'icons' => array( 'youtube' => '1', 'facebook' => '1' ), 'share_templates' => $template ) + self::SITE );
		$this->assertThePagePrints( array( 'facebook' ), array() );

		$stored = $this->save( array( 'profile_links' => array( 'youtube' => self::LINKS['youtube'] ) ) );

		$this->assertSame( array( 'facebook' => '1', 'youtube' => '1' ), $stored['icons'] );
		$this->assertSame( $template, $stored['share_templates'] );
		$this->assertThePagePrints( array( 'facebook' ), $this->expectedProfiles( array( 'youtube' ) ) );
	}

	public function testTheLinksBlockShowsItsOwnAddresses(): void {
		$this->save( array( 'profile_links' => array( 'github' => self::LINKS['github'] ) ) );
		$block = LegacyApi::plugin()->block();
		$own = array( 'title' => 'Follow us', 'profile_links_mode' => 'custom', 'profile_links' => self::LINKS + array( 'x' => 'http://x.com/no' ) );

		$this->assertSame( $this->expectedProfiles( array_keys( self::LINKS ) ), $this->links( $block->renderSocialLinksBlock( $own ) )['profile'] );
		$this->assertSame( $this->expectedProfiles( array( 'github' ) ), $this->links( $block->renderSocialLinksBlock( array( 'title' => 'Follow us' ) ) )['profile'] );
		$this->assertSame( $this->expectedProfiles( array( 'github' ) ), $this->links( do_shortcode( '[hssb_profile_links]' ) )['profile'] );
	}

	public function testTheOtherPlacesShowTheLinkToo(): void {
		$this->save( array( 'profile_links' => array( 'youtube' => self::LINKS['youtube'] ) ) );
		$plugin = LegacyApi::plugin();
		$expected = array( 'share' => array( 'facebook' ), 'profile' => $this->expectedProfiles( array( 'youtube' ) ) );

		$this->assertSame( $expected, $this->links( $plugin->block()->renderShareBlock( array( 'icons' => array( 'facebook' ) ) ) ), 'block' );
		$this->assertSame( $expected, $this->links( $plugin->wpBakery()->render( array( 'icons' => 'facebook' ) ) ), 'WPBakery' );
		$this->assertSame( $expected, $this->links( get_echo( array( $plugin->widgets(), 'render' ), array( array(), array( 'icons' => array( 'facebook' => '1' ) ) ) ) ), 'widget' );
	}

	public function testTheScreensListTheNewNetworksOnlyForProfileLinks(): void {
		$this->save( array( 'profile_links' => self::LINKS ) );
		$plugin = LegacyApi::plugin();
		$share = $plugin->networks()->ids();
		$links = array_keys( self::LINKS );
		$profile = array_merge( array_diff( $share, array( 'copy', 'print', 'native', 'mail', 'sms' ) ), $links, array( 'mail' ) );

		set_current_screen( 'settings_page_zm_shbt_opt' );
		$plugin->admin()->enqueueAssets( 'settings_page_zm_shbt_opt' );
		$screen = $this->sentTo( 'zm_sh_react_settings' );
		$this->assertSame( $profile, array_column( $screen['profile_networks'], 'id' ) );
		$this->assertSame( array( 'x' => 'X (formerly Twitter)', 'youtube' => 'YouTube' ), array_intersect_key( array_column( $screen['profile_networks'], 'name', 'id' ), array( 'x' => 1, 'youtube' => 1 ) ) );
		$this->assertSame( self::LINKS, $screen['options']['profile_links'] );
		$this->assertSame( $share, array_keys( $screen['share_template_defaults'] ) );
		$this->assertCount( 5, $screen['iconsets'] );
		foreach ( $screen['iconsets'] as $iconSet ) {
			$this->assertSame( $share, array_column( $iconSet['icons'], 'id' ), $iconSet['id'] );
			$this->assertSame( $links, array_column( $iconSet['profile_icons'], 'id' ), $iconSet['id'] );
			$this->assertSame( $iconSet['types'], array_keys( $iconSet['profile_icons'][0]['preview_urls'] ), $iconSet['id'] );
			$this->assertStringEndsWith( '/square/instagram.svg', $iconSet['profile_icons'][0]['preview_url'], $iconSet['id'] );
		}

		$plugin->block()->localizeEditorScripts();
		foreach ( array( 'hssbShareBlock', 'hssbSocialLinksBlock', 'hssbShareQuoteBlock' ) as $variable ) {
			$editor = $this->sentTo( $variable );
			$this->assertSame( $share, array_column( $editor['networks'], 'id' ), $variable );
			$this->assertSame( $profile, array_column( $editor['profileNetworks'], 'id' ), $variable );
			$this->assertSame( self::LINKS, $editor['profileLinks'], $variable );
		}
		// The lists of the widget, Elementor and WPBakery.
		$this->assertSame( $share, array_keys( $this->ajax( 'get_iconset_details', array( 'iconset' => 'flat' ) ) ) );

		// Add-ons call these.
		$this->assertSame( $share, array_keys( $this->ajax( 'get_iconset', array( 'iconsetId' => 'flat' ) )['icons'] ) );
		$this->assertSame( $share, array_keys( zm_sh_get_default_share_templates() ) );
		$assets = zm_sh_get_builder_iconset_assets();
		$this->assertCount( 6, $assets );
		foreach ( $assets as $id => $iconSet ) {
			$this->assertSame( $share, array_keys( $iconSet['icons'] ), $id );
			$this->assertSame( $links, array_keys( $iconSet['profileIcons'] ), $id );
			$this->assertSame( $iconSet['types'], array_keys( $iconSet['profileIcons']['rss'] ), $id );
		}
	}

	/**
	 * @dataProvider linksBlocks
	 */
	public function testThePageLoadsTheIconSetOfTheLinksBlockInItsHead( array $saved, $attributes ): void {
		$this->save( array( 'show_in' => array(), 'profile_links' => $saved ) );
		set_current_screen( 'front' );
		$post = self::factory()->post->create( array( 'post_content' => wp_slash( '<!-- wp:html-social-share/social-links ' . $attributes . '/-->' ) ) );
		$this->go_to( get_permalink( $post ) );
		hssb_test_start_page_view();

		LegacyApi::plugin()->frontend()->enqueueHeadStyles();

		$this->assertTrue( wp_style_is( 'social-share-flat', 'enqueued' ) );
		wp_dequeue_style( 'social-share-flat' );
	}

	public function linksBlocks(): array {
		return array(
			'the address of the settings' => array( array( 'youtube' => self::LINKS['youtube'] ), '' ),
			'its own address'             => array( array(), '{"profile_links_mode":"custom","profile_links":{"youtube":"https://www.youtube.com/@example"}} ' ),
		);
	}

	public function testAnExportedFileKeepsTheLinks(): void {
		$this->save( array( 'profile_links' => self::LINKS ) );
		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		update_option( 'zm_shbt_fld', self::SITE );

		$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $file ) ) )['success'] );
		$this->assertSame( self::LINKS, get_option( 'zm_shbt_fld' )['profile_links'] );
	}

	/**
	 * Start the plugin once more, now with an add-on, and let it answer the settings
	 * screen. The test case puts all hooks back at its end.
	 */
	private function startWith( callable $networks, $iconSets = null, $configure = null ) {
		add_filter( ExtensionHooks::NETWORKS, $networks );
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

	private function settingsScreen( $plugin ) {
		set_current_screen( 'settings_page_zm_shbt_opt' );
		$plugin->admin()->enqueueAssets( 'settings_page_zm_shbt_opt' );

		return $this->sentTo( 'zm_sh_react_settings' );
	}

	/**
	 * This is how an add-on changes the order or the name of a network.
	 */
	private static function copyOf( NetworkRegistry $networks ) {
		$own = new NetworkRegistry();
		foreach ( array_reverse( $networks->all() ) as $network ) {
			$own->register( $network );
		}

		return $own;
	}

	/**
	 * The networks with an address field on the settings screen and in the blocks.
	 */
	private function assertAddressFields( array $names, $plugin ): void {
		$this->assertSame( $names, array_column( $this->settingsScreen( $plugin )['profile_networks'], 'name', 'id' ) );
		$plugin->block()->localizeEditorScripts();
		$this->assertSame( array_keys( $names ), array_column( $this->sentTo( 'hssbSocialLinksBlock' )['profileNetworks'], 'id' ) );
	}

	public function testAnAddOnCanAnswerWithItsOwnListOfNetworks(): void {
		$before = $this->save( array( 'profile_links' => array( 'facebook' => 'https://www.facebook.com/example' ) + self::LINKS ) );
		$running = LegacyApi::plugin();
		$row = $running->shortcode()->render( array( 'icons' => 'mail,facebook,x' ) );

		$plugin = $this->startWith(
			static function ( NetworkRegistry $networks ) {
				return self::copyOf( $networks );
			}
		);

		$this->assertSame( array_reverse( $running->networks()->ids() ), $plugin->networks()->ids() );
		$this->assertSame( $running->iconSets()->ids(), $plugin->iconSets()->ids() );
		$shown = $this->links( $plugin->shortcode()->render( array( 'icons' => 'mail,facebook,x' ) ) );
		$this->assertSame( $this->links( $row )['share'], $shown['share'] );
		$this->assertSame( array( 'facebook' ), array_keys( $shown['profile'] ) );

		// Its settings screen has no field for the other addresses, so a save keeps them.
		$stored = $this->save( array( 'profile_links' => array( 'facebook' => 'https://www.facebook.com/other' ) ) );
		$this->assertEquals( array( 'facebook' => 'https://www.facebook.com/other' ) + $before['profile_links'], $stored['profile_links'] );

		// So does a settings file, its own and the one of another site.
		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		$this->assertSame( array( 'facebook' => 'https://www.facebook.com/other' ), $file['settings']['profile_links'] );
		$other = $file;
		$other['settings']['profile_links'] = array( 'facebook' => 'https://www.facebook.com/third', 'rss' => 'https://example.org/feed/' );
		foreach ( array( $file, $other ) as $imported ) {
			$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $imported ) ) )['success'] );
			$this->assertEquals( array( 'facebook' => $imported['settings']['profile_links']['facebook'] ) + $before['profile_links'], get_option( 'zm_shbt_fld' )['profile_links'] );
		}
	}

	/**
	 * An add-on that changes the order of the icon sets needs a registry of its own, and
	 * that one needs a list of networks. In 3.9.4 a copy did for it.
	 *
	 * @dataProvider copiedLists
	 */
	public function testAnAddOnCanRegisterTheIconSetsAgain( $copyForTheButtons, array $known ): void {
		$this->save( array( 'profile_links' => self::LINKS ) );
		$given = null;
		$plugin = $this->startWith(
			static function ( NetworkRegistry $networks ) use ( &$given, $copyForTheButtons ) {
				$given = $networks;

				return $copyForTheButtons ? self::copyOf( $networks ) : $networks;
			},
			static function ( IconSetRegistry $iconSets ) use ( &$given, $copyForTheButtons ) {
				$own = new IconSetRegistry( $copyForTheButtons ? $given : self::copyOf( $given ) );
				foreach ( array_reverse( $iconSets->all() ) as $iconSet ) {
					$own->register( $iconSet );
				}

				return $own;
			}
		);

		$this->assertSame( array_reverse( LegacyApi::plugin()->iconSets()->ids() ), $plugin->iconSets()->ids() );
		$this->assertSame(
			array( 'share' => array( 'facebook' ), 'profile' => $this->expectedProfiles( $known ) ),
			$this->links( $plugin->shortcode()->render( array( 'iconset' => 'flat', 'icons' => 'facebook' ) ) )
		);
		// The screens agree with the page about the icons.
		$icons = array_column( $this->settingsScreen( $plugin )['iconsets'], 'profile_icons', 'id' );
		$this->assertSame( $known, array_column( $icons['flat'], 'id' ) );
		$this->assertSame( $known, array_keys( $plugin->block()->builderIconSetAssets()['flat']['profileIcons'] ) );
	}

	public function copiedLists(): array {
		return array(
			'a copy for the icon sets' => array( false, array_keys( self::LINKS ) ),
			'a copy for the buttons'   => array( true, array() ),
		);
	}

	/**
	 * An icon set in the old form, which brings its networks along.
	 */
	private static function oldIconSet( $name, array $ids ) {
		$icons = array();
		foreach ( $ids as $id ) {
			$icons[ $id ] = array( 'name' => ucfirst( $id ), 'class' => $id, 'image' => $id . '.png', 'url' => 'https://addon.test/?u=%%permalink%%' );
		}

		return (object) array( 'id' => $name, 'name' => ucfirst( $name ), 'types' => array( 'square' ), 'icons' => $icons );
	}

	private function startWithAnOldIconSet( array $ids ) {
		return $this->startWith(
			static function ( NetworkRegistry $networks ) {
				return $networks;
			},
			null,
			static function ( IconSetRegistry $iconSets, NetworkRegistry $networks ) use ( $ids ) {
				( new LegacyIconSetAdapter() )->register( self::oldIconSet( 'community', $ids ), $iconSets, $networks );
			}
		);
	}

	/**
	 * An old add-on can also wait until the plugin is there. Its set is then as late as
	 * this one, on every request.
	 */
	private function startBeforeAnOldIconSet( $id ) {
		$plugin = $this->startWithAnOldIconSet( array( 'facebook' ) );
		$running = LegacyApi::plugin();
		LegacyApi::register( $plugin );
		$this->assertNotFalse( ( new zm_sh_iconset() )->add_iconset( self::oldIconSet( 'late-' . $id, array( $id ) ) ) );
		LegacyApi::register( $running );
		$this->assertTrue( $plugin->networks()->has( $id ) );
		$this->assertTrue( $plugin->iconSets()->has( 'late-' . $id ) );

		return $plugin;
	}

	/**
	 * An add-on with three share networks: two have an ID of this plugin.
	 */
	private function startWithAnAddOn() {
		return $this->startWith(
			static function ( NetworkRegistry $networks ) {
				foreach ( array( 'youtube' => 'Tube', 'rss' => 'Reader', 'myspace' => 'Myspace' ) as $id => $name ) {
					$networks->register( new Network( $id, $name, $id, 'https://addon.test/?u=%%permalink%%', array( '%%permalink%%' ), false ) );
				}

				return $networks;
			},
			static function ( IconSetRegistry $iconSets ) {
				$icons = array( 'facebook' => 'facebook.png', 'youtube' => 'tube.png', 'rss' => 'reader.png', 'myspace' => 'myspace.png' );
				$iconSets->register( new IconSet( 'community', 'Community', 'style.css', 'preview.png', array( 'square' ), $icons ) );

				return $iconSets;
			}
		);
	}

	public function testTheNetworkOfAnAddOnHasAnAddressField(): void {
		$plugin = $this->startWithAnAddOn();
		$names = array(
			'instagram' => 'Instagram',
			'tiktok'    => 'TikTok',
			'github'    => 'GitHub',
			'youtube'   => 'YouTube',
			'rss'       => 'RSS',
			'myspace'   => 'Myspace',
		);
		$known = array( 'facebook', 'x', 'linkedin', 'pinterest', 'telegram', 'bluesky', 'whatsapp', 'reddit', 'threads', 'mastodon', 'line', 'teams', 'tumblr', 'flipboard', 'hackernews', 'xing' );
		$this->assertAddressFields( array_diff_key( $this->namesOf( $known ), $names ) + array_slice( $names, 0, 3 ) + array( 'mail' => 'Email' ) + $names, $plugin );

		$links = array(
			'youtube' => 'https://addon.test/tube',
			'rss'     => 'https://addon.test/reader',
			'myspace' => 'https://addon.test/myspace',
		);
		$stored = $this->save( array( 'iconset' => 'community', 'profile_links' => $links ) );

		$this->assertEquals( $links, $stored['profile_links'] );
		$this->assertSame(
			array(
				'youtube' => array( $links['youtube'], 'Visit our Tube profile' ),
				'rss'     => array( $links['rss'], 'Visit our Reader profile' ),
				'myspace' => array( $links['myspace'], 'Visit our Myspace profile' ),
			),
			$this->links( $plugin->shortcode()->render( array( 'iconset' => 'community', 'icons' => 'facebook' ) ) )['profile']
		);

		// A set of this plugin has no icon for the share network of an add-on.
		$assets = $plugin->block()->builderIconSetAssets();
		$this->assertSame( array( 'instagram', 'tiktok', 'github' ), array_keys( $assets['flat']['profileIcons'] ) );
		$this->assertSame( array( 'facebook', 'youtube', 'rss', 'myspace' ), array_keys( $assets['community']['icons'] ) );
		$this->assertSame( array(), $assets['community']['profileIcons'] );
	}

	private function namesOf( array $ids ) {
		$names = array();
		foreach ( $ids as $id ) {
			$names[ $id ] = 'x' === $id ? 'X (formerly Twitter)' : LegacyApi::plugin()->networks()->get( $id )->label();
		}

		return $names;
	}

	/**
	 * @testWith [false]
	 *           [true]
	 */
	public function testASettingsFileLeavesTheAddressesOfAnAddOnAlone( $oldIconSet ): void {
		$this->save( array( 'profile_links' => self::LINKS ) );
		$other = $this->ajax( 'hssb_export_settings', array() )['data'];
		$this->assertSame( self::LINKS, $other['settings']['profile_links'] );

		$plugin = $oldIconSet ? $this->startWithAnOldIconSet( array( 'facebook', 'youtube', 'rss', 'myspace' ) ) : $this->startWithAnAddOn();
		$this->assertSame( array( 'instagram', 'tiktok', 'github' ), $plugin->networks()->profileOnlyIds() );
		$own = array( 'youtube' => 'https://addon.test/tube', 'rss' => 'https://addon.test/reader', 'myspace' => 'https://addon.test/myspace' );
		$this->save( array( 'profile_links' => array( 'github' => 'https://github.com/other', 'facebook' => 'https://www.facebook.com/other' ) + $own ) );

		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		$this->assertEquals( array( 'github' => 'https://github.com/other', 'facebook' => 'https://www.facebook.com/other' ), $file['settings']['profile_links'] );

		// The file of another site, and one of a version that did not know these networks.
		$older = $other;
		$older['settings']['profile_links'] = array( 'facebook' => 'https://www.facebook.com/older' );
		foreach ( array( array( $other, array_diff_key( self::LINKS, $own ) ), array( $older, $older['settings']['profile_links'] ) ) as list( $imported, $expected ) ) {
			$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $imported ) ) )['success'] );
			$this->assertEquals( $expected + $own, get_option( 'zm_shbt_fld' )['profile_links'] );
		}
	}

	public function testTheOldNameOfXHasNoAddressFieldOfItsOwn(): void {
		$plugin = $this->startWithAnOldIconSet( array( 'facebook', 'twitter', 'myspace' ) );

		$this->assertTrue( $plugin->networks()->has( 'twitter' ) );
		$fields = array_keys( $plugin->networks()->forProfileLinks() );
		$this->assertSame( array( 'mail', 'myspace' ), array_slice( $fields, -2 ) );
		$this->assertContains( 'x', $fields );
		$this->assertAddressFields( $this->namesOf( array_slice( $fields, 0, 16 ) ) + array_combine( array_keys( self::LINKS ), array( 'Instagram', 'YouTube', 'TikTok', 'GitHub', 'RSS' ) ) + array( 'mail' => 'Email', 'myspace' => 'Myspace' ), $plugin );

		// The old set has no icon for X, so the link shows with the sets of this plugin only.
		$links = array( 'x' => 'https://x.com/example', 'myspace' => 'https://myspace.com/example' );
		$this->assertEquals( $links, $this->save( array( 'profile_links' => $links ) )['profile_links'] );
		foreach ( array( 'flat' => 'x', 'community' => 'myspace' ) as $iconSet => $id ) {
			$shown = $this->links( $plugin->shortcode()->render( array( 'iconset' => $iconSet, 'icons' => 'facebook' ) ) )['profile'];
			$this->assertSame( array( $links[ $id ] ), array_column( $shown, 0 ), $iconSet );
		}
		$icons = $plugin->block()->builderIconSetAssets()['community'];
		$this->assertArrayNotHasKey( 'x', $icons['icons'] + $icons['profileIcons'] );
	}

	/**
	 * An add-on can name networks without a share button too, also the old one of X.
	 */
	public function testAnAddOnCanBringItsOwnProfileNetworks(): void {
		$plugin = $this->startWith(
			static function ( NetworkRegistry $networks ) {
				foreach ( array( 'twitter', 'twitch' ) as $id ) {
					$networks->register( new Network( $id, ucfirst( $id ), $id, '', array(), false, Network::KIND_PROFILE ) );
				}

				return $networks;
			},
			static function ( IconSetRegistry $iconSets ) {
				$icons = array( 'twitter' => 'twitter.png', 'twitch' => 'twitch.png', 'github' => 'github.png' );
				$iconSets->register( new IconSet( 'community', 'Community', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'facebook.png' ), '', $icons ) );

				return $iconSets;
			}
		);

		$screen = $this->settingsScreen( $plugin );
		$fields = array_column( $screen['profile_networks'], 'id' );
		$this->assertContains( 'twitch', $fields );
		$this->assertNotContains( 'twitter', $fields );
		$icons = array_column( $screen['iconsets'], 'profile_icons', 'id' );
		$this->assertSame( array( 'twitch', 'github' ), array_column( $icons['community'], 'id' ) );
		$this->assertSame( array( 'twitch', 'github' ), array_keys( $plugin->block()->builderIconSetAssets()['community']['profileIcons'] ) );

		// The address is stored, and a settings file does not touch it.
		$links = array( 'github' => 'https://github.com/example', 'twitch' => 'https://www.twitch.tv/example' );
		$this->assertEquals( $links, $this->save( array( 'profile_links' => $links ) )['profile_links'] );
		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		$this->assertSame( array( 'github' => $links['github'] ), $file['settings']['profile_links'] );
		$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $file ) ) )['success'] );
		$this->assertEquals( $links, get_option( 'zm_shbt_fld' )['profile_links'] );
	}

	/**
	 * The settings know only the networks from the start.
	 */
	public function testANetworkThatComesLateHasNoFieldWithoutASave(): void {
		$plugin = $this->startBeforeAnOldIconSet( 'myspace' );

		$fields = array_keys( LegacyApi::plugin()->networks()->forProfileLinks() );
		$this->assertSame( $fields, array_column( $this->settingsScreen( $plugin )['profile_networks'], 'id' ) );
	}

	public function testASettingsFileLeavesTheAddressOfALateAddOnAlone(): void {
		$this->save( array( 'profile_links' => self::LINKS ) );
		$this->startBeforeAnOldIconSet( 'youtube' );

		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		$this->assertSame( array_diff_key( self::LINKS, array( 'youtube' => '' ) ), $file['settings']['profile_links'] );
		$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $file ) ) )['success'] );
		$this->assertEquals( self::LINKS, get_option( 'zm_shbt_fld' )['profile_links'] );
	}

	/**
	 * What a page prints with these registries.
	 */
	private function render( NetworkRegistry $networks, IconSetRegistry $iconSets, $iconSet ) {
		$assets = new IconSetAssetResolver( dirname( __DIR__, 2 ), 'https://example.test' );
		$options = array(
			'iconset'       => $iconSet,
			'icons'         => array( 'facebook' => 1, 'instagram' => 1 ),
			'profile_links' => array( 'instagram' => self::LINKS['instagram'] ),
		);

		return $this->links( ( new RenderFacade( $networks, $iconSets, $assets, new ExtensionHooks() ) )->render( $options )->html() );
	}

	/**
	 * @dataProvider addOns
	 */
	public function testAnAddOnKeepsItsOwnInstagramButton( callable $register ): void {
		$networks = ( new BuiltInNetworkProvider() )->createRegistry();
		$share = $networks->ids();
		$iconSets = ( new ManifestIconSetProvider( dirname( __DIR__, 2 ) . '/resources/iconsets' ) )->createRegistry( $networks );
		$this->assertFalse( $networks->has( 'instagram' ) );
		$this->assertSame( array_keys( self::LINKS ), $networks->profileOnlyIds() );

		$register( $networks, $iconSets );

		// The button stands behind the others and its set is the only one with an icon, as before.
		$this->assertSame( array_merge( $share, array( 'instagram' ) ), $networks->ids() );
		$this->assertSame( 'https://addon.test/?u=%%permalink%%', $networks->get( 'instagram' )->defaultShareTemplate() );
		$this->assertSame( array( 'youtube', 'tiktok', 'github', 'rss' ), $networks->profileOnlyIds() );
		$this->assertSame(
			array( 'share' => array( 'facebook', 'insta' ), 'profile' => array( 'insta' => array( self::LINKS['instagram'], 'Visit our Insta profile' ) ) ),
			$this->render( $networks, $iconSets, 'community' )
		);
		$this->assertSame( array( 'share' => array( 'facebook' ), 'profile' => array() ), $this->render( $networks, $iconSets, 'flat' ) );

		$assets = new IconSetAssetResolver( dirname( __DIR__, 2 ), 'https://example.test' );
		$payload = array_column( ( new IconSetPayloadBuilder( $iconSets, $networks, $assets ) )->settingsPayload(), null, 'id' );
		$this->assertSame( array( 'facebook', 'instagram' ), array_column( $payload['community']['icons'], 'id' ) );
		$this->assertSame( array(), $payload['community']['profile_icons'] );
		$this->assertSame( array( 'youtube', 'tiktok', 'github', 'rss' ), array_column( $payload['flat']['profile_icons'], 'id' ) );
	}

	public function addOns(): array {
		return array(
			'through hssb/networks'  => array(
				static function ( NetworkRegistry $networks, IconSetRegistry $iconSets ) {
					$networks->register( new Network( 'instagram', 'Insta', 'insta', 'https://addon.test/?u=%%permalink%%', array( '%%permalink%%' ), false ) );
					$iconSets->register( new IconSet( 'community', 'Community', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'facebook.png', 'instagram' => 'insta.png' ) ) );
				},
			),
			'through an old icon set' => array(
				static function ( NetworkRegistry $networks, IconSetRegistry $iconSets ) {
					( new LegacyIconSetAdapter() )->register(
						(object) array(
							'id'    => 'community',
							'types' => array( 'square' ),
							'icons' => array(
								'facebook'  => array( 'image' => 'facebook.png' ),
								'instagram' => array( 'name' => 'Insta', 'class' => 'insta', 'image' => 'insta.png', 'url' => 'https://addon.test/?u=%%permalink%%' ),
							),
						),
						$iconSets,
						$networks
					);
				},
			),
		);
	}

	public function testTheSettingsStoreTheLinkOfAnAddOn(): void {
		$networks = ( new BuiltInNetworkProvider() )->createRegistry();
		$networks->register( new Network( 'twitch', 'Twitch', 'twitch', '', array(), false, Network::KIND_PROFILE ) );
		$mapper = new OptionSettingsRequestMapper( $networks->ids(), $networks->profileOnlyIds() );
		$sanitizer = new SettingsRequestSanitizer( new SettingsSchema( $networks->ids(), array( 'flat' ), array( 'square' ) ), $networks->profileOnlyIds() );
		$old = array( 'twitch' => 'https://www.twitch.tv/old', 'rss' => 'https://example.com/old/', 'inactive' => 'https://example.com/inactive' );

		foreach ( array( 'https://www.twitch.tv/example', '' ) as $address ) {
			$input = array( 'profile_links' => array( 'twitch' => $address, 'rss' => self::LINKS['rss'] ) );
			$settings = $sanitizer->sanitize( $mapper->toCanonical( $input ) );

			// The address of an add-on that is off now stays.
			$this->assertEquals(
				array_filter( $input['profile_links'] ) + array( 'inactive' => $old['inactive'] ),
				$mapper->toStoredReplacement( $settings, $input, array( 'profile_links' => $old ) )['profile_links']
			);
		}
	}

	public function testAnIconSetWithoutTheIconLeavesTheLinkOut(): void {
		$networks = ( new BuiltInNetworkProvider() )->createRegistry();
		$iconSets = ( new ManifestIconSetProvider( dirname( __DIR__, 2 ) . '/resources/iconsets' ) )->createRegistry( $networks );
		$iconSets->register( new IconSet( 'community', 'Community', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'facebook.png' ) ) );
		$iconSets->register( new IconSet( 'complete', 'Complete', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'facebook.png' ), '', array( 'instagram' => 'instagram.png' ) ) );

		$this->assertSame( array(), $this->render( $networks, $iconSets, 'community' )['profile'] );
		$this->assertSame( $this->expectedProfiles( array( 'instagram' ) ), $this->render( $networks, $iconSets, 'complete' )['profile'] );
	}

	/**
	 * @dataProvider wrongIconSets
	 */
	public function testAnIconSetNamesAProfileIconWhereItBelongs( array $icons, array $profileIcons ): void {
		$iconSets = new IconSetRegistry( ( new BuiltInNetworkProvider() )->createRegistry() );

		$this->expectException( InvalidArgumentException::class );
		$iconSets->register( new IconSet( 'community', 'Community', 'style.css', 'preview.png', array( 'square' ), $icons, '', $profileIcons ) );
	}

	public function wrongIconSets(): array {
		$facebook = array( 'facebook' => 'facebook.png' );

		return array(
			'a share icon of a profile network' => array( $facebook + array( 'youtube' => 'youtube.png' ), array() ),
			'a file in another folder'          => array( $facebook, array( 'youtube' => '../youtube.png' ) ),
			'a name that is no slug'            => array( $facebook, array( 'You Tube' => 'youtube.png' ) ),
		);
	}
}
