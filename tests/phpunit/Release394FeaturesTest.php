<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\BuiltInNetworkProvider;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin\IconSetPayloadBuilder;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget\ShareWidget;

// The classes in it that stand in for Elementor.
require_once __DIR__ . '/ElementorStorageContractTest.php';
// The function in it that stands in for WPBakery.
require_once __DIR__ . '/WpBakeryIntegrationContractTest.php';

/**
 * @group ajax
 */
final class Release394FeaturesTest extends WP_Ajax_UnitTestCase {
	const SITE = array(
		'title'           => 'Share',
		'iconset'         => 'flat',
		'show_in'         => array( 'show_left' => '1', 'show_after_post' => '1' ),
		'show_left'       => 'square',
		'show_after_post' => 'square',
	);
	// The settings screen has two columns, and the form sends the left one first.
	const SENT = array( 'facebook' => '1', 'linkedin' => '1', 'mail' => '1', 'x' => '1', 'pinterest' => '1' );
	const CHOSEN = array( 'mail', 'x', 'facebook', 'pinterest', 'linkedin' );

	protected function setUp(): void {
		parent::setUp();
		$this->_setRole( 'administrator' );
	}

	protected function tearDown(): void {
		$_POST = array();
		$_REQUEST = array();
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
	 * The networks of the share buttons in a piece of HTML, in their order.
	 */
	private function buttons( $html ) {
		// Later versions of WordPress sort the attributes in wp_kses_post().
		preg_match_all( '/<a [^>]*\bclass=[\'"]([a-z]+)[\'"]/', $html, $found );

		return str_replace( 'twitter', 'x', $found[1] );
	}

	/**
	 * The buttons in the rail and the row that the plugin adds to a post.
	 */
	private function assertThePagePrints( array $expected ) {
		$this->go_to( get_permalink( self::factory()->post->create( array( 'post_title' => 'Oats' ) ) ) );
		the_post();
		$row = apply_filters( 'the_content', 'Body' );
		$rail = get_echo( array( LegacyApi::plugin()->frontend(), 'footer' ) );
		set_current_screen( 'ajax' );
		$this->assertSame( array( $expected, $expected ), array( $this->buttons( $row ), $this->buttons( $rail ) ) );
	}

	/**
	 * The networks that the settings screen receives, in their order.
	 */
	private function screen() {
		set_current_screen( 'settings_page_zm_shbt_opt' );
		LegacyApi::plugin()->admin()->enqueueAssets( 'settings_page_zm_shbt_opt' );
		$scripts = '';
		foreach ( wp_scripts()->registered as $script ) {
			$scripts .= isset( $script->extra['data'] ) ? $script->extra['data'] . "\n" : '';
		}
		set_current_screen( 'ajax' );
		// A script that gets its data twice holds both. The last one counts.
		$this->assertGreaterThan( 0, preg_match_all( '/^var zm_sh_react_settings = (.*);$/m', $scripts, $found ) );

		return array_keys( json_decode( end( $found[1] ), true )['options']['icons'] );
	}

	public function testASavedOrderIsTheOrderOnTheSite(): void {
		$stored = $this->save( array( 'icons' => self::SENT, 'icon_order' => implode( ',', self::CHOSEN ) ) );

		$this->assertSame( self::CHOSEN, array_keys( $stored['icons'] ) );
		$this->assertArrayNotHasKey( 'icon_order', $stored );
		$this->assertThePagePrints( self::CHOSEN );
		$this->assertSame( self::CHOSEN, $this->screen() );

		// Networks that are off are in the field too, and stay off.
		$stored = $this->save( array( 'icons' => array( 'x' => '1', 'mail' => '1' ), 'icon_order' => 'line,mail,facebook,x,teams' ) );
		$this->assertSame( array( 'mail' => '1', 'x' => '1' ), $stored['icons'] );
	}

	/**
	 * @dataProvider brokenOrders
	 */
	public function testABrokenOrderNeitherAddsNorDropsAButton( array $order, array $expected ): void {
		$stored = $this->save( array( 'icons' => self::SENT ) + $order );

		$this->assertSame( $expected, array_keys( $stored['icons'] ) );
		$this->assertSame( array( '1' ), array_values( array_unique( $stored['icons'] ) ) );
		$this->assertArrayNotHasKey( 'icon_order', $stored );
	}

	public function brokenOrders(): array {
		$sent = array_keys( self::SENT );

		return array(
			'none'           => array( array(), $sent ),
			'empty'          => array( array( 'icon_order' => '' ), $sent ),
			'a list'         => array( array( 'icon_order' => array( 'mail', 'x' ) ), $sent ),
			'unknown names'  => array( array( 'icon_order' => 'nobody,,<b>,0, mail' ), $sent ),
			'only a part'    => array( array( 'icon_order' => 'mail' ), array( 'mail', 'facebook', 'linkedin', 'x', 'pinterest' ) ),
			'the same twice' => array( array( 'icon_order' => 'x,mail,x' ), array( 'x', 'mail', 'facebook', 'linkedin', 'pinterest' ) ),
		);
	}

	/**
	 * Without JavaScript in between, WordPress runs these two when it saves the option.
	 */
	public function testTheOrderFieldIsNeverStored(): void {
		$admin = LegacyApi::plugin()->admin();
		$input = array( 'icons' => self::SENT, 'icon_order' => implode( ',', self::CHOSEN ) );
		foreach ( array( $admin->sanitize( $input ), $admin->sanitizeAdmin( $input ) ) as $stored ) {
			$this->assertSame( self::CHOSEN, array_keys( $stored['icons'] ) );
			$this->assertArrayNotHasKey( 'icon_order', $stored );
		}
	}

	public function testXKeepsThePlaceOfAnOldTwitterButton(): void {
		update_option( 'zm_shbt_fld', self::SITE + array( 'icons' => array( 'facebook' => '1', 'twitter' => '1', 'mail' => '1' ) ) );

		$this->assertThePagePrints( array( 'facebook', 'x', 'mail' ) );
		// A classic widget without networks of its own printed X at the end.
		$plugin = LegacyApi::plugin();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		ob_start();
		$widget->widget( array(), array() );
		$this->assertSame( array( 'facebook', 'x', 'mail' ), $this->buttons( (string) ob_get_clean() ) );
		// The screen shows no button for the old key.
		$this->assertSame( array( 'facebook', 'x', 'mail' ), array_values( array_diff( $this->screen(), array( 'twitter' ) ) ) );
		$stored = $this->save( array( 'icons' => array( 'facebook' => '1', 'mail' => '1', 'x' => '1' ), 'icon_order' => 'facebook,x,mail' ) );
		$this->assertSame( array( 'facebook' => '1', 'x' => '1', 'mail' => '1' ), $stored['icons'] );
	}

	/**
	 * Someone can have put the new key into an option that still holds the old one.
	 *
	 * @dataProvider optionsWithBothKeys
	 */
	public function testXStandsWhereTheFirstOfItsTwoKeysIs( array $icons, array $expected ): void {
		update_option( 'zm_shbt_fld', self::SITE + array( 'icons' => array_fill_keys( $icons, '1' ) ) );

		$this->assertThePagePrints( $expected );
		$screen = array_values( array_diff( $this->screen(), array( 'twitter' ) ) );
		$this->assertSame( $expected, $screen );
		// A save of something else moves no button.
		$stored = $this->save( array( 'title' => 'Tell a friend', 'icons' => array_intersect_key( self::SENT, array_flip( $expected ) ), 'icon_order' => implode( ',', $screen ) ) );
		$this->assertSame( $expected, array_keys( $stored['icons'] ) );
		$this->assertThePagePrints( $expected );
	}

	public function optionsWithBothKeys(): array {
		return array(
			'the old one first' => array( array( 'twitter', 'facebook', 'x', 'mail' ), array( 'x', 'facebook', 'mail' ) ),
			'the new one first' => array( array( 'facebook', 'x', 'mail', 'twitter' ), array( 'facebook', 'x', 'mail' ) ),
			'side by side'      => array( array( 'facebook', 'twitter', 'x', 'mail' ), array( 'facebook', 'x', 'mail' ) ),
		);
	}

	public function testTheNewKeyOfXSaysWhetherItIsOn(): void {
		$codec = new OptionSettingsCodec();
		foreach ( array( '1' => true, '0' => false ) as $value => $on ) {
			$states = $codec->decode( array( 'icons' => array( 'twitter' => $on ? '0' : '1', 'mail' => '1', 'x' => (string) $value ) ) )->networkStates();
			$this->assertSame( array( 'twitter' => ! $on, 'x' => $on, 'mail' => true ), $states );
		}
	}

	/**
	 * A classic widget sends its networks in the order of the settings, whatever someone changed in it.
	 */
	public function testAClassicWidgetKeepsItsOrderUntilItsNetworksChange(): void {
		update_option( 'zm_shbt_fld', self::SITE + array( 'icons' => array_fill_keys( self::CHOSEN, '1' ) ) );
		$plugin = LegacyApi::plugin();
		$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
		$submit = static function ( array $old, array $changes = array() ) use ( $widget ) {
			ob_start();
			$widget->form( $old );
			preg_match_all( '/\[icons\]\[([a-z]+)\]" value="1"  checked/', (string) ob_get_clean(), $form );
			$new = array( 'title' => 'Tell a friend', 'icons' => array_fill_keys( $form[1], '1' ), 'iconset' => 'flat', 'iconset_type' => 'square' );
			foreach ( $changes as $id => $on ) {
				$new['icons'] = array_intersect_key( array_fill_keys( self::CHOSEN, '1' ), $on ? $new['icons'] + array( $id => '1' ) : array_diff_key( $new['icons'], array( $id => '1' ) ) );
			}

			return array_keys( $widget->update( $new, $old )['icons'] );
		};
		$old = array( 'title' => 'Share', 'icons' => array( 'facebook' => '1', 'x' => '1', 'mail' => '1' ), 'iconset' => 'flat', 'iconset_type' => 'square' );

		$this->assertSame( array( 'facebook', 'x', 'mail' ), $submit( $old ) );
		$this->assertSame( array( 'facebook', 'x', 'mail' ), $submit( array( 'icons' => array( 'facebook', 'twitter', 'mail' ) ) + $old ) );
		$this->assertSame( array( 'mail', 'x', 'facebook', 'linkedin' ), $submit( $old, array( 'linkedin' => true ) ) );
		$this->assertSame( array( 'mail', 'facebook' ), $submit( $old, array( 'x' => false ) ) );
		$this->assertSame( array( 'mail', 'facebook', 'linkedin' ), $submit( $old, array( 'x' => false, 'linkedin' => true ) ) );
		// A new widget, and one that followed the settings so far.
		$this->assertSame( self::CHOSEN, $submit( array() ) );
		$this->assertSame( self::CHOSEN, $submit( array_diff_key( $old, array( 'icons' => 1 ) ) ) );
	}

	/**
	 * These keep a selection in the order of their own list of networks.
	 */
	public function testTheListsOfTheBuildersFollowTheSettings(): void {
		$all = LegacyApi::plugin()->networks()->ids();
		foreach ( array( array(), self::CHOSEN ) as $chosen ) {
			update_option( 'zm_shbt_fld', self::SITE + array( 'icons' => array_fill_keys( $chosen, '1' ) ) );
			$expected = array_values( array_unique( array_merge( $chosen, $all ) ) );
			$plugin = LegacyApi::plugin();

			$widget = new ShareWidget( $plugin->renderer(), $plugin->settings(), $plugin->iconSets(), $plugin->networks(), $plugin->frontend()->assets(), $plugin->config() );
			ob_start();
			$widget->form( array( 'icons' => array( 'x' => '1' ) ) );
			preg_match_all( '/type="checkbox" name="[^"]*\[icons\]\[([a-z]+)\]"/', (string) ob_get_clean(), $form );
			$this->assertSame( $expected, $form[1] );

			$elementor = new class() {
				public $elements = array();

				public function register( $element ) {
					$this->elements[ $element->get_name() ] = $element;
				}
			};
			$plugin->elementor()->registerWidget( $elementor );
			$plugin->wpBakery()->registerElement();
			// These share no text, so a quote does not offer them.
			$withText = array_values( array_diff( $expected, array( 'facebook', 'linkedin', 'xing', 'copy', 'print' ) ) );
			foreach ( array( 'zm_social_share' => array( 'zm_sh_btn', $expected ), 'hssb_share_quote' => array( 'hssb_share_quote', $withText ) ) as $element => list( $base, $list ) ) {
				$controls = $elementor->elements[ $element ]->contractControls()['content_section']['controls'];
				$this->assertSame( $list, array_keys( $controls['icons']['options'] ), $element );
				$params = array_column( $GLOBALS['hssb_wpbakery_definitions'][ $base ]['params'], null, 'param_name' );
				$this->assertSame( $list, array_values( $params['icons']['value'] ), $base );
			}

			// WPBakery asks for this list again when someone changes the icon set.
			$this->assertSame( $expected, array_keys( $this->ajax( 'get_iconset_details', array( 'iconset' => 'flat' ) ) ) );
		}
	}

	public function testAListHoldsOnlyNetworksThatExistAndHaveAnIcon(): void {
		$networks = ( new BuiltInNetworkProvider() )->createRegistry();
		$networks->register( new Network( 'example', 'Example', 'example', 'https://example.com/?u=%%permalink%%', array( '%%permalink%%' ), false ) );
		$first = array_slice( $networks->inOrder( array( 'gone', 'example', 'mail' ) ), 0, 3 );
		$this->assertSame( array( 'example', 'mail', 'facebook' ), array( $first[0]->id(), $first[1]->id(), $first[2]->id() ) );

		$assets = new IconSetAssetResolver( dirname( __DIR__, 2 ), 'https://example.test/plugin' );
		$names = ( new IconSetPayloadBuilder( LegacyApi::plugin()->iconSets(), $networks, $assets ) )->iconNames( 'flat', array( 'gone', 'example', 'mail' ) );
		$this->assertSame( 'mail', array_keys( $names )[0] );
		$this->assertArrayNotHasKey( 'example', $names );
		$this->assertCount( count( $networks->ids() ) - 1, $names );
	}

	public function testTheSettingsScreenKnowsTheSizeOfEachPreviewPicture(): void {
		$plugin = LegacyApi::plugin();
		$payload = ( new IconSetPayloadBuilder( $plugin->iconSets(), $plugin->networks(), $plugin->assets() ) )->settingsPayload( 'default' );
		$sizes = array_column( $payload, 'preview_size', 'id' );
		$this->assertArrayHasKey( 'default', $sizes );
		$this->assertArrayHasKey( 'tabler-outline', $sizes );
		foreach ( $sizes as $id => $size ) {
			$file = $plugin->assets()->previewPath( $plugin->iconSets()->get( $id ) );
			if ( '.svg' === substr( $file, -4 ) ) {
				$this->assertSame( 1, preg_match( '/viewBox="0 0 (\d+) (\d+)"/', file_get_contents( $file ), $real ) );
				$this->assertSame( $real[1] / $real[2], $size[0] / $size[1], $id );
			} else {
				$this->assertSame( array_slice( getimagesize( $file ), 0, 2 ), $size, $id );
			}
		}

		$addOn = new IconSet( 'community', 'Community', 'style.css', 'preview.png', array( 'square' ), array( 'facebook' => 'facebook.png' ) );
		$this->assertSame( array(), $plugin->assets()->previewSize( $addOn ) );
	}

	public function testAnExportedFileKeepsTheOrder(): void {
		$this->save( array( 'icons' => self::SENT, 'icon_order' => implode( ',', self::CHOSEN ) ) );
		$file = $this->ajax( 'hssb_export_settings', array() )['data'];
		update_option( 'zm_shbt_fld', self::SITE + array( 'icons' => self::SENT ) );

		$this->assertTrue( $this->ajax( 'hssb_import_settings', array( 'file' => wp_json_encode( $file ) ) )['success'] );
		$this->assertSame( self::CHOSEN, array_keys( get_option( 'zm_shbt_fld' )['icons'] ) );
	}

	public function testTheNetworkOfAnInactiveAddOnStaysBehindTheChosenOnes(): void {
		remove_all_filters( 'sanitize_option_zm_shbt_fld' );
		update_option( 'zm_shbt_fld', self::SITE + array( 'icons' => array( 'example' => '1', 'facebook' => '1', 'x' => '1' ) ) );
		$this->assertSame( array( 'example', 'facebook', 'x' ), array_keys( get_option( 'zm_shbt_fld' )['icons'] ) );

		$stored = $this->save( array( 'icons' => array( 'facebook' => '1', 'x' => '1' ), 'icon_order' => 'x,facebook' ) );
		$this->assertSame( array( 'x', 'facebook', 'example' ), array_keys( $stored['icons'] ) );
	}
}
