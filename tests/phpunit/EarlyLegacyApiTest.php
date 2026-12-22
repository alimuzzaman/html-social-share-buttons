<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;

/**
 * Themes may call the historical functions before the plugin boots on `init`.
 */
final class EarlyLegacyApiTest extends WP_UnitTestCase {
	private $property;
	private $plugin;

	protected function setUp(): void {
		parent::setUp();
		$this->property = new ReflectionProperty( LegacyApi::class, 'plugin' );
		if ( PHP_VERSION_ID < 80100 ) {
			$this->property->setAccessible( true );
		}
		$this->plugin = LegacyApi::plugin();
		$this->property->setValue( null, null );
	}

	protected function tearDown(): void {
		$this->property->setValue( null, $this->plugin );
		parent::tearDown();
	}

	public function testHistoricalFunctionsReturnEmptyResultsBeforeBoot(): void {
		$this->assertSame( '', zm_sh_btn( array( 'icons' => array( 'facebook' ) ) ) );
		$this->assertSame( '', zm_sh_shortcode_cb( array() ) );
		$this->assertSame( array(), zm_sh_get_default_share_templates() );
		$this->assertFalse( zm_sh_post_is_excluded( (object) array( 'ID' => 1 ), '1' ) );
	}
}
