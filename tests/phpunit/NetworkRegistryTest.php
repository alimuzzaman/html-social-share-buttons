<?php

use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\HtmlRenderer;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\BuiltInNetworkProvider;

final class NetworkRegistryTest extends WP_UnitTestCase {
	public function testBuiltInNetworksHaveStableOrderAndTemplates(): void {
		$registry = ( new BuiltInNetworkProvider() )->createRegistry();

		$this->assertSame(
			array( 'facebook', 'x', 'linkedin', 'pinterest', 'telegram', 'bluesky', 'whatsapp', 'reddit', 'threads', 'mastodon', 'line', 'teams', 'tumblr', 'flipboard', 'hackernews', 'xing', 'copy', 'print', 'native', 'mail', 'sms' ),
			$registry->ids()
		);
		$this->assertSame( 'x', $registry->get( 'x' )->cssClass() );
		$this->assertSame( 'twitter', ( new HtmlRenderer() )->cssClass( $registry->get( 'x' ) ) );
		$this->assertFalse( $registry->get( 'telegram' )->enabledByDefault() );
		$this->assertSame(
			'https://bsky.app/intent/compose?text=%%title%%%0A%%permalink%%',
			$registry->get( 'bluesky' )->defaultShareTemplate()
		);
		foreach ( $registry->all() as $network ) {
			$this->assertNotSame( '', trim( $network->defaultShareTemplate() ) );
			$this->assertSame( 'copy' === $network->id(), $network->isCopyAction(), $network->id() );
			$this->assertSame( 'native' === $network->id(), $network->isNativeAction(), $network->id() );
			$this->assertSame( 'print' === $network->id(), $network->isPrintAction(), $network->id() );
			$this->assertSame( 'sms' === $network->id(), $network->isTextMessage(), $network->id() );
			$this->assertSame( in_array( $network->id(), array( 'copy', 'print', 'native' ), true ), $network->isPageAction(), $network->id() );
			$this->assertSame( in_array( $network->id(), array( 'mail', 'sms' ), true ), $network->opensApp(), $network->id() );
			// Later networks are off until someone chooses them.
			$this->assertSame( in_array( $network->id(), array( 'facebook', 'x', 'linkedin', 'pinterest', 'mail' ), true ), $network->enabledByDefault(), $network->id() );
		}
		$this->assertSame( array( 'copy', 'print', 'native' ), $registry->pageActionIds() );
	}

	public function testNetworksWithoutAShareButtonAreOnlyForProfileLinks(): void {
		$registry = ( new BuiltInNetworkProvider() )->createRegistry();

		$this->assertSame(
			array( 'facebook', 'x', 'linkedin', 'pinterest', 'telegram', 'bluesky', 'whatsapp', 'reddit', 'threads', 'mastodon', 'line', 'teams', 'tumblr', 'flipboard', 'hackernews', 'xing', 'instagram', 'youtube', 'tiktok', 'github', 'rss', 'mail' ),
			array_keys( $registry->forProfileLinks() )
		);
		$this->assertFalse( $registry->has( 'youtube' ) );
		$this->assertCount( 21, $registry->all() );
		$this->assertCount( 21, $registry->inOrder( array( 'youtube', 'mail' ) ) );
		$this->assertSame( 'mail', $registry->inOrder( array( 'youtube', 'mail' ) )[0]->id() );

		$this->expectException( InvalidArgumentException::class );
		$registry->get( 'youtube' );
	}

	public function testUnknownNetworkKindsAreRejected(): void {
		$this->expectException( InvalidArgumentException::class );
		new Network( 'custom', 'Custom', 'custom', '%%permalink%%', array( '%%permalink%%' ), false, 'popup' );
	}

	public function testDuplicateNetworkIdsAreRejected(): void {
		$registry = ( new BuiltInNetworkProvider() )->createRegistry();

		$this->expectException( LogicException::class );
		$registry->register(
			new Network(
				'facebook',
				'Duplicate',
				'duplicate',
				'https://example.test/?url=%%permalink%%',
				array( '%%permalink%%' ),
				false
			)
		);
	}

	public function testUndeclaredTemplatePlaceholdersAreRejected(): void {
		$this->expectException( InvalidArgumentException::class );

		new Network(
			'example',
			'Example',
			'example',
			'https://example.test/?url=%%permalink%%&title=%%title%%',
			array( '%%permalink%%' ),
			false
		);
	}
}
