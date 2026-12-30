<?php

/* First request: persist representative legacy data before the assertion boot. */
$postId = wp_insert_post(
	array(
		'post_title'   => 'HSSB support-floor fixture',
		'post_content' => 'Support-floor content',
		'post_status'  => 'publish',
		'post_type'    => 'post',
	)
);
if ( ! $postId || is_wp_error( $postId ) ) {
	throw new RuntimeException( 'Could not create the support-floor post.' );
}

// Store the description of the image as an administrator would.
kses_remove_filters();
$previewId = wp_insert_post(
	array(
		'post_title'   => 'HSSB preview fixture',
		'post_content' => '<!-- wp:paragraph {"className":"members"} --><p>Members only [gallery]</p><!-- /wp:paragraph --><!-- wp:paragraph {"align":"center"} --><p>Preview text</p><!-- /wp:paragraph --><!-- wp:image {"align":"wide"} --><figure><img src="assets/v1../skipped.jpg" alt=""/><img alt="From A > B" src="https://example.org/floor.jpg"/></figure><!-- /wp:image -->',
		'post_status'  => 'publish',
	)
);
update_option( 'hssb_support_floor_preview_id', $previewId );

update_post_meta( $postId, '_zm_sh_disable_share', 'on' );
update_option( 'hssb_support_floor_post_id', $postId );
update_option(
	'zm_shbt_fld',
	array(
		'title'                  => 'Support-floor title',
		'iconset'                => 'default',
		'show_in'                => array( 'show_after_post' => '1' ),
		'show_after_post'        => 'square',
		'icons'                  => array( 'facebook' => '1', 'x' => '1' ),
		'profile_links'          => array(
			'facebook' => 'https://www.facebook.com/example',
			'mastodon' => 'https://mastodon.social/@example',
		),
		'social_preview_tags'    => true,
		'default_share_image'    => 'https://example.org/default.jpg',
		'heading_tag'            => 'h2',
		'announce_new_tab'       => true,
		'placement_icons'        => array( 'show_after_post' => 'linkedin,x' ),
		'floating_position'      => 'bottom',
		'button_own_color'       => '#0A7D5A',
		'support_floor_extension' => 'retained',
	)
);
