<?php

/* Second request: prove the stored compatibility surface after normal boot. */
set_time_limit( 20 );
$failures = array();
$require = function ( $condition, $message ) use ( &$failures ) {
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$pluginData = get_plugin_data( WP_PLUGIN_DIR . '/html-social-share-buttons/html-social-share.php' );
$require( isset( $pluginData['Version'] ) && '4.1.1' === $pluginData['Version'], 'active version is not 4.1.1' );
$require( function_exists( 'zm_sh_btn' ), 'legacy PHP facade is missing' );
$require( class_exists( 'zm_sh_iconset' ), 'legacy icon-set class is missing' );
$require( shortcode_exists( 'zm_sh_btn' ), 'legacy shortcode is missing' );
$require( shortcode_exists( 'html-social-share-buttons' ), 'descriptive shortcode is missing' );

$legacy = do_shortcode( '[zm_sh_btn icons="facebook,x" title="Floor"]' );
$descriptive = do_shortcode( '[html-social-share-buttons icons="facebook"]' );
$require( false !== strpos( $legacy, 'aria-label=' ), 'legacy shortcode lacks accessible share links' );
$require( false !== strpos( $legacy, 'https://www.facebook.com/example' ), 'stored profile link was not inherited' );
$require( 1 === preg_match( "#rel='me [^>]+ href='https://mastodon\.social/@example'#", $legacy ), 'the profile link does not tell Mastodon that this is its site' );
$require( false !== strpos( $descriptive, 'facebook' ), 'descriptive shortcode did not render' );
$require( false !== strpos( $legacy, "<h2 class='hssb-heading'>Floor</h2>" ), 'the title of the shortcode is not the stored heading' );
$require( false !== strpos( $legacy, "aria-label='Share on X (opens in a new tab)'" ), 'the name of a link does not say that it opens in a new tab' );

// WordPress filters the bars at the side like this before it prints them.
$newer = wp_kses_post( do_shortcode( '[zm_sh_btn icons="hackernews,print,sms"]' ) );
foreach ( array( 'href=.https://news\.ycombinator\.com/submitlink\?u=', 'data-hssb-print=.1.', 'href=.sms:\?&(?:\#0?38;|amp;)?body=' ) as $part ) {
	$require( 1 === preg_match( "#$part#", $newer ), "the filtered buttons have no match for $part" );
}

$colored = do_shortcode( '[zm_sh_btn iconset="flat" iconset_type="square" icons="facebook" color="own"]' );
$require( false !== strpos( $colored, 'flat square hssb-color--own' ), 'the shortcode does not have its color' );
$iconRules = \Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->frontend()->assets()->inlineIconStyles( true );
$require( 1 === preg_match( '#\.zmshbt\.hssb-color--own\.flat\.square \.facebook \{background-image:url\("data:image/svg\+xml,[^"]+%230a7d5a#', $iconRules ), 'the icon does not have the stored color' );

$blocks = WP_Block_Type_Registry::get_instance();
$require( $blocks->is_registered( 'html-social-share/social-share' ), 'Social Share block is not registered' );
$require( $blocks->is_registered( 'html-social-share/social-links' ), 'Social Links block is not registered' );
$shareBlock = do_blocks( '<!-- wp:html-social-share/social-share {"icons":["facebook"],"size":"large","alignment":"center"} /-->' );
$linksBlock = do_blocks( '<!-- wp:html-social-share/social-links /-->' );
$require( false !== strpos( $shareBlock, 'zmshbt' ), 'stored Social Share block did not render' );
$require( false !== strpos( $shareBlock, 'hssb-size--large hssb-align--center' ), 'stored Social Share block did not keep its size and alignment' );
$shareType = $blocks->get_registered( 'html-social-share/social-share' );
$require( 'hssb-block-editor' === $shareType->editor_style, 'Social Share block does not name its editor style' );
$require( wp_style_is( 'hssb-block-editor', 'registered' ), 'editor style is not registered' );
$require( isset( $shareType->attributes['icons']['items'] ), 'WordPress 5.3 prints a notice for a list without a type for its items' );
$require( false !== strpos( $linksBlock, 'zmshbt-profile-link' ), 'stored Social Links block did not render' );
$ownLinks = do_blocks( '<!-- wp:html-social-share/social-links {"profile_links_mode":"custom","profile_links":{"youtube":"https://www.youtube.com/@example"}} /-->' );
$require( false !== strpos( $ownLinks, 'https://www.youtube.com/@example' ), 'Social Links block did not render its YouTube address' );
$require( $blocks->is_registered( 'html-social-share/share-quote' ), 'Share Quote block is not registered' );
$quoteBlock = do_blocks( '<!-- wp:html-social-share/share-quote {"quote":"Floor quote","icons":["x"]} /-->' );
$require( false !== strpos( $quoteBlock, 'Floor quote' ) && false !== strpos( $quoteBlock, 'zmshbt' ), 'stored Share Quote block did not render' );
$quote = do_shortcode( '[hssb_share_quote citation="Ada" icons="x"]Floor &lt;3 quote[/hssb_share_quote]' );
// Newer versions of WordPress give the quote and its paragraph more classes.
$require( 1 === preg_match( '#^<figure class="hssb-quote"><blockquote class="wp-block-quote[^"]*"><p[^>]*>Floor &lt;3 quote</p><cite>Ada</cite></blockquote><div .+%E2%80%9CFloor%20%3C3%20quote%E2%80%9D#s', $quote ), 'the shortcode for a quote did not render' );
$ownLinks = do_shortcode( '[hssb_profile_links title="Floor" links="github,facebook" github="https://github.com/example"]' );
$require( 1 === preg_match( "#^<h2 class='hssb-heading'>Floor</h2>.+https://github.com/example.+https://www.facebook.com/example#s", $ownLinks ), 'the shortcode for profile links did not render them in its order' );

$postId = (int) get_option( 'hssb_support_floor_post_id' );
$GLOBALS['post'] = get_post( $postId );
$GLOBALS['wp_query']->queried_object = $GLOBALS['post'];
$GLOBALS['wp_query']->queried_object_id = $postId;
setup_postdata( $GLOBALS['post'] );
\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->frontend()->detectExclusion();
$filteredContent = apply_filters( 'the_content', 'Support-floor body' );
$require( false === strpos( $filteredContent, 'zmshbt' ), 'disabled meta did not suppress automatic placement' );
wp_reset_postdata();

query_posts( array( 'p' => (int) get_option( 'hssb_support_floor_preview_id' ) ) );
ob_start();
\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->service( 'preview' )->output();
$previewTags = ob_get_clean();
$require( false !== strpos( $previewTags, '<meta property="og:description" content="Preview text" />' ), 'preview tags do not describe the post' );
$require( false !== strpos( $previewTags, '<meta property="og:image" content="https://example.org/floor.jpg" />' ), 'preview tags do not name the first image of the post' );
// A page request sets up its post and forgets the disabled one above.
the_post();
\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->frontend()->detectExclusion();
$rail = zm_sh_btn( array( 'class' => 'left', 'icons' => array( 'pinterest' => 1 ) ) );
$require( false !== strpos( $rail, 'media=https%3A%2F%2Fexample.org%2Ffloor.jpg' ), 'the Pinterest link does not name the first image of the post' );
$require( false !== strpos( $rail, 'hssb-position--bottom' ), 'the floating rail does not have its stored position' );
// Rows belong to the main query, and query_posts() made another one.
$mainQuery               = $GLOBALS['wp_the_query'];
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$row                     = apply_filters( 'the_content', 'Support-floor body' );
$GLOBALS['wp_the_query'] = $mainQuery;
$require( 1 === preg_match( '/Share on LinkedIn .+Share on X /s', $row ) && false === strpos( $row, 'Share on Facebook' ), 'the row after the post does not have the buttons of its own list' );

query_posts( array( 'cat' => (int) get_option( 'default_category' ) ) );
ob_start();
\Alimuzzaman\HtmlSocialShareButtons\Compatibility\Legacy\Api\LegacyApi::plugin()->service( 'preview' )->output();
$previewTags = ob_get_clean();
$require( false !== strpos( $previewTags, '<meta property="og:title" content="Uncategorized" />' ), 'preview tags do not name the category' );
$require( false !== strpos( $previewTags, '<meta property="og:image" content="https://example.org/default.jpg" />' ), 'preview tags do not name the default share image' );
wp_reset_query();

$stored = get_option( 'zm_shbt_fld' );
$require( is_array( $stored ) && array_key_exists( 'support_floor_extension', $stored ), 'legacy extension key was dropped' );

if ( $failures ) {
	throw new RuntimeException( implode( '; ', $failures ) );
}

echo "Support-floor functional smoke passed.\n";
