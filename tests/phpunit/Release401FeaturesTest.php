<?php

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginPaths;
use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;

if ( ! function_exists( 'wc_get_page_id' ) ) {
	/**
	 * Stands in for the function of WooCommerce.
	 */
	function wc_get_page_id( $page ) {
		return 'shop' === $page ? Release401FeaturesTest::$shopId : -1;
	}
}

final class Release401FeaturesTest extends WP_UnitTestCase {
	const IMAGE = 'https://example.org/share.jpg?v=1&w=2';
	public static $shopId = -1;
	private $productType;

	protected function setUp(): void {
		parent::setUp();
		update_option( 'blogname', 'Tom & Jerry' );
		update_option( 'blogdescription', 'Site tagline' );
		$this->configure();
	}

	protected function tearDown(): void {
		self::$shopId = -1;
		remove_all_filters( 'hssb/social_preview_tags' );
		wp_dequeue_script( 'hssb-share-image' );
		delete_option( 'zm_shbt_fld' );
		foreach ( array( 'product', 'hssb_book' ) as $type ) {
			if ( post_type_exists( $type ) ) {
				unregister_post_type( $type );
			}
		}
		parent::tearDown();
	}

	private function configure( array $settings = array() ) {
		update_option( 'zm_shbt_fld', $settings + array( 'social_preview_tags' => true, 'default_share_image' => self::IMAGE ) );
	}

	private function post( array $fields = array() ) {
		return self::factory()->post->create( $fields + array( 'post_title' => 'Fish', 'post_excerpt' => '', 'post_content' => 'Body' ) );
	}

	private function picture( $parentId = 0, $file = '2026/12/photo.jpg', $type = 'image/jpeg' ) {
		$id = self::factory()->attachment->create_object( $file, $parentId, array( 'post_mime_type' => $type, 'post_title' => 'Photo' ) );
		wp_update_attachment_metadata( $id, array( 'width' => 800, 'height' => 420, 'file' => $file, 'sizes' => array() ) );
		update_post_meta( $id, '_wp_attachment_image_alt', 'A "plate"' );

		return $id;
	}

	private function tagsAt( $url ) {
		$this->go_to( $url );
		$html = get_echo( array( LegacyApi::plugin()->service( 'preview' ), 'output' ) );
		preg_match_all( '/<meta (?:property|name)="([^"]+)" content="([^"]*)" \/>/', $html, $found );
		$this->assertSame( count( $found[1] ), substr_count( $html, '<meta' ) );

		return array_map(
			static function ( $content ) {
				return html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			},
			array_combine( $found[1], $found[2] )
		);
	}

	/**
	 * The tags of a list. An empty text prints no description.
	 */
	private function listTags( $title, $text, $url, array $image = array( 'og:image' => self::IMAGE ) ) {
		return array_filter(
			array(
				'og:type'        => 'website',
				'og:site_name'   => 'Tom & Jerry',
				'og:title'       => $title,
				'og:description' => $text,
				'og:url'         => $url,
			)
		) + $image + array( 'twitter:card' => $image ? 'summary_large_image' : 'summary' );
	}

	private function pinterestImage( $postId = 0 ) {
		$html = LegacyApi::plugin()->renderer()->render( array( 'iconset' => 'flat', 'iconset_type' => 'square', 'class' => 'in_shortcode', 'icons' => array( 'pinterest' => 1 ) ), $postId )->html();
		$this->assertSame( 1, preg_match( "/href='([^']+)'/", $html, $link ) );
		parse_str( (string) wp_parse_url( html_entity_decode( $link[1], ENT_QUOTES ), PHP_URL_QUERY ), $values );

		return $values['media'];
	}

	public function testEachListDescribesItself(): void {
		update_option( 'posts_per_page', 1 );
		register_taxonomy( 'hssb_genre', 'post' );
		register_post_type( 'hssb_book', array( 'public' => true, 'has_archive' => true, 'label' => 'Books & more', 'description' => 'All <em>books</em>.' ) );
		// A theme can put HTML in the title of a list.
		$emphasize = static function ( $title ) {
			return '<em>' . $title . '</em>';
		};
		add_filter( 'single_tag_title', $emphasize );
		// WordPress keeps the HTML of a description for users who may write any HTML.
		remove_filter( 'pre_term_description', 'wp_filter_kses' );
		$words = '<p>All about <b>fish</b> &amp; chips.<script>bad()</script></p><p>[gallery ids="1"]Second</p>';
		$categoryId = self::factory()->category->create( array( 'name' => 'Fish &amp; chips', 'description' => $words ) );
		$tagId = self::factory()->tag->create( array( 'name' => 'Rice', 'description' => trim( str_repeat( 'word ', 40 ) ) ) );
		$genreId = self::factory()->term->create( array( 'taxonomy' => 'hssb_genre', 'name' => 'Comedy', 'description' => '' ) );
		$authorId = self::factory()->user->create( array( 'display_name' => 'Ann O\'Neill', 'description' => 'Writes <i>daily</i>.' ) );
		foreach ( array( 1, 2 ) as $number ) {
			$postId = $this->post( array( 'post_author' => $authorId, 'post_category' => array( $categoryId ), 'tags_input' => array( 'Rice' ) ) );
			wp_set_object_terms( $postId, $genreId, 'hssb_genre' );
			$this->post( array( 'post_type' => 'hssb_book' ) );
		}
		$lists = array(
			'category'  => $this->listTags( 'Fish & chips', 'All about fish & chips. Second', get_term_link( $categoryId ) ),
			'tag'       => $this->listTags( 'Rice', implode( ' ', array_fill( 0, 30, 'word' ) ) . '…', get_term_link( $tagId ) ),
			'taxonomy'  => $this->listTags( 'Comedy', '', get_term_link( $genreId ) ),
			'author'    => $this->listTags( 'Ann O\'Neill', 'Writes daily.', get_author_posts_url( $authorId ) ),
			'post type' => $this->listTags( 'Books & more', 'All books.', get_post_type_archive_link( 'hssb_book' ) ),
		);
		$posts = array();
		add_filter(
			'hssb/social_preview_tags',
			static function ( $tags, $post ) use ( &$posts ) {
				$posts[] = $post;

				return $tags;
			},
			10,
			2
		);
		foreach ( $lists as $name => $expected ) {
			$this->assertEquals( $expected, $this->tagsAt( $expected['og:url'] ), $name );
			$this->assertFalse( is_404() );
			// The second page is the same list.
			$this->assertEquals( $expected, $this->tagsAt( add_query_arg( 'paged', 2, $expected['og:url'] ) ), $name );
			$this->assertTrue( is_paged() );
			$this->assertTrue( have_posts() );
		}
		$this->assertSame( array_fill( 0, 10, null ), $posts );
		remove_filter( 'single_tag_title', $emphasize );
		add_filter( 'pre_term_description', 'wp_filter_kses' );
		unregister_taxonomy( 'hssb_genre' );
	}

	/**
	 * A site can keep a private note out of the text that its theme prints.
	 */
	public function testAListSaysOnlyWhatItsPageShows(): void {
		// The category and the post type have no post, and WordPress shows their lists all the same.
		register_post_type( 'hssb_book', array( 'public' => true, 'has_archive' => true, 'description' => 'Books. SECRET' ) );
		$categoryId = self::factory()->category->create( array( 'description' => 'Fish. SECRET' ) );
		$authorId = self::factory()->user->create( array( 'description' => 'Writes. SECRET' ) );
		$this->post( array( 'post_author' => $authorId ) );
		$lists = array(
			'term_description'              => array( get_term_link( $categoryId ), 'Fish.' ),
			'get_the_author_description'    => array( get_author_posts_url( $authorId ), 'Writes.' ),
			'get_the_post_type_description' => array( get_post_type_archive_link( 'hssb_book' ), 'Books.' ),
		);
		// WordPress tells a filter for the author which ID was asked for. A theme names none.
		$hide = static function ( $text, $id = 0, $askedId = false ) {
			return $askedId ? $text : str_replace( 'SECRET', '', $text );
		};
		// The template of a block theme runs before the head and can end with the post of another author.
		add_action(
			'wp',
			static function () {
				$GLOBALS['authordata'] = get_userdata( 1 );
			}
		);
		foreach ( $lists as $filter => list( $url, $expected ) ) {
			$this->assertSame( $expected . ' SECRET', $this->tagsAt( $url )['og:description'], $filter );
			$this->assertSame( 'get_the_author_description' === $filter, have_posts() );
			$this->assertFalse( is_404() );
			$this->assertSame( 1, $GLOBALS['authordata']->ID );
			foreach ( array( $filter, 'get_the_archive_description' ) as $hook ) {
				add_filter( $hook, $hide, 10, 'get_the_author_description' === $hook ? 3 : 1 );
				$this->assertSame( $expected, $this->tagsAt( $url )['og:description'], "$filter, $hook" );
				remove_filter( $hook, $hide );
			}
			add_filter( 'get_the_archive_description', '__return_null' );
			$this->assertArrayNotHasKey( 'og:description', $this->tagsAt( $url ), $filter );
			remove_filter( 'get_the_archive_description', '__return_null' );
		}
	}

	public function testTheBiographyOfAMemberWithoutAPublicPostStaysPrivate(): void {
		$authorId = self::factory()->user->create( array( 'display_name' => 'Ann', 'description' => 'Writes daily.' ) );
		$this->post( array( 'post_author' => $authorId, 'post_status' => 'private' ) );
		$url = get_author_posts_url( $authorId );
		$this->assertEquals( $this->listTags( 'Ann', '', $url ), $this->tagsAt( $url ) );
		$this->assertFalse( is_404() );
		$this->post( array( 'post_author' => $authorId ) );
		$this->assertEquals( $this->listTags( 'Ann', 'Writes daily.', $url ), $this->tagsAt( $url ) );
	}

	/**
	 * WooCommerce takes this template for a page that opens later, on every theme.
	 */
	public function testAPageThatOpensLaterIsNotDescribed(): void {
		$output = array( LegacyApi::plugin()->service( 'preview' ), 'output' );
		$this->go_to( get_permalink( $this->post() ) );
		$this->assertSame( 5, has_action( 'wp_head', $output ) );
		get_query_template( 'single' );
		$this->assertSame( 5, has_action( 'wp_head', $output ) );
		add_filter(
			'coming-soon_template',
			static function () {
				return 'soon.php';
			},
			5
		);
		$this->assertSame( 'soon.php', get_query_template( 'coming-soon' ) );
		$this->assertFalse( has_action( 'wp_head', $output ) );
	}

	/**
	 * @dataProvider versionsOfWooCommerce
	 */
	public function testListsWithoutAnAddressOfTheirOwnPrintNothing( $isNewer ): void {
		if ( $isNewer ) {
			$this->queryLikeNewerVersions();
		}
		register_post_type( 'product', array( 'public' => true, 'has_archive' => true, 'taxonomies' => array( 'category', 'post_tag' ) ) );
		$categoryId = self::factory()->category->create( array( 'name' => 'Rice' ) );
		$tagId = self::factory()->tag->create( array( 'name' => 'Rice' ) );
		$authorId = self::factory()->user->create();
		foreach ( array( 'post', 'product' ) as $type ) {
			$postId = $this->post( array( 'post_type' => $type, 'post_date' => '2026-03-05 10:00:00', 'post_author' => $authorId ) );
			wp_set_object_terms( $postId, $categoryId, 'category' );
			wp_set_object_terms( $postId, $tagId, 'post_tag' );
		}
		$paths = array(
			'search'                 => '/?s=Fish',
			'search in a category'   => '/?s=Fish&cat=' . $categoryId,
			'search among products'  => '/?s=Fish&post_type=product',
			'year'                   => '/?m=2026',
			'month of a category'    => '/?m=202603&cat=' . $categoryId,
			'month of the shop'      => '/?m=202603&post_type=product',
			'author in a category'   => '/?cat=' . $categoryId . '&author=' . $authorId,
			'author in the shop'     => '/?post_type=product&author=' . $authorId,
			'missing page of a list' => '/?paged=9&cat=' . $categoryId,
			'missing page of a shop' => '/?paged=9&post_type=product',
			'missing post'           => '/?p=999999',
			'missing category'       => '/?cat=999999',
			'missing author'         => '/?author=999999',
		);
		self::$shopId = $this->post( array( 'post_type' => 'page' ) );
		foreach ( $paths as $name => $path ) {
			$this->assertSame( array(), $this->tagsAt( home_url( $path ) ), $name );
			$this->assertSame( 0 === strpos( $name, 'missing' ), is_404(), $name );
		}
		foreach ( array( 'cat' => $categoryId, 'tag' => get_term( $tagId )->slug ) as $part => $value ) {
			$tags = $this->tagsAt( home_url( "/?post_type=product&$part=$value" ) );
			$this->assertTrue( have_posts() );
			$this->assertSame( $isNewer ? array() : array( 'Rice' ), array_column( array( $tags ), 'og:title' ), $part );
		}

		// Another plugin can take away the address of the author pages.
		add_filter( 'author_link', '__return_empty_string' );
		$this->assertSame( array(), $this->tagsAt( home_url( '/?author=' . $authorId ) ) );
		$this->assertTrue( is_author() );
		remove_filter( 'author_link', '__return_empty_string' );
		$this->assertNotSame( array(), $this->tagsAt( home_url( '/?author=' . $authorId ) ) );
	}

	/**
	 * bbPress and other plugins put a user, a term or a post type behind a page that is not its list.
	 */
	public function testAPageOfAnotherPluginIsNoList(): void {
		$objects = array( get_userdata( 1 ), get_term( 1 ), get_post_type_object( 'post' ), (object) array( 'description' => 'x' ) );
		foreach ( $objects as $object ) {
			$this->go_to( home_url( '/?s=x' ) );
			$GLOBALS['wp_query']->is_search = false;
			$GLOBALS['wp_query']->queried_object = $object;
			$this->assertSame( '', get_echo( array( LegacyApi::plugin()->service( 'preview' ), 'output' ) ) );
		}
	}

	public function testACategoryOfProductsShowsItsPicture(): void {
		$categoryId = self::factory()->category->create( array( 'name' => 'Plates', 'description' => '' ) );
		$this->post( array( 'post_category' => array( $categoryId ) ) );
		$url = get_term_link( $categoryId );
		$pictureId = $this->picture();
		update_term_meta( $categoryId, 'thumbnail_id', $pictureId );
		$picture = array( 'og:image' => wp_get_attachment_url( $pictureId ), 'og:image:width' => '800', 'og:image:height' => '420', 'og:image:alt' => 'A "plate"' );
		$this->assertEquals( $this->listTags( 'Plates', '', $url, $picture ), $this->tagsAt( $url ) );

		// A picture that is gone, and other values that a plugin may keep there.
		foreach ( array( $pictureId, '0', 'photo.jpg', self::factory()->post->create() ) as $value ) {
			wp_delete_attachment( $pictureId, true );
			update_term_meta( $categoryId, 'thumbnail_id', $value );
			$this->assertEquals( $this->listTags( 'Plates', '', $url ), $this->tagsAt( $url ), (string) $value );
		}
		$this->configure( array( 'default_share_image' => '' ) );
		$this->assertEquals( $this->listTags( 'Plates', '', $url, array() ), $this->tagsAt( $url ) );
	}

	public static function versionsOfWooCommerce() {
		return array(
			'older' => array( false ),
			'newer' => array( true ),
		);
	}

	/**
	 * Newer versions of WooCommerce make the page of the shop the queried object on every list of products
	 * that is not one of a taxonomy, also on a search and when the page is a draft.
	 */
	private function queryLikeNewerVersions() {
		add_action(
			'pre_get_posts',
			static function ( $query ) {
				$page = self::$shopId > 0 ? get_post( self::$shopId ) : null;
				if ( $page && $query->is_main_query() && $query->is_post_type_archive( 'product' ) && ! $query->is_tax() ) {
					$query->queried_object = $page;
					$query->queried_object_id = $page->ID;
				}
			},
			20
		);
	}

	/**
	 * @dataProvider versionsOfWooCommerce
	 */
	public function testTheShopUsesItsPage( $isNewer ): void {
		if ( $isNewer ) {
			$this->queryLikeNewerVersions();
		}
		register_post_type( 'product', array( 'public' => true, 'has_archive' => true, 'label' => 'Products' ) );
		register_taxonomy( 'product_cat', 'product' );
		$categoryId = self::factory()->term->create( array( 'taxonomy' => 'product_cat', 'name' => 'Plates', 'slug' => 'plates', 'description' => '' ) );
		update_option( 'posts_per_page', 1 );
		foreach ( array( 1, 2 ) as $number ) {
			wp_set_object_terms( $this->post( array( 'post_type' => 'product' ) ), $categoryId, 'product_cat' );
		}
		$shop = get_post_type_archive_link( 'product' );
		$archive = $this->listTags( 'Products', '', $shop );
		$this->assertEquals( $archive, $this->tagsAt( $shop ), 'without a page' );

		self::$shopId = $this->post( array( 'post_type' => 'page', 'post_title' => 'Our shop', 'post_content' => '<p>Not on every theme <img src="https://example.org/content.jpg"></p>' ) );
		$url = get_permalink( self::$shopId );
		$this->assertEquals( $this->listTags( 'Our shop', '', $url ), $this->tagsAt( $shop ) );
		$this->assertInstanceOf( $isNewer ? 'WP_Post' : 'WP_Post_Type', get_queried_object() );
		$this->assertEquals( $this->listTags( 'Our shop', '', $url ), $this->tagsAt( add_query_arg( 'paged', 2, $shop ) ) );
		$this->assertSame( array(), $this->tagsAt( add_query_arg( 's', 'Fish', $shop ) ), 'a search in the shop' );
		$this->assertTrue( have_posts() );

		wp_update_post( array( 'ID' => self::$shopId, 'post_excerpt' => 'Plates and cups' ) );
		$pictureId = $this->picture( self::$shopId );
		set_post_thumbnail( self::$shopId, $pictureId );
		$tags = $this->tagsAt( $shop );
		$this->assertSame( array( 'Plates and cups', wp_get_attachment_url( $pictureId ) ), array( $tags['og:description'], $tags['og:image'] ) );

		update_post_meta( self::$shopId, '_hssb_share_title', 'Plates' );
		update_post_meta( self::$shopId, '_hssb_share_text', 'Buy a plate' );
		update_post_meta( self::$shopId, '_hssb_share_image', 'https://example.org/shop.jpg' );
		$this->assertEquals( $this->listTags( 'Plates', 'Buy a plate', $url, array( 'og:image' => 'https://example.org/shop.jpg' ) ), $this->tagsAt( $shop ) );

		// The list of one category is not the shop, and the list of another post type is not either.
		$tags = $this->tagsAt( add_query_arg( 'product_cat', 'plates', $shop ) );
		$this->assertTrue( is_post_type_archive( 'product' ) );
		$this->assertSame( array( 'Plates', get_term_link( $categoryId ) ), array( $tags['og:title'], $tags['og:url'] ) );
		register_post_type( 'hssb_book', array( 'public' => true, 'has_archive' => true, 'label' => 'Books' ) );
		$this->post( array( 'post_type' => 'hssb_book' ) );
		$books = get_post_type_archive_link( 'hssb_book' );
		$this->assertEquals( $this->listTags( 'Books', '', $books ), $this->tagsAt( $books ) );

		foreach ( array( 'draft', 'private', 'trash' ) as $status ) {
			wp_update_post( array( 'ID' => self::$shopId, 'post_status' => $status ) );
			$this->assertEquals( $isNewer ? array() : $archive, $this->tagsAt( $shop ), $status );
		}
		unregister_taxonomy( 'product_cat' );
	}

	/**
	 * WooCommerce turns the front page into the list of products in this way.
	 *
	 * @dataProvider versionsOfWooCommerce
	 */
	public function testTheShopOnTheFrontPageIsTheHomePage( $isNewer ): void {
		if ( $isNewer ) {
			$this->queryLikeNewerVersions();
		}
		register_post_type( 'product', array( 'public' => true, 'has_archive' => true ) );
		$this->post( array( 'post_type' => 'product' ) );
		self::$shopId = $this->post( array( 'post_type' => 'page', 'post_title' => 'Our shop' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', self::$shopId );
		$shopOnFront = static function ( $query ) {
			if ( ! $query->is_main_query() || ! $query->is_page() ) {
				return;
			}
			$query->set( 'post_type', 'product' );
			$query->set( 'page_id', '' );
			$page = get_post( self::$shopId );
			foreach ( array( 'ID', 'post_title', 'post_name', 'post_type' ) as $field ) {
				$GLOBALS['wp_post_types']['product']->$field = $page->$field;
			}
			$query->is_singular = false;
			$query->is_post_type_archive = true;
			$query->is_archive = true;
			$query->is_page = true;
		};
		add_action( 'pre_get_posts', $shopOnFront );
		add_filter( 'post_type_archive_title', '__return_empty_string', 5 );
		$tags = $this->tagsAt( home_url( '/' ) );
		$this->assertTrue( is_front_page() && is_post_type_archive( 'product' ) );
		update_post_meta( self::$shopId, '_hssb_share_title', 'Plates' );
		$titled = $this->tagsAt( home_url( '/' ) );
		remove_filter( 'post_type_archive_title', '__return_empty_string', 5 );
		remove_action( 'pre_get_posts', $shopOnFront );

		$this->assertEquals( $this->listTags( 'Tom & Jerry', 'Site tagline', home_url( '/' ) ), $tags );
		$this->assertSame( 'Plates', $titled['og:title'] );
	}

	public function testTheDefaultImageComesLast(): void {
		$postId = $this->post();
		$url = get_permalink( $postId );
		$seen = function () use ( $postId, $url ) {
			$tags = $this->tagsAt( $url );

			return array( $this->pinterestImage( $postId ), $tags['og:image'], isset( $tags['og:image:width'] ), $tags['twitter:card'] );
		};
		$this->assertSame( array( self::IMAGE, self::IMAGE, false, 'summary_large_image' ), $seen() );

		wp_update_post( array( 'ID' => $postId, 'post_content' => '<p><img src="https://example.org/content.jpg" alt=""></p>' ) );
		$this->assertSame( array_merge( array_fill( 0, 2, 'https://example.org/content.jpg' ), array( false, 'summary_large_image' ) ), $seen() );

		$pictureId = $this->picture( $postId );
		set_post_thumbnail( $postId, $pictureId );
		$this->assertSame( array_merge( array_fill( 0, 2, wp_get_attachment_url( $pictureId ) ), array( true, 'summary_large_image' ) ), $seen() );

		update_post_meta( $postId, '_hssb_share_image', 'https://example.org/own.jpg' );
		$this->assertSame( array_merge( array_fill( 0, 2, 'https://example.org/own.jpg' ), array( false, 'summary_large_image' ) ), $seen() );
	}

	public function testPagesWithoutAPictureOfTheirOwnGetTheDefaultImage(): void {
		$blogId = $this->post( array( 'post_type' => 'page', 'post_title' => 'Journal', 'post_content' => '<img src="https://example.org/content.jpg">' ) );
		$secretId = $this->post( array( 'post_password' => 'secret', 'post_content' => '<img src="https://example.org/content.jpg">' ) );
		set_post_thumbnail( $secretId, $this->picture( $secretId ) );
		$home = $this->tagsAt( home_url( '/' ) );
		$this->assertTrue( is_home() && is_front_page() );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->post( array( 'post_type' => 'page' ) ) );
		update_option( 'page_for_posts', $blogId );
		$pages = array(
			'latest posts'   => $home,
			'static home'    => $this->tagsAt( home_url( '/' ) ),
			'posts page'     => $this->tagsAt( get_permalink( $blogId ) ),
			'protected post' => $this->tagsAt( get_permalink( $secretId ) ),
		);
		foreach ( $pages as $name => $tags ) {
			$this->assertSame( array( self::IMAGE, 'summary_large_image' ), array( $tags['og:image'], $tags['twitter:card'] ), $name );
			$this->assertArrayNotHasKey( 'og:image:alt', $tags, $name );
		}
		$this->assertSame( self::IMAGE, $this->pinterestImage( $secretId ) );

		// Without a post, there is no picture either.
		unset( $GLOBALS['post'] );
		$this->assertSame( self::IMAGE, $this->pinterestImage() );
		$this->configure( array( 'default_share_image' => '' ) );
		$this->assertSame( '', $this->pinterestImage() );
		$this->assertSame( '', $this->pinterestImage( $this->post() ) );
	}

	public function testThePageOfAPictureSharesThatPicture(): void {
		update_option( 'wp_attachment_pages_enabled', 1 );
		$pictureId = $this->picture();
		$tags = $this->tagsAt( get_permalink( $pictureId ) );
		$this->assertTrue( is_attachment() );
		$this->assertSame( array( wp_get_attachment_url( $pictureId ), '800', '420', 'A "plate"' ), array( $tags['og:image'], $tags['og:image:width'], $tags['og:image:height'], $tags['og:image:alt'] ) );
		$this->assertSame( wp_get_attachment_url( $pictureId ), $this->pinterestImage( $pictureId ) );

		$fileId = $this->picture( 0, '2026/12/menu.pdf', 'application/pdf' );
		$this->assertSame( self::IMAGE, $this->tagsAt( get_permalink( $fileId ) )['og:image'] );
		$this->assertSame( self::IMAGE, $this->pinterestImage( $fileId ) );
	}

	/**
	 * With "Use browser URL", the rails on a list share the list.
	 */
	public function testRailsThatShareAListUseTheDefaultImage(): void {
		$this->configure( array( 'iconset' => 'flat', 'icons' => array( 'pinterest' => '1' ), 'show_in' => array( 'show_left' => '1' ), 'show_left' => 'square', 'use_browser_url' => true ) );
		$postId = $this->post( array( 'post_category' => array( 1 ) ) );
		set_post_thumbnail( $postId, $this->picture( $postId ) );
		$media = array();
		foreach ( array( 'list' => home_url( '/?cat=1' ), 'post' => get_permalink( $postId ) ) as $name => $url ) {
			$this->go_to( $url );
			while ( have_posts() ) {
				the_post();
			}
			preg_match( '/ href=["\']([^"\']+)/', get_echo( array( LegacyApi::plugin()->frontend(), 'footer' ) ), $link );
			parse_str( (string) wp_parse_url( html_entity_decode( $link[1], ENT_QUOTES ), PHP_URL_QUERY ), $values );
			$media[ $name ] = $values['media'];
		}
		$this->assertSame( array( 'list' => self::IMAGE, 'post' => wp_get_attachment_url( get_post_thumbnail_id( $postId ) ) ), $media );

		// The page of one post names only the picture that its author chose.
		$this->go_to( get_permalink( $postId ) );
		$contexts = new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ShareContextFactory( null, null, LegacyApi::plugin()->settings() );
		$this->assertSame( '', $contexts->createPage()->imageUrl() );
		$this->assertSame( '', ( new \Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ShareContextFactory() )->create( $this->post() )->imageUrl() );
	}

	public function testTheSettingsHoldAnAddressOnlyWhenThereIsOne(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$codec = new OptionSettingsCodec();
		$this->assertSame( '', SettingsDefaults::create()->defaultShareImage() );
		$this->assertArrayNotHasKey( 'default_share_image', $codec->encode( SettingsDefaults::create(), array( 'default_share_image' => 'Old' ) ) );
		$this->assertSame( self::IMAGE, $codec->encode( $codec->decode( array( 'default_share_image' => self::IMAGE ) ), array() )['default_share_image'] );
		foreach ( array( array( self::IMAGE ), null, 7, new stdClass() ) as $value ) {
			$this->assertSame( '', $codec->decode( array( 'default_share_image' => $value ) )->defaultShareImage() );
		}

		$admin = LegacyApi::plugin()->admin();
		$addresses = array(
			self::IMAGE                                => self::IMAGE,
			"  http://example.org/größe a.jpg \n"      => 'http://example.org/größe%20a.jpg',
			'https://example.org/a.jpg"onload="x'      => 'https://example.org/a.jpgonload=x',
			'javascript:alert(1)'                      => null,
			'ftp://example.org/a.jpg'                  => null,
			'data:image/png;base64,AAAA'               => null,
			'  '                                       => null,
		);
		foreach ( $addresses as $typed => $expected ) {
			$saved = $admin->sanitize( array( 'title' => 'Share', 'default_share_image' => $typed ) );
			$this->assertSame( $expected, $saved['default_share_image'] ?? null, $typed );
		}
		$this->assertArrayNotHasKey( 'default_share_image', $admin->sanitize( array( 'title' => 'Share', 'default_share_image' => array( self::IMAGE ) ) ) );
	}

	public function testOnlyUsersWhoMayUploadGetTheMediaWindow(): void {
		$posts = array();
		add_filter(
			'media_view_settings',
			static function ( $settings, $post ) use ( &$posts ) {
				$posts[] = $post ? $post->ID : 0;

				return $settings;
			},
			10,
			2
		);
		$postId = $this->post();
		$cases = array(
			'author'      => array( 'author', $postId, array( $postId ), true ),
			'contributor' => array( 'contributor', $postId, array(), false ),
			'picture'     => array( 'author', $this->picture(), array(), false ),
		);
		$metabox = LegacyApi::plugin()->metabox();
		foreach ( $cases as $name => list( $role, $editedId, $expected, $loaded ) ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			$GLOBALS['post'] = get_post( $editedId );
			unset( $GLOBALS['wp_actions']['wp_enqueue_media'] );
			$posts = array();
			wp_dequeue_script( 'hssb-share-image' );
			$metabox->enqueueImageChooser();
			$this->assertSame( array( $expected, $loaded ), array( $posts, wp_script_is( 'hssb-share-image' ) ), $name );
		}
		$this->assertSame( array( 'media-views' ), wp_scripts()->registered['hssb-share-image']->deps );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/build/share-image.js' );
		$this->assertStringEndsWith( '/build/share-image.js', wp_scripts()->registered['hssb-share-image']->src );

		$metabox->registerPostHooks();
		$this->assertSame( 10, has_action( 'admin_enqueue_scripts', array( $metabox, 'enqueueImageChooser' ) ) );
	}

	public function testTheSettingsScreenLoadsTheMediaWindow(): void {
		$hook = ( new PluginConfig( new PluginPaths( dirname( __DIR__, 2 ) . '/html-social-share.php' ) ) )->settingsScreenHook();
		$loaded = array();
		foreach ( array( 'administrator' => $hook, 'contributor' => $hook, 'editor' => 'edit.php' ) as $role => $screen ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			unset( $GLOBALS['wp_actions']['wp_enqueue_media'] );
			LegacyApi::plugin()->admin()->enqueueAssets( $screen );
			$loaded[ $role ] = did_action( 'wp_enqueue_media' );
		}
		$this->assertSame( array( 'administrator' => 1, 'contributor' => 0, 'editor' => 0 ), $loaded );
	}

	private function box( $postId ) {
		$html = get_echo( array( LegacyApi::plugin()->metabox(), 'render' ), array( get_post( $postId ) ) );
		preg_match_all( '/<a href="([^"]+)" target="_blank" rel="noopener noreferrer">([^<]+)<\/a>/', $html, $links );

		return array( $html, array_combine( $links[2], array_map( 'html_entity_decode', $links[1] ) ) );
	}

	public function testTheEditorBoxLinksToThePreviewToolsOfAPublishedPost(): void {
		register_post_type( 'hssb_book', array( 'public' => false, 'show_ui' => true ) );
		$postId = $this->post();
		list( $html, $links ) = $this->box( $postId );
		$address = rawurlencode( get_permalink( $postId ) );
		$this->assertStringContainsString( '%3Fp%3D' . $postId, $address );
		$this->assertSame(
			array(
				'Facebook Sharing Debugger' => 'https://developers.facebook.com/tools/debug/?q=' . $address,
				'LinkedIn Post Inspector'   => 'https://www.linkedin.com/post-inspector/inspect/' . $address,
			),
			$links
		);
		$this->assertSame( 1, substr_count( $html, ' data-hssb-choose-image="Choose image"' ) );
		$this->assertSame( 1, preg_match( '/<input type="url"[^>]+ id="_hssb_share_image"[^>]+ data-hssb-choose-image=/', $html ) );

		foreach ( array( array( 'post_status' => 'draft' ), array( 'post_status' => 'private' ), array( 'post_type' => 'hssb_book' ) ) as $fields ) {
			list( $html, $links ) = $this->box( $this->post( $fields ) );
			$this->assertSame( array(), $links );
			$this->assertStringNotContainsString( 'Check the link preview', $html );
		}
	}
}
