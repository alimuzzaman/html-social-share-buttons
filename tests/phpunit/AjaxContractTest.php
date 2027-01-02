<?php

/**
 * @group ajax
 */
final class AjaxContractTest extends WP_Ajax_UnitTestCase {
	protected function tearDown(): void {
		$_POST = array();
		$_GET = array();
		$_REQUEST = array();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	public function testAjaxRenderingUsesTheRequestedPostCanonicalPermalink(): void {
		$postId = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$GLOBALS['post'] = null;
		$_REQUEST['post_id'] = (string) $postId;

		$output = \Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()
			->shortcode()
			->render( array( 'icons' => 'facebook' ) );

		$this->assertStringContainsString( rawurlencode( get_permalink( $postId ) ), $output );
		$this->assertStringNotContainsString( '%%permalink%%', $output );
		$this->assertStringNotContainsString( '%25%25permalink%25%25', $output );
	}

	public function testSettingsSearchReturnsPublishedContentForAdministrators(): void {
		$this->_setRole( 'administrator' );
		$postId = self::factory()->post->create(
			array(
				'post_type' => 'page',
				'post_status' => 'publish',
				'post_title' => 'Contract Search Target',
			)
		);
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'query' => 'Contract Search',
		);

		$response = $this->requestJson( 'zm_sh_search_content' );

		$this->assertTrue( $response['success'] );
		$this->assertSame( (string) $postId, $response['data'][0]['id'] );
		$this->assertSame(
			sprintf( '#%d - Contract Search Target (page)', $postId ),
			$response['data'][0]['token']
		);
	}

	public function testExportedSettingsCanBeImportedAgain(): void {
		$this->_setRole( 'administrator' );
		$settings = array(
			'title'                    => 'Share "this" \\ page',
			'iconset'                  => 'flat',
			'iconset_type'             => 'circle',
			'show_in'                  => array( 'show_after_post' => '1' ),
			'show_after_post'          => 'circle',
			'icons'                    => array( 'x' => '1', 'line' => '1', 'copy' => '1' ),
			'share_templates'          => array( 'x' => 'https://example.com/?u=%%permalink%%&t=%%title%%%20now' ),
			'profile_links'            => array( 'x' => 'https://x.com/example' ),
			'profile_link_placements'  => array( 'show_after_post' => 'none' ),
			'placement_icons'          => array( 'show_left' => 'whatsapp,x,add-on', 'show_right' => '', 'show_before_post' => 'copy', 'show_after_post' => 'x', 'product_summary' => 'line' ),
			'button_appearance'        => 'framed',
			'button_size'              => 'small',
			'button_color'             => 'own',
			'button_own_color'         => '#0a7d5a',
			'button_alignment'         => 'center',
			'show_labels'              => true,
			'excludes'                 => '42,about',
			'post_types'               => array( 'page' ),
			'mobile_floating_style'    => 'hidden',
			'floating_position'        => 'bottom',
			'floating_singular_only'   => true,
			'product_summary'          => true,
			'hide_on_customer_pages'   => true,
			'use_betterlinks'          => true,
			'use_browser_url'          => true,
			'campaign_name'            => 'Müsli & 50 % off',
			'nofollow'                 => true,
			'open_in_popup'            => true,
			'heading_tag'              => 'p',
			'announce_new_tab'         => true,
			'social_preview_tags'      => true,
			'default_share_image'      => 'https://example.org/größe%20a.jpg?v=1&w=2',
			'show_for_logged_out_user' => false,
			'addon_secret'             => 'not exported',
		);
		update_option( 'zm_shbt_fld', $settings );
		$before = $this->pluginSettings();

		$_POST = array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) );
		$export = $this->requestJson( 'hssb_export_settings' );
		$this->assertTrue( $export['success'] );
		$this->assertArrayNotHasKey( 'addon_secret', $export['data']['settings'] );
		$this->assertSame( $settings['placement_icons'], $export['data']['settings']['placement_icons'] );

		$this->seedStoredOption( array( 'title' => 'Other site', 'addon_key' => 'kept', 'placement_icons' => array( 'show_left' => 'mail', 'addon_slot' => 'kept' ) ) );
		$_POST = wp_slash(
			array(
				'nonce' => wp_create_nonce( 'zm_sh_admin' ),
				'file'  => wp_json_encode( $export['data'] ),
			)
		);
		$this->assertTrue( $this->requestJson( 'hssb_import_settings' )['success'] );

		$this->assertEquals( $before, $this->pluginSettings() );
		$this->assertSame( 'kept', get_option( 'zm_shbt_fld' )['addon_key'] );
		$this->assertSame( 'kept', get_option( 'zm_shbt_fld' )['placement_icons']['addon_slot'] );
	}

	public function testAFileFromAnOlderVersionSetsNewerChoicesToTheirDefaults(): void {
		$this->_setRole( 'administrator' );
		update_option( 'zm_shbt_fld', array( 'title' => 'New', 'floating_position' => 'bottom', 'floating_singular_only' => true, 'button_color' => 'white', 'button_own_color' => '#0a7d5a', 'button_alignment' => 'right', 'product_summary' => true, 'hide_on_customer_pages' => true, 'campaign_name' => 'New', 'default_share_image' => 'https://example.org/new.jpg', 'heading_tag' => 'h2', 'announce_new_tab' => true, 'placement_icons' => array( 'show_left' => 'x', 'product_summary' => '' ) ) );
		$_POST = wp_slash(
			array(
				'nonce' => wp_create_nonce( 'zm_sh_admin' ),
				'file'  => '{"plugin":"html-social-share-buttons","version":"3.8.0","settings":{"title":"Old","mobile_floating_style":"fixed_bottom"}}',
			)
		);
		$this->assertTrue( $this->requestJson( 'hssb_import_settings' )['success'] );

		$stored = get_option( 'zm_shbt_fld' );
		$this->assertSame( array( 'Old', 'fixed_bottom' ), array( $stored['title'], $stored['mobile_floating_style'] ) );
		$this->assertArrayNotHasKey( 'floating_position', $stored );
		$this->assertArrayNotHasKey( 'floating_singular_only', $stored );
		$this->assertArrayNotHasKey( 'button_color', $stored );
		$this->assertArrayNotHasKey( 'button_own_color', $stored );
		$this->assertArrayNotHasKey( 'button_alignment', $stored );
		$this->assertArrayNotHasKey( 'product_summary', $stored );
		$this->assertArrayNotHasKey( 'hide_on_customer_pages', $stored );
		$this->assertArrayNotHasKey( 'campaign_name', $stored );
		$this->assertArrayNotHasKey( 'default_share_image', $stored );
		$this->assertArrayNotHasKey( 'heading_tag', $stored );
		$this->assertArrayNotHasKey( 'placement_icons', $stored );
		$this->assertArrayNotHasKey( 'announce_new_tab', $stored );
	}

	public function testImportRejectsOtherFilesAndKeepsSettings(): void {
		$this->_setRole( 'administrator' );
		update_option( 'zm_shbt_fld', array( 'title' => 'Untouched' ) );
		$files = array( '', 'not json', '[]', '{"plugin":"html-social-share-buttons","settings":[1]}', '{"plugin":"html-social-share-buttons","settings":{"icons":[1]}}', '{"plugin":"html-social-share-buttons","settings":{"share_templates":{"x":true}}}', '{"plugin":"html-social-share-buttons","settings":{"title":"Changed","placement_icons":{"show_left":true}}}', '{"plugin":"html-social-share-buttons","settings":{"title":"Changed","post_types":[[1]]}}', '{"plugin":"html-social-share-buttons","settings":{"title":"Changed","icons":{"x":"maybe"}}}', '{"plugin":"html-social-share-buttons","settings":{"title":["x"],"icons":"x"}}', '{"plugin":"html-social-share-buttons","settings":{"other":"x"}}', '{"plugin":"other","settings":{"title":"x"}}', '{"plugin":"html-social-share-buttons","settings":"x"}' );
		foreach ( $files as $file ) {
			$_POST = wp_slash( array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ), 'file' => $file ) );
			$this->assertFalse( $this->requestJson( 'hssb_import_settings' )['success'], $file );
		}
		$this->assertSame( 'Untouched', get_option( 'zm_shbt_fld' )['title'] );
	}

	public function testSaveAndImportReportAFailedWrite(): void {
		$this->_setRole( 'administrator' );
		update_option( 'zm_shbt_fld', array( 'title' => 'Untouched' ) );
		$requests = array(
			'zm_sh_save_settings'  => array( 'settings' => 'zm_shbt_fld%5Btitle%5D=Changed' ),
			'hssb_import_settings' => array( 'file' => '{"plugin":"html-social-share-buttons","settings":{"title":"Changed"}}' ),
		);
		// wpdb refuses an empty query, as it would a statement the database rejects.
		$refuseWrite = static function ( $query ) {
			return 0 === strpos( $query, 'UPDATE' ) && false !== strpos( $query, 'zm_shbt_fld' ) ? '' : $query;
		};
		add_filter( 'query', $refuseWrite );
		foreach ( $requests as $action => $fields ) {
			$_POST = wp_slash( array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) ) + $fields );
			$response = $this->requestJson( $action );
			$this->assertFalse( $response['success'], $action );
			$this->assertStringContainsString( 'could not be', $response['data']['message'] );
		}
		remove_filter( 'query', $refuseWrite );
		$this->assertSame( 'Untouched', get_option( 'zm_shbt_fld' )['title'] );

		// Saving the same values again writes nothing and is still a success.
		foreach ( array( 1, 2 ) as $attempt ) {
			$_POST = wp_slash( array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) ) + $requests['zm_sh_save_settings'] );
			$this->assertTrue( $this->requestJson( 'zm_sh_save_settings' )['success'], (string) $attempt );
		}
	}

	public function testExportImportAndResetNeedTheManageOptionsCapability(): void {
		$this->_setRole( 'editor' );
		update_option( 'zm_shbt_fld', array( 'title' => 'Untouched' ) );
		foreach ( array( 'hssb_export_settings', 'hssb_import_settings', 'hssb_reset_settings' ) as $action ) {
			$_POST = wp_slash(
				array(
					'nonce' => wp_create_nonce( 'zm_sh_admin' ),
					'file'  => '{"plugin":"html-social-share-buttons","settings":{"title":"Changed"}}',
				)
			);
			$this->assertFalse( $this->requestJson( $action )['success'], $action );
		}
		$this->assertSame( 'Untouched', get_option( 'zm_shbt_fld' )['title'] );
	}

	public function testExportImportAndResetRejectAnInvalidNonce(): void {
		$this->_setRole( 'administrator' );
		update_option( 'zm_shbt_fld', array( 'title' => 'Untouched' ) );
		foreach ( array( 'hssb_export_settings', 'hssb_import_settings', 'hssb_reset_settings' ) as $action ) {
			$_POST = wp_slash( array( 'nonce' => 'wrong', 'file' => '{"plugin":"html-social-share-buttons","settings":{"title":"Changed"}}' ) );
			$_REQUEST = $_POST;
			try {
				$this->_handleAjax( $action );
				$this->fail( $action );
			} catch ( WPAjaxDieStopException $exception ) {
				$this->assertSame( '-1', $exception->getMessage() );
			}
		}
		$this->assertSame( 'Untouched', get_option( 'zm_shbt_fld' )['title'] );
	}

	public function testBackupLeavesAddonNetworksAloneAndKeepsLegacyOffValues(): void {
		$this->_setRole( 'administrator' );
		$stored = array(
			'title'           => 'Source',
			'icons'           => array( 'facebook' => false, 'x' => '1', 'addon-network' => 'source' ),
			'share_templates' => array( 'x' => 'https://example.com/?u=%%permalink%%', 'addon-network' => 'https://addon.test/?key=source' ),
			'profile_links'   => array( 'addon-network' => 'https://addon.test/source' ),
			'show_in'         => array( 'show_after_post' => '1', 'addon-placement' => '1' ),
		);
		$this->seedStoredOption( $stored );
		$_POST = array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) );
		$export = $this->requestJson( 'hssb_export_settings' );
		$this->assertStringNotContainsString( 'addon', wp_json_encode( $export['data'] ) );

		$this->seedStoredOption(
			array(
				'icons'           => array( 'linkedin' => '1', 'addon-network' => 'target' ),
				'share_templates' => array( 'addon-network' => 'https://addon.test/?key=target' ),
			)
		);
		$_POST = wp_slash( array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ), 'file' => wp_json_encode( $export['data'] ) ) );
		$this->assertTrue( $this->requestJson( 'hssb_import_settings' )['success'] );

		$after = get_option( 'zm_shbt_fld' );
		$this->assertEquals( array( 'facebook' => false, 'x' => '1', 'addon-network' => 'target' ), $after['icons'] );
		$this->assertSame( 'https://addon.test/?key=target', $after['share_templates']['addon-network'] );
		$this->assertSame( 'https://example.com/?u=%%permalink%%', $after['share_templates']['x'] );
	}

	public function testBackupKeepsOpaqueValuesUnderBuiltInKeys(): void {
		$this->_setRole( 'administrator' );
		$this->seedStoredOption( array( 'title' => 'Source', 'icons' => array( 'x' => '1', 'native' => 'addon-mode' ) ) );
		$_POST = array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) );
		$export = $this->requestJson( 'hssb_export_settings' );
		$this->assertArrayNotHasKey( 'native', $export['data']['settings']['icons'] );

		$this->seedStoredOption( array( 'icons' => array( 'native' => 'target-mode' ) ) );
		$this->importFile( $export['data'] );
		$this->assertEquals( array( 'x' => '1', 'native' => 'target-mode' ), get_option( 'zm_shbt_fld' )['icons'] );
	}

	/**
	 * @dataProvider backupRenderingProvider
	 */
	public function testBackupKeepsTheAutomaticButtons( $stored ): void {
		$this->_setRole( 'administrator' );
		if ( null === $stored ) {
			delete_option( 'zm_shbt_fld' );
		} else {
			$this->seedStoredOption( $stored );
		}
		$postId = self::factory()->post->create( array( 'post_title' => 'Backup', 'post_content' => 'Body' ) );
		$before = $this->automaticButtons( $postId );
		$this->assertStringContainsString( 'zmshbt', $before );
		$_POST = array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) );
		$export = $this->requestJson( 'hssb_export_settings' );

		$this->seedStoredOption( array( 'title' => 'Target', 'icons' => array( 'reddit' => '1' ) ) );
		$this->importFile( $export['data'] );

		$this->assertSame( $before, $this->automaticButtons( $postId ) );
	}

	public function backupRenderingProvider(): array {
		$placement = array( 'show_in' => array( 'show_after_post' => '1' ), 'show_after_post' => 'square', 'iconset' => 'flat' );

		return array(
			'never saved'       => array( null ),
			'legacy off value'  => array( $placement + array( 'icons' => array( 'facebook' => false, 'linkedin' => '1' ) ) ),
			'other on values'   => array( $placement + array( 'icons' => array( 'native' => 'yes', 'copy' => 'yes', 'facebook' => 'true', 'threads' => 'unknown' ) ) ),
			'mixed X templates' => array(
				$placement + array(
					'icons'           => array( 'x' => '1' ),
					'share_templates' => array( 'x' => '', 'twitter' => 'https://x.com/intent/tweet?text=%%title%%' ),
				),
			),
			'legacy X template' => array(
				$placement + array(
					'icons'           => array( 'twitter' => '1' ),
					'share_templates' => array( 'twitter' => 'https://x.com/intent/tweet?text=Custom%20%%title%%&url=%%permalink%%' ),
				),
			),
		);
	}

	public function testUnusualStoredValuesStillGiveAnImportableFile(): void {
		$this->_setRole( 'administrator' );
		$options = array(
			array( 'addon_flag' => true ),
			array( 'share_templates' => array( 'x' => true, 'twitter' => 'https://x.com/intent/tweet?text=%%title%%' ) ),
			array( 'title' => array( 'broken' ), 'icons' => 'broken', 'post_types' => array( 3 => 'page', 5 => array() ) ),
		);
		foreach ( $options as $option ) {
			$this->seedStoredOption( $option );
			$_POST = array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ) );
			$export = $this->requestJson( 'hssb_export_settings' );
			$this->assertNotEmpty( $export['data']['settings'] );
			$this->importFile( $export['data'] );
		}
	}

	private function automaticButtons( $postId ): string {
		$this->go_to( get_permalink( $postId ) );
		the_post();
		$html = apply_filters( 'the_content', get_the_content() );
		// The front-end request above leaves the AJAX screen.
		set_current_screen( 'ajax' );

		return $html;
	}

	private function importFile( array $data ): void {
		$_POST = wp_slash( array( 'nonce' => wp_create_nonce( 'zm_sh_admin' ), 'file' => wp_json_encode( $data ) ) );
		$this->assertTrue( $this->requestJson( 'hssb_import_settings' )['success'] );
	}

	private function pluginSettings() {
		return \Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->settings()->load();
	}

	public function testSettingsSearchHandlesNonStringQuerySafely(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'query' => array( 'Contract' ),
		);

		$response = $this->requestJson( 'zm_sh_search_content' );

		$this->assertTrue( $response['success'] );
		$this->assertSame( array(), $response['data'] );
	}

	public function testSettingsSaveRejectsMaliciousFieldsAndCorruptedIconsetType(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce'    => wp_create_nonce( 'zm_sh_admin' ),
			'settings' => http_build_query(
				array(
					'zm_shbt_fld' => array(
						'title'            => 'Hardened',
						'iconset'          => 'unregistered-pack',
						'iconset_type'     => 'circle',
						'show_left'        => '<script>alert(1)</script>',
						'show_in'          => array(
							'show_left'   => '1',
							'forged_slot' => '1',
						),
						'icons'            => array(
							'facebook' => '1',
							'evil'     => '<svg>',
						),
						'forged_top_level' => '1',
					),
				)
			),
		);

		$response = $this->requestJson( 'zm_sh_save_settings' );
		$stored   = get_option( 'zm_shbt_fld' );

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'Hardened', $stored['title'] );
		$this->assertSame( 'bootstrap-solid', $stored['iconset'] );
		$this->assertSame( 'circle', $stored['iconset_type'] );
		$this->assertSame( 'circle', $stored['show_left'] );
		$this->assertSame( array( 'show_left' => '1' ), $stored['show_in'] );
		$this->assertSame( array( 'facebook' => '1' ), $stored['icons'] );
		$this->assertArrayNotHasKey( 'forged_top_level', $stored );
	}

	public function testSettingsSearchRejectsUsersWithoutManageOptions(): void {
		$this->_setRole( 'subscriber' );
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'query' => 'Contract Search',
		);

		$response = $this->requestJson( 'zm_sh_search_content' );

		$this->assertFalse( $response['success'] );
		$this->assertSame(
			'You are not allowed to search content.',
			$response['data']['message']
		);
	}

	public function testSettingsSavePreservesTheLegacyResponseAndStoredShape(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'settings' => http_build_query(
				array(
					'zm_shbt_fld' => array(
						'title' => 'AJAX contract title',
						'iconset' => 'flat',
						'show_in' => array( 'show_left' => '1' ),
						'icons' => array( 'facebook' => '1', 'x' => '1' ),
						'use_port' => '1',
						'show_for_current_user' => '0',
						'show_for_logged_in_user' => '1',
						'show_for_logged_out_user' => '0',
					),
				)
			),
		);

		$response = $this->requestJson( 'zm_sh_save_settings' );
		$expected = array(
			'title' => 'AJAX contract title',
			'iconset' => 'flat',
			'show_in' => array( 'show_left' => '1' ),
			'icons' => array( 'facebook' => '1', 'x' => '1' ),
			'show_for_current_user' => false,
			'show_for_logged_in_user' => true,
			'show_for_logged_out_user' => false,
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'Settings saved.', $response['data']['message'] );
		$this->assertSame( $expected, $response['data']['options'] );
		$this->assertSame( $expected, get_option( 'zm_shbt_fld' ) );
	}

	public function testSettingsSavePreservesRetiredValuesAndIgnoresForgedControls(): void {
		$this->_setRole( 'administrator' );
		foreach ( array( array(), array( 'g_analytics' => false, 'use_port' => null ), array( 'g_analytics' => array( 'opaque' ), 'use_port' => 'false' ) ) as $original ) {
			$this->seedStoredOption( $original );
			$_POST = array(
				'nonce' => wp_create_nonce( 'zm_sh_admin' ),
				'settings' => http_build_query( array( 'zm_shbt_fld' => array( 'title' => 'Saved', 'g_analytics' => '1', 'use_port' => '1' ) ) ),
			);
			$response = $this->requestJson( 'zm_sh_save_settings' );
			$this->assertTrue( $response['success'] );
			$stored = get_option( 'zm_shbt_fld' );
			foreach ( array( 'g_analytics', 'use_port' ) as $key ) {
				$this->assertSame( array_key_exists( $key, $original ), array_key_exists( $key, $stored ) );
				if ( array_key_exists( $key, $original ) ) {
					$this->assertSame( $original[ $key ], $stored[ $key ] );
				}
			}
		}
	}

	public function testSettingsSavePreservesExtensionKeysAndDisabledNetworkTemplates(): void {
		$this->_setRole( 'administrator' );
		$this->seedStoredOption(
			array(
				'title'                 => 'Before',
				'extension_owned_state' => array( 'keep' => true ),
				'icons'                 => array( 'extension-network' => 'custom-state' ),
				'share_templates'       => array(
					'telegram' => 'https://t.me/share/url?url=%%permalink%%&text=%%title%%',
					'extension-network' => 'https://example.test/share?url=%%permalink%%',
				),
				'profile_link_placements' => array( 'extension-placement' => 'custom-mode' ),
				'placement_icons'         => array( 'extension-placement' => array( 'opaque' ), 'show_left' => 'x', 'show_right' => 'line', 'product_summary' => 'copy' ),
			)
		);
		$_POST = array(
			'nonce'    => wp_create_nonce( 'zm_sh_admin' ),
			'settings' => http_build_query(
				array(
					'zm_shbt_fld' => array(
						'title'           => 'After',
						'iconset'         => 'default',
						'icons'           => array( 'facebook' => '1' ),
						'share_templates' => array(
							'telegram' => 'https://t.me/share/url?url=%%permalink%%&text=%%title%%',
						),
						'placement_icons' => array( 'show_right' => '', 'show_after_post' => 'Twitter, copy,copy', 'extension-placement' => 'x', 'show_before_post' => array( 'x' ) ),
					),
				)
			),
		);

		$response = $this->requestJson( 'zm_sh_save_settings' );
		$stored = get_option( 'zm_shbt_fld' );

		$this->assertTrue( $response['success'] );
		$this->assertSame( array( 'keep' => true ), $stored['extension_owned_state'] );
		$this->assertSame( 'custom-state', $stored['icons']['extension-network'] );
		$this->assertSame(
			'https://t.me/share/url?url=%%permalink%%&text=%%title%%',
			$stored['share_templates']['telegram']
		);
		$this->assertSame(
			'https://example.test/share?url=%%permalink%%',
			$stored['share_templates']['extension-network']
		);
		$this->assertSame( 'custom-mode', $stored['profile_link_placements']['extension-placement'] );
		// The form sends each list that is still there.
		$this->assertEquals( array( 'extension-placement' => array( 'opaque' ), 'show_right' => '', 'show_after_post' => 'x,copy' ), $stored['placement_icons'] );
	}

	public function testAPageFromBeforeTheListsOfPlacementsKeepsThem(): void {
		$this->_setRole( 'administrator' );
		$lists = array( 'show_left' => 'x,copy', 'product_summary' => '', 'extension-placement' => array( 'opaque' ) );
		$cases = array(
			'page of an older version'   => array( array(), $lists ),
			'page without an own choice' => array( array( 'placement_icons' => array( '' ) ), array( 'extension-placement' => array( 'opaque' ) ) ),
		);
		foreach ( $cases as $name => list( $sent, $expected ) ) {
			$this->seedStoredOption( array( 'title' => 'Before', 'placement_icons' => $lists ) );
			$_POST = array(
				'nonce'    => wp_create_nonce( 'zm_sh_admin' ),
				'settings' => http_build_query( array( 'zm_shbt_fld' => array( 'title' => 'After' ) + $sent ) ),
			);

			$this->assertTrue( $this->requestJson( 'zm_sh_save_settings' )['success'], $name );
			$this->assertEquals( array( 'title' => 'After', 'placement_icons' => $expected ), get_option( 'zm_shbt_fld' ), $name );
		}
	}

	public function testASaveReplacesAStoredValueThatIsNoArray(): void {
		$this->_setRole( 'administrator' );
		foreach ( array( 'text', (object) array( 'placement_icons' => array( 'show_left' => 'x' ) ) ) as $stored ) {
			$this->seedStoredOption( $stored );
			$_POST = array(
				'nonce'    => wp_create_nonce( 'zm_sh_admin' ),
				'settings' => http_build_query( array( 'zm_shbt_fld' => array( 'title' => 'After' ) ) ),
			);

			$this->assertTrue( $this->requestJson( 'zm_sh_save_settings' )['success'], gettype( $stored ) );
			$this->assertSame( array( 'title' => 'After' ), get_option( 'zm_shbt_fld' ), gettype( $stored ) );
		}
	}

	private function seedStoredOption( $value ) {
		global $wpdb;
		update_option( 'zm_shbt_fld', array( 'title' => 'seed' ) );
		$wpdb->update(
			$wpdb->options,
			array( 'option_value' => maybe_serialize( $value ) ),
			array( 'option_name' => 'zm_shbt_fld' )
		);
		wp_cache_delete( 'zm_shbt_fld', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
	}

	public function testSettingsSavePersistsOnlyExplicitPlacementProfileOverrides(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'settings' => http_build_query(
				array(
					'zm_shbt_fld' => array(
						'profile_link_placements' => array(
							'show_left'        => 'none',
							'show_right'       => 'inherit',
							'show_before_post' => 'invalid',
						),
					),
				)
			),
		);

		$response = $this->requestJson( 'zm_sh_save_settings' );
		$expected = array(
			'profile_link_placements' => array( 'show_left' => 'none' ),
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( $expected, $response['data']['options'] );
		$this->assertSame( $expected, get_option( 'zm_shbt_fld' ) );
	}

	public function testSettingsSaveRejectsMissingSettings(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'settings' => '',
		);

		$response = $this->requestJson( 'zm_sh_save_settings' );

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'No settings were received.', $response['data']['message'] );
	}

	public function testSettingsAjaxRejectsAnInvalidNonce(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce' => 'invalid',
			'query' => 'Contract Search',
		);

		try {
			$this->_handleAjax( 'zm_sh_search_content' );
			$this->fail( 'Expected the invalid AJAX nonce to terminate the request.' );
		} catch ( WPAjaxDieStopException $exception ) {
			$this->assertSame( '-1', $exception->getMessage() );
		}
	}

	public function testIconsetDetailAndPreviewResponseShapesRemainStable(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'iconset' => 'default',
		);

		$details = $this->requestJson( 'get_iconset_details' );
		$this->assertSame( 'Facebook', $details['facebook'] );
		$this->assertSame( 'X (formerly Twitter)', $details['x'] );

		$this->_last_response = '';
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'iconsetId' => 'default',
		);
		$preview = $this->requestRaw( 'get_iconset_preview' );

		$this->assertStringEndsWith( '/iconset/default/preview.png', $preview );
	}

	public function testIconsetDetailsServeEditorsButNotSubscribers(): void {
		$this->_setRole( 'editor' );
		$_POST = array(
			'nonce'   => wp_create_nonce( 'zm_sh_admin' ),
			'iconset' => 'default',
		);
		$details = $this->requestJson( 'get_iconset_details' );
		$this->assertSame( 'Facebook', $details['facebook'] );

		$this->_setRole( 'subscriber' );
		$_POST['nonce'] = wp_create_nonce( 'zm_sh_admin' );
		try {
			$this->requestRaw( 'get_iconset_details' );
			$this->fail( 'Expected a subscriber to be refused.' );
		} catch ( WPAjaxDieStopException $exception ) {
			$this->assertSame( 'Unauthorized', $exception->getMessage() );
		}
	}

	public function testIconsetObjectEndpointReturnsTheLegacyPublicProperties(): void {
		$this->_setRole( 'administrator' );
		$_POST = array(
			'nonce' => wp_create_nonce( 'zm_sh_admin' ),
			'iconsetId' => 'flat',
		);

		$iconSet = $this->requestJson( 'get_iconset' );

		$this->assertSame( 'flat', $iconSet['id'] );
		$this->assertSame( 'Flat', $iconSet['name'] );
		$this->assertSame( array( 'square', 'circle' ), $iconSet['types'] );
		$this->assertSame( 'Twitter.png', $iconSet['icons']['x']['image'] );
	}

	public function testIconsetEndpointsRejectNonStringPayloadsSafely(): void {
		$this->_setRole( 'administrator' );
		$nonce = wp_create_nonce( 'zm_sh_admin' );

		foreach ( array(
			'get_iconset'         => 'iconsetId',
			'get_iconset_details' => 'iconset',
		) as $action => $field ) {
			$_POST = array(
				'nonce' => $nonce,
				$field  => array( 'default' ),
			);
			try {
				$this->requestRaw( $action );
				$this->fail( 'Expected WPAjaxDieStopException for non-string ' . $action . ' payload.' );
			} catch ( WPAjaxDieStopException $exception ) {
				$this->assertSame( 'iconsetId' === $field ? 'Missing iconset ID' : 'Missing iconset', $exception->getMessage() );
			}
		}

		$_POST = array(
			'nonce'     => $nonce,
			'iconsetId' => array( 'default' ),
		);
		$this->assertSame( 'Missing iconset ID', $this->requestRaw( 'get_iconset_preview' ) );
	}

	public function testSettingsPageSanitizeAdminAndRenderPageHardening(): void {
		$this->_setRole( 'administrator' );
		$settingsPage = \Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->admin();
		$previousPost = $_POST;

		try {
			$_POST = array(
				'option_page' => array( 'zm_shbt_opt' ),
				'action'      => array( 'update' ),
			);
			$sanitized = $settingsPage->sanitizeAdmin( array( 'title' => 'Hardened Title' ) );
			$this->assertIsArray( $sanitized );
			$this->assertSame( 'Hardened Title', $sanitized['title'] );
		} finally {
			$_POST = $previousPost;
		}

		ob_start();
		$settingsPage->renderPage();
		$rendered = (string) ob_get_clean();
		$this->assertStringNotContainsString( 'tonicons.com', $rendered );
		$this->assertStringNotContainsString( 'desin_by', $rendered );
	}

	private function requestJson( $action ) {
		$response = $this->requestRaw( $action );
		$decoded = json_decode( $response, true );
		$this->assertIsArray( $decoded, 'AJAX response was not valid JSON: ' . $response );

		return $decoded;
	}

	private function requestRaw( $action ) {
		$this->_last_response = '';
		try {
			$this->_handleAjax( $action );
		} catch ( WPAjaxDieContinueException $exception ) {
			unset( $exception );
		} catch ( WPAjaxDieStopException $exception ) {
			if ( 'get_iconset_preview' !== $action ) {
				throw $exception;
			}

			return $exception->getMessage();
		}

		return $this->_last_response;
	}
}
