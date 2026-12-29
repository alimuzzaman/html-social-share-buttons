<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Migration\WordPressMigrationStateStore;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ShareContextFactory;

/**
 * @group multisite
 */
final class MultisiteSettingsContractTest extends WP_UnitTestCase {
	public function testSettingsRemainSiteLocalAndEmptyMigrationsWriteNoVersion(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'This contract requires phpunit.multisite.xml.dist.' );
		}

		$primarySiteId = get_current_blog_id();
		$secondarySiteId = self::factory()->blog->create();
		$primarySettings = array(
			'title' => 'Primary site',
			'icons' => array( 'facebook' => '1' ),
		);
		update_option( 'zm_shbt_fld', $primarySettings );

		switch_to_blog( $secondarySiteId );
		try {
			$this->assertFalse( get_option( 'zm_shbt_fld', false ) );
			$this->assertSame(
				array( 'fallback' => true ),
				LegacyApi::plugin()->settings()->readStored( array( 'fallback' => true ) )
			);
			$repository = LegacyApi::plugin()->settings();
			$secondarySettings = $repository->replaceStored(
				array(
					'title' => 'Secondary site',
					'icons' => array( 'x' => '1' ),
				)
			);
			$this->assertSame( $secondarySettings, get_option( 'zm_shbt_fld' ) );
			$this->assertFalse(
				get_option( WordPressMigrationStateStore::OPTION_NAME, false )
			);
		} finally {
			restore_current_blog();
		}

		$this->assertSame( $primarySiteId, get_current_blog_id() );
		$this->assertSame( $primarySettings, get_option( 'zm_shbt_fld' ) );
		$this->assertFalse(
			get_option( WordPressMigrationStateStore::OPTION_NAME, false )
		);
	}

	public function testPostsWithTheSameIdOnTwoSitesKeepTheirOwnImage(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'This contract requires phpunit.multisite.xml.dist.' );
		}

		$contexts = new ShareContextFactory();
		$post = static function ( $image, $password = '' ) {
			return wp_insert_post( array( 'import_id' => 90210, 'post_title' => 'Fish', 'post_status' => 'publish', 'post_password' => $password, 'post_content' => '<img src="https://example.org/' . $image . '">' ) );
		};
		$this->assertSame( 90210, $post( 'one.jpg' ) );
		$this->assertSame( 'https://example.org/one.jpg', $contexts->contentImage( 90210 )['url'] );

		foreach ( array( array( 'two.jpg', '', 'https://example.org/two.jpg' ), array( 'secret.jpg', 'word', '' ) ) as list( $image, $password, $expected ) ) {
			switch_to_blog( self::factory()->blog->create() );
			try {
				$this->assertSame( 90210, $post( $image, $password ) );
				$this->assertSame( $expected, $contexts->contentImage( 90210 )['url'] ?? '' );
			} finally {
				restore_current_blog();
			}
		}
		$this->assertSame( 'https://example.org/one.jpg', $contexts->contentImage( 90210 )['url'] );
	}
}
