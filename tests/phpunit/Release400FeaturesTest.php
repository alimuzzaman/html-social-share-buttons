<?php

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
		$this->assertSame( array( 'facebook' ), $this->links( do_shortcode( '[zm_sh_btn icons="youtube,facebook"]' ) )['share'] );
		$this->assertSame( array( 'facebook' ), $this->links( LegacyApi::plugin()->block()->renderShareBlock( array( 'icons' => array( 'youtube', 'facebook' ) ) ) )['share'] );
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
	}

	public function testTheScreensListTheNewNetworksOnlyForProfileLinks(): void {
		$this->save( array( 'profile_links' => self::LINKS ) );
		$plugin = LegacyApi::plugin();
		$share = $plugin->networks()->ids();
		$links = array_keys( self::LINKS );
		$profile = array_merge( array_diff( $share, array( 'copy', 'native', 'mail' ) ), $links, array( 'mail' ) );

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

		// Add-ons call this one.
		$assets = zm_sh_get_builder_iconset_assets();
		$this->assertCount( 6, $assets );
		foreach ( $assets as $id => $iconSet ) {
			$this->assertSame( $share, array_keys( $iconSet['icons'] ), $id );
			$this->assertSame( $links, array_keys( $iconSet['profileIcons'] ), $id );
			$this->assertSame( $iconSet['types'], array_keys( $iconSet['profileIcons']['rss'] ), $id );
		}
	}

	public function testAnExportedFileKeepsTheLinks(): void {
		$this->save( array( 'profile_links' => self::LINKS ) );
		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		update_option( 'zm_shbt_fld', self::SITE );

		$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $file ) ) )['success'] );
		$this->assertSame( self::LINKS, get_option( 'zm_shbt_fld' )['profile_links'] );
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

		$this->assertSame( array( 'youtube', 'tiktok', 'github', 'rss' ), array_values( $iconSets->profileIconIds( $iconSets->get( 'flat' ) ) ) );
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
			'an unknown network'                => array( $facebook, array( 'nobody' => 'nobody.png' ) ),
			'a file in another folder'          => array( $facebook, array( 'youtube' => '../youtube.png' ) ),
			'a name that is no slug'            => array( $facebook, array( 'You Tube' => 'youtube.png' ) ),
		);
	}
}
