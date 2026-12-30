<?php

use Alimuzzaman\HtmlSocialShareButtons\Application\Rendering\BuildShareButtons;
use Alimuzzaman\HtmlSocialShareButtons\Application\Rendering\ResolveShareUrl;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderPlacement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderRequest;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\CampaignTags;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\HookedShareUrlResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

// The classes in it that stand in for Elementor.
require_once __DIR__ . '/ElementorStorageContractTest.php';

final class Release393FeaturesTest extends WP_UnitTestCase {
	const NAME = 'Müsli & 50 % off';
	const ENCODED_NAME = 'M%C3%BCsli%20%26%2050%20%25%20off';
	const WITHOUT_TAGS = array( 'copy', 'print', 'native' );
	const SITE = array(
		'iconset'          => 'flat',
		'show_in'          => array( 'show_left' => '1', 'show_right' => '1', 'show_before_post' => '1', 'show_after_post' => '1' ),
		'show_left'        => 'square',
		'show_right'       => 'square',
		'show_before_post' => 'square',
		'show_after_post'  => 'square',
		'profile_links'    => array( 'mail' => 'mailto:hello@example.org' ),
	);

	private $postId;

	protected function setUp(): void {
		parent::setUp();
		// Another test registers the shortcode with a renderer that has no settings.
		LegacyApi::plugin()->service( 'shortcode' )->registerHooks();
		$this->postId = self::factory()->post->create( array( 'post_title' => 'Oats' ) );
	}

	protected function tearDown(): void {
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function networks() {
		return LegacyApi::plugin()->networks()->ids();
	}

	private function configure( array $settings ) {
		update_option( 'zm_shbt_fld', $settings + self::SITE + array( 'icons' => array_fill_keys( $this->networks(), '1' ) ) );
	}

	private function rails() {
		return get_echo( array( LegacyApi::plugin()->frontend(), 'footer' ) );
	}

	/**
	 * What the page of the post prints at each place.
	 */
	private function places() {
		$plugin = LegacyApi::plugin();
		$ids = $this->networks();
		$list = implode( ',', $ids );
		$this->go_to( get_permalink( $this->postId ) );
		the_post();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		ob_start();
		$widget->widget( array(), array( 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array_fill_keys( $ids, '1' ) ) );
		$sidebar = (string) ob_get_clean();
		$elementor = new class() {
			public $elements = array();

			public function register( $element ) {
				$this->elements[ $element->get_name() ] = $element;
			}
		};
		$plugin->elementor()->registerWidget( $elementor );

		return array(
			'rows'        => apply_filters( 'the_content', 'Body' ),
			'rails'       => $this->rails(),
			'share block' => do_blocks( '<!-- wp:html-social-share/social-share ' . wp_json_encode( array( 'icons' => $ids ) ) . ' /-->' ),
			'quote block' => do_blocks( '<!-- wp:html-social-share/share-quote ' . wp_json_encode( array( 'icons' => $ids, 'quote' => 'Ship small' ) ) . ' /-->' ),
			'shortcode'   => do_shortcode( "[zm_sh_btn iconset=\"flat\" icons=\"{$list}\"]" ),
			'quote shortcode' => do_shortcode( "[hssb_share_quote icons=\"{$list}\"]Ship small[/hssb_share_quote]" ),
			'placeholder' => do_shortcode( "[zm_sh_btn iconset=\"flat\" icons=\"{$list}\" url=\"%%permalink%%\"]" ),
			'WPBakery'    => $plugin->wpBakery()->render( array( 'iconset' => 'flat', 'icons' => $list ) ),
			'Elementor'   => $elementor->elements['zm_social_share']->contractRender( array( 'iconset' => 'flat', 'icons' => $ids ) ),
			'Elementor quote' => $elementor->elements['hssb_share_quote']->contractRender( array( 'quote' => 'Ship small', 'icons' => $ids ) ),
			'widget'      => $sidebar,
			'PHP'         => zm_sh_btn( array( 'class' => 'in_php_function', 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => $ids ) ),
		);
	}

	/**
	 * The share buttons in a piece of HTML, as network => elements.
	 */
	private function buttons( $html ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
		$buttons = array();
		foreach ( $document->getElementsByTagName( '*' ) as $node ) {
			if ( ! $node->hasAttribute( 'data-hssb-native-share' ) && ( 'a' !== $node->tagName || $node->hasAttribute( 'data-zmshbt-kind' ) ) ) {
				continue;
			}
			$class = $node->getAttribute( 'class' );
			$ids = array( 'twitter' => 'x', 'hssb-print' => 'print' );
			$buttons[ isset( $ids[ $class ] ) ? $ids[ $class ] : $class ][] = $node;
		}
		ksort( $buttons );

		return $buttons;
	}

	/**
	 * The addresses that each network gets, each one once.
	 */
	private function shared( $html ) {
		$shared = array();
		foreach ( $this->buttons( $html ) as $id => $nodes ) {
			foreach ( $nodes as $node ) {
				$link = $node->getAttribute( 'native' === $id ? 'data-hssb-native-url' : 'href' );
				if ( ! in_array( $id, self::WITHOUT_TAGS, true ) ) {
					// In a share link the address is encoded, so it ends where the next argument starts.
					$this->assertSame( 1, preg_match( '/' . preg_quote( rawurlencode( home_url() ), '/' ) . '[^&]*/', $link, $found ), $link );
					$link = rawurldecode( $found[0] );
				}
				$shared[ $id ][ $link ] = $link;
			}
		}

		return array_map( 'array_values', $shared );
	}

	private function tags( $id ) {
		if ( in_array( $id, self::WITHOUT_TAGS, true ) ) {
			return '';
		}
		$mediums = array( 'mail' => 'email', 'sms' => 'sms' );

		return 'utm_source=' . $id . '&utm_medium=' . ( isset( $mediums[ $id ] ) ? $mediums[ $id ] : 'social' ) . '&utm_campaign=' . self::ENCODED_NAME;
	}

	/**
	 * What each network gets when it shares this address. The buttons that work on the page itself get no tags.
	 */
	private function expected( $address, $tagged = true ) {
		$expected = array();
		foreach ( $this->networks() as $id ) {
			$tags = $tagged ? $this->tags( $id ) : '';
			$expected[ $id ] = array( $address . ( '' === $tags ? '' : ( false === strpos( $address, '?' ) ? '?' : '&' ) . $tags ) );
		}
		ksort( $expected );

		return $expected;
	}

	public function testEveryShareLinkNamesItsNetworkAndTheCampaign(): void {
		$this->configure( array() );
		$plain = $this->places();
		$this->configure( array( 'campaign_name' => self::NAME ) );
		foreach ( $this->places() as $place => $html ) {
			$this->assertSame( $this->expected( get_permalink( $this->postId ), false ), $this->shared( $plain[ $place ] ), $place );
			$this->assertSame( $this->expected( get_permalink( $this->postId ) ), $this->shared( $html ), $place );
			// Nothing else changes. The page needs no script, and a link to a profile of the site gets no tags.
			$this->assertSame( $plain[ $place ], preg_replace( '/%(?:3F|26)utm_source%3D[^&"\']+/', '', $html ), $place );
		}
	}

	public function testOnlyTheSettingAddsTags(): void {
		$own = home_url( '/offer/?utm_source=newsletter&id=4#top' );
		$this->configure( array( 'campaign_name' => self::NAME ) );
		$this->go_to( get_permalink( $this->postId ) );
		the_post();
		// The person who wrote this address decided about its tags.
		$places = array(
			'shortcode' => do_shortcode( '[zm_sh_btn iconset="flat" icons="x,copy" url="' . $own . '"]' ),
			'WPBakery'  => LegacyApi::plugin()->wpBakery()->render( array( 'iconset' => 'flat', 'icons' => 'x,copy', 'url' => $own ) ),
			'PHP'       => zm_sh_btn( array( 'class' => 'in_php_function', 'icons' => array( 'x', 'copy' ), 'url' => $own, 'campaign_name' => self::NAME ) ),
		);
		foreach ( $places as $place => $html ) {
			$this->assertSame( array( 'copy' => array( $own ), 'x' => array( $own ) ), $this->shared( $html ), $place );
		}

		$plain = array( 'x' => array( get_permalink( $this->postId ) ) );
		// Code that passes a context of its own gets plain links.
		$html = LegacyApi::plugin()->renderer()->render( array( 'icons' => array( 'x' ) ), 0, new ShareContext( $own, 'Offer' ) )->html();
		$this->assertSame( $plain, $this->shared( $html ) );

		$this->configure( array() );
		$html = zm_sh_btn( array( 'class' => 'in_php_function', 'icons' => array( 'x' ), 'campaign_name' => self::NAME ) );
		$this->assertSame( $plain, $this->shared( $html ) );
	}

	public function testTheTagsOfThisVisitAreNotPassedOn(): void {
		$address = home_url( '/?s=oats&utm_source=facebook&fbclid=1&UTM_campaign=News&paged=1' );
		foreach ( array( false, true ) as $browserUrl ) {
			$this->configure( array( 'campaign_name' => self::NAME, 'use_browser_url' => $browserUrl ) );
			$this->go_to( $address );
			// The Print button shares nothing. It is a link to the page as it is.
			$print = array( 'print' => array( $address ) );
			$this->assertSame( array_merge( $this->expected( home_url( '/?s=oats&paged=1' ) ), $print ), $this->shared( $this->rails() ) );

			// Without a name everything stays as it was.
			$this->configure( array( 'use_browser_url' => $browserUrl ) );
			$this->go_to( $address );
			$this->assertSame( $this->expected( $address, false ), $this->shared( $this->rails() ) );
		}
	}

	/**
	 * With the option for the browser address a script makes the links. It needs the same tags.
	 */
	public function testTheBrowserScriptGetsTheSameTags(): void {
		$tags = function ( $html ) {
			$tags = array();
			foreach ( $this->buttons( $html ) as $id => $nodes ) {
				$descriptor = json_decode( $nodes[0]->getAttribute( 'data-hssb-browser-descriptor' ), true );
				$tags[ $id ] = array_key_exists( 'tags', (array) $descriptor ) ? $descriptor['tags'] : ( $descriptor ? 'no tags' : 'no script' );
			}

			return $tags;
		};
		$ids = $this->networks();
		sort( $ids );
		// The Print button shares nothing, so it has no script for the address.
		$print = array( 'print' => 'no script' );
		$views = array(
			'post' => function () {
				$this->go_to( get_permalink( $this->postId ) );
				the_post();

				return apply_filters( 'the_content', 'Body' );
			},
			'list' => function () {
				$this->go_to( home_url( '/?s=oats' ) );

				return $this->rails();
			},
		);
		foreach ( $views as $name => $view ) {
			$this->configure( array( 'use_browser_url' => true, 'campaign_name' => self::NAME ) );
			$this->assertSame( array_merge( array_combine( $ids, array_map( array( $this, 'tags' ), $ids ) ), $print ), $tags( $view() ), $name );
			$this->configure( array( 'use_browser_url' => true ) );
			$this->assertSame( array_merge( array_fill_keys( $ids, 'no tags' ), $print ), $tags( $view() ), $name );
		}

		// A template without the page address has no place for tags.
		$this->configure( array( 'use_browser_url' => true, 'campaign_name' => self::NAME, 'share_templates' => array( 'line' => 'https://line.me/R/' ) ) );
		$this->assertSame( array( 'no script' ), array_values( array_unique( array_diff_assoc( $tags( $views['post']() ), array_combine( $ids, array_map( array( $this, 'tags' ), $ids ) ) ) ) ) );

		// A plugin that changes the finished link gets it with the tags, and the script leaves it alone.
		$filter = static function ( $url ) {
			return false === strpos( $url, 'utm_campaign' ) ? $url : $url . '&seen=1';
		};
		add_filter( ExtensionHooks::SHARE_URL, $filter );
		$this->configure( array( 'use_browser_url' => true, 'campaign_name' => self::NAME ) );
		$html = $views['post']();
		$this->assertSame( array_fill_keys( $ids, 'no script' ), $tags( $html ) );
		$this->assertSame( 2 * ( count( $ids ) - count( self::WITHOUT_TAGS ) ), substr_count( $html, 'seen=1' ) );
	}

	public function testAShareTemplateCanGoOnWithTheAddress(): void {
		$share = 'https://example.org/share?url=';
		$own = array(
			'facebook'  => $share . '%%permalink%%?utm_source=facebook&text=%%title%%',
			'x'         => $share . '%%permalink%%%3futm_source%3Dx',
			'mail'      => 'mailto:?body=%%permalink%%%26ref%3Dmail',
			'pinterest' => $share . '%%permalink%%amp/&text=%%permalink%%',
		);
		$others = array(
			'line'     => $share . '%%title%%?%20%%permalink%%',
			'telegram' => $share . '%%permalink%%&text=Why?',
			'reddit'   => $share . '%%permalink%%%20%3F',
			'whatsapp' => $share . '%%permalink%%+%%title%%',
			'bluesky'  => $share . '%%permalink%%%0a%%title%%',
			'threads'  => $share . '%%permalink%%%0D%0A%%title%%',
			'mastodon' => $share . '%%permalink%%%23comments',
			'linkedin' => $share . '%%permalink%%#top',
			'teams'    => $share . '%%permalink%% %%title%%',
		);
		$links = function ( array $settings ) use ( $own, $others ) {
			$this->configure( $settings + array( 'share_templates' => $own + $others ) );
			$this->go_to( get_permalink( $this->postId ) );
			the_post();
			$links = array();
			foreach ( $this->buttons( apply_filters( 'the_content', 'Body' ) ) as $id => $nodes ) {
				$links[ $id ] = $nodes[0]->getAttribute( 'href' ) . ' ' . $nodes[0]->getAttribute( 'data-hssb-browser-descriptor' );
			}

			return $links;
		};
		foreach ( array( false, true ) as $browserUrl ) {
			$plain = $links( array( 'use_browser_url' => $browserUrl ) );
			$named = $links( array( 'use_browser_url' => $browserUrl, 'campaign_name' => self::NAME ) );
			$this->assertSame( array_intersect_key( $plain, $own ), array_intersect_key( $named, $own ) );
			$this->assertCount( 4, array_intersect_key( $named, $own ) );
			foreach ( array_keys( $others ) as $id ) {
				$this->assertStringContainsString( rawurlencode( get_permalink( $this->postId ) . '&' . $this->tags( $id ) ), $named[ $id ] );
			}
		}

		// Copy link and Native share have no template, so a filter that changes all of them does not count there.
		add_filter(
			ExtensionHooks::SHARE_TEMPLATES,
			static function ( $templates ) {
				return array_fill_keys( array_keys( $templates ), 'https://example.org/share?url=%%permalink%%?ref=share' );
			}
		);
		$this->configure( array( 'campaign_name' => self::NAME ) );
		$this->go_to( home_url( '/?s=oats&utm_source=facebook&fbclid=1' ) );
		$shared = $this->shared( $this->rails() );
		$this->assertSame( array( home_url( '/?s=oats' ) ), $shared['copy'] );
		$this->assertSame( array( home_url( '/?s=oats' ) ), $shared['native'] );
		$this->assertSame( array( home_url( '/?s=oats&utm_source=facebook&fbclid=1?ref=share' ) ), $shared['x'] );
	}

	/**
	 * A filter for one network runs last, so its template decides about the tags.
	 */
	public function testAFilterCanGoOnWithTheAddress(): void {
		$share = 'https://example.org/share?url=%%permalink%%';
		$calls = array();
		add_filter(
			ExtensionHooks::SHARE_TEMPLATE,
			static function ( $template, $id ) use ( $share, &$calls ) {
				$calls[] = $id;
				// A template that is no text counts as none.
				$templates = array( 'x' => $share . '?ref=share', 'line' => $share . 'amp/', 'facebook' => $share, 'reddit' => array() );

				return isset( $templates[ $id ] ) ? $templates[ $id ] : $template;
			},
			10,
			2
		);
		add_filter(
			'zm_sh_share_template',
			static function ( $template, $id ) use ( $share ) {
				return 'telegram' === $id ? $share . '%26ref%3Dshare' : $template;
			},
			10,
			2
		);
		$tagged = array_fill_keys( array_diff( $this->networks(), self::WITHOUT_TAGS ), true );
		$tagged = array_merge( $tagged, array_fill_keys( array( 'x', 'line', 'telegram' ), false ) );
		foreach ( array( false, true ) as $browserUrl ) {
			$this->configure( array( 'campaign_name' => self::NAME, 'use_browser_url' => $browserUrl, 'share_templates' => array( 'facebook' => $share . '?ref=own' ) ) );
			$this->go_to( home_url( '/?s=oats' ) );
			$calls = array();
			$buttons = $this->buttons( $this->rails() );
			$links = array();
			$scripts = array();
			foreach ( array_keys( $tagged ) as $id ) {
				$links[ $id ] = false !== strpos( $buttons[ $id ][0]->getAttribute( 'href' ), rawurlencode( $this->tags( $id ) ) );
				$scripts[ $id ] = array_key_exists( 'tags', (array) json_decode( $buttons[ $id ][0]->getAttribute( 'data-hssb-browser-descriptor' ), true ) );
			}
			$this->assertSame( $tagged, $links );
			$this->assertSame( $browserUrl ? array_merge( $tagged, array( 'reddit' => false ) ) : array_fill_keys( array_keys( $tagged ), false ), $scripts );
			// Each of the two rails asks once for each network.
			$this->assertSame( array_fill_keys( array_keys( $tagged ), 2 ), array_count_values( $calls ) );
		}
	}

	public function testEveryResolverGivesLinkAndScriptTheSameTags(): void {
		$plugin = LegacyApi::plugin();
		$template = 'https://example.org/share?url=%%permalink%%';
		$request = new RenderRequest( 'flat', 'square', RenderPlacement::FLOATING_LEFT, '', array( 'x', 'line', 'copy' ), array( 'x' => $template, 'line' => $template . 'amp/' ), '', false, array(), false, 'legacy', false, true, 'inline', null, false, 'upper', self::NAME );
		foreach ( array( new ResolveShareUrl(), new HookedShareUrlResolver( new ResolveShareUrl(), new ExtensionHooks() ) ) as $resolver ) {
			$buttons = ( new BuildShareButtons( $plugin->networks(), $plugin->iconSets(), $resolver ) )
				->build( $request, new ShareContext( 'https://example.org/oats/?id=1&fbclid=2', 'Oats' ) )->buttons();
			$found = array();
			foreach ( $buttons as $button ) {
				$found[] = array( $button->url(), array_diff_key( $button->browserUrlDescriptor(), array( 'permalink_slot' => 1, 'encoding' => 1 ) ) );
			}
			$this->assertSame(
				array(
					array( str_replace( '%%permalink%%', rawurlencode( 'https://example.org/oats/?id=1&' . $this->tags( 'x' ) ), $template ), array( 'template' => $template, 'tags' => $this->tags( 'x' ) ) ),
					array( str_replace( '%%permalink%%', rawurlencode( 'https://example.org/oats/?id=1&fbclid=2' ), $template ) . 'amp/', array( 'template' => $template . 'amp/' ) ),
					array( 'https://example.org/oats/?id=1', array( 'template' => '%%permalink%%', 'tags' => '' ) ),
				),
				$found,
				get_class( $resolver )
			);
		}
	}

	public function testTheRuleForAnAddress(): void {
		$cases = json_decode( file_get_contents( dirname( __DIR__ ) . '/fixtures/campaign-tags.json' ), true );
		$this->assertGreaterThan( 10, count( $cases['addresses'] ) );
		foreach ( $cases['addresses'] as $name => list( $address, $expected ) ) {
			$this->assertSame( str_replace( 'TAGS', $cases['tags'], $expected ), CampaignTags::apply( $address, $cases['tags'] ), $name );
			$this->assertSame( preg_replace( '/[?&]TAGS/', '', $expected ), CampaignTags::apply( $address, '' ), $name );
		}
		$this->assertSame( '', CampaignTags::apply( '', $cases['tags'] ) );
	}

	public function testANameIsOneShortLine(): void {
		$long = str_repeat( 'ü', 59 );
		$names = array(
			array( 'Share buttons', 'Share buttons' ),
			array( "  Share \t\r\n buttons\0 ", 'Share buttons' ),
			array( "Share\xC2\xA0buttons", 'Share buttons' ),
			array( 'a%20b <b>&"\'', 'a%20b <b>&"\'' ),
			array( '0', '0' ),
			array( 2027, '2027' ),
			array( $long . 'xyz', $long . 'x' ),
			array( $long . ' yz', $long ),
			array( "Broken \xC3", '' ),
			array( " \n ", '' ),
			array( '', '' ),
			array( null, '' ),
			array( false, '' ),
			array( true, '' ),
			array( array( 'Share' ), '' ),
			array( new stdClass(), '' ),
		);
		foreach ( $names as $index => list( $value, $expected ) ) {
			$this->assertSame( $expected, CampaignTags::name( $value ), (string) $index );
			$this->assertSame( $expected, ( new OptionSettingsCodec() )->decode( array( 'campaign_name' => $value ) )->campaignName(), (string) $index );
		}
	}

	public function testTheSettingsHoldANameOnlyWhenThereIsOne(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$codec = new OptionSettingsCodec();
		$this->assertSame( '', SettingsDefaults::create()->campaignName() );
		$this->assertArrayNotHasKey( 'campaign_name', $codec->encode( SettingsDefaults::create(), array( 'campaign_name' => 'Old' ) ) );
		$this->assertSame( '', $codec->decode( array( 'title' => 'Old settings' ) )->campaignName() );
		$this->assertSame( self::NAME, $codec->encode( $codec->decode( array( 'campaign_name' => self::NAME ) ), array() )['campaign_name'] );

		$admin = LegacyApi::plugin()->admin();
		$this->assertSame( self::NAME, $admin->sanitize( array( 'title' => 'Share', 'campaign_name' => ' ' . self::NAME . "\n" ) )['campaign_name'] );
		foreach ( array( '', '  ', array( 'x' ) ) as $empty ) {
			$this->assertArrayNotHasKey( 'campaign_name', $admin->sanitize( array( 'title' => 'Share', 'campaign_name' => $empty ) ) );
		}
	}
}
