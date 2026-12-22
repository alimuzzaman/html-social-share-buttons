<?php
/**
 * Uninstall handler for HTML Social Share Buttons.
 *
 * Removes plugin options and post metadata only when the site administrator
 * explicitly opted in via "Remove plugin data on uninstall" in Settings.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$hssb_is_strict_true = static function ( $value ) {
	if ( is_bool( $value ) ) {
		return $value;
	}
	if ( is_int( $value ) || is_float( $value ) ) {
		return 1.0 === (float) $value;
	}
	if ( ! is_string( $value ) ) {
		return false;
	}

	return in_array( strtolower( trim( $value ) ), array( '1', 'true', 'on', 'yes' ), true );
};

$hssb_cleanup_site = static function () use ( $hssb_is_strict_true ) {
	$option = get_option( 'zm_shbt_fld', array() );
	if (
		! is_array( $option ) ||
		! array_key_exists( 'delete_data_on_uninstall', $option ) ||
		! $hssb_is_strict_true( $option['delete_data_on_uninstall'] )
	) {
		return;
	}

	delete_option( 'zm_shbt_fld' );
	delete_option( 'hssb_schema_version' );
	delete_option( 'widget_html_share_button_widget' );
	delete_post_meta_by_key( '_zm_sh_disable_share' );
	delete_post_meta_by_key( '_hssb_betterlinks_id' );
	delete_post_meta_by_key( '_hssb_share_title' );
	delete_post_meta_by_key( '_hssb_share_text' );
	delete_post_meta_by_key( '_hssb_share_image' );
};

if ( is_multisite() && function_exists( 'get_sites' ) ) {
	$hssb_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $hssb_site_ids as $hssb_site_id ) {
		switch_to_blog( (int) $hssb_site_id );
		$hssb_cleanup_site();
		restore_current_blog();
	}
} else {
	$hssb_cleanup_site();
}
