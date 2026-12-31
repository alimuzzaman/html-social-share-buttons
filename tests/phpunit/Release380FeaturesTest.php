<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ContentImage;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\VisibleContent;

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

	private static function block( $name, $html, $settings = '' ) {
		return '<!-- wp:' . $name . ' ' . $settings . '-->' . $html . '<!-- /wp:' . $name . ' -->';
	}

	public function testTheDescriptionLeavesOutBlocksThatVisitorsDoNotSee(): void {
		$secret = self::block( 'paragraph', '<p>SECRET</p>' );
		$group = static function ( $settings, $html ) {
			return self::block( 'group', '<div class="wp-block-group">' . $html . '</div>', $settings );
		};
		$cases = array(
			'block of another plugin'     => self::block( 'demo/members', '<div>' . $secret . '</div>' ),
			'paragraph with a class'      => self::block( 'paragraph', '<p>SECRET</p>', '{"className":"members-only"} ' ),
			'group with a class'          => $group( '{"className":"members-only"} ', $secret ),
			'group with a setting'        => $group( '{"align":"wide","demoMembers":{"level":2}} ', $secret ),
			'notice instead of the block' => $group( '{"className":"members-notice"} ', $secret ),
			'only groups, by name'        => $group( '{"className":"members-group"} ', $secret ),
			'text, by its parent'         => $group( '{"className":"members-inside"} ', $secret ),
			'deep inside a group'         => $group( '', $group( '{"className":"members-only"} ', $group( '', $secret ) ) ),
			'item of a list'              => self::block( 'list', '<ul class="wp-block-list">' . self::block( 'list-item', '<li>SECRET</li>', '{"className":"members-only"} ' ) . '</ul>' ),
		);
		$answer = static function ( $html, $block ) {
			$answers = array( 'members-only' => '', 'members-notice' => '<p>Please log in.</p>' );

			return isset( $block['attrs']['demoMembers'] ) ? '' : $answers[ $block['attrs']['className'] ?? '' ] ?? $html;
		};
		$answerByName = static function ( $html, $block, $parent = null ) {
			$isGroup = 'core/group' === $block['blockName'] && 'members-group' === ( $block['attrs']['className'] ?? '' );
			$isInside = $parent && 'members-inside' === ( $parent->parsed_block['attrs']['className'] ?? '' );

			return $isGroup || $isInside ? '' : $html;
		};
		register_block_type( 'demo/members', array( 'render_callback' => '__return_empty_string' ) );
		add_filter( 'render_block', $answer, 10, 2 );
		add_filter( 'pre_render_block', $answerByName, 10, 3 );
		$pages = array();
		$descriptions = array();
		foreach ( $cases as $name => $content ) {
			$pages[ $name ] = strpos( do_blocks( $content ), 'SECRET' );
			$descriptions[ $name ] = $this->descriptionOf( $content . self::block( 'paragraph', '<p>Open to all.</p>' ) );
		}
		remove_filter( 'render_block', $answer );
		remove_filter( 'pre_render_block', $answerByName );
		unregister_block_type( 'demo/members' );

		$this->assertSame( array_fill_keys( array_keys( $cases ), false ), $pages );
		$this->assertSame( array_fill_keys( array_keys( $cases ), 'Open to all.' ), $descriptions );
	}

	public function testTheDescriptionLeavesOutBlocksThatWordPressHidesOrFills(): void {
		$cases = array(
			'hidden'          => '{"metadata":{"blockVisibility":false}} ',
			'hidden on phone' => '{"metadata":{"blockVisibility":{"viewport":{"mobile":false}}}} ',
			'other text'      => '{"metadata":{"bindings":{"content":{"source":"core/post-meta","args":{"key":"demo"}}}}} ',
			'custom CSS'      => '{"style":{"css":"display:none"}} ',
			'CSS for phones'  => '{"style":{"@mobile":{"css":"display:none"}}} ',
			'broken style'    => '{"style":"demo"} ',
			'broken metadata' => '{"metadata":"demo"} ',
			'broken class'    => '{"className":["is-style-plain"]} ',
			'broken settings' => '{"align":} ',
		);
		// WordPress repairs broken settings and removes custom CSS unless an administrator saves the post.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$descriptions = array();
		foreach ( $cases as $name => $settings ) {
			$descriptions[ $name ] = $this->descriptionOf( self::block( 'paragraph', '<p>SECRET</p>', $settings ) . 'Open to all.' );
		}
		wp_set_current_user( 0 );

		$this->assertSame( array_fill_keys( array_keys( $cases ), 'Open to all.' ), $descriptions );
	}

	public function testTheDescriptionReadsBlocksWithSettingsOfWordPress(): void {
		$columns = '<div class="wp-block-columns">' . self::block( 'column', '<div class="wp-block-column">' . self::block( 'paragraph', '<p class="has-drop-cap">two</p>', '{"align":"center","dropCap":true,"fontSize":"large","style":{"color":{"text":"#111"},"elements":{"link":{"color":{"text":"#111"}}},"typography":{"lineHeight":"1.6"}}} ' ) . '</div>', '{"width":"40%"} ' )
			. self::block( 'column', '<div class="wp-block-column">' . self::block( 'image', '<figure><img src="a.jpg" alt="ALT"/><figcaption>CAPTION</figcaption></figure>', '{"id":7} ' ) . self::block( 'paragraph', '<p>three</p>' ) . '</div>' ) . '</div>';
		$group = '<div class="wp-block-group">' . self::block( 'heading', '<h3>One</h3>', '{"level":3,"textAlign":"center"} ' ) . self::block( 'columns', $columns, '{"verticalAlignment":"center"} ' ) . '</div>';
		$content = "Zero\n\n" . self::block( 'group', $group, '{"align":"full","backgroundColor":"base","layout":{"type":"constrained"},"style":{"background":{"backgroundSize":"cover"},"border":{"radius":"8px"},"dimensions":{"minHeight":"50vh"},"position":{"type":"sticky","top":"0px"},"shadow":"none","spacing":{"padding":"2rem"}},"metadata":{"name":"Intro","categories":["text"],"patternName":"demo/intro"}} ' )
			. self::block( 'quote', '<blockquote class="wp-block-quote">' . self::block( 'paragraph', '<p>four</p>' ) . '<cite>five</cite></blockquote>', '{"className":"is-style-plain"} ' )
			. '<!-- wp:latest-posts /-->' . self::block( 'table', '<figure><table><tbody><tr><td>six</td><td>seven</td></tr></tbody></table></figure>', '{"className":"is-style-stripes"} ' ) . '<p>eight</p>'
			. self::block( 'list', '<ul class="wp-block-list">' . self::block( 'list-item', '<li>nine' . self::block( 'list', "\n" . '<ul class="wp-block-list">' . self::block( 'list-item', '<li>ten</li>' ) . '</ul>' ) . '</li>' ) . self::block( 'list-item', '<li>eleven</li>', '{"fontSize":"small"} ' ) . '</ul>' );

		$this->assertSame( 'Zero One two three four five six seven eight nine ten eleven', $this->descriptionOf( $content ) );
	}

	/**
	 * A page runs its blocks first, then the shortcodes in the text of all of them.
	 */
	public function testTheDescriptionLeavesOutTextThatShortcodesInBlocksEnclose(): void {
		// WordPress rewrites the blocks unless an administrator saves the post.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$secret = self::block( 'paragraph', '<p>SECRET</p>' );
		$pattern = static function ( $html, $id = 0 ) {
			$id = $id ? $id : self::factory()->post->create( array( 'post_type' => 'wp_block', 'post_content' => $html ) );

			return '<!-- wp:block {"ref":' . $id . '} /-->';
		};
		$loop = self::factory()->post->create( array( 'post_type' => 'wp_block' ) );
		wp_update_post( array( 'ID' => $loop, 'post_content' => $pattern( '', $loop ) . '[members]' ) );
		$group = static function ( $class, $html ) {
			return self::block( 'group', '<div class="wp-block-group">' . $html . '</div>', '{"className":"' . $class . '"} ' );
		};
		$cases = array(
			'pair across the start of a hidden block' => array( 'Teaser', '[note]<!-- wp:group {"className":"members-only"} -->[/note]<p>SECRET</p><!-- /wp:group -->' ),
			'start inside a block that is left out'   => array( 'Teaser', $group( 'box', self::block( 'paragraph', '<p>[members]</p>' ) ) . $secret . '[/members]' ),
			'start in a setting that a block prints'  => array( 'Teaser', '<!-- wp:demo/text {"text":"[members]"} /-->' . $secret . '[/members]' ),
			'end inside a block that is left out'     => array( 'Teaser', '[members]' . $secret . $group( 'box', '[/members]' ) ),
			'end in a setting written by PHP'         => array( 'Teaser', '[members]' . $secret . '<!-- wp:demo/text {"text":"[\/members]"} /-->' ),
			'name with other letters'                 => array( 'Teaser', $group( 'box', '[größe]' ) . $secret . '[/größe]' ),
			'shortcode blocks'                        => array( 'Teaser Open to all.', self::block( 'shortcode', '[members]' ) . $secret . self::block( 'shortcode', '[/members]' ) ),
			'no shortcode with an end'                => array( 'Teaser Open to all.', $group( 'members-only', '[note] [...] SECRET' ) ),
			'other shortcode with an end'             => array( 'Teaser Words', '[note] Words' . $group( 'box', '[members][/members]' ) ),
			'start in a synced pattern'               => array( 'Teaser', $pattern( '<p>Join us</p>[members]' ) . $secret . '[/members]' ),
			'end in a synced pattern'                 => array( 'Teaser', '[members]' . $secret . $pattern( '[/members]' ) ),
			'both ends in synced patterns'            => array( 'Teaser', $pattern( '[members]' ) . $secret . $pattern( '[/members]' ) ),
			'pattern in a pattern in a group'         => array( 'Teaser', $group( 'box', $pattern( $pattern( '[members]' ) ) ) . $secret . '[/members]' ),
			'pattern that holds itself'               => array( 'Teaser', $pattern( '', $loop ) . $secret . '[/members]' ),
			'synced pattern without an end'           => array( 'Teaser Open to all.', $pattern( '[note]' ) ),
			'two spaces before the name of a block'   => array( 'Teaser Open to all.', '<!--  wp:group {"className":"members-only"} --><p>SECRET</p><!--  /wp:group -->' ),
			'page break'                              => array( 'Teaser', '[note]<!--nextpage-->[members][note][/note]SECRET[/members]' ),
			'page break block'                        => array( 'Teaser', '[note]' . self::block( 'nextpage', '<!--nextpage-->' ) . '[members][note][/note]SECRET[/members]' ),
			'number that JSON cannot hold'            => array( 'Teaser', '<!-- wp:demo/text {"size":1e999} /-->' . $group( 'box', '[members]' ) . $secret . '[/members]' ),
			'shortcode in a comment'                  => array( 'Teaser', '<!-- code( "[members]" ) -->' . $group( 'box', '[/members]' ) ),
			'shortcode in a script'                   => array( 'Teaser', '<script>code( "[members]" )</script>' . $group( 'box', '[/members]' ) ),
			'shortcode in a style'                    => array( 'Teaser', '<style>a::after{content:"[members]"}</style>' . $group( 'box', '[/members]' ) ),
		);
		$note = static function ( $settings, $text = '' ) {
			return $text;
		};
		$print = static function ( $settings ) {
			return $settings['text'] ?? '';
		};
		$hide = static function ( $html, $block ) {
			return 'members-only' === ( $block['attrs']['className'] ?? '' ) ? '' : $html;
		};
		add_shortcode( 'members', '__return_empty_string' );
		add_shortcode( 'größe', '__return_empty_string' );
		add_shortcode( 'note', $note );
		register_block_type( 'demo/text', array( 'attributes' => array( 'text' => array( 'type' => 'string' ) ), 'render_callback' => $print ) );
		add_filter( 'render_block', $hide, 10, 2 );
		$pages = array();
		$descriptions = array();
		foreach ( $cases as $name => $case ) {
			$link = get_permalink( $this->post( array( 'post_content' => wp_slash( 'Teaser ' . $case[1] . ' Open to all.' ) ) ) );
			$pages[ $name ] = '';
			$number = 1;
			do {
				$this->go_to( add_query_arg( 'page', $number, $link ) );
				the_post();
				$pages[ $name ] .= get_echo( 'the_content' );
			} while ( $number++ < $GLOBALS['numpages'] );
			$descriptions[ $name ] = $this->tagsAt( $link )['og:description'] ?? '';
		}
		wp_set_current_user( 0 );
		remove_filter( 'render_block', $hide );
		unregister_block_type( 'demo/text' );
		remove_shortcode( 'note' );
		remove_shortcode( 'größe' );
		remove_shortcode( 'members' );

		$this->assertSame( array(), preg_grep( '/SECRET/', $pages ) );
		$this->assertSame( array(), preg_grep( '/Teaser.*Open to all/s', $pages, PREG_GREP_INVERT ) );
		$this->assertSame( array_combine( array_keys( $cases ), array_column( $cases, 0 ) ), $descriptions );
	}

	/**
	 * A setting that a new WordPress version adds has to be looked at: does it only change the look?
	 */
	public function testEverySettingOfTheBlocksThatAreReadIsKnown(): void {
		$unknown = array();
		foreach ( array_merge( VisibleContent::TEXT_BLOCKS, ContentImage::PICTURE_BLOCKS ) as $name ) {
			foreach ( WP_Block_Type_Registry::get_instance()->get_registered( $name )->attributes ?? array() as $setting => $schema ) {
				// The other settings are not saved, or saved in the HTML of the block.
				if ( ! isset( $schema['source'] ) && 'local' !== ( $schema['role'] ?? $schema['__experimentalRole'] ?? '' ) && ! in_array( $setting, VisibleContent::SAFE_SETTINGS, true ) ) {
					$unknown[ $setting ] = true;
				}
			}
		}
		// A gallery with this setting shows other pictures than the saved ones.
		unset( $unknown['dynamicContent'] );
		ksort( $unknown );

		$this->assertSame( array( 'className', 'metadata', 'style' ), array_keys( $unknown ) );
	}

	public function testPreviewTagsRunNoBlockAndLoadNothing(): void {
		$runs = array();
		$note = static function ( $value ) use ( &$runs ) {
			$runs[] = current_filter();

			return $value;
		};
		$allow = static function ( $names ) {
			return array_merge( $names, array( 'demo/ticker' ) );
		};
		wp_register_style( 'demo-ticker', 'https://example.org/ticker.css', array(), '1' );
		register_block_type(
			'demo/ticker',
			array(
				'style'           => 'demo-ticker',
				'render_callback' => static function () use ( &$runs ) {
					$runs[] = 'demo/ticker';
					wp_enqueue_script( 'demo-ticker', 'https://example.org/ticker.js', array(), '1', true );

					return '<p>Ticker</p>';
				},
			)
		);
		add_filter( 'should_load_separate_core_block_assets', '__return_true' );
		add_filter( 'excerpt_allowed_blocks', $allow );
		$hooks = array( 'pre_render_block', 'render_block_data', 'render_block', 'render_block_core/paragraph' );
		foreach ( $hooks as $hook ) {
			add_filter( $hook, $note );
		}
		$postId = $this->post(
			array(
				'post_content' => '<!-- wp:demo/ticker {"align":"wide"} /-->'
					. self::block( 'media-text', '<div class="wp-block-media-text"><figure><img src="a.jpg" alt=""/></figure><div>' . self::block( 'paragraph', '<p>Text</p>' ) . '</div></div>', '{"mediaId":7,"mediaType":"image"} ' )
					. self::block( 'columns', '<div class="wp-block-columns">' . self::block( 'column', '<div class="wp-block-column">beside</div>' ) . '</div>', '{"style":{"spacing":{"blockGap":"9px"}}} ' ),
			)
		);
		$state = static function () {
			return array( wp_styles()->queue, wp_list_pluck( wp_styles()->registered, 'extra' ), wp_scripts()->queue, function_exists( 'wp_style_engine_get_stylesheet_from_context' ) ? wp_style_engine_get_stylesheet_from_context( 'block-supports' ) : '' );
		};
		$before = $state();
		$description = $this->tagsAt( get_permalink( $postId ) )['og:description'];
		$after = $state();
		foreach ( $hooks as $hook ) {
			remove_filter( $hook, $note );
		}
		remove_filter( 'excerpt_allowed_blocks', $allow );
		remove_filter( 'should_load_separate_core_block_assets', '__return_true' );
		unregister_block_type( 'demo/ticker' );

		$this->assertSame( 'Text beside', $description );
		$this->assertSame( array(), $runs );
		$this->assertSame( $before, $after );
	}

	private function descriptionOf( $content ) {
		return $this->tagsAt( get_permalink( $this->post( array( 'post_content' => $content ) ) ) )['og:description'] ?? '';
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
		$blogId = $this->post( array( 'post_type' => 'page', 'post_title' => 'Journal', 'post_content' => 'The list of posts replaces this.' ) );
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
		$this->assertArrayNotHasKey( 'og:description', $blog );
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

	public function testSearchesAndMissingPagesPrintNothing(): void {
		$this->post();
		foreach ( array( '/?s=Fish', '/?p=999999' ) as $path ) {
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
			'quote shortcode' => do_shortcode( '[hssb_share_quote icons="x"]Words[/hssb_share_quote]' ),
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
