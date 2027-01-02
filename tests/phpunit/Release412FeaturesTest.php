<?php

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Cli\SettingsCommand;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\CssClasses;

require_once dirname( __DIR__ ) . '/stubs/wp-cli.php';

/**
 * @group ajax
 */
final class Release412FeaturesTest extends WP_Ajax_UnitTestCase {
	const BOM = "\xEF\xBB\xBF";
	const SITE = array(
		'title'             => 'Ours',
		'iconset'           => 'flat',
		'iconset_type'      => 'square',
		'icons'             => array( 'facebook' => '1', 'x' => '1', 'mail' => '1' ),
		'show_in'           => array( 'show_left' => true ),
		'show_left'         => 'square',
		'button_color'      => 'own',
		'button_own_color'  => '#0a7d5a',
		'campaign_name'     => 'Secret campaign',
		'profile_links'     => array( 'mail' => 'mailto:owner@example.org' ),
		'excludes'          => array( '123456' ),
	);

	protected function setUp(): void {
		parent::setUp();
		set_current_screen( 'ajax' );
		hssb_test_start_page_view();
		WP_CLI::$commands = array();
		WP_CLI::$output = array();
		LegacyApi::plugin()->shortcode()->registerHooks();
		$this->_setRole( 'administrator' );
		delete_option( 'zm_shbt_fld' );
	}

	protected function tearDown(): void {
		$_POST = array();
		$_REQUEST = array();
		delete_option( 'zm_shbt_fld' );
		hssb_test_start_page_view();
		parent::tearDown();
	}

	private static function settings() {
		return LegacyApi::plugin()->settings()->load();
	}

	private static function controller() {
		global $wp_filter;
		$callbacks = $wp_filter['wp_ajax_hssb_export_settings']->callbacks[10];

		return reset( $callbacks )['function'][0];
	}

	private function request( $action, array $fields = array() ) {
		$_POST = wp_slash( array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) ) + $fields );
		$_REQUEST = $_POST;
		$this->_last_response = '';
		try {
			$this->_handleAjax( $action );
		} catch ( WPAjaxDieContinueException $exception ) {
			unset( $exception );
		}

		return json_decode( $this->_last_response, true );
	}

	private function import( $text ) {
		return $this->request( 'hssb_import_settings', array( 'file' => $text ) );
	}

	private static function reversed( array $fields ) {
		return array_map(
			static function ( $value ) {
				return is_array( $value ) ? self::reversed( $value ) : $value;
			},
			array_reverse( $fields, true )
		);
	}

	public function testAFileMayHaveItsFieldsInAnotherOrder(): void {
		update_option( 'zm_shbt_fld', self::SITE );
		$file = $this->request( 'hssb_export_settings' )['data'];
		$before = self::settings();
		$other = self::reversed( $file );
		$this->assertNotSame( $file, $other );
		delete_option( 'zm_shbt_fld' );
		$this->assertNotEquals( $before, self::settings() );
		$this->assertTrue( $this->import( wp_json_encode( $other ) )['success'] );
		$this->assertEquals( $before->title(), self::settings()->title() );
		$this->assertEquals( $before->buttonStyle(), self::settings()->buttonStyle() );
		$this->assertEquals( $before->profileLinks(), self::settings()->profileLinks() );
		$this->assertEquals( $before->placements(), self::settings()->placements() );
	}

	public function testAnEditorMayAddAByteOrderMark(): void {
		$file = '{"plugin":"html-social-share-buttons","settings":{"title":"Marked"}}';
		$this->assertTrue( $this->import( self::BOM . $file )['success'] );
		$this->assertSame( 'Marked', get_option( 'zm_shbt_fld' )['title'] );
		$this->assertFalse( $this->import( self::BOM . self::BOM . $file )['success'] );
		$this->assertFalse( $this->import( ' ' . self::BOM . $file )['success'] );
	}

	/**
	 * @dataProvider refusedFiles
	 */
	public function testARefusedFileOfANewerVersionSaysSo( $plugin, $version, $settings, $isNewer ): void {
		update_option( 'zm_shbt_fld', self::SITE );
		$response = $this->import( wp_json_encode( compact( 'plugin', 'version', 'settings' ) ) );
		$this->assertFalse( $response['success'] );
		$this->assertSame(
			$isNewer
				? 'This file comes from version ' . $version . ' of the plugin. Update the plugin on this site first.'
				: 'This is not an HTML Social Share Buttons settings file.',
			$response['data']['message']
		);
		$this->assertSame( 'Ours', get_option( 'zm_shbt_fld' )['title'] );
	}

	public static function refusedFiles() {
		$ours = 'html-social-share-buttons';
		$unknown = array( 'title' => 'Theirs', 'of_tomorrow' => 'x' );

		return array(
			'newer'               => array( $ours, '99.1.0', $unknown, true ),
			'this version'        => array( $ours, LegacyApi::plugin()->config()->version(), $unknown, false ),
			'older'               => array( $ours, '3.8.0', $unknown, false ),
			'of another plugin'   => array( 'other', '99.1.0', $unknown, false ),
			'markup as a version' => array( $ours, '99.1.0<b>', $unknown, false ),
			'no version'          => array( $ours, null, $unknown, false ),
			'a list as a version' => array( $ours, array( '99.1' ), $unknown, false ),
		);
	}

	/** A newer version may write only fields that this one knows. */
	public function testAFileOfANewerVersionWithKnownFieldsIsTaken(): void {
		$file = array( 'plugin' => 'html-social-share-buttons', 'version' => '99.1.0', 'settings' => array( 'title' => 'Tomorrow' ) );
		$this->assertTrue( $this->import( wp_json_encode( $file ) )['success'] );
		$this->assertSame( 'Tomorrow', get_option( 'zm_shbt_fld' )['title'] );
	}

	public function testAResetGivesTheSettingsOfANewSite(): void {
		$new = self::settings();
		$this->assertEquals( SettingsDefaults::create(), $new );
		update_option( 'zm_shbt_fld', self::SITE + array( 'addon_key' => array( 'kept' ) ) );
		$this->assertNotEquals( $new, self::settings() );

		$response = $this->request( 'hssb_reset_settings' );
		$this->assertSame( array( true, 'Settings reset.' ), array( $response['success'], $response['data']['message'] ) );
		$this->assertSame( array( 'kept' ), get_option( 'zm_shbt_fld' )['addon_key'] );
		foreach ( get_class_methods( $new ) as $method ) {
			if ( 0 === strpos( $method, 'with' ) || ( new ReflectionMethod( $new, $method ) )->getNumberOfParameters() ) {
				continue;
			}
			$this->assertEquals( $new->$method(), self::settings()->$method(), $method );
		}
		$this->assertTrue( $this->request( 'hssb_reset_settings' )['success'], 'A second reset changes nothing.' );
	}

	public function testAResetThatCannotBeWrittenSaysSo(): void {
		update_option( 'zm_shbt_fld', self::SITE );
		$refuse = static function ( $query ) {
			return 0 === strpos( $query, 'UPDATE' ) && false !== strpos( $query, 'zm_shbt_fld' ) ? '' : $query;
		};
		add_filter( 'query', $refuse );
		$response = $this->request( 'hssb_reset_settings' );
		remove_filter( 'query', $refuse );
		$this->assertSame( array( false, 'Settings could not be reset. Try again.' ), array( $response['success'], $response['data']['message'] ) );
		$this->assertSame( 'Ours', get_option( 'zm_shbt_fld' )['title'] );
	}

	private static function siteHealth() {
		$sections = apply_filters( 'debug_information', array( 'wp-core' => array( 'label' => 'WordPress' ) ) );
		self::assertSame( array( 'label' => 'WordPress' ), $sections['wp-core'] );

		return array_map(
			static function ( $field ) {
				return $field['value'];
			},
			$sections['html-social-share-buttons']['fields']
		);
	}

	public function testSiteHealthDescribesTheSettings(): void {
		$values = self::siteHealth();
		$this->assertSame( array( 'no, the defaults are in use', 'off', 'none', 'all', 'off' ), array( $values['saved'], $values['product'], $values['profile_links'], $values['post_types'], $values['remove_data'] ) );

		update_option(
			'zm_shbt_fld',
			array(
				'iconset'             => 'gone',
				'placement_icons'     => array( 'show_left' => 'mail' ),
				'post_types'          => array( 'page' ),
				'product_summary'     => true,
				'use_betterlinks'     => true,
				'social_preview_tags' => true,
				'default_share_image' => 'https://example.org/private.jpg',
			) + self::SITE
		);
		$values = self::siteHealth();
		$this->assertCount( 18, $values );
		$this->assertSame(
			array( 'yes', 'own #0a7d5a', 'mail', 'mail', 'page', 'on' ),
			array( $values['saved'], $values['color'], $values['left'], $values['profile_links'], $values['post_types'], $values['preview_tags'] )
		);
		$this->assertStringEndsWith( '(WooCommerce is not active)', $values['product'] );
		// Other tests load the stand-in of BetterLinks.
		$this->assertStringStartsWith( 'on', $values['short_links'] );
		$all = implode( "\n", $values );
		foreach ( array( '@', '//', 'Ours', 'Secret', '123456', 'example' ) as $private ) {
			$this->assertStringNotContainsString( $private, $all );
		}
		foreach ( $values as $value ) {
			$this->assertIsString( $value );
		}
		$this->assertNull( LegacyApi::plugin()->service( 'siteHealth' )->describe( null ) );
	}

	public function testSiteHealthNamesAnIconSetThatIsGone(): void {
		update_option( 'zm_shbt_fld', array( 'iconset' => 'gone' ) + self::SITE );
		$this->assertSame( 'gone (not available)', self::siteHealth()['icon_set'] );
		update_option( 'zm_shbt_fld', self::SITE );
		$this->assertSame( 'flat', self::siteHealth()['icon_set'] );
	}

	public function testThePrivacyGuideGetsASuggestion(): void {
		if ( ! class_exists( 'WP_Privacy_Policy_Content' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-privacy-policy-content.php';
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$privacy = LegacyApi::plugin()->service( 'privacy' );
		$this->assertSame( 10, has_action( 'admin_init', array( $privacy, 'suggest' ) ) );
		$text = new ReflectionMethod( $privacy, 'text' );
		if ( PHP_VERSION_ID < 80100 ) {
			$text->setAccessible( true );
		}
		$plain = $text->invoke( $privacy );
		$this->assertSame( $plain, wp_kses_post( $plain ) );
		$this->assertStringContainsString( 'They store no cookies', $plain );
		$this->assertStringNotContainsString( 'short links', $plain );
		$this->assertSame( substr_count( $plain, '<p' ), substr_count( $plain, '</p>' ) );
		update_option( 'zm_shbt_fld', array( 'use_betterlinks' => true ) + self::SITE );
		$this->assertStringContainsString( 'short links of this site', $text->invoke( $privacy ) );
	}

	private function command() {
		$command = new SettingsCommand( self::controller(), LegacyApi::plugin()->config()->cliCommand() );
		$command->registerHooks();

		return WP_CLI::$commands;
	}

	private static function errorOf( callable $run ) {
		try {
			$run();
		} catch ( RuntimeException $exception ) {
			return $exception->getMessage();
		}

		return '';
	}

	public function testTheCommandLineHasTheSameThreeActions(): void {
		$commands = $this->command();
		$this->assertSame( array( 'hssb export', 'hssb import', 'hssb reset' ), array_keys( $commands ) );
		update_option( 'zm_shbt_fld', self::SITE );
		$this->assertNull( LegacyApi::plugin()->service( 'cli' ), 'A page of the site has no commands.' );

		$commands['hssb export']( array(), array() );
		$file = WP_CLI::$output[0];
		$this->assertSame( $this->request( 'hssb_export_settings' )['data'], json_decode( $file, true ) );

		$question = self::errorOf( static function () use ( $commands ) {
			$commands['hssb reset']( array(), array() );
		} );
		$this->assertSame( 'Reset all settings of HTML Social Share Buttons?', $question );
		$this->assertSame( 'Ours', get_option( 'zm_shbt_fld' )['title'] );
		$commands['hssb reset']( array(), array( 'yes' => true ) );
		$this->assertSame( 'Success: Settings reset.', end( WP_CLI::$output ) );
		$this->assertSame( SettingsDefaults::create()->title(), self::settings()->title() );

		$path = wp_tempnam( 'hssb' );
		file_put_contents( $path, $file );
		$commands['hssb import']( array( $path ), array() );
		$this->assertSame( 'Success: Settings imported.', end( WP_CLI::$output ) );
		$this->assertSame( 'Ours', get_option( 'zm_shbt_fld' )['title'] );

		file_put_contents( $path, '{}' );
		$read = static function () use ( $commands, $path ) {
			$commands['hssb import']( array( $path ), array() );
		};
		$this->assertSame( 'Error: This is not an HTML Social Share Buttons settings file.', self::errorOf( $read ) );
		unlink( $path );
		$this->assertSame( 'Error: Cannot read ' . $path . '.', self::errorOf( $read ) );
		$this->assertSame( 'Ours', get_option( 'zm_shbt_fld' )['title'] );
	}

	/**
	 * @dataProvider classLists
	 */
	public function testEachClassOfAListIsCleanedOnItsOwn( $typed, $clean ): void {
		$this->assertSame( $clean, CssClasses::clean( $typed ) );
		update_option( 'zm_shbt_fld', self::SITE );
		if ( '' !== $clean ) {
			$html = do_shortcode( '[zm_sh_btn icons="facebook" class="' . esc_attr( $typed ) . '"]' );
			$this->assertStringContainsString( "zmshbt $clean ", $html );
		}
	}

	public static function classLists() {
		return array(
			'one'               => array( 'box', 'box' ),
			'two'               => array( 'box wide', 'box wide' ),
			'spaces'            => array( "  box \t wide ", 'box wide' ),
			'characters'        => array( 'bo$x w!de', 'box wde' ),
			'nothing is left'   => array( '$$ box', 'box' ),
			'a rail'            => array( 'left', 'left' ),
			'the other rail'    => array( ' right ', 'right' ),
			'two rails'         => array( 'right left', 'right' ),
			'a row, not a rail' => array( 'left box', 'box' ),
			'empty'             => array( '', '' ),
			'no text'           => array( array( 'box' ), '' ),
		);
	}

	/**
	 * @dataProvider mailboxes
	 */
	public function testAMailboxWithASpecialCharacterKeepsItsLink( $address, $link ): void {
		$fields = http_build_query( array( 'zm_shbt_fld' => array( 'title' => 'Ours', 'profile_links' => array( 'mail' => 'mailto:' . rawurlencode( $address ) ) ) ) );
		$this->assertTrue( $this->request( 'zm_sh_save_settings', array( 'settings' => $fields ) )['success'] );
		$this->assertSame( $link, get_option( 'zm_shbt_fld' )['profile_links']['mail'] );
		// The form sends the stored link back with the next save.
		$fields = http_build_query( array( 'zm_shbt_fld' => array( 'title' => 'Ours', 'profile_links' => array( 'mail' => $link ) ) ) );
		$this->assertTrue( $this->request( 'zm_sh_save_settings', array( 'settings' => $fields ) )['success'] );
		$this->assertSame( $link, get_option( 'zm_shbt_fld' )['profile_links']['mail'] );
		$this->assertStringContainsString( esc_attr( $link ), html_entity_decode( do_shortcode( '[hssb_profile_links]' ) ) );
	}

	public static function mailboxes() {
		return array(
			'plain'    => array( 'team@example.org', 'mailto:team@example.org' ),
			'number'   => array( 'team#1@example.org', 'mailto:team%231@example.org' ),
			'question' => array( 'why?@example.org', 'mailto:why%3F@example.org' ),
			'percent'  => array( 'ten%25@example.org', 'mailto:ten%2525@example.org' ),
			'plus'     => array( 'team+web@example.org', 'mailto:team+web@example.org' ),
		);
	}

	/** WooCommerce shows its page in place of one that opens later, at the same address. */
	public function testAPageThatOpensLaterHasNoAutomaticButtons(): void {
		set_current_screen( 'front' );
		update_option( 'zm_shbt_fld', self::SITE );
		$frontend = LegacyApi::plugin()->frontend();
		$this->go_to( get_permalink( self::factory()->post->create() ) );
		do_action( 'wp', $GLOBALS['wp'] );
		$footer = static function () use ( $frontend ) {
			ob_start();
			$frontend->footer();

			return ob_get_clean();
		};
		$this->assertStringContainsString( 'facebook', $footer() );
		get_query_template( 'single' );
		$this->assertStringContainsString( 'facebook', $footer() );
		add_filter( 'coming-soon_template', static function () {
			return 'soon.php';
		}, 5 );
		$this->assertSame( 'soon.php', get_query_template( 'coming-soon' ) );
		$this->assertSame( '', $footer() );
	}

	public function testTheSettingsPageLoadsTheStylesOfItsControls(): void {
		LegacyApi::plugin()->service( 'admin' )->enqueueAssets( 'settings_page_zm_shbt_opt' );
		$handle = LegacyApi::plugin()->config()->adminSettingsStyleHandle();
		$this->assertContains( 'wp-components', wp_styles()->registered[ $handle ]->deps );
	}

	public function testTheNamesOfTheActionAndTheCommandStay(): void {
		$this->assertSame( array( 'hssb_reset_settings', 'hssb' ), array( PluginConfig::SETTINGS_AJAX_RESET, PluginConfig::CLI_COMMAND ) );
	}
}
