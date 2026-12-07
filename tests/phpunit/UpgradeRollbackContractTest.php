<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Migration\WordPressMigrationStateStore;

final class UpgradeRollbackContractTest extends WP_UnitTestCase {
	private $schema;

	protected function setUp(): void {
		parent::setUp();
		$this->schema = json_decode(
			(string) file_get_contents( dirname( __DIR__ ) . '/fixtures/settings-schema-baseline.json' ),
			true
		);
		delete_option( WordPressMigrationStateStore::OPTION_NAME );
	}

	public function testRepresentativeLastReleaseOptionIsReadWithoutBeingRewritten(): void {
		$optionName = $this->schema['option_name'];
		$stored = $this->schema['upgrade_rollback_case']['stored_2_2_6'];
		update_option( $optionName, $stored );

		$runtime = LegacyApi::plugin()->settings()->load();

		$this->assertSame(
			array(
				'facebook' => true,
				'linkedin' => true,
				'mail' => true,
				'x' => true,
			),
			array_intersect_key(
				$runtime->networkStates(),
				array_flip( array( 'facebook', 'linkedin', 'mail', 'x' ) )
			)
		);
		$this->assertSame( $stored, get_option( $optionName ) );
		$this->assertFalse( get_option( WordPressMigrationStateStore::OPTION_NAME, false ) );
	}

	public function testCanonicalRepositoryRoundTripKeepsTheLastReleaseOptionAndExtensionShape(): void {
		$optionName = $this->schema['option_name'];
		$stored = $this->schema['upgrade_rollback_case']['stored_2_2_6'];
		update_option( $optionName, $stored );

		$repository = LegacyApi::plugin()->settings();
		$saved = $repository->save( $repository->load() );

		$this->assertSame( $stored, $saved );
		$this->assertSame( $stored, get_option( $optionName ) );
		$this->assertArrayHasKey( 'twitter', $saved['icons'] );
		$this->assertArrayNotHasKey( 'x', $saved['icons'] );
		$this->assertSame( 'custom-enabled-value', $saved['icons']['mastodon'] );
		$this->assertSame( 'custom-enabled-value', $saved['icons']['fediverse_addon'] );
		$this->assertArrayNotHasKey( 'mastodon', $repository->load()->networkStates() );
		$this->assertTrue( $saved['third_party_flag'] );
		$this->assertFalse( get_option( WordPressMigrationStateStore::OPTION_NAME, false ) );

		$mapper = new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsRequestMapper(
			LegacyApi::plugin()->networks()->ids()
		);
		$replaced = $mapper->toStoredReplacement(
			$repository->load(),
			array(
				'title'   => 'Updated title',
				'iconset' => 'flat',
				'icons'   => array( 'facebook' => '1' ),
			),
			$stored
		);
		$this->assertSame( 'custom-enabled-value', $replaced['icons']['mastodon'] );
		$this->assertSame( 'custom-enabled-value', $replaced['icons']['fediverse_addon'] );
	}

	public function testRewriteRegistersNoActivationDeactivationOrUninstallMutation(): void {
		$plugin = 'html-social-share-buttons/html-social-share.php';

		$this->assertFalse( has_action( 'activate_' . $plugin ) );
		$this->assertFalse( has_action( 'deactivate_' . $plugin ) );
		$this->assertFalse( has_action( 'uninstall_' . $plugin ) );
		$this->assertFalse( get_option( WordPressMigrationStateStore::OPTION_NAME, false ) );
	}
}
