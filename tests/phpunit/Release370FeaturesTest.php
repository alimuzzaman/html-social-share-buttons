<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;

final class Release370FeaturesTest extends WP_UnitTestCase {
	protected function setUp(): void {
		parent::setUp();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	protected function tearDown(): void {
		$_POST = array();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function render( array $options, $postId = 0 ) {
		return LegacyApi::plugin()->renderer()->render(
			array_merge(
				array(
					'iconset'      => 'bootstrap-solid',
					'iconset_type' => 'square',
					'class'        => 'in_shortcode',
					'icons'        => array( 'x' => 1, 'pinterest' => 1 ),
				),
				$options
			),
			$postId
		);
	}

	public function testDefaultButtonStyleAddsNoMarkupAndNoStylesheet(): void {
		$outcome = $this->render( array() );

		$this->assertStringNotContainsString( 'hssb-', $outcome->html() );
		$this->assertSame( array( 'bootstrap-solid' ), array_keys( $outcome->stylesheets() ) );
	}

	public function testButtonStyleAppliesToInlineButtonsAndKeepsRailsIconOnly(): void {
		update_option( 'zm_shbt_fld', array( 'button_size' => 'large', 'button_color' => 'mono', 'show_labels' => true ) );

		$inline = $this->render( array( 'icons' => array( 'x' => 1, 'copy' => 1 ) ) );
		$this->assertStringContainsString( 'square hssb-size--large hssb-color--mono hssb-labels', $inline->html() );
		$this->assertStringContainsString( "aria-label='Share on X'><span class='hssb-label'>X</span></a>", $inline->html() );
		$this->assertStringContainsString( "<span class='hssb-label'>Copy link</span></a>", $inline->html() );
		$this->assertArrayHasKey( 'hssb-button-appearance', $inline->stylesheets() );

		$rail = $this->render( array( 'class' => 'left', 'show_on' => 'show_left' ) );
		$this->assertStringContainsString( 'hssb-size--large hssb-color--mono', $rail->html() );
		$this->assertStringNotContainsString( 'hssb-label', $rail->html() );
	}

	public function testNativeShareFallbackLabelMatchesItsAccessibleName(): void {
		update_option( 'zm_shbt_fld', array( 'show_labels' => true ) );

		$this->assertStringContainsString(
			"aria-label='Copy link'><span class='hssb-label'>Copy link</span></a>",
			$this->render( array( 'icons' => array( 'native' => 1 ) ) )->html()
		);
	}

	public function testUnknownButtonStyleValuesFallBackToTheDefault(): void {
		update_option( 'zm_shbt_fld', array( 'button_size' => '"><script>', 'button_color' => array( 'mono' ), 'show_labels' => 'maybe' ) );

		$this->assertStringNotContainsString( 'hssb-', $this->render( array() )->html() );
	}

	public function testEmptyTitlePrintsNoHeading(): void {
		$this->assertStringNotContainsString( 'hssb-heading', $this->render( array( 'title' => ' ' ) )->html() );
		$this->assertStringContainsString( "<h3 class='hssb-heading'>Share</h3>", $this->render( array( 'title' => 'Share' ) )->html() );
	}

	public function testPostShareDetailsReplaceTitleTextAndImage(): void {
		update_option( 'blogdescription', 'Site tagline' );
		$postId = self::factory()->post->create( array( 'post_title' => 'Post title' ) );
		$options = array(
			'icons'           => array( 'x' => 1, 'pinterest' => 1, 'reddit' => 1 ),
			'share_templates' => array( 'reddit' => 'https://example.com/?d=%%description%%&u=%%permalink%%' ),
		);

		$before = $this->render( $options, $postId )->html();
		$this->assertStringContainsString( 'text=Post%20title', $before );
		$this->assertStringContainsString( 'd=Site%20tagline', $before );

		$this->saveMetabox(
			$postId,
			array(
				'_hssb_share_title' => 'Quote\'s "best" & <b>bold</b> \\ title',
				'_hssb_share_text'  => 'Custom text',
				'_hssb_share_image' => 'https://example.com/share.png?a=1&b=2',
			)
		);
		$this->assertSame( 'Quote\'s "best" & bold \\ title', get_post_meta( $postId, '_hssb_share_title', true ) );

		$after = $this->render( $options, $postId )->html();
		$this->assertStringContainsString( 'text=' . rawurlencode( 'Quote\'s "best" & bold \\ title' ), $after );
		$this->assertStringContainsString( 'd=Custom%20text', $after );
		$this->assertStringContainsString( 'media=' . rawurlencode( 'https://example.com/share.png?a=1&b=2' ), $after );
	}

	public function testMetaboxClearsEmptyDetailsAndRejectsUnsafeImages(): void {
		$postId = self::factory()->post->create();
		$this->saveMetabox( $postId, array( '_hssb_share_title' => 'Kept', '_hssb_share_image' => 'javascript:alert(1)' ) );
		$this->assertSame( 'Kept', get_post_meta( $postId, '_hssb_share_title', true ) );
		$this->assertFalse( metadata_exists( 'post', $postId, '_hssb_share_image' ) );

		// A form without the field, such as an add-on's own, leaves the value alone.
		$this->saveMetabox( $postId, array() );
		$this->assertSame( 'Kept', get_post_meta( $postId, '_hssb_share_title', true ) );

		$this->saveMetabox( $postId, array( '_hssb_share_title' => '  ' ) );
		$this->assertFalse( metadata_exists( 'post', $postId, '_hssb_share_title' ) );
	}

	public function testMetaboxShowsLabelledFieldsWithSavedValues(): void {
		$postId = self::factory()->post->create();
		update_post_meta( $postId, '_hssb_share_title', 'A "quoted" title' );
		ob_start();
		LegacyApi::plugin()->metabox()->render( get_post( $postId ) );
		$html = (string) ob_get_clean();

		foreach ( array( '_hssb_share_title', '_hssb_share_text', '_hssb_share_image' ) as $key ) {
			$this->assertStringContainsString( 'for="' . $key . '"', $html );
			$this->assertStringContainsString( 'id="' . $key . '"', $html );
		}
		$this->assertStringContainsString( 'value="A &quot;quoted&quot; title"', $html );
	}

	public function testShareQuoteBlockSharesTheQuoteAndThePostLink(): void {
		$postId = self::factory()->post->create( array( 'post_title' => 'Post title' ) );
		$this->go_to( get_permalink( $postId ) );
		$GLOBALS['post'] = get_post( $postId );
		$html = do_blocks(
			'<!-- wp:html-social-share/share-quote ' . wp_json_encode(
				array(
					'quote'    => 'Fast & <b>simple</b>',
					'citation' => 'Alim',
					'icons'    => array( 'x' ),
				)
			) . ' /-->'
		);

		$this->assertMatchesRegularExpression( '#<blockquote class="wp-block-quote[^"]*"><p[^>]*>Fast &amp; simple</p><cite>Alim</cite></blockquote>#', $html );
		$this->assertStringContainsString( 'hssb-quote', $html );
		$this->assertStringContainsString( 'text=' . rawurlencode( '“Fast & simple” — Alim' ), $html );
		$this->assertStringContainsString( rawurlencode( get_permalink( $postId ) ), $html );
		$this->assertStringNotContainsString( 'Post%20title', $html );
		$this->assertStringNotContainsString( 'hssb-heading', $html );
	}

	public function testShareQuoteReplacesTheDescriptionAndReachesNativeShare(): void {
		update_option( 'blogdescription', 'Site tagline' );
		update_option(
			'zm_shbt_fld',
			array( 'share_templates' => array( 'whatsapp' => 'https://wa.me/?text=%%description%%%20%%permalink%%' ) )
		);
		$html = LegacyApi::plugin()->block()->renderShareQuoteBlock(
			array( 'quote' => 'Ship small', 'icons' => array( 'whatsapp', 'native' ) )
		);

		$this->assertStringContainsString( 'text=' . rawurlencode( '“Ship small”' ), $html );
		$this->assertStringContainsString( "data-hssb-native-title='“Ship small”'", $html );
		$this->assertStringNotContainsString( 'tagline', $html );
	}

	public function testShareQuoteIgnoresASavedTemplateWithoutText(): void {
		update_option(
			'zm_shbt_fld',
			array( 'share_templates' => array( 'whatsapp' => 'https://wa.me/?text=%%permalink%%' ) )
		);
		$quote = LegacyApi::plugin()->block()->renderShareQuoteBlock( array( 'quote' => 'Ship small', 'icons' => array( 'whatsapp' ) ) );
		$this->assertStringContainsString( rawurlencode( '“Ship small”' ), $quote );

		$button = $this->render( array( 'icons' => array( 'whatsapp' => 1 ), 'title' => '' ) )->html();
		$this->assertStringContainsString( 'https://wa.me/?text=http', $button );
	}

	public function testAddonsCanStillRegisterTheNewNetworksOnce(): void {
		$registry = ( new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition\BuiltInNetworkProvider() )->createRegistry();
		$order = $registry->ids();
		$network = new \Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network( 'line', 'Add-on LINE', 'line', 'https://addon.test/?u=%%permalink%%', array( '%%permalink%%' ), false );
		$registry->register( $network );
		$this->assertSame( $network, $registry->get( 'line' ) );
		$this->assertSame( $order, $registry->ids() );

		$this->expectException( LogicException::class );
		$registry->register( $network );
	}

	public function testNewNetworksStayOffForOlderSavedSettings(): void {
		$postId = self::factory()->post->create( array( 'post_content' => 'Body' ) );
		$this->go_to( get_permalink( $postId ) );
		foreach ( array( array(), array( 'line' => false, 'teams' => '0' ) ) as $newNetworks ) {
			update_option(
				'zm_shbt_fld',
				array(
					'iconset'         => 'bootstrap-solid',
					'show_in'         => array( 'show_after_post' => '1' ),
					'show_after_post' => 'square',
					'icons'           => array( 'facebook' => '1' ) + $newNetworks,
				)
			);
			$this->go_to( get_permalink( $postId ) );
			the_post();
			$html = apply_filters( 'the_content', get_the_content() );
			$this->assertStringContainsString( "class='facebook'", $html );
			$this->assertStringNotContainsString( "class='line'", $html );
			$this->assertStringNotContainsString( "class='teams'", $html );
		}
	}

	public function testProfileLinksStayIconOnlyBesideNamedButtons(): void {
		update_option( 'zm_shbt_fld', array( 'show_labels' => true ) );
		$html = $this->render(
			array( 'icons' => array( 'x' => 1 ), 'profile_links' => array( 'facebook' => 'https://facebook.com/example' ) )
		)->html();

		$this->assertStringContainsString( 'zmshbt-profile-link', $html );
		$this->assertSame( 1, substr_count( $html, "class='hssb-label'" ) );
	}

	public function testShareQuoteBlockKeepsTheQuoteWhenButtonsAreHidden(): void {
		update_option( 'zm_shbt_fld', array( 'show_for_logged_out_user' => false ) );
		wp_set_current_user( 0 );
		$block = LegacyApi::plugin()->block();

		$html = $block->renderShareQuoteBlock( array( 'quote' => 'Still here' ) );
		$this->assertStringContainsString( 'Still here', $html );
		$this->assertStringNotContainsString( 'zmshbt', $html );
		$this->assertSame( '', $block->renderShareQuoteBlock( array( 'quote' => '  ' ) ) );
	}

	public function testNewNetworksStayOffForSitesThatNeverSavedSettings(): void {
		$states = LegacyApi::plugin()->settings()->load()->networkStates();

		$this->assertArrayNotHasKey( 'line', $states );
		$this->assertArrayNotHasKey( 'teams', $states );
	}

	private function saveMetabox( $postId, array $fields ) {
		$_POST = wp_slash( array_merge( array( 'zm_sh_mtbox' => wp_create_nonce( 'zm_sh_metabox' ) ), $fields ) );
		LegacyApi::plugin()->metabox()->save( $postId );
	}
}
