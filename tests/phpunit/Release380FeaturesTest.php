<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;

final class Release380FeaturesTest extends WP_UnitTestCase {
	protected function setUp(): void {
		parent::setUp();
		update_option( 'blogname', 'Tom & Jerry' );
		update_option( 'blogdescription', 'Site tagline' );
		update_option( 'zm_shbt_fld', array( 'social_preview_tags' => true ) );
	}

	protected function tearDown(): void {
		remove_all_filters( 'hssb/social_preview_tags' );
		remove_all_actions( 'wp_head', 77 );
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function tagsAt( $url ) {
		$this->go_to( $url );
		ob_start();
		LegacyApi::plugin()->service( 'preview' )->output();
		$html = (string) ob_get_clean();
		preg_match_all( '/<meta (property|name)="([^"]+)" content="([^"]*)" \/>/', $html, $matches, PREG_SET_ORDER );
		$tags = array();
		foreach ( $matches as $match ) {
			$this->assertArrayNotHasKey( $match[2], $tags );
			$this->assertSame( 0 === strpos( $match[2], 'twitter:' ) ? 'name' : 'property', $match[1] );
			$tags[ $match[2] ] = html_entity_decode( $match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		$this->assertSame( count( $tags ), substr_count( $html, '<meta' ) );

		return $tags;
	}

	private function post( array $fields = array() ) {
		return self::factory()->post->create(
			array_merge( array( 'post_title' => 'Fish &amp; "chips"', 'post_excerpt' => '', 'post_content' => 'Body' ), $fields )
		);
	}

	private function featuredImage( $postId ) {
		$imageId = self::factory()->attachment->create_object(
			'2026/12/photo.jpg',
			$postId,
			array( 'post_mime_type' => 'image/jpeg', 'post_type' => 'attachment' )
		);
		wp_update_attachment_metadata( $imageId, array( 'width' => 800, 'height' => 420, 'file' => '2026/12/photo.jpg', 'sizes' => array() ) );
		update_post_meta( $imageId, '_wp_attachment_image_alt', 'A "plate"' );
		set_post_thumbnail( $postId, $imageId );

		return wp_get_attachment_url( $imageId );
	}

	public function testPreviewTagsAreOffUntilTheOptionIsExactlyOn(): void {
		$url = get_permalink( $this->post() );
		foreach ( array( array(), array( 'social_preview_tags' => 'maybe' ), array( 'social_preview_tags' => '0' ) ) as $option ) {
			update_option( 'zm_shbt_fld', $option );
			$this->assertSame( array(), $this->tagsAt( $url ) );
		}
	}

	public function testPreviewTagsRunInTheHeadAfterJetpackDecides(): void {
		$this->assertSame( 5, has_action( 'wp_head', array( LegacyApi::plugin()->service( 'preview' ), 'output' ) ) );
	}

	public function testPostTagsUseThePostWhenNoShareDetailsAreSet(): void {
		// Store the script as an administrator would. Without that right WordPress saves only its text.
		kses_remove_filters();
		$postId = $this->post( array( 'post_content' => '<!-- wp:list --><ul><li>One</li><li>Two</li></ul><!-- /wp:list --><script>bad()</script><p>AT&amp;T</p>' ) );
		$image = $this->featuredImage( $postId );

		$this->assertSame(
			array(
				'og:type'         => 'article',
				'og:site_name'    => 'Tom & Jerry',
				'og:title'        => 'Fish & “chips”',
				'og:description'  => 'One Two AT&T',
				'og:url'          => get_permalink( $postId ),
				'og:image'        => $image,
				'og:image:width'  => '800',
				'og:image:height' => '420',
				'og:image:alt'    => 'A "plate"',
				'twitter:card'    => 'summary_large_image',
			),
			$this->tagsAt( get_permalink( $postId ) )
		);
	}

	public function testShareDetailsComeFirstAndStayEscaped(): void {
		$postId = $this->post( array( 'post_excerpt' => 'Manual excerpt' ) );
		$this->featuredImage( $postId );
		$this->assertSame( 'Manual excerpt', $this->tagsAt( get_permalink( $postId ) )['og:description'] );

		update_post_meta( $postId, '_hssb_share_title', 'Share "title" \'here\' & now' );
		update_post_meta( $postId, '_hssb_share_text', 'Share > text' );
		update_post_meta( $postId, '_hssb_share_image', 'https://example.com/a.png?x=1&y=2' );
		$tags = $this->tagsAt( get_permalink( $postId ) );

		$this->assertSame( 'Share "title" \'here\' & now', $tags['og:title'] );
		$this->assertSame( 'Share > text', $tags['og:description'] );
		$this->assertSame( 'https://example.com/a.png?x=1&y=2', $tags['og:image'] );
		$this->assertArrayNotHasKey( 'og:image:width', $tags );
		$this->assertSame( 'summary_large_image', $tags['twitter:card'] );
	}

	public function testReadingThePostRunsNoShortcodeAndNoContentFilter(): void {
		$runs = 0;
		$count = static function ( $value = '' ) use ( &$runs ) {
			++$runs;

			return is_string( $value ) ? $value : '';
		};
		add_shortcode( 'hssb_probe', $count );
		add_filter( 'the_content', $count );
		$postId = $this->post( array( 'post_content' => 'Before [hssb_probe] after ' . str_repeat( 'word ', 60 ) ) );
		$tags = $this->tagsAt( get_permalink( $postId ) );
		remove_shortcode( 'hssb_probe' );
		remove_filter( 'the_content', $count );

		$this->assertSame( 0, $runs );
		$this->assertStringStartsWith( 'Before after word', $tags['og:description'] );
		$this->assertStringEndsWith( 'word…', $tags['og:description'] );
		$this->assertSame( 'summary', $tags['twitter:card'] );
	}

	public function testTheDescriptionLeavesOutBlocksThatVisitorsDoNotSee(): void {
		$paragraph = static function ( $text, $attributes = '' ) {
			return '<!-- wp:paragraph ' . $attributes . '--><p>' . $text . '</p><!-- /wp:paragraph -->';
		};
		$hidden = '{"metadata":{"blockVisibility":false}} ';
		$cases = array(
			'block of another plugin'  => '<!-- wp:demo/members --><div>' . $paragraph( 'SECRET' ) . '</div><!-- /wp:demo/members -->',
			'block hidden by a plugin' => $paragraph( 'SECRET', '{"className":"members-only"} ' ),
		);
		// WordPress 6.9 added the choice to hide a block. Older versions show such a block.
		if ( version_compare( get_bloginfo( 'version' ), '6.9', '>=' ) ) {
			$cases['hidden paragraph'] = $paragraph( 'SECRET', $hidden );
			$cases['hidden group'] = '<!-- wp:group ' . $hidden . '--><div class="wp-block-group">' . $paragraph( 'SECRET' ) . '</div><!-- /wp:group -->';
		}
		$membersOnly = static function ( $html, $block ) {
			return 'members-only' === ( $block['attrs']['className'] ?? '' ) ? '' : $html;
		};
		register_block_type( 'demo/members', array( 'render_callback' => '__return_empty_string' ) );
		add_filter( 'render_block', $membersOnly, 10, 2 );
		$descriptions = array();
		foreach ( $cases as $name => $content ) {
			$postId = $this->post( array( 'post_content' => $content . $paragraph( 'Open to all.' ) ) );
			$descriptions[ $name ] = $this->tagsAt( get_permalink( $postId ) )['og:description'];
		}
		remove_filter( 'render_block', $membersOnly );
		unregister_block_type( 'demo/members' );

		$this->assertSame( array_fill_keys( array_keys( $cases ), 'Open to all.' ), $descriptions );
	}

	public function testAProtectedPostRevealsOnlyItsShareDetails(): void {
		$postId = $this->post( array( 'post_password' => 'secret', 'post_content' => 'Hidden body', 'post_excerpt' => 'Hidden excerpt' ) );
		$this->featuredImage( $postId );
		$tags = $this->tagsAt( get_permalink( $postId ) );
		$this->assertArrayNotHasKey( 'og:description', $tags );
		$this->assertArrayNotHasKey( 'og:image', $tags );

		// WordPress shows the title of a protected post to everyone.
		$this->assertSame( 'Protected: Fish & “chips”', $tags['og:title'] );

		// The same after the visitor has entered the password.
		require_once ABSPATH . WPINC . '/class-phpass.php';
		$_COOKIE[ 'wp-postpass_' . COOKIEHASH ] = ( new PasswordHash( 8, true ) )->HashPassword( 'secret' );
		$this->assertFalse( post_password_required( $postId ) );
		$this->assertSame( $tags, $this->tagsAt( get_permalink( $postId ) ) );
		unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );

		update_post_meta( $postId, '_hssb_share_text', 'Public teaser' );
		$this->assertSame( 'Public teaser', $this->tagsAt( get_permalink( $postId ) )['og:description'] );
	}

	public function testHomePagesDescribeTheSite(): void {
		$expected = array(
			'og:type'        => 'website',
			'og:site_name'   => 'Tom & Jerry',
			'og:title'       => 'Tom & Jerry',
			'og:description' => 'Site tagline',
			'og:url'         => home_url( '/' ),
			'twitter:card'   => 'summary',
		);
		$this->assertSame( $expected, $this->tagsAt( home_url( '/' ) ) );

		$pageId = $this->post( array( 'post_type' => 'page', 'post_title' => 'Home' ) );
		$blogId = $this->post( array( 'post_type' => 'page', 'post_title' => 'Journal', 'post_content' => '' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $pageId );
		update_option( 'page_for_posts', $blogId );
		$this->assertSame( $expected, $this->tagsAt( home_url( '/' ) ) );

		update_post_meta( $pageId, '_hssb_share_title', 'Welcome' );
		$this->assertSame( 'Welcome', $this->tagsAt( home_url( '/' ) )['og:title'] );

		$blog = $this->tagsAt( get_permalink( $blogId ) );
		$this->assertSame( 'Journal', $blog['og:title'] );
		$this->assertSame( 'website', $blog['og:type'] );
		$this->assertSame( get_permalink( $blogId ), $blog['og:url'] );
	}

	public function testAnUnpublishedPostsPageRevealsNothing(): void {
		$blogId = $this->post( array( 'post_type' => 'page', 'post_title' => 'Journal', 'post_excerpt' => 'Unpublished words' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->post( array( 'post_type' => 'page', 'post_title' => 'Home' ) ) );
		update_option( 'page_for_posts', $blogId );
		$url = home_url( '/?page_id=' . $blogId );
		$this->assertSame( 'Unpublished words', $this->tagsAt( $url )['og:description'] );

		foreach ( array( 'draft', 'private', 'pending', 'trash' ) as $status ) {
			wp_update_post( array( 'ID' => $blogId, 'post_status' => $status ) );
			$this->assertSame( array(), $this->tagsAt( $url ), $status );
			$this->assertTrue( is_home() );
		}
	}

	public function testPrivatePostsAndDraftPreviewsPrintNothing(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		foreach ( array( '/?p=%d' => 'private', '/?p=%d&preview=true' => 'draft' ) as $path => $status ) {
			$url = home_url( sprintf( $path, $this->post( array( 'post_status' => $status ) ) ) );
			$this->assertSame( array(), $this->tagsAt( $url ), $status );
			$this->assertTrue( is_singular() );
		}
		wp_set_current_user( 0 );
	}

	public function testCustomPostTypesGetTags(): void {
		register_post_type( 'hssb_book', array( 'public' => true ) );
		$bookId = $this->post( array( 'post_type' => 'hssb_book', 'post_title' => 'Novel' ) );
		$tags = $this->tagsAt( home_url( '/?post_type=hssb_book&p=' . $bookId ) );
		unregister_post_type( 'hssb_book' );
		$this->assertSame( 'Novel', $tags['og:title'] );
		$this->assertSame( 'article', $tags['og:type'] );
	}

	public function testListsAndMissingPagesPrintNothing(): void {
		$this->post();
		foreach ( array( '/?s=Fish', '/?cat=1', '/?p=999999', '/?author=1' ) as $path ) {
			$this->assertSame( array(), $this->tagsAt( home_url( $path ) ), $path );
		}
	}

	public function testTheFilterCanChangeOrRemoveTheTags(): void {
		$postId = $this->post();
		$received = null;
		add_filter(
			'hssb/social_preview_tags',
			static function ( $tags, $post ) use ( &$received ) {
				$received = $post;
				$tags['og:title'] = 'Changed';
				$tags['og:image'] = 'javascript:alert(1)';
				$tags['og:locale'] = array( 'not', 'text' );
				$tags['"><script>'] = 'x';

				return $tags;
			},
			10,
			2
		);
		$tags = $this->tagsAt( get_permalink( $postId ) );
		$this->assertSame( $postId, $received->ID );
		$this->assertSame( 'Changed', $tags['og:title'] );
		$this->assertSame( '', $tags['og:image'] );
		$this->assertArrayNotHasKey( 'og:locale', $tags );

		add_filter( 'hssb/social_preview_tags', '__return_empty_array', 20 );
		$this->assertSame( array(), $this->tagsAt( get_permalink( $postId ) ) );
	}

	public function testAnotherPluginsTagsWin(): void {
		add_action( 'wp_head', 'jetpack_og_tags', 77 );
		// The settings screen names the plugin that is in charge.
		$this->assertSame( 'Jetpack', \Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\SocialPreviewTags::activeProvider() );
		$this->assertSame( array(), $this->tagsAt( get_permalink( $this->post() ) ) );
	}

	private function buttons( array $icons, array $settings = array( 'open_in_popup' => true ) ) {
		update_option( 'zm_shbt_fld', $settings );

		return LegacyApi::plugin()->renderer()->render(
			array(
				'iconset'       => 'bootstrap-solid',
				'iconset_type'  => 'square',
				'class'         => 'in_shortcode',
				'icons'         => array_fill_keys( $icons, 1 ),
				'open_in_popup' => true,
				'profile_links' => array( 'facebook' => 'https://www.facebook.com/example' ),
			)
		);
	}

	public function testShareWindowMarkupAndScriptFollowTheSetting(): void {
		$on = $this->buttons( array( 'x', 'copy' ) );
		$this->assertStringContainsString( "square' data-hssb-popup='1'>", $on->html() );
		$this->assertStringContainsString( "class='twitter' target='_blank'", $on->html() );
		$this->assertContains( 'share_popup', $on->frontendFeatures() );
		$this->assertStringContainsString( 'data-hssb-popup="1"', str_replace( "'", '"', wp_kses_post( $on->html() ) ) );

		// Content attributes cannot turn it on; only the site setting can.
		foreach ( array( array(), array( 'open_in_popup' => 'maybe' ) ) as $settings ) {
			$off = $this->buttons( array( 'x', 'copy' ), $settings );
			$this->assertStringNotContainsString( 'popup', $off->html() );
			$this->assertNotContains( 'share_popup', $off->frontendFeatures() );
		}
	}

	public function testEveryPlacementMarksItsButtonsForTheShareWindow(): void {
		update_option(
			'zm_shbt_fld',
			array( 'open_in_popup' => true, 'icons' => array( 'x' => '1' ), 'show_in' => array( 'show_after_post' => '1' ), 'show_after_post' => 'square' )
		);
		$postId = $this->post();
		$this->go_to( get_permalink( $postId ) );
		the_post();
		// Another test registers these tags with a renderer that has no settings.
		LegacyApi::plugin()->service( 'shortcode' )->registerHooks();
		ob_start();
		LegacyApi::plugin()->service( 'widgets' )->render( array(), array( 'title' => '', 'icons' => array( 'x' => 1 ) ) );
		$surfaces = array(
			'automatic' => apply_filters( 'the_content', get_the_content() ),
			'shortcode' => do_shortcode( '[zm_sh_btn icons="x"]' ),
			'block'     => do_blocks( '<!-- wp:html-social-share/social-share {"icons":["x"]} /-->' ),
			'quote'     => do_blocks( '<!-- wp:html-social-share/share-quote {"quote":"Words","icons":["x"]} /-->' ),
			'widget'    => (string) ob_get_clean(),
		);
		foreach ( $surfaces as $name => $html ) {
			$this->assertMatchesRegularExpression( '/data-hssb-popup=[\'"]1[\'"]/', $html, $name );
		}
		// The footer enqueues what the page collected, once.
		LegacyApi::plugin()->frontend()->assets()->enqueueScripts();
		$this->assertSame( 1, count( array_keys( wp_scripts()->queue, 'hssb-share-popup', true ) ) );
		wp_dequeue_script( 'hssb-share-popup' );
	}

	public function testShareWindowIsSkippedWithoutAnExternalShareLink(): void {
		$outcome = $this->buttons( array( 'mail', 'copy', 'native' ) );
		$this->assertStringNotContainsString( 'popup', $outcome->html() );
		$this->assertNotContains( 'share_popup', $outcome->frontendFeatures() );
	}
}
