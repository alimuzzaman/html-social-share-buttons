<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration;

/**
 * What the plugin asks WooCommerce about the current page.
 */
final class WooCommerce {
	private function __construct() {
	}

	public static function isActive() {
		return class_exists( 'WooCommerce', false );
	}

	public static function isProduct() {
		return function_exists( 'is_product' ) && is_product();
	}

	/**
	 * The page behind the list of all products, on that list. The products of a search, a month, an
	 * author or a category have none. Newer versions of WooCommerce make the page the queried object
	 * on most of these lists too, older ones leave the post type there.
	 *
	 * @return int Post ID, or 0.
	 */
	public static function shopPageId() {
		if ( ! function_exists( 'wc_get_page_id' ) || ! is_post_type_archive( 'product' ) ) {
			return 0;
		}
		$isPartOfIt = is_search() || is_date() || is_author() || is_category() || is_tag() || is_tax();

		return $isPartOfIt ? 0 : max( 0, (int) wc_get_page_id( 'shop' ) );
	}

	/**
	 * The cart, checkout and account pages. The page after an order is a checkout page, unless
	 * another plugin has its own. Its address holds the key that opens the order.
	 */
	public static function isCustomerPage() {
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return true;
		}
		// With a cart in the footer, or the cart page among the results, WooCommerce calls a list of posts the cart too.
		if ( is_archive() || is_search() ) {
			return false;
		}
		foreach ( array( 'is_cart', 'is_checkout', 'is_account_page' ) as $isPage ) {
			if ( function_exists( $isPage ) && $isPage() ) {
				return true;
			}
		}

		return false;
	}
}
