<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\BetterLinks;

require_once dirname( __DIR__ ) . '/stubs/betterlinks.php';

/**
 * Sharing and creating BetterLinks short links, against a stub of the four
 * BetterLinks methods the integration calls.
 */
final class BetterLinksIntegrationTest extends WP_UnitTestCase {
	private $originalPost;

	protected function setUp(): void {
		parent::setUp();
		$this->originalPost = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		\BetterLinks\Helper::$links = array();
		\BetterLinks\Link\Utils::$suffix = '';
	}

	protected function tearDown(): void {
		$GLOBALS['post'] = $this->originalPost;
		\BetterLinks\Helper::$links = array();
		parent::tearDown();
	}

	public function testSharesThePublishedShortLinkOnlyWhenEnabled(): void {
		$postId = $this->post();
		$this->link( $postId );

		$this->configure( array() );
		$this->assertStringContainsString( rawurlencode( get_permalink( $postId ) ), $this->shareHtml( $postId ) );

		$this->configure( array( 'use_betterlinks' => true ) );
		$html = $this->shareHtml( $postId );
		$this->assertStringContainsString( rawurlencode( site_url( '/go/abc' ) ), $html );
		$this->assertStringNotContainsString( rawurlencode( get_permalink( $postId ) ), $html );
	}

	public function testACampaignNameLeavesTheShortLinkAsItIs(): void {
		$this->configure( array( 'use_betterlinks' => true, 'campaign_name' => 'Share buttons' ) );
		$postId = $this->post();
		$this->assertStringContainsString( rawurlencode( get_permalink( $postId ) . '&utm_source=' ), $this->shareHtml( $postId ) );

		$postId = $this->post();
		$this->link( $postId );
		$html = $this->shareHtml( $postId );
		$this->assertStringContainsString( rawurlencode( site_url( '/go/abc' ) ), $html );
		$this->assertStringNotContainsString( 'utm_', $html );
	}

	/**
	 * @dataProvider unusableStatuses
	 */
	public function testUnusableLinksFallBackToThePermalink( $status ): void {
		$postId = $this->post();
		$this->link( $postId, array( 'link_status' => $status ) );
		$this->configure( array( 'use_betterlinks' => true ) );

		$this->assertStringContainsString( rawurlencode( get_permalink( $postId ) ), $this->shareHtml( $postId ) );
	}

	public function unusableStatuses(): array {
		return array( array( 'draft' ), array( 'scheduled' ), array( 'expired' ) );
	}

	/**
	 * @dataProvider detouringLinks
	 */
	public function testLinksThatMayLeaveThePostAreNotShared( array $overrides ): void {
		$postId = $this->post();
		$this->link( $postId, $overrides );
		$this->configure( array( 'use_betterlinks' => true ) );

		$this->assertStringContainsString( rawurlencode( get_permalink( $postId ) ), $this->shareHtml( $postId ) );
	}

	public function detouringLinks(): array {
		return array(
			'rotation' => array( array( 'dynamic_redirect' => '{"type":"rotation","value":[]}' ) ),
			'expiry'   => array( array( 'expire' => '{"status":1,"type":"date"}' ) ),
		);
	}

	public function testInactiveProOptionsDoNotBlockSharing(): void {
		$postId = $this->post();
		$this->link( $postId, array( 'dynamic_redirect' => '{"type":"","value":[]}', 'expire' => '{"status":0}' ) );
		$this->configure( array( 'use_betterlinks' => true ) );

		$this->assertStringContainsString( rawurlencode( site_url( '/go/abc' ) ), $this->shareHtml( $postId ) );
	}

	public function testShortLinkTurnsOffTheBrowserUrlScript(): void {
		$postId = $this->post();
		$options = array(
			'url'                  => '%%permalink%%',
			'browser_url_eligible' => true,
			'browser_url_source'   => 'automatic_singular',
		);
		$this->configure( array( 'use_betterlinks' => true, 'use_browser_url' => true ) );
		$this->assertContains( 'browser_url', $this->outcome( $postId, $options )->frontendFeatures() );

		$postId = $this->post();
		$this->link( $postId );
		$this->assertNotContains( 'browser_url', $this->outcome( $postId, $options )->frontendFeatures() );
	}

	public function testLinkRewrittenByAProUtmTemplateIsSharedAndNotDuplicated(): void {
		$this->configure( array( 'use_betterlinks' => true ) );
		$postId = $this->post();
		$permalink = get_permalink( $postId );
		// What Pro does when its metabox or bulk generator creates the link.
		$rewritten = add_query_arg( 'utm_source', 'tpl', $permalink );
		$template = static function () use ( $rewritten ) {
			return $rewritten;
		};
		add_filter( 'betterlinks/link/auto_target_url', $template );
		apply_filters( 'betterlinks/link/auto_target_url', null, 1, array( 'target_url' => $permalink ) );
		remove_filter( 'betterlinks/link/auto_target_url', $template );
		$this->link( $postId, array( 'target_url' => $rewritten ) );

		$this->configure( array( 'use_betterlinks' => true, 'create_betterlinks' => true ) );
		wp_update_post( array( 'ID' => $postId, 'post_content' => 'Updated' ) );
		$this->assertCount( 1, \BetterLinks\Helper::$links );
		$this->assertStringContainsString( rawurlencode( site_url( '/go/abc' ) ), $this->shareHtml( $postId ) );
	}

	public function testExplicitUrlIsNotReplaced(): void {
		$postId = $this->post();
		$this->link( $postId );
		$this->configure( array( 'use_betterlinks' => true ) );

		$html = $this->shareHtml( $postId, array( 'url' => 'https://example.test/custom' ) );
		$this->assertStringContainsString( rawurlencode( 'https://example.test/custom' ), $html );
	}

	public function testShortLinkUsesTheProCustomDomain(): void {
		$postId = $this->post();
		$this->link( $postId );
		$this->configure( array( 'use_betterlinks' => true ) );
		$domain = static function () {
			return 'https://sho.rt/';
		};
		add_filter( 'betterlinks/site_url', $domain );
		$html = $this->shareHtml( $postId );
		remove_filter( 'betterlinks/site_url', $domain );

		$this->assertStringContainsString( rawurlencode( 'https://sho.rt/go/abc' ), $html );
	}

	public function testCreatesOneLinkPerPublishedPostOnlyWhenEnabled(): void {
		$this->configure( array( 'use_betterlinks' => true ) );
		$this->post();
		$this->assertCount( 0, \BetterLinks\Helper::$links );

		$this->configure( array( 'use_betterlinks' => true, 'create_betterlinks' => true ) );
		$this->post( array( 'post_status' => 'draft' ) );
		$this->post( array( 'post_password' => 'secret' ) );
		$this->assertCount( 0, \BetterLinks\Helper::$links );

		$postId = $this->post();
		wp_update_post( array( 'ID' => $postId, 'post_content' => 'Updated' ) );
		$this->assertCount( 1, \BetterLinks\Helper::$links );
		$this->assertStringContainsString( rawurlencode( site_url( '/go/link1' ) ), $this->shareHtml( $postId ) );
	}

	public function testDraftLinkIsNotReplacedByANewOne(): void {
		$this->configure( array() );
		$postId = $this->post();
		$this->link( $postId, array( 'link_status' => 'draft' ) );
		$this->configure( array( 'use_betterlinks' => true, 'create_betterlinks' => true ) );
		wp_update_post( array( 'ID' => $postId, 'post_content' => 'Updated' ) );

		$this->assertCount( 1, \BetterLinks\Helper::$links );
	}

	public function testCreatedLinkIsStillFoundWhenProAddsUtmParameters(): void {
		\BetterLinks\Link\Utils::$suffix = 'utm_source=share';
		$this->configure( array( 'use_betterlinks' => true, 'create_betterlinks' => true ) );
		$postId = $this->post();
		wp_update_post( array( 'ID' => $postId, 'post_content' => 'Updated' ) );

		$this->assertCount( 1, \BetterLinks\Helper::$links );
		$this->assertStringContainsString( rawurlencode( site_url( '/go/link1' ) ), $this->shareHtml( $postId ) );
	}

	public function testCreationFollowsThePostTypeSetting(): void {
		$this->configure(
			array( 'use_betterlinks' => true, 'create_betterlinks' => true, 'post_types' => array( 'page' ) )
		);
		$this->post();
		$this->assertCount( 0, \BetterLinks\Helper::$links );
		$this->post( array( 'post_type' => 'page' ) );
		$this->assertCount( 1, \BetterLinks\Helper::$links );
	}

	private function post( array $args = array() ) {
		return self::factory()->post->create( array_merge( array( 'post_status' => 'publish' ), $args ) );
	}

	private function link( $postId, array $overrides = array() ): void {
		\BetterLinks\Helper::$links[1] = array_merge(
			array(
				'ID'          => 1,
				'short_url'   => 'go/abc',
				'target_url'  => get_permalink( $postId ),
				'link_status' => 'publish',
			),
			$overrides
		);
	}

	private function configure( array $settings ): void {
		update_option( 'zm_shbt_fld', array_merge( array( 'icons' => array( 'facebook' => '1' ) ), $settings ) );
	}

	private function shareHtml( $postId, array $options = array() ) {
		return html_entity_decode( $this->outcome( $postId, $options )->html() );
	}

	private function outcome( $postId, array $options = array() ) {
		$this->go_to( get_permalink( $postId ) );
		$GLOBALS['post'] = get_post( $postId );

		return LegacyApi::plugin()->renderer()->render(
			array_merge( array( 'icons' => array( 'facebook' => '1' ) ), $options ),
			$postId
		);
	}
}
