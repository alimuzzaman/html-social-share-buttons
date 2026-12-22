<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;

/**
 * Shares BetterLinks short links instead of post permalinks.
 *
 * BetterLinks Free supplies the links. Pro only changes the short-link domain,
 * through the `betterlinks/site_url` filter. Rendering never writes: links are
 * created when a post is saved.
 */
final class BetterLinks {
	const LINK_ID_META = '_hssb_betterlinks_id';
	const HELPER = 'BetterLinks\Helper';
	const CREATOR = 'BetterLinks\Link\Utils';

	private $settings;
	private $resolved = array();

	public function __construct( SettingsRepository $settings ) {
		$this->settings = $settings;
	}

	public function registerHooks() {
		// Runs after terms and meta are saved, so category permalinks are final.
		add_action( 'wp_after_insert_post', array( $this, 'createForPost' ), 20 );
		add_filter( 'betterlinks/link/auto_target_url', array( $this, 'rememberRewrittenLink' ), PHP_INT_MAX, 3 );
	}

	public static function isActive() {
		// A switched site may not have BetterLinks, or its tables, at all.
		if ( is_multisite() && ms_is_switched() ) {
			return false;
		}

		return defined( 'BETTERLINKS_VERSION' )
			&& is_callable( array( self::HELPER, 'get_link_by_permalink' ) )
			&& is_callable( array( self::HELPER, 'get_link_by_ID' ) );
	}

	/**
	 * Whether links can be created from here. BetterLinks before 3.1.1 had no fourth
	 * argument ($render): its create_new_link() always printed a page and exited,
	 * which would cut a post save short.
	 */
	public static function canCreate() {
		if ( ! self::isActive() || ! class_exists( self::CREATOR ) ) {
			return false;
		}
		$creator = new \ReflectionClass( self::CREATOR );

		return $creator->hasMethod( 'create_new_link' )
			&& 4 <= $creator->getMethod( 'create_new_link' )->getNumberOfParameters();
	}

	/**
	 * The published short link for a permalink, or '' when there is none.
	 */
	public function shortUrl( $permalink, $postId = 0 ) {
		$permalink = (string) $permalink;
		if ( '' === $permalink || ! self::isActive() || ! $this->settings->load()->useBetterLinks() ) {
			return '';
		}

		$postId = absint( $postId ? $postId : get_the_ID() );
		if ( ! $postId ) {
			return '';
		}
		$key = $postId . '|' . $permalink;
		if ( ! isset( $this->resolved[ $key ] ) ) {
			$this->resolved[ $key ] = $this->publicUrl( $this->findLink( $permalink, $postId ) );
		}

		return $this->resolved[ $key ];
	}

	/**
	 * Create the missing short link of a published post.
	 */
	public function createForPost( $postId ) {
		$post = get_post( $postId );
		if (
			! $post ||
			'publish' !== $post->post_status ||
			'' !== $post->post_password ||
			wp_is_post_revision( $postId ) ||
			wp_is_post_autosave( $postId ) ||
			! is_post_type_viewable( $post->post_type ) ||
			( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ||
			! self::canCreate()
		) {
			return;
		}
		$settings = $this->settings->load();
		if (
			! $settings->useBetterLinks() ||
			! $settings->createBetterLinks() ||
			! $settings->allowsPostType( $post->post_type ) ||
			$this->isOptedOut( $postId )
		) {
			return;
		}

		$permalink = esc_url_raw( (string) get_permalink( $post ) );
		// A draft or expired link still counts: replacing it would undo the owner's choice.
		if ( '' === $permalink || $this->findLink( $permalink, $postId ) ) {
			return;
		}

		$title = '' !== trim( $post->post_title ) ? $post->post_title : $permalink;
		$creator = new \BetterLinks\Link\Utils();
		$betterLinksSettings = isset( $GLOBALS['betterlinks_settings'] ) && is_array( $GLOBALS['betterlinks_settings'] )
			? $GLOBALS['betterlinks_settings']
			: array();
		$created = $creator->create_new_link( $title, $permalink, $betterLinksSettings, false );
		if ( is_array( $created ) && ! empty( $created['id'] ) ) {
			update_post_meta( $postId, self::LINK_ID_META, absint( $created['id'] ) );
		}
		$this->resolved = array();
	}

	/**
	 * Pro UTM templates add parameters to the target of a new link, which hides
	 * it from a lookup by permalink. Remember it for the post it was made for.
	 */
	public function rememberRewrittenLink( $targetUrl, $linkId = 0, $link = array() ) {
		$original = is_array( $link ) && isset( $link['target_url'] ) ? (string) $link['target_url'] : '';
		if (
			is_string( $targetUrl ) &&
			'' !== $original &&
			$original !== $targetUrl &&
			absint( $linkId ) &&
			$this->settings->load()->useBetterLinks()
		) {
			$postId = url_to_postid( $original );
			if ( $postId && esc_url_raw( (string) get_permalink( $postId ) ) === $original ) {
				update_post_meta( $postId, self::LINK_ID_META, absint( $linkId ) );
				$this->resolved = array();
			}
		}

		return $targetUrl;
	}

	/**
	 * Whether Pro's "do not auto-create a link" box is ticked for the post.
	 */
	private function isOptedOut( $postId ) {
		return defined( 'BETTERLINKS_PRO_AUTO_LINK_DISABLE_IDS' )
			&& (bool) get_post_meta( $postId, constant( 'BETTERLINKS_PRO_AUTO_LINK_DISABLE_IDS' ), true );
	}

	private function findLink( $permalink, $postId ) {
		$linkId = $postId ? absint( get_post_meta( $postId, self::LINK_ID_META, true ) ) : 0;
		if ( $linkId ) {
			$rows = call_user_func( array( self::HELPER, 'get_link_by_ID' ), $linkId );
			$link = is_array( $rows ) ? reset( $rows ) : false;
			if ( is_array( $link ) && $this->targets( $link, $permalink ) ) {
				return $link;
			}
		}

		$link = call_user_func( array( self::HELPER, 'get_link_by_permalink' ), $permalink );

		return is_array( $link ) ? $link : array();
	}

	/**
	 * Whether a link goes to the permalink, with or without added parameters.
	 */
	private function targets( array $link, $permalink ) {
		$target = isset( $link['target_url'] ) ? (string) $link['target_url'] : '';

		return $target === $permalink
			|| 0 === strpos( $target, $permalink . '?' )
			|| 0 === strpos( $target, $permalink . '&' );
	}

	/**
	 * Whether a visitor may land somewhere other than the post: Pro rotation or
	 * targeting, an expiry, or a password form.
	 */
	private function leavesPost( array $link ) {
		$redirect = $this->decode( $link, 'dynamic_redirect' );
		$expire = $this->decode( $link, 'expire' );
		if (
			! empty( $redirect['type'] ) ||
			( isset( $expire['status'] ) && filter_var( $expire['status'], FILTER_VALIDATE_BOOLEAN ) )
		) {
			return true;
		}
		$passwords = array( '\BetterLinksPro\Helper', 'get_password_by_link_id' );
		if ( empty( $link['ID'] ) || ! is_callable( $passwords ) ) {
			return false;
		}
		foreach ( (array) call_user_func( $passwords, absint( $link['ID'] ) ) as $password ) {
			if ( isset( $password->status ) && '1' === (string) $password->status ) {
				return true;
			}
		}

		return false;
	}

	private function decode( array $link, $field ) {
		$value = isset( $link[ $field ] ) ? $link[ $field ] : array();
		if ( is_string( $value ) && function_exists( 'json_decode' ) ) {
			$value = json_decode( $value, true );
		}

		return is_array( $value ) ? $value : array();
	}

	private function publicUrl( array $link ) {
		if (
			empty( $link['short_url'] ) ||
			! isset( $link['link_status'] ) ||
			'publish' !== $link['link_status'] ||
			$this->leavesPost( $link )
		) {
			return '';
		}
		// phpcs:ignore WordPress.NamingConventions -- BetterLinks owns this filter; Pro answers it with the custom domain.
		$base = apply_filters( 'betterlinks/site_url', site_url() );
		$base = is_string( $base ) && '' !== trim( $base ) ? trim( $base ) : site_url();

		return esc_url_raw( rtrim( $base, '/' ) . '/' . ltrim( (string) $link['short_url'], '/' ) );
	}
}
