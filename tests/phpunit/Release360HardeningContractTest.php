<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\CurrentPostPermalink;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ShareContextFactory;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

final class Release360HardeningContractTest extends WP_UnitTestCase {
	private $originalRequestUri;
	private $originalOption;

	protected function setUp(): void {
		parent::setUp();
		$this->originalRequestUri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : null;
		$this->originalOption = get_option( 'zm_shbt_fld', null );
	}

	protected function tearDown(): void {
		if ( null === $this->originalRequestUri ) {
			unset( $_SERVER['REQUEST_URI'] );
		} else {
			$_SERVER['REQUEST_URI'] = $this->originalRequestUri;
		}
		if ( null === $this->originalOption ) {
			delete_option( 'zm_shbt_fld' );
		} else {
			update_option( 'zm_shbt_fld', $this->originalOption );
		}
		parent::tearDown();
	}

	public function testClassicShareWidgetIsRegisteredInWidgetFactory(): void {
		global $wp_widget_factory;
		$this->assertIsObject( $wp_widget_factory );
		$found = false;
		foreach ( $wp_widget_factory->widgets as $widget ) {
			if ( $widget instanceof ShareWidget ) {
				$found = true;
				break;
			}
		}
		$this->assertTrue( $found, 'ShareWidget must register before wp_widgets_init finishes.' );
	}

	public function testCurrentPostPermalinkPreservesUtf8PercentEncodingOnArchives(): void {
		$_SERVER['REQUEST_URI'] = '/tag/%E6%97%A5%E6%9C%AC/?q=hello%20world';
		$resolved = ( new CurrentPostPermalink() )->resolvePage();
		$this->assertStringContainsString( '/tag/%E6%97%A5%E6%9C%AC/?q=hello%20world', $resolved );
		$this->assertStringContainsString( '/tag/%E6%97%A5%E6%9C%AC/?q=hello%20world', zm_sh_curentPageURL() );
	}

	public function testShareContextDecodesHtmlEntitiesAndStripsTagsFromPostTitles(): void {
		$postId = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => '<em>Tom</em> & Jerry\'s Guide',
			)
		);
		$context = ( new ShareContextFactory() )->create( $postId );
		$this->assertStringNotContainsString( '&#038;', $context->title() );
		$this->assertStringNotContainsString( '&#8217;', $context->title() );
		$this->assertStringNotContainsString( '<em>', $context->title() );
		$this->assertStringContainsString( 'Tom & Jerry', $context->title() );
	}

	public function testManualIntegrationsInheritGlobalNoFollowAndCustomTemplates(): void {
		update_option(
			'zm_shbt_fld',
			array(
				'nofollow'        => true,
				'share_templates' => array(
					'x' => 'https://x.com/intent/tweet?url=%%permalink%%&text=%%title%%&via=hssb',
				),
			)
		);
		$html = zm_sh_shortcode_cb( array( 'icons' => 'x', 'url' => 'https://example.test/post?a=1%26b=2' ) );
		$this->assertStringContainsString( "rel='nofollow noopener noreferrer'", $html );
		$this->assertStringContainsString( 'via=hssb', $html );
		$this->assertStringContainsString( rawurlencode( 'https://example.test/post?a=1%26b=2' ), $html );
	}

	public function testPostTypesMobileBarAndUninstallCodecRoundTrip(): void {
		$defaults = SettingsDefaults::create();
		$settings = new Settings(
			$defaults->title(),
			$defaults->iconSetId(),
			$defaults->defaultIconShape(),
			$defaults->placements(),
			$defaults->placementShapes(),
			$defaults->networkStates(),
			$defaults->shareTemplates(),
			$defaults->excludedContent(),
			false,
			false,
			false,
			false,
			array(),
			array(),
			true,
			true,
			true,
			'minimal',
			false,
			array( 'post', 'product' ),
			'fixed_bottom',
			true
		);
		$codec = new OptionSettingsCodec();
		$encoded = $codec->encode( $settings, array() );
		$decoded = $codec->decode( $encoded );

		$this->assertSame( array( 'post', 'product' ), $decoded->postTypes() );
		$this->assertTrue( $decoded->allowsPostType( 'post' ) );
		$this->assertTrue( $decoded->allowsPostType( 'product' ) );
		$this->assertFalse( $decoded->allowsPostType( 'page' ) );
		$this->assertSame( 'fixed_bottom', $decoded->mobileFloatingStyle() );
		$this->assertTrue( $decoded->deleteDataOnUninstall() );
	}

	public function testFrontendScriptLoaderAddsOptimizerGuardsOnlyToPluginHandles(): void {
		$frontend = LegacyApi::plugin()->frontend();
		$copyTag = $frontend->filterScriptLoaderTag( '<script src="/copy.js"></script>', 'hssb-copy-link' );
		$otherTag = $frontend->filterScriptLoaderTag( '<script src="/other.js"></script>', 'jquery' );

		$this->assertStringContainsString( 'data-cfasync="false"', $copyTag );
		$this->assertStringContainsString( 'data-noptimize="1"', $copyTag );
		$this->assertSame( '<script src="/other.js"></script>', $otherTag );

		$existingCfTag = $frontend->filterScriptLoaderTag( '<script data-cfasync="false" defer src="/copy.js"></script>', 'hssb-copy-link' );
		$this->assertSame( 1, substr_count( $existingCfTag, 'data-cfasync=' ) );
		$this->assertSame( 1, substr_count( $existingCfTag, 'data-noptimize=' ) );
	}

	public function testBrowserDescriptorRejectsUnsafeTemplateSchemes(): void {
		$resolver = new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\HookedShareUrlResolver(
			new \Alimuzzaman\HtmlSocialShareButtons\Application\Rendering\ResolveShareUrl(),
			new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks()
		);
		$network = LegacyApi::plugin()->networks()->get( 'x' );
		$context = new \Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext( 'https://example.test/post/', 'Title' );

		$unsafe = $resolver->browserUrlDescriptor( $network, $context, 'javascript:alert(1)//%%permalink%%' );
		$safe = $resolver->browserUrlDescriptor( $network, $context, 'https://example.test/share?u=%%permalink%%' );

		$this->assertSame( array(), $unsafe );
		$this->assertArrayHasKey( 'template', $safe );
	}

	public function testUninstallStrictOptInProtectsFalseAndMalformedValuesAndCleansOptedInSite(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'html-social-share-buttons/html-social-share.php' );
		}
		$postId = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$uninstallFile = dirname( __DIR__, 2 ) . '/uninstall.php';

		foreach ( array( 'false', '0', 0, false, 'custom-string', array( 'yes' ) ) as $nonOptIn ) {
			update_option( 'zm_shbt_fld', array( 'delete_data_on_uninstall' => $nonOptIn ) );
			update_option( 'widget_html_share_button_widget', array( 2 => array( 'title' => 'Keep' ) ) );
			update_post_meta( $postId, '_zm_sh_disable_share', 'on' );

			foreach ( array( '_hssb_share_title', '_hssb_share_text', '_hssb_share_image' ) as $key ) {
				update_post_meta( $postId, $key, 'https://example.com/keep' );
			}

			include $uninstallFile;

			foreach ( array( '_hssb_share_title', '_hssb_share_text', '_hssb_share_image' ) as $key ) {
				$this->assertSame( 'https://example.com/keep', get_post_meta( $postId, $key, true ) );
			}
			$this->assertNotFalse( get_option( 'zm_shbt_fld', false ), 'Uninstall must not delete data for non-opt-in value.' );
			$this->assertNotFalse( get_option( 'widget_html_share_button_widget', false ) );
			$this->assertSame( 'on', get_post_meta( $postId, '_zm_sh_disable_share', true ) );
		}

		update_option( 'zm_shbt_fld', array( 'delete_data_on_uninstall' => true ) );
		update_option( 'widget_html_share_button_widget', array( 2 => array( 'title' => 'Remove' ) ) );
		update_post_meta( $postId, '_zm_sh_disable_share', 'on' );

		include $uninstallFile;

		$this->assertFalse( get_option( 'zm_shbt_fld', false ) );
		$this->assertFalse( get_option( 'widget_html_share_button_widget', false ) );
		$this->assertSame( '', get_post_meta( $postId, '_zm_sh_disable_share', true ) );
		foreach ( array( '_hssb_share_title', '_hssb_share_text', '_hssb_share_image' ) as $key ) {
			$this->assertFalse( metadata_exists( 'post', $postId, $key ) );
		}
	}

	public function testShareBlockAppliesWrapperAttributesDuringDoBlocks(): void {
		$postId = self::factory()->post->create( array( 'post_status' => 'publish', 'post_title' => 'Wrapper Test' ) );
		$this->go_to( get_permalink( $postId ) );
		$html = do_blocks( '<!-- wp:html-social-share/social-share {"align":"wide","icons":["facebook"]} /-->' );

		$this->assertStringContainsString( 'alignwide', $html );
		$this->assertStringContainsString( 'wp-block-html-social-share-social-share', $html );
	}

	public function testSubdirectoryInstallDoesNotDuplicateHomePathInRequestUrl(): void {
		$filter = static function ( $url, $path ) {
			return 'https://example.test/blog/' . ltrim( (string) $path, '/' );
		};
		add_filter( 'home_url', $filter, 10, 2 );
		try {
			$_SERVER['REQUEST_URI'] = '/blog/tag/news/?page=2';
			$resolved = CurrentPostPermalink::resolveRequestUrl();
		} finally {
			remove_filter( 'home_url', $filter, 10 );
		}

		$this->assertSame( 'https://example.test/blog/tag/news/?page=2', $resolved );
	}
}
