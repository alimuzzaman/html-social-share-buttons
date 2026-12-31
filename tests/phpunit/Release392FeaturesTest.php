<?php

use Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;

if ( ! function_exists( 'is_product' ) ) {
	// These stand in for the functions of WooCommerce.
	function is_product() {
		return in_array( Release392FeaturesTest::$page, array( 'product', 'product with a checkout' ), true );
	}
	function is_cart() {
		return 'cart' === Release392FeaturesTest::$page;
	}
	function is_checkout() {
		return in_array( Release392FeaturesTest::$page, array( 'checkout', 'product with a checkout' ), true );
	}
	function is_order_received_page() {
		return 'thanks' === Release392FeaturesTest::$page;
	}
	function is_account_page() {
		return 'account' === Release392FeaturesTest::$page;
	}
}

final class Release392FeaturesTest extends WP_UnitTestCase {
	const SHARE = 'woocommerce_share';
	const CONTENT = 'the_content';
	const PLACES = array( self::SHARE, self::CONTENT );
	const META_BLOCK = '<!-- wp:woocommerce/product-meta /-->';
	const DETAILS_BLOCK = '<!-- wp:woocommerce/product-details /-->';
	const DETAILS_WITH = '<!-- wp:woocommerce/product-details -->%s<!-- /wp:woocommerce/product-details -->';
	const ORDER_KEY = 'wc_order_tea';
	// The page after an order is a checkout page. A plugin with a page of its own for it says so with is_order_received_page().
	const CUSTOMER_PAGES = array( 'cart', 'checkout', 'thanks', 'account' );
	const BUTTONS = array( 'title' => 'Share it', 'iconset' => 'flat', 'iconset_type' => 'square', 'icons' => array( 'x' => '1', 'copy' => '1' ) );
	const AROUND = array(
		'show_in'          => array( 'show_left' => '1', 'show_before_post' => '1', 'show_after_post' => '1' ),
		'show_left'        => 'square',
		'show_before_post' => 'square',
		'show_after_post'  => 'circle',
	);

	public static $page = '';
	private $postId;

	protected function setUp(): void {
		parent::setUp();
		register_post_type( 'product', array( 'public' => true, 'label' => 'Products' ) );
		// The plugin of the test run added its filter when it started. Each view below starts its own.
		remove_filter( 'the_content', array( LegacyApi::plugin()->frontend(), 'filterContent' ) );
		// Another test registers the shortcode with a renderer that has no settings.
		LegacyApi::plugin()->service( 'shortcode' )->registerHooks();
		$this->registerBlocksOfWooCommerce();
		self::$page = 'product';
		$this->postId = self::factory()->post->create( array( 'post_type' => 'product', 'post_title' => 'Blue mug', 'post_content' => 'Holds tea.' ) );
	}

	protected function tearDown(): void {
		self::$page = '';
		unregister_block_type( 'woocommerce/product-meta' );
		unregister_block_type( 'woocommerce/product-details' );
		unregister_block_type( 'woocommerce/single-product' );
		unregister_post_type( 'product' );
		wp_styles()->queue = array();
		delete_option( 'zm_shbt_fld' );
		parent::tearDown();
	}

	/**
	 * Two blocks of a product template. The product details hold the description. They render the
	 * blocks in them twice, and throw the first result away. Only after that WooCommerce runs its action.
	 */
	private function registerBlocksOfWooCommerce() {
		register_block_type( 'woocommerce/product-meta', array( 'uses_context' => array( 'postId' ), 'render_callback' => static function () { return '[meta]'; } ) );
		register_block_type(
			'woocommerce/product-details',
			array(
				'uses_context'    => array( 'postId' ),
				'render_callback' => static function ( $attributes, $content, $block ) {
					return self::description( implode( '', array_map( 'render_block', $block->parsed_block['innerBlocks'] ) ) );
				},
			)
		);
		add_filter(
			'render_block',
			static function ( $html, $block ) {
				return ( 'woocommerce/product-details' === $block['blockName'] ? get_echo( 'do_action', array( self::SHARE ) ) : '' ) . $html;
			},
			10,
			2
		);
		// Since version 6.9 WordPress empties a block that someone hid on every screen.
		add_filter(
			'render_block',
			static function ( $html, $block ) {
				return isset( $block['attrs']['metadata']['blockVisibility'] ) && false === $block['attrs']['metadata']['blockVisibility'] ? '' : $html;
			},
			10,
			2
		);
		// This block shows a product of its own, and names it only in the context of the blocks in it.
		register_block_type( 'woocommerce/single-product', array( 'uses_context' => array( 'postId' ) ) );
		add_filter(
			'render_block_context',
			static function ( $context, $block ) {
				return ( 'woocommerce/single-product' === $block['blockName'] ? array( 'postId' => $block['attrs']['productId'] ) : array() ) + $context;
			},
			10,
			2
		);
	}

	private static function description( $before = '' ) {
		rewind_posts();
		the_post();

		return '<details>' . $before . get_echo( 'the_content' ) . '</details>';
	}

	/**
	 * What one page view prints at each place, after the plugin started with these settings. A
	 * place is an action, the description, or blocks.
	 */
	private function view( array $settings, array $places = self::PLACES, $address = '' ) {
		update_option( 'zm_shbt_fld', $settings + self::BUTTONS );
		$frontend = clone LegacyApi::plugin()->frontend();
		Closure::bind(
			function () {
				$this->registered = false;
				// As after another product page in the same process.
				$this->productSummaryPlace = 'another product page';
				$this->assets = $this->createAssetCollector();
			},
			$frontend,
			get_class( $frontend )
		)();
		$frontend->registerHooks();
		$this->go_to( '' === $address ? get_permalink( $this->postId ) : $address );
		wp_styles()->queue = array();
		$frontend->enqueueHeadStyles();
		$view = array( 'head' => implode( ' ', wp_styles()->queue ) );
		foreach ( $places as $index => $place ) {
			// The same place can be on a page twice.
			$key = array_search( $place, $places, true ) === $index ? $place : $index;
			if ( self::CONTENT === $place ) {
				$view[ $key ] = self::description();
			} elseif ( '<' === $place[0] ) {
				$view[ $key ] = do_blocks( $place );
			} else {
				$view[ $key ] = get_echo( 'do_action', array( $place ) );
			}
		}
		$view['footer'] = get_echo( array( $frontend, 'footer' ) );
		foreach ( array( self::CONTENT => 'filterContent', self::SHARE => 'printProductSummary', 'render_block_context' => 'prepareProductSummary', 'render_block' => 'addProductSummary' ) as $hook => $method ) {
			$filter = array( $frontend, $method );
			remove_filter( $hook, $filter, (int) has_filter( $hook, $filter ) );
		}

		return $view;
	}

	/**
	 * What stands on the page, in this order. The description is in parentheses.
	 */
	private function outline( array $view ) {
		unset( $view['head'] );
		preg_match_all( '/\[meta\]|<\/?details\b|Holds tea|(?<=[\'"]zmshbt )(?:in_widget|left) /', implode( '', $view ), $found );
		$words = array( '[meta]' => 'meta', '<details' => '(', '</details' => ')', 'Holds tea' => 'tea', 'in_widget ' => 'row', 'left ' => 'rail' );

		return implode( ' ', array_map( static function ( $mark ) use ( $words ) { return $words[ $mark ]; }, $found[0] ) );
	}

	/**
	 * The number of automatic groups of buttons at each place and in the footer.
	 */
	private function groups( array $view ) {
		unset( $view['head'] );

		return implode( ' ', array_map( static function ( $html ) { return preg_match_all( '/class=["\']zmshbt (in_widget|left) /', $html ); }, $view ) );
	}

	public function testOneRowStandsUnderTheProductSummary(): void {
		$on = array( 'product_summary' => true ) + self::AROUND;
		$cases = array(
			'classic theme'             => array( self::PLACES, 'row ( tea ) rail', '( row tea row ) rail' ),
			// One place for phones and one for wide screens, for example.
			'theme with two places'     => array( array( self::SHARE, self::SHARE, self::CONTENT ), 'row row ( tea ) rail', '( row tea row ) rail' ),
			'block theme'               => array( array( self::META_BLOCK, self::DETAILS_BLOCK ), 'meta row ( tea ) rail', 'meta ( row tea row ) rail' ),
			'blocks without meta'       => array( array( self::DETAILS_BLOCK ), 'row ( tea ) rail', '( row tea row ) rail' ),
			'blocks with meta below'    => array( array( self::DETAILS_BLOCK, self::META_BLOCK ), 'row ( tea ) meta rail', '( row tea row ) meta rail' ),
			'meta inside the details'   => array( array( sprintf( self::DETAILS_WITH, self::META_BLOCK ) ), 'row ( meta tea ) rail', '( meta row tea row ) rail' ),
			// The template can have each block in one group for phones and in one for wide screens.
			'blocks with two metas'     => array( array( self::META_BLOCK . self::META_BLOCK, self::DETAILS_BLOCK ), 'meta row meta row ( tea ) rail', 'meta meta ( row tea row ) rail' ),
			'blocks with two details'   => array( array( self::DETAILS_BLOCK, self::DETAILS_BLOCK ), 'row ( tea ) row ( tea ) rail', '( row tea row ) ( row tea row ) rail' ),
			'both, in another order'    => array( array( self::DETAILS_BLOCK, self::META_BLOCK . self::META_BLOCK, self::DETAILS_BLOCK ), 'row ( tea ) meta meta row ( tea ) rail', '( row tea row ) meta meta ( row tea row ) rail' ),
			// Here the blocks are hidden by themselves. The row beside the first one shows on every screen.
			'a meta for each screen'    => array( array( $this->forScreens( self::META_BLOCK ), self::DETAILS_BLOCK ), 'meta row meta ( tea ) rail', 'meta meta ( row tea row ) rail' ),
			'details for each screen'   => array( array( $this->forScreens( self::DETAILS_BLOCK ) ), 'row ( tea ) ( tea ) rail', '( row tea row ) ( row tea row ) rail' ),
			'a hidden meta first'       => array( array( $this->hidden( self::META_BLOCK ) . self::META_BLOCK, self::DETAILS_BLOCK ), 'row meta ( tea ) rail', 'meta ( row tea row ) rail' ),
			'a hidden meta after one'   => array( array( self::META_BLOCK . $this->hidden( self::META_BLOCK ), self::DETAILS_BLOCK ), 'meta row ( tea ) rail', 'meta ( row tea row ) rail' ),
			'hidden details first'      => array( array( $this->hidden( self::DETAILS_BLOCK ) . self::DETAILS_BLOCK ), 'row ( tea ) rail', '( row tea row ) rail' ),
			'only a hidden meta'        => array( array( $this->hidden( self::META_BLOCK ), self::DETAILS_BLOCK ), 'row ( tea ) rail', '( row tea row ) rail' ),
			// No product loses its buttons when the row has no place above the description.
			'theme without the place'   => array( array( self::CONTENT ), '( row tea row ) rail', '( row tea row ) rail' ),
			'description above summary' => array( array( self::CONTENT, self::SHARE ), '( row tea row ) row rail', '( row tea row ) rail' ),
		);
		foreach ( $cases as $name => list( $places, $expectedOn, $expectedOff ) ) {
			$this->assertSame( $expectedOn, $this->outline( $this->view( $on, $places ) ), $name );
			$this->assertSame( $expectedOff, $this->outline( $this->view( self::AROUND, $places ) ), $name . ', choice off' );
		}
	}

	/**
	 * The same block twice, once hidden on wide screens and once hidden on phones.
	 */
	private function forScreens( $block ) {
		return $this->hidden( $block, '{"viewport":{"desktop":false}}' ) . $this->hidden( $block, '{"viewport":{"mobile":false}}' );
	}

	private function hidden( $block, $visibility = 'false' ) {
		return str_replace( ' /-->', ' {"metadata":{"blockVisibility":' . $visibility . '}} /-->', $block );
	}

	public function testTheRowStaysWithTheProductOfThePage(): void {
		$on = array( 'product_summary' => true ) + self::AROUND;
		$otherId = self::factory()->post->create( array( 'post_type' => 'product', 'post_title' => 'Red mug' ) );
		$other = sprintf( '<!-- wp:woocommerce/single-product {"productId":%d} -->%%s<!-- /wp:woocommerce/single-product -->', $otherId );
		$otherMeta = sprintf( $other, self::META_BLOCK );
		$cases = array(
			'in the header'                => array( array( $otherMeta, self::META_BLOCK, self::DETAILS_BLOCK ), 'meta meta row ( tea ) rail' ),
			'in the header, no meta below' => array( array( $otherMeta, self::DETAILS_BLOCK ), 'meta row ( tea ) rail' ),
			'after the meta'               => array( array( self::META_BLOCK, $otherMeta, self::DETAILS_BLOCK ), 'meta row meta ( tea ) rail' ),
			'details inside the details'   => array( array( sprintf( self::DETAILS_WITH, sprintf( $other, self::DETAILS_BLOCK ) ) ), 'row ( ( tea ) tea ) rail' ),
			'in a classic theme'           => array( array( $otherMeta, self::SHARE, self::CONTENT ), 'meta row ( tea ) rail' ),
			'the only block there is'      => array( array( $otherMeta, self::CONTENT ), 'meta ( row tea row ) rail' ),
			'the only details there are'   => array( array( sprintf( $other, self::DETAILS_BLOCK ) ), '( row tea row ) rail' ),
			// It can also show the product of the page.
			'the same product'             => array( array( preg_replace( '/"productId":\d+/', '"productId":' . $this->postId, $otherMeta ), self::DETAILS_BLOCK ), 'meta row ( tea ) rail' ),
		);
		foreach ( $cases as $name => list( $places, $expected ) ) {
			$this->assertSame( $expected, $this->outline( $this->view( $on, $places ) ), $name );
		}

		// WordPress names no post when a plugin prints blocks outside of the loop.
		$withoutPost = static function ( $context ) {
			unset( $context['postId'] );

			return $context;
		};
		add_filter( 'render_block_context', $withoutPost, 5 );
		$this->assertSame( 'meta row ( tea ) rail', $this->outline( $this->view( $on, array( self::META_BLOCK, self::DETAILS_BLOCK ) ) ) );
		$this->assertSame( 'row ( tea ) rail', $this->outline( $this->view( $on, array( self::DETAILS_BLOCK ) ) ) );
		remove_filter( 'render_block_context', $withoutPost, 5 );

		// Another filter can name the product of a block after the filters of this plugin were added.
		$later = static function ( $context, $block ) use ( $otherId ) {
			return ( 'woocommerce/product-details' === $block['blockName'] ? array( 'postId' => $otherId ) : array() ) + $context;
		};
		add_filter( 'render_block_context', $later, 11, 2 );
		$this->assertSame( '( row tea row ) meta row rail', $this->outline( $this->view( $on, array( self::DETAILS_BLOCK, self::META_BLOCK ) ) ) );
		$this->assertSame( 'meta row ( tea ) rail', $this->outline( $this->view( $on, array( self::META_BLOCK, self::DETAILS_BLOCK ) ) ) );
		remove_filter( 'render_block_context', $later, 11 );

		// A plugin can print a block without telling WordPress first. Then the description keeps its rows.
		add_action( 'by_hand', static function () { echo ( new WP_Block( parse_blocks( self::DETAILS_BLOCK )[0] ) )->render(); } );
		$this->assertSame( '( row tea row ) rail', $this->outline( $this->view( $on, array( 'by_hand' ) ) ) );
		$this->assertSame( 'row ( tea ) ( tea ) rail', $this->outline( $this->view( $on, array( self::DETAILS_BLOCK, 'by_hand' ) ) ) );
	}

	public function testTheRowIsTheRowAfterThePost(): void {
		$look = self::AROUND + array(
			'icons'             => array_fill_keys( LegacyApi::plugin()->networks()->ids(), '1' ),
			'profile_links'     => array( 'x' => 'https://x.com/example' ),
			'show_labels'       => true,
			'button_alignment'  => 'center',
			'use_browser_url'   => true,
			'button_appearance' => 'minimal',
			'campaign_name'     => 'Tea',
		);
		$look['show_in'] = array( 'show_after_post' => '1' );
		$after = strstr( $this->view( $look )[ self::CONTENT ], '<h3' );
		foreach ( array( self::SHARE, self::META_BLOCK, self::DETAILS_BLOCK ) as $place ) {
			$html = $this->view( array( 'product_summary' => true ) + $look, array( $place ) )[ $place ];
			$row = strstr( strstr( $html . '<details>', '<details>', true ), '<h3' );

			$this->assertStringContainsString( 'zmshbt in_widget flat circle', $row, $place );
			$this->assertStringContainsString( 'https://x.com/example', $row, $place );
			$this->assertStringContainsString( rawurlencode( get_permalink( $this->postId ) ), $row, $place );
			$this->assertStringContainsString( rawurlencode( '&utm_source=facebook&utm_medium=social&utm_campaign=Tea' ), $row, $place );
			$this->assertGreaterThan( 20, count( $this->elements( $row ) ), $place );
			$this->assertSame( $this->elements( $after ), $this->elements( $row ), $place );
		}
	}

	/**
	 * It has the buttons of After post, too, until it has a list of its own. Its shape and its profile links stay those of After post.
	 */
	public function testTheRowCanHaveButtonsOfItsOwn(): void {
		$settings = array( 'product_summary' => true, 'profile_links' => array( 'x' => 'https://x.com/example' ) ) + self::AROUND;
		$cases = array(
			'site'       => array( array(), array( 'Share on X', 'Copy link', 'Visit our X profile' ) ),
			'after post' => array( array( 'show_after_post' => 'mail,line' ), array( 'Share by email', 'Share on LINE', 'Visit our X profile' ) ),
			'of its own' => array( array( 'show_after_post' => 'mail,line', 'product_summary' => 'reddit,x' ), array( 'Share on Reddit', 'Share on X', 'Visit our X profile' ) ),
			'only links' => array( array( 'product_summary' => '' ), array( 'Visit our X profile' ) ),
		);
		foreach ( $cases as $name => list( $lists, $expected ) ) {
			foreach ( array( self::SHARE, self::META_BLOCK, self::DETAILS_BLOCK ) as $place ) {
				$html = $this->view( array( 'placement_icons' => $lists ) + $settings, array( $place ) )[ $place ];
				$row = strstr( strstr( $html . '<details>', '<details>', true ), '<h3' );
				preg_match_all( '/ aria-label=["\']([^"\']+)/', $row, $names );

				$this->assertSame( $expected, $names[1], $name . ' ' . $place );
				$this->assertStringContainsString( 'zmshbt in_widget flat circle', $row, $name . ' ' . $place );
			}
		}
		$view = $this->view( array( 'placement_icons' => $cases['of its own'][0], 'profile_link_placements' => array( 'show_after_post' => 'none' ) ) + $settings );
		$this->assertStringNotContainsString( 'Visit our', $view[ self::SHARE ] );
		$this->assertStringContainsString( 'Share on Reddit', $view[ self::SHARE ] );
	}

	/**
	 * The elements of a piece of HTML with their attributes and texts. WordPress sorts attributes when it cleans HTML.
	 */
	private function elements( $html ) {
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="utf-8"?><body>' . trim( $html ) . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
		$elements = array();
		foreach ( $document->getElementsByTagName( 'body' )->item( 0 )->getElementsByTagName( '*' ) as $node ) {
			$attributes = array();
			foreach ( $node->attributes as $attribute ) {
				$attributes[ $attribute->name ] = $attribute->value;
			}
			ksort( $attributes );
			// WordPress 6.8 also removes the style of the hidden share button. The stylesheet hides it too.
			unset( $attributes['style'] );
			$elements[] = array( $node->tagName, $attributes, $node->textContent );
		}

		return $elements;
	}

	public function testTheRowKeepsTheLimitsOfTheSettings(): void {
		$on = array( 'product_summary' => true );
		$styles = 'social-share-flat hssb-icons';

		// The row alone, with its styles in the head.
		$view = $this->view( $on );
		$this->assertSame( array( '1 0 0', $styles ), array( $this->groups( $view ), $view['head'] ) );
		$view = $this->view( array() );
		$this->assertSame( array( '0 0 0', '' ), array( $this->groups( $view ), $view['head'] ) );
		// The list of post types is about the other places.
		$view = $this->view( $on + array( 'post_types' => array( 'post' ) ) + self::AROUND );
		$this->assertSame( array( '1 0 0', $styles ), array( $this->groups( $view ), $view['head'] ) );

		$hidden = array(
			'excluded product' => array( 'excludes' => (string) $this->postId ),
			'other audience'   => array( 'show_for_logged_out_user' => false, 'show_for_current_user' => false, 'show_for_logged_in_user' => false ),
		);
		foreach ( $hidden as $name => $settings ) {
			$this->assertSame( '0 0 0', $this->groups( $this->view( $on + $settings + self::AROUND ) ), $name );
		}
		update_post_meta( $this->postId, '_zm_sh_disable_share', 'on' );
		$this->assertSame( '0 0 0', $this->groups( $this->view( $on + self::AROUND ) ) );
		delete_post_meta( $this->postId, '_zm_sh_disable_share' );

		// A page of another kind that runs the same action or has the same blocks, such as one with the shortcode [product_page].
		self::$page = '';
		$this->assertSame( '( row tea row ) meta ( row tea row ) rail', $this->outline( $this->view( $on + self::AROUND, array( self::SHARE, self::CONTENT, self::META_BLOCK, self::DETAILS_BLOCK ) ) ) );
		$view = $this->view( $on );
		$this->assertSame( array( '0 0 0', '' ), array( $this->groups( $view ), $view['head'] ) );
	}

	/**
	 * Since version 4.0.2 the head has only the styles of what this page shows.
	 */
	public function testTheHeadHasTheStylesOfTheRowAlone(): void {
		$rails = array( 'product_summary' => true, 'floating_position' => 'top' ) + self::AROUND;
		$cases = array(
			'rails and row'      => array( $rails, '1 0 1', 'social-share-flat hssb-button-appearance hssb-icons' ),
			'products off'       => array( array( 'post_types' => array( 'post' ) ) + $rails, '1 0 0', 'social-share-flat hssb-icons' ),
			'no buttons'         => array( array( 'icons' => array() ) + $rails, '0 0 0', '' ),
			'a list of its own'  => array( array( 'icons' => array(), 'placement_icons' => array( 'product_summary' => 'native' ) ) + $rails, '1 0 0', 'social-share-flat social-share-hssb-native-share hssb-icons' ),
			// A theme can lack the place of the row. Then the rows in the description show, so the head has their styles too.
			'list of After post' => array( array( 'icons' => array(), 'placement_icons' => array( 'show_after_post' => 'native', 'product_summary' => 'x' ) ) + $rails, '1 0 0', 'social-share-flat social-share-hssb-native-share hssb-icons' ),
			'the row alone'      => array( array( 'icons' => array(), 'placement_icons' => array( 'show_after_post' => 'native', 'product_summary' => 'x' ), 'post_types' => array( 'post' ) ) + $rails, '1 0 0', 'social-share-flat hssb-icons' ),
			'an empty list'      => array( array( 'placement_icons' => array( 'product_summary' => '' ), 'post_types' => array( 'post' ) ) + $rails, '0 0 0', '' ),
			'links not in a row' => array( array( 'icons' => array(), 'profile_links' => array( 'x' => 'https://x.com/example' ), 'profile_link_placements' => array( 'show_after_post' => 'none' ), 'post_types' => array( 'post' ) ) + $rails, '0 0 0', '' ),
		);
		foreach ( $cases as $name => list( $settings, $groups, $head ) ) {
			$view = $this->view( $settings );
			$this->assertSame( array( $groups, $head ), array( $this->groups( $view ), $view['head'] ), $name );
		}
	}

	public function testNoRowStandsWhereAShortcodeShowsAProduct(): void {
		$query = $GLOBALS['wp_query'];
		$withOtherQuery = function () use ( &$query ) {
			$query = $GLOBALS['wp_query'];
			$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $this->postId, 'post_type' => 'product' ) );
		};
		$back = static function () use ( &$query ) {
			$GLOBALS['wp_query'] = $query;
		};
		add_action( self::SHARE, $withOtherQuery, 5 );
		add_action( self::SHARE, $back, 15 );
		$this->assertSame( '0 2 1', $this->groups( $this->view( array( 'product_summary' => true ) + self::AROUND ) ) );
	}

	public function testAutomaticButtonsCanLeaveTheCustomerPages(): void {
		$hide = array( 'hide_on_customer_pages' => true ) + self::AROUND;
		wp_update_post( array( 'ID' => $this->postId, 'post_content' => 'Words [zm_sh_btn icons="x" class="by-hand"]' ) );
		foreach ( self::CUSTOMER_PAGES as $page ) {
			self::$page = $page;
			$this->assertSame( '0 2 1', $this->groups( $this->view( self::AROUND ) ), $page );
			$this->assertSame( '0 2 1', $this->groups( $this->view( array( 'hide_on_customer_pages' => 'maybe' ) + self::AROUND ) ), $page );

			$view = $this->view( $hide );
			$this->assertSame( '0 0 0', $this->groups( $view ), $page );
			// The shortcode in the content stays. It has the oldest icon set.
			$this->assertStringContainsString( 'zmshbt by-hand', $view[ self::CONTENT ], $page );
			$this->assertSame( 'social-share-default', $view['head'], $page );

			// The PHP class of older versions follows.
			$older = new zm_social_share();
			$this->assertStringNotContainsString( 'zmshbt left', get_echo( array( $older, 'footer' ) ), $page );
			$this->assertSame( 'Words', LegacyApi::plugin()->frontend()->filterContentWithOptions( 'Words', get_option( 'zm_shbt_fld' ) ), $page );
		}
		foreach ( array( 'product', '' ) as $page ) {
			self::$page = $page;
			$this->assertSame( '0 2 1', $this->groups( $this->view( $hide ) ) );
		}
	}

	/**
	 * A shop can put the checkout into the description of a product.
	 */
	public function testAProductWithACheckoutIsACustomerPageToo(): void {
		self::$page = 'product with a checkout';
		$on = array( 'product_summary' => true ) + self::AROUND;
		foreach ( array( self::PLACES, array( self::META_BLOCK, self::DETAILS_BLOCK ), array( self::DETAILS_BLOCK ) ) as $places ) {
			$view = $this->view( $on, $places );
			$this->assertSame( 'row ( tea ) rail', str_replace( 'meta ', '', $this->outline( $view ) ) );
			$this->assertSame( 'social-share-flat hssb-icons', $view['head'] );

			foreach ( array( $on, array( 'product_summary' => true ) ) as $settings ) {
				$view = $this->view( array( 'hide_on_customer_pages' => true ) + $settings, $places );
				$this->assertSame( '( tea )', str_replace( 'meta ', '', $this->outline( $view ) ) );
				$this->assertSame( '', $view['head'] );
			}
		}
	}

	public function testTheAddressOfAnOrderIsNotShared(): void {
		$settings = array( 'use_browser_url' => true, 'icons' => array_fill_keys( LegacyApi::plugin()->networks()->ids(), '1' ) ) + self::AROUND;
		$address = add_query_arg( 'key', self::ORDER_KEY, get_permalink( $this->postId ) );
		$marks = function () use ( $settings, $address ) {
			$view = $this->view( $settings, self::PLACES, $address );
			$this->assertSame( '0 2 1', $this->groups( $view ) );
			$this->assertStringNotContainsString( self::ORDER_KEY, implode( '', $view ) );

			return array( substr_count( $view[ self::CONTENT ], 'data-hssb-browser-url' ) > 0, substr_count( $view['footer'], 'data-hssb-browser-url' ) > 0 );
		};
		foreach ( array( 'product', '' ) as $page ) {
			self::$page = $page;
			$this->assertSame( array( true, true ), $marks() );
			$this->assertStringEndsWith( self::ORDER_KEY, zm_sh_curentPageURL() );
		}
		foreach ( self::CUSTOMER_PAGES as $page ) {
			self::$page = $page;
			$this->assertSame( array( false, false ), $marks(), $page );
			$this->assertSame( get_permalink( $this->postId ), zm_sh_curentPageURL(), $page );
		}
	}

	/**
	 * A plugin can print a page after an order at an address where WordPress has no page. The rails take the address of the request there.
	 */
	public function testCustomerPagesNeedNoPageInWordPress(): void {
		$settings = array( 'icons' => array_fill_keys( LegacyApi::plugin()->networks()->ids(), '1' ) ) + self::AROUND;
		$hide = array( 'hide_on_customer_pages' => true ) + $settings;
		// Such an address can hold the key of the order in its path too.
		$address = home_url( '/thanks/' . self::ORDER_KEY . '/?key=' . self::ORDER_KEY );
		self::factory()->post->create();
		self::$page = '';
		$view = $this->view( $hide, array(), $address );
		$this->assertFalse( is_singular() );
		$this->assertStringContainsString( self::ORDER_KEY, $view['footer'] );
		$this->assertStringEndsWith( self::ORDER_KEY, zm_sh_curentPageURL() );
		foreach ( self::CUSTOMER_PAGES as $page ) {
			self::$page = $page;
			foreach ( array( false, true ) as $browserUrl ) {
				$view = $this->view( array( 'use_browser_url' => $browserUrl, 'campaign_name' => $browserUrl ? '' : 'Share buttons' ) + $settings, array(), $address );
				$this->assertSame( '1', $this->groups( $view ), $page );
				$this->assertStringContainsString( rawurlencode( home_url( '/' ) ), $view['footer'], $page );
				$this->assertSame( $browserUrl, false === strpos( $view['footer'], rawurlencode( home_url( '/?utm_source=facebook&' ) ) ), $page );
				$this->assertStringNotContainsString( self::ORDER_KEY, $view['footer'], $page );
				$this->assertStringNotContainsString( 'data-hssb-browser-url', $view['footer'], $page );
				$this->assertSame( home_url( '/' ), zm_sh_curentPageURL(), $page );
			}
			$view = $this->view( $hide, self::PLACES, $address );
			$this->assertSame( array( '0 0 0', '' ), array( $this->groups( $view ), $view['head'] ), $page );
			$this->assertStringNotContainsString( 'zmshbt left', get_echo( array( new zm_social_share(), 'footer' ) ), $page );
		}
	}

	/**
	 * WooCommerce also calls a page the cart when it has a cart in the footer, or finds the cart page.
	 */
	public function testAListOfPostsIsNoCustomerPage(): void {
		$category = self::factory()->category->create( array( 'slug' => 'mugs' ) );
		self::factory()->post->create( array( 'post_category' => array( $category ) ) );
		$settings = array( 'icons' => array_fill_keys( LegacyApi::plugin()->networks()->ids(), '1' ) ) + self::AROUND;
		foreach ( array( get_category_link( $category ), home_url( '/?s=mug' ) ) as $address ) {
			foreach ( self::CUSTOMER_PAGES as $page ) {
				self::$page = $page;
				// A plugin can have its own page after an order anywhere, and its address holds the key.
				$isList = 'thanks' !== $page;
				foreach ( array( false, true ) as $browserUrl ) {
					$view = $this->view( array( 'use_browser_url' => $browserUrl ) + $settings, array(), $address );
					$this->assertTrue( is_archive() || is_search() );
					$this->assertSame( '1', $this->groups( $view ), $address );
					$this->assertStringContainsString( 'facebook.com/sharer/sharer.php?u=' . rawurlencode( $isList ? $address : home_url( '/' ) ), $view['footer'], $page );
					$this->assertSame( $isList && $browserUrl, false !== strpos( $view['footer'], 'data-hssb-browser-url' ), $page );
				}
				$this->assertSame( $isList ? $address : home_url( '/' ), zm_sh_curentPageURL(), $page );
				$view = $this->view( array( 'hide_on_customer_pages' => true ) + $settings, array(), $address );
				$this->assertSame( $isList ? '1' : '', trim( $this->groups( $view ), '0' ), $page );
			}
		}
	}

	/**
	 * @group multisite
	 */
	public function testAnotherSiteOfTheNetworkDecidesForItself(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'This contract requires phpunit.multisite.xml.dist.' );
		}
		$other = self::factory()->blog->create();
		add_action(
			'at_the_other_site',
			static function () use ( $other ) {
				switch_to_blog( $other );
				do_action( self::SHARE );
				echo do_blocks( self::META_BLOCK . self::DETAILS_BLOCK );
				restore_current_blog();
			}
		);
		$view = $this->view( array( 'product_summary' => true ), array( 'at_the_other_site', self::SHARE ) );
		$this->assertStringContainsString( '[meta]', $view['at_the_other_site'] );
		$this->assertSame( '0 1 0', $this->groups( $view ) );
	}

	public function testBothChoicesAreOffUntilTheyAreStoredAsOn(): void {
		$codec = new OptionSettingsCodec();
		foreach ( array( 'product_summary' => 'productSummary', 'hide_on_customer_pages' => 'hideOnCustomerPages' ) as $key => $getter ) {
			$this->assertFalse( SettingsDefaults::create()->$getter() );
			$this->assertArrayNotHasKey( $key, $codec->encode( SettingsDefaults::create(), array( $key => true ) ) );
			foreach ( array( array(), 'maybe', '', '0', 'false', array( '1' ), null ) as $value ) {
				$this->assertFalse( $codec->decode( array( $key => $value ) )->$getter(), $key . ' ' . wp_json_encode( $value ) );
			}
			$this->assertFalse( $codec->decode( array( 'title' => 'Old settings' ) )->$getter() );
			$settings = $codec->decode( array( $key => true ) );
			$this->assertTrue( $settings->$getter() );
			$this->assertTrue( $codec->encode( $settings, array() )[ $key ] );
		}
		self::$page = 'product';
		$frontend = LegacyApi::plugin()->frontend();
		$this->assertFalse( has_action( self::SHARE ) );
		$this->assertFalse( has_filter( 'render_block_context', array( $frontend, 'prepareProductSummary' ) ) );
		$this->assertFalse( has_filter( 'render_block', array( $frontend, 'addProductSummary' ) ) );
	}

	public function testTheOldImageHelperSkipsPostsThatVisitorsCannotOpen(): void {
		$current = self::factory()->post->create_and_get();
		$thumbnail = self::factory()->attachment->create_object( 'cup.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );
		// A plugin can add statuses of its own.
		register_post_status( 'sold', array( 'public' => true ) );
		register_post_status( 'in_review', array( 'protected' => true ) );
		foreach ( array( 'publish' => true, 'sold' => true, 'in_review' => false, 'draft' => false, 'pending' => false, 'private' => false, 'future' => false, 'password' => false ) as $status => $isOpen ) {
			$fields = array( 'post_status' => $status, 'post_content' => '<img src="https://example.org/mug.jpg" alt="">' );
			if ( 'future' === $status ) {
				$fields['post_date'] = gmdate( 'Y-m-d H:i:s', time() + YEAR_IN_SECONDS );
			}
			if ( 'password' === $status ) {
				$fields = array( 'post_status' => 'publish', 'post_password' => 'open' ) + $fields;
			}
			$post = self::factory()->post->create_and_get( $fields );
			$this->assertSame( $fields['post_status'], get_post_status( $post ) );
			$url = home_url( '/?p=' . $post->ID );

			$GLOBALS['post'] = $current;
			$this->assertSame( $isOpen ? 'https://example.org/mug.jpg' : '', ( new zm_sh_filters() )->image_url( $url ), $status );

			// Its featured image comes first.
			set_post_thumbnail( $post, $thumbnail );
			$GLOBALS['post'] = $post;
			$this->assertSame( $isOpen ? wp_get_attachment_url( $thumbnail ) : '', ( new zm_sh_filters() )->image_url( $url ), $status );
		}
		unset( $GLOBALS['wp_post_statuses']['sold'], $GLOBALS['wp_post_statuses']['in_review'] );
	}
}
