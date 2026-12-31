<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;

if ( ! function_exists( 'is_shop' ) ) {
	/**
	 * Stands in for the function of WooCommerce.
	 */
	function is_shop() {
		return Release390FeaturesTest::$isShop;
	}
}

final class Release390FeaturesTest extends WP_UnitTestCase {
	public static $isShop = false;
	private $urls = array();

	protected function tearDown(): void {
		self::$isShop = false;
		wp_styles()->queue = array();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	private function buttons( $class, array $settings, array $icons = array( 'x' ), $postId = 0 ) {
		update_option( 'zm_shbt_fld', $settings );

		return LegacyApi::plugin()->renderer()->render(
			array( 'iconset' => 'flat', 'iconset_type' => 'square', 'class' => $class, 'icons' => array_fill_keys( $icons, 1 ) ),
			$postId
		);
	}

	public function testRailChoicesAddOneClassAndTheSharedStylesheet(): void {
		$cases = array(
			array( array( 'floating_position' => 'top' ), ' hssb-position--top' ),
			array( array( 'floating_position' => 'middle' ), ' hssb-position--middle' ),
			array( array( 'floating_position' => 'bottom' ), ' hssb-position--bottom' ),
			array( array( 'mobile_floating_style' => 'fixed_bottom' ), ' hssb-mobile--fixed-bottom' ),
			array( array( 'mobile_floating_style' => 'hidden' ), ' hssb-mobile--hidden' ),
			array( array( 'auto_hide_btn' => true, 'mobile_floating_style' => 'hidden', 'floating_position' => 'middle' ), ' hssb-rail--auto-hide hssb-mobile--hidden hssb-position--middle' ),
			// The icon sets cover the default style, and an unknown value means the default.
			array( array(), '' ),
			array( array( 'floating_position' => 'upper', 'mobile_floating_style' => 'inline' ), '' ),
			array( array( 'floating_position' => "x' onclick='", 'mobile_floating_style' => 'other' ), '' ),
			array( array( 'floating_position' => array( 'top' ), 'mobile_floating_style' => array( 'hidden' ) ), '' ),
		);
		foreach ( $cases as list( $settings, $classes ) ) {
			foreach ( array( 'left', 'right' ) as $side ) {
				$rail = $this->buttons( $side, $settings );
				$this->assertStringStartsWith( "<div class='zmshbt {$side} flat square{$classes}'>", $rail->html() );
				$this->assertSame( '' !== $classes, isset( $rail->stylesheets()['hssb-button-appearance'] ) );
			}
			// Buttons in the content have no place on the screen edge.
			$inline = $this->buttons( 'in_widget', $settings );
			$this->assertStringStartsWith( "<div class='zmshbt in_widget flat square'>", $inline->html() );
			$this->assertArrayNotHasKey( 'hssb-button-appearance', $inline->stylesheets() );
		}
	}

	public function testDefaultRailChoicesAreNotStored(): void {
		$stored = ( new OptionSettingsCodec() )->encode( SettingsDefaults::create(), array( 'floating_position' => 'top', 'floating_singular_only' => true ) );
		$this->assertArrayNotHasKey( 'floating_position', $stored );
		$this->assertArrayNotHasKey( 'floating_singular_only', $stored );
		$this->assertArrayNotHasKey( 'mobile_floating_style', $stored );
	}

	/**
	 * How many rails the footer of each kind of page and the footer of the older PHP class print,
	 * which styles the head loads, and which ones the older class does.
	 */
	private function railPages( array $settings ) {
		update_option( 'zm_shbt_fld', $settings + array( 'iconset' => 'flat', 'icons' => array( 'x' => '1' ), 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'square', 'floating_position' => 'bottom' ) );
		$frontend = LegacyApi::plugin()->frontend();
		$pages = array();
		foreach ( $this->urls as $name => $url ) {
			$this->go_to( $url );
			hssb_test_start_page_view();
			$frontend->enqueueHeadStyles();
			$styles = wp_styles()->queue;
			ob_start();
			$frontend->footer();
			wp_styles()->queue = array();
			( new zm_social_share() )->footer();
			$pages[ $name ] = array( substr_count( (string) ob_get_clean(), 'zmshbt left' ), $styles, wp_styles()->queue );
		}

		return $pages;
	}

	public function testRailsCanBeLimitedToSinglePostsAndPages(): void {
		$homeId = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Home' ) );
		$blogId = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Blog' ) );
		$postId = self::factory()->post->create( array( 'post_title' => 'Fish' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $homeId );
		update_option( 'page_for_posts', $blogId );
		$single = array(
			'post'        => home_url( '/?p=' . $postId ),
			'static home' => home_url( '/' ),
		);
		$lists = array(
			'blog page' => home_url( '/?page_id=' . $blogId ),
			'category'  => home_url( '/?cat=1' ),
			'author'    => home_url( '/?author=' . get_post( $postId )->post_author ),
			'search'    => home_url( '/?s=Fish' ),
			'not found' => home_url( '/?p=999999' ),
		);
		$this->urls = $single + $lists;
		$styles = array( 'social-share-flat', 'hssb-button-appearance' );
		$rail = array( 2, array_merge( $styles, array( 'hssb-icons' ) ), $styles );
		$none = array( 0, array(), array() );
		$everywhere = array_fill_keys( array_keys( $this->urls ), $rail );

		$this->assertSame( $everywhere, $this->railPages( array() ) );
		$this->assertSame( $everywhere, $this->railPages( array( 'floating_singular_only' => 'maybe' ) ) );
		$this->assertSame(
			array_fill_keys( array_keys( $single ), $rail ) + array_fill_keys( array_keys( $lists ), $none ),
			$this->railPages( array( 'floating_singular_only' => true ) )
		);

		// In a theme without support for WooCommerce, its shop is a page that lists products.
		self::$isShop = true;
		$this->urls = array( 'shop' => $single['static home'] );
		$this->assertSame( array( 'shop' => $rail ), $this->railPages( array() ) );
		$this->assertSame( array( 'shop' => $none ), $this->railPages( array( 'floating_singular_only' => true ) ) );

		// Buttons below the content of that page are not rails. They stay, and need their styles.
		$below = array( 'show_in' => array( 'show_left' => '1', 'show_after_post' => '1' ), 'show_after_post' => 'square', 'floating_singular_only' => true );
		$this->assertSame( array( 'shop' => array( 0, array( 'social-share-flat', 'hssb-icons' ), array() ) ), $this->railPages( $below ) );
		$this->assertStringContainsString( 'zmshbt in_widget', LegacyApi::plugin()->frontend()->filterContentWithOptions( 'Products', get_option( 'zm_shbt_fld' ) ) );
	}

	public function testButtonsPlacedByHandStayOnLists(): void {
		update_option( 'zm_shbt_fld', array( 'icons' => array( 'x' => '1' ), 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'square', 'floating_singular_only' => true ) );
		$this->go_to( home_url( '/?s=Fish' ) );
		// Another test registers these tags with a renderer that has no settings.
		LegacyApi::plugin()->service( 'shortcode' )->registerHooks();
		ob_start();
		LegacyApi::plugin()->service( 'widgets' )->render( array(), array( 'title' => '', 'icons' => array( 'x' => 1 ) ) );
		$placed = array(
			'widget'    => (string) ob_get_clean(),
			'shortcode' => do_shortcode( '[zm_sh_btn icons="x"]' ),
			'block'     => do_blocks( '<!-- wp:html-social-share/social-share {"icons":["x"]} /-->' ),
			'PHP'       => zm_sh_btn( array( 'class' => 'left', 'icons' => array( 'x' => 1 ) ) ),
		);
		foreach ( $placed as $name => $html ) {
			$this->assertMatchesRegularExpression( '/class=[\'"]twitter[\'"]/', $html, $name );
		}
	}

	private function post( $content, array $fields = array() ) {
		return self::factory()->post->create( array( 'post_title' => 'Fish', 'post_content' => $content ) + $fields );
	}

	/**
	 * The image address in the Pinterest link of a post.
	 */
	private function pinterestImage( $postId ) {
		$html = $this->buttons( 'in_shortcode', array( 'social_preview_tags' => true ), array( 'pinterest' ), $postId )->html();
		$this->assertSame( 1, preg_match( '/media=([^&\']*)/', $html, $match ) );

		return rawurldecode( $match[1] );
	}

	private function previewTags( $postId ) {
		update_option( 'zm_shbt_fld', array( 'social_preview_tags' => true ) );
		$this->go_to( get_permalink( $postId ) );
		ob_start();
		LegacyApi::plugin()->service( 'preview' )->output();
		preg_match_all( '/<meta (?:property|name)="([^"]+)" content="([^"]*)" \/>/', (string) ob_get_clean(), $matches );
		$tags = array_combine( $matches[1], $matches[2] );

		return array_map( static function ( $value ) { return html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ); }, $tags );
	}

	/**
	 * The image that the Pinterest link and the preview tags of a new post name.
	 */
	private function sharedImages( $content, array $fields = array() ) {
		$postId = $this->post( $content, $fields );

		return array( $this->pinterestImage( $postId ), $this->previewTags( $postId )['og:image'] ?? '' );
	}

	/**
	 * What visitors see on all pages of a new post.
	 */
	private function shown( $content ) {
		$link = get_permalink( $this->post( $content ) );
		$html = '';
		$number = 1;
		do {
			$this->go_to( add_query_arg( 'page', $number, $link ) );
			the_post();
			$html .= get_echo( 'the_content' );
		} while ( $number++ < $GLOBALS['numpages'] );

		return $html;
	}

	private static function block( $name, $html, $settings = '' ) {
		return '<!-- wp:' . $name . ' ' . $settings . '-->' . $html . '<!-- /wp:' . $name . ' -->';
	}

	private static function image( $name, $settings = '' ) {
		return self::block( 'image', '<figure class="wp-block-image"><img src="https://example.org/' . $name . '" alt=""/></figure>', $settings );
	}

	public function testTheFirstUsableImageOfTheContentIsShared(): void {
		// Store scripts and data addresses as an administrator would.
		kses_remove_filters();
		$picture = '<img src="https://example.org/a.jpg" alt=""/>';
		$paragraph = self::block( 'paragraph', '<p>Text</p>' );
		$cases = array(
			'image block'      => array( $paragraph . self::image( 'a.jpg', '{"id":7,"width":"640px","sizeSlug":"large","linkDestination":"media","className":"is-style-rounded"} ' ) . self::image( 'b.jpg' ), 'https://example.org/a.jpg' ),
			'gallery block'    => array( self::block( 'gallery', '<figure class="wp-block-gallery">' . self::image( 'a.jpg', '{"id":7} ' ) . self::image( 'b.jpg', '{"id":8} ' ) . '</figure>', '{"columns":2,"linkTo":"none"} ' ), 'https://example.org/a.jpg' ),
			'older gallery'    => array( self::block( 'gallery', '<ul class="wp-block-gallery"><li>' . $picture . '</li></ul>', '{"ids":[7,8]} ' ), 'https://example.org/a.jpg' ),
			'cover block'      => array( self::block( 'cover', '<div class="wp-block-cover">' . $picture . '<div>' . $paragraph . '</div></div>', '{"url":"https://example.org/a.jpg","id":7,"dimRatio":50,"minHeight":300} ' ), 'https://example.org/a.jpg' ),
			'media beside'     => array( self::block( 'media-text', '<div class="wp-block-media-text"><figure>' . $picture . '</figure><div>' . $paragraph . '</div></div>', '{"mediaId":7,"mediaType":"image"} ' ), 'https://example.org/a.jpg' ),
			'in columns'       => array( self::block( 'columns', '<div>' . self::block( 'column', '<div>' . $paragraph . '</div>', '{"width":"40%"} ' ) . self::block( 'column', '<div>' . self::image( 'a.jpg' ) . '</div>' ) . '</div>', '{"align":"wide"} ' ), 'https://example.org/a.jpg' ),
			'in a list'        => array( self::block( 'list', '<ul>' . self::block( 'list-item', '<li>Text ' . $picture . '</li>' ) . '</ul>' ), 'https://example.org/a.jpg' ),
			'classic content'  => array( '<p>Text</p><p><IMG class="alignnone" width="640" height="480" SRC=\'https://example.org/c.png\' /></p>', 'https://example.org/c.png' ),
			'caption'          => array( '[caption id="attachment_6" align="alignnone" width="300"]<a href="/"><img src="https://example.org/d.jpg" width="300" height="200" /></a> Words[/caption]', 'https://example.org/d.jpg' ),
			'relative address' => array( '<img src="/uploads/e.jpg">', home_url( '/uploads/e.jpg' ) ),
			'no scheme'        => array( '<img src="//cdn.example.org/f.jpg">', 'http://cdn.example.org/f.jpg' ),
			'query arguments'  => array( '<img src="https://example.org/g.jpg?a=1&amp;b=2">', 'https://example.org/g.jpg?a=1&b=2' ),
			'sign in the words' => array( '<img alt="From A > B" title = \'1 > 0\' src="https://example.org/i.jpg"><img src="https://example.org/j.jpg">', 'https://example.org/i.jpg' ),
			'words with a lone quotation mark' => array( '<img alt=5" src="https://example.org/i.jpg"><img alt="Never closed src=no.jpg><p>Text</p>', 'https://example.org/i.jpg' ),
			'no space between' => array( '<img src="https://example.org/pixel.gif" width="1"height="1"><img alt="A &lt; B"src="https://example.org/k.jpg"class="wide">', 'https://example.org/k.jpg' ),
			'address left empty' => array( '<img src alt="A"><img src="" alt="B"><img hidden src="https://example.org/n.jpg">', 'https://example.org/n.jpg' ),
			'attribute given twice' => array( '<img src="https://example.org/l.jpg" src="https://example.org/m.jpg" Width="640" width="1">', 'https://example.org/l.jpg' ),
			'after unusable'   => array(
				'<!-- <img src="https://example.org/old.jpg"> --><img src="data:image/gif;base64,R0lGOD" data-src="lazy.jpg"><img src="https://example.org/pixel.gif" width="1" height="1">'
				. '<img src="https://example.org/icon.png" style="height:24px;width:24px"><img src="https://example.org/smile.png" height=\'16\'><img src="https://example.org/half.png" style="width: 99.5px"><img alt="no source">'
				. '<img src="https://example.org/zero.png" width="099"><img src="assets/v1../cover.jpg"><img src="[demo_uploads]/a.jpg">'
				. '<script>document.write( \'<img src="https://example.org/ad.jpg">\' )</script><script>document.write( \'<img src="https://example.org/ad.jpg">\' )</script >'
				. '<img src="https://example.org/h.jpg" width="100" style="max-width:50px" data-width="20" alt="Diagram width: 80px">',
				'https://example.org/h.jpg',
			),
			'only text'        => array( 'Nothing to see', '' ),
			'only a pixel'     => array( '<img src="https://example.org/pixel.gif" width="1">', '' ),
		);
		$expected = array();
		$found = array();
		foreach ( $cases as $name => list( $content, $url ) ) {
			$expected[ $name ] = array( $url, $url );
			$found[ $name ] = $this->sharedImages( $content );
		}
		kses_init_filters();

		$this->assertSame( $expected, $found );
	}

	public function testAShareImageAndAFeaturedImageComeFirst(): void {
		$postId = $this->post( '<img src="https://example.org/content.jpg" alt="Tom &amp; &quot;Jerry&quot;">' );
		$tags = $this->previewTags( $postId );
		$this->assertSame( 'https://example.org/content.jpg', $tags['og:image'] );
		$this->assertSame( 'Tom & "Jerry"', $tags['og:image:alt'] );
		$this->assertArrayNotHasKey( 'og:image:width', $tags );
		$this->assertSame( 'summary_large_image', $tags['twitter:card'] );

		$imageId = self::factory()->attachment->create_object( '2027/01/featured.jpg', $postId, array( 'post_mime_type' => 'image/jpeg', 'post_type' => 'attachment' ) );
		set_post_thumbnail( $postId, $imageId );
		$this->assertSame( wp_get_attachment_url( $imageId ), $this->pinterestImage( $postId ) );
		$this->assertSame( wp_get_attachment_url( $imageId ), $this->previewTags( $postId )['og:image'] );

		update_post_meta( $postId, '_hssb_share_image', 'https://example.org/share.jpg' );
		$this->assertSame( 'https://example.org/share.jpg', $this->pinterestImage( $postId ) );
		$this->assertSame( 'https://example.org/share.jpg', $this->previewTags( $postId )['og:image'] );
	}

	public function testAnImageThatVisitorsDoNotSeeIsNeverShared(): void {
		// WordPress rewrites comments and scripts unless an administrator saves the post.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$group = static function ( $settings, $html ) {
			return self::block( 'group', '<div class="wp-block-group">' . $html . '</div>', $settings );
		};
		$tag = '<img src="https://example.org/secret.jpg">';
		$secret = self::image( 'secret.jpg' );
		$members = '{"className":"members-only"} ';
		$cases = array(
			'block of another plugin'   => self::block( 'demo/members', '<div>' . $secret . '</div>' ),
			'same, inside a group'      => $group( '', self::block( 'demo/members', '<div>' . $secret . '</div>' ) ),
			'image with a class'        => self::image( 'secret.jpg', $members ),
			'group with a class'        => $group( $members, $secret . $secret ),
			'group with a setting'      => $group( '{"align":"wide","demoMembers":{"level":2}} ', $secret ),
			'hidden group in a group'   => $group( '{"align":"wide"} ', $group( $members, $group( '', $secret ) ) ),
			'gallery with a class'      => self::block( 'gallery', '<figure class="wp-block-gallery">' . $secret . '</figure>', $members ),
			'shown without results'     => self::block( 'query', '<div class="wp-block-query">' . self::block( 'query-no-results', $secret ) . '</div>', '{"queryId":1,"query":{"perPage":3,"postType":"post","inherit":false}} ' ),
			'members shortcode'         => '[demo_members]' . $tag . '[/demo_members]',
			'caption in the shortcode'  => '[demo_members][caption width="300"]' . $tag . ' Words[/caption][/demo_members]',
			'shortcode in a caption'    => '[caption width="300" caption="Words"][demo_members]' . $tag . '[/demo_members][/caption]',
			'end written in a tag'      => '[demo_members]<a title="[/demo_members]">' . $tag . '</a>[/demo_members]',
			'shortcode like a caption'  => '[caption-members]' . $tag . '[/caption-members] [caption width="300"]Words[/caption]',
			'shortcode around blocks'   => self::block( 'shortcode', '[demo_members]' ) . $secret . self::block( 'shortcode', '[/demo_members]' ),
		);
		$membersOnly = static function ( $html, $block ) {
			return isset( $block['attrs']['demoMembers'] ) || 'members-only' === ( $block['attrs']['className'] ?? '' ) ? '<p>Please log in.</p>' : $html;
		};
		$this->post( 'A post for the query block to find.' );
		register_block_type( 'demo/members', array( 'render_callback' => '__return_empty_string' ) );
		add_shortcode( 'demo_members', '__return_empty_string' );
		add_shortcode( 'caption-members', '__return_empty_string' );
		add_filter( 'render_block', $membersOnly, 10, 2 );
		$pages = array();
		$found = array();
		foreach ( $cases as $name => $content ) {
			$pages[ $name ] = $this->shown( $content );
			$found[ $name ] = array( $this->sharedImages( $content ), $this->sharedImages( $content . self::image( 'open.jpg', '{"align":"wide"} ' ) ) );
		}
		$pattern = static function ( $html ) {
			return '<!-- wp:block {"ref":' . self::factory()->post->create( array( 'post_type' => 'wp_block', 'post_content' => $html ) ) . '} /-->';
		};
		// Only the page knows where these shortcodes start and end, so the images after them are not used.
		$unclear = array(
			'around the start of a block' => '[caption-members]<!-- wp:group {"className":"members-only"} -->[/caption-members]' . $tag . '<!-- /wp:group -->',
			'from a block with a class'   => $group( '{"className":"box"} ', self::block( 'paragraph', '<p>[demo_members]</p>' ) ) . $secret . '[/demo_members]',
			'start in a synced pattern'   => $pattern( '[demo_members]' ) . $secret . '[/demo_members]',
			'end in a synced pattern'     => '[demo_members]' . $secret . $pattern( '[/demo_members]' ),
			// Only the first page of a post is read.
			'on the second page'          => '[caption-members]<!--nextpage-->[demo_members][caption-members][/caption-members]' . $tag . '[/demo_members]',
			'after a page break block'    => '[caption-members]' . self::block( 'nextpage', '<!--nextpage-->' ) . '[demo_members][caption-members][/caption-members]' . $tag . '[/demo_members]',
		);
		foreach ( $unclear as $name => $content ) {
			$pages[ $name ] = $this->shown( $content );
			$found[ $name ] = array( $this->sharedImages( $content . self::image( 'open.jpg' ) ), $this->sharedImages( self::image( 'open.jpg' ) . $content ) );
		}
		// WordPress 6.8 does not know these two settings yet.
		$hidden = '{"metadata":{"blockVisibility":false}} ';
		$found['image hidden in WordPress'] = array( $this->sharedImages( self::image( 'secret.jpg', $hidden ) ), $this->sharedImages( $group( $hidden, $secret ) . self::image( 'open.jpg' ) ) );
		// Reading stops at the first shortcode, before the end of the comment or the script.
		foreach ( array( '<!-- %s -->', '<script>document.write( \'%s\' )</script>' ) as $name => $code ) {
			$code = sprintf( $code, $tag . '[demo_members]' ) . $group( '{"className":"box"} ', '[/demo_members]' );
			$found[ 'cut code ' . $name ] = array( $this->sharedImages( $code ), $this->sharedImages( self::image( 'open.jpg' ) . $code ) );
		}
		$found['gallery filled later'] = array( $this->sharedImages( self::block( 'gallery', '<figure>' . $secret . '</figure>', '{"dynamicContent":{"source":"demo"}} ' ) ), array( 'https://example.org/open.jpg', 'https://example.org/open.jpg' ) );
		remove_filter( 'render_block', $membersOnly );
		remove_shortcode( 'caption-members' );
		remove_shortcode( 'demo_members' );
		unregister_block_type( 'demo/members' );

		$this->assertSame( array(), preg_grep( '/<img[^>]*secret\.jpg/', $pages ) );
		$this->assertSame( array_fill_keys( array_keys( $found ), array( array( '', '' ), array( 'https://example.org/open.jpg', 'https://example.org/open.jpg' ) ) ), $found );
		$this->assertSame( array( '', '' ), $this->sharedImages( $secret, array( 'post_password' => 'word' ) ) );

		// The page chosen for the latest posts does not show its own content.
		$blogId = $this->post( $secret, array( 'post_type' => 'page' ) );
		$this->assertSame( 'https://example.org/secret.jpg', $this->previewTags( $blogId )['og:image'] );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $blogId );
		$this->assertSame( 'website', $this->previewTags( $blogId )['og:type'] );
		$this->assertArrayNotHasKey( 'og:image', $this->previewTags( $blogId ) );

		// Also when the post got its password after the image was read.
		$postId = $this->post( $secret );
		$this->assertSame( 'https://example.org/secret.jpg', $this->pinterestImage( $postId ) );
		wp_update_post( array( 'ID' => $postId, 'post_password' => 'word' ) );
		$this->assertSame( '', $this->pinterestImage( $postId ) );
		$this->assertArrayNotHasKey( 'og:image', $this->previewTags( $postId ) );
	}

	/**
	 * To find out where a page ends, such a plugin can run the whole content with the buttons in it.
	 */
	public function testThePagesThatAPluginMakesCount(): void {
		$running = 0;
		$deepest = 0;
		$split = static function ( $pages ) use ( &$running, &$deepest ) {
			$deepest = max( $deepest, ++$running );
			if ( $running < 9 ) {
				apply_filters( 'the_content', $pages[0] );
			}
			--$running;

			return explode( '|', $pages[0] );
		};
		$cases = array(
			'https://example.org/a.jpg' => self::image( 'a.jpg' ) . 'Short | SECRET',
			''                          => 'Short | SECRET' . self::image( 'b.jpg' ),
		);
		add_filter( 'content_pagination', $split );
		$found = array();
		foreach ( $cases as $image => $content ) {
			$postId = $this->post( $content, array( 'post_excerpt' => '' ) );
			update_option( 'zm_shbt_fld', array( 'icons' => array( 'pinterest' => '1' ), 'show_in' => array( 'show_after_post' => '1' ), 'show_after_post' => 'square' ) );
			$this->go_to( get_permalink( $postId ) );
			the_post();
			preg_match( '/media=([^&\']*)/', get_echo( 'the_content' ), $match );
			$tags = $this->previewTags( $postId );
			$found[ $image ] = array( rawurldecode( $match[1] ), $tags['og:image'] ?? '', $tags['og:description'] );
		}
		remove_filter( 'content_pagination', $split );

		$this->assertSame( array( 'https://example.org/a.jpg' => array( 'https://example.org/a.jpg', 'https://example.org/a.jpg', 'Short' ), '' => array( '', '', 'Short' ) ), $found );
		// The buttons in the content that the plugin runs do not ask for the pages again.
		$this->assertSame( 2, $deepest );
	}

	public function testLookingForAnImageRunsNoneOfTheContent(): void {
		$content = '[demo_probe]' . str_repeat( self::block( 'paragraph', '<p>Text</p>', '{"align":"center"} ' ), 5 ) . '<!-- wp:latest-posts /-->';
		$postId = $this->post( $content . self::block( 'group', '<div class="wp-block-group">' . self::image( 'a.jpg', '{"id":7} ' ) . '</div>', '{"align":"wide"} ' ) );
		$runs = array();
		$note = static function ( $name ) use ( &$runs ) {
			return static function ( $value = '' ) use ( &$runs, $name ) {
				$runs[] = $name;

				return $value;
			};
		};
		$callbacks = array(
			'the_content'        => $note( 'content filter' ),
			'pre_render_block'   => $note( 'block' ),
			'render_block'       => $note( 'block' ),
			'block_parser_class' => $note( 'parser' ),
		);
		foreach ( $callbacks as $hook => $callback ) {
			add_filter( $hook, $callback );
		}
		add_shortcode( 'demo_probe', $note( 'shortcode' ) );
		$this->assertSame( 'https://example.org/a.jpg', $this->pinterestImage( $postId ) );
		$this->assertSame( 'https://example.org/a.jpg', $this->pinterestImage( $postId ) );
		remove_shortcode( 'demo_probe' );
		foreach ( $callbacks as $hook => $callback ) {
			remove_filter( $hook, $callback );
		}

		// The saved content is read once for both calls, and again after a change.
		$this->assertSame( array( 'parser' ), $runs );
		wp_update_post( array( 'ID' => $postId, 'post_content' => self::image( 'b.jpg' ) ) );
		$this->assertSame( 'https://example.org/b.jpg', $this->pinterestImage( $postId ) );
	}
}
