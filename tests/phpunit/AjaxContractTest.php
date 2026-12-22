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
	}

	private function seedStoredOption( array $value ) {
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
