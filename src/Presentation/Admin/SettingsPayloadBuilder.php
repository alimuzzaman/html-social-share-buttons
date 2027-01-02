<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsStateStore;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonAppearance;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\FloatingStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Frontend\FrontendFeatureRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\BetterLinks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\WooCommerce;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\SocialPreviewTags;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;

final class SettingsPayloadBuilder {
	private $settings;
	private $content;
	private $iconSets;
	private $networks;
	private $profileNetworks;
	private $config;
	private $codec;

	public function __construct(
		SettingsStateStore $settings,
		ExcludedContentLookup $content,
		IconSetPayloadBuilder $iconSets,
		NetworkRegistry $networks,
		$pluginFile,
		PluginConfig $config,
		SettingsCodec $codec
	) {
		$this->settings = $settings;
		$this->content = $content;
		$this->iconSets = $iconSets;
		$this->networks = $networks;
		// A save keeps the addresses of the networks known by now, not of later ones.
		$this->profileNetworks = $networks->forProfileLinks();
		unset( $pluginFile );
		$this->config = $config;
		$this->codec = $codec;
	}

	public function build() {
		$stored = $this->settings->readStored( null );
		$loaded = $this->settings->load();
		$options = $this->codec->encode( $loaded, is_array( $stored ) ? $stored : array() );
		// The codec keeps sparse storage; the form needs explicit effective values.
		$options['iconset_type'] = $loaded->defaultIconShape();
		$options['heading_tag'] = $loaded->headingTag();
		$options['button_appearance'] = $loaded->buttonAppearance();
		$options['button_size'] = $loaded->buttonStyle()->size();
		$options['button_color'] = $loaded->buttonStyle()->color();
		$options['button_own_color'] = $loaded->buttonStyle()->ownColor();
		$options['button_alignment'] = $loaded->buttonStyle()->alignment();
		$options['show_labels'] = $loaded->buttonStyle()->showLabels();
		$options['icons'] = $loaded->networkStates();
		$options['profile_links'] = $loaded->profileLinks();
		$options['auto_hide_btn'] = $loaded->autoHideEnabled();
		$options['nofollow'] = $loaded->noFollow();
		$options['use_browser_url'] = $loaded->useBrowserUrl();
		$options['campaign_name'] = $loaded->campaignName();
		$options['default_share_image'] = $loaded->defaultShareImage();
		$options['post_types'] = $loaded->postTypes();
		$options['mobile_floating_style'] = $loaded->mobileFloatingStyle();
		$options['floating_position'] = $loaded->floatingPosition();
		$options['floating_singular_only'] = $loaded->floatingSingularOnly();
		$options['product_summary'] = $loaded->productSummary();
		$options['hide_on_customer_pages'] = $loaded->hideOnCustomerPages();
		$options['delete_data_on_uninstall'] = $loaded->deleteDataOnUninstall();
		$options['use_betterlinks'] = $loaded->useBetterLinks();
		$options['create_betterlinks'] = $loaded->createBetterLinks();
		$options['social_preview_tags'] = $loaded->socialPreviewTags();
		$options['open_in_popup'] = $loaded->openInPopup();
		$options['announce_new_tab'] = $loaded->announceNewTab();
		$options['show_for_current_user'] = $loaded->showForCurrentUser();
		$options['show_for_logged_in_user'] = $loaded->showForLoggedInUser();
		$options['show_for_logged_out_user'] = $loaded->showForLoggedOutUser();
		$excluded = $this->content->resolve( $options['excludes'] );

		return array(
			'ajax_url'                       => admin_url( 'admin-ajax.php' ),
			'nonce'                          => wp_create_nonce( $this->config->adminNonceAction() ),
			'iconsets'                       => $this->iconSets->settingsPayload( $options['iconset'] ),
			'options'                        => $options,
			'profile_networks'               => $this->profileNetworks(),
			'share_template_defaults'        => $this->defaultTemplates(),
			'share_template_preview_samples' => ShareTemplatePreview::samples(),
			'share_template_overrides'       => isset( $options['share_templates'] ) && is_array( $options['share_templates'] )
				? $options['share_templates']
				: array(),
			'exclude_items'                  => $excluded['items'],
			'exclude_custom'                 => $excluded['custom'],
			'defaultIconset'                 => IconSetSelectionPolicy::NEW_DEFAULT_ID,
			'heading_tags'                   => $this->choices( BuilderLabels::headingTags() ),
			'button_appearances'             => $this->buttonAppearances(),
			'button_sizes'                   => $this->choices( BuilderLabels::sizes() ),
			'button_colors'                  => $this->choices( BuilderLabels::colors() ),
			'button_alignments'              => $this->choices(
				array( ButtonStyle::ALIGN_DEFAULT => __( 'Theme default', 'html-social-share-buttons' ) ) + BuilderLabels::alignments()
			),
			'available_post_types'           => $this->availablePostTypes(),
			'mobile_floating_styles'         => $this->mobileFloatingStyles(),
			'floating_positions'             => $this->floatingPositions(),
			'frontend_features'              => FrontendFeatureRegistry::all(),
			'betterlinks_active'             => BetterLinks::isActive(),
			'woocommerce_active'             => WooCommerce::isActive(),
			'social_tags_provider'           => SocialPreviewTags::activeProvider(),
			'strings'                        => $this->interfaceStrings(),
		);
	}

	private function profileNetworks() {
		$networks = array();
		foreach ( $this->profileNetworks as $network ) {
			$networks[] = array(
				'id'   => $network->id(),
				'name' => BuilderLabels::wpBakeryNetwork( $network->id(), $network->label() ),
			);
		}

		return $networks;
	}

	private function defaultTemplates() {
		$templates = array();
		foreach ( $this->networks->all() as $network ) {
			$templates[ $network->id() ] = $network->defaultShareTemplate();
		}

		return $templates;
	}

	private function buttonAppearances() {
		return array(
			array(
				'value' => ButtonAppearance::LEGACY,
				'label' => __( 'Legacy (current)', 'html-social-share-buttons' ),
				'help'  => __( 'Keep the current size, spacing, and hover behavior for the selected icon set.', 'html-social-share-buttons' ),
			),
			array(
				'value' => ButtonAppearance::MINIMAL,
				'label' => __( 'Minimal (recommended)', 'html-social-share-buttons' ),
				'help'  => __( 'Use consistent 44-pixel targets, balanced spacing, and a subtle hover lift.', 'html-social-share-buttons' ),
			),
			array(
				'value' => ButtonAppearance::FRAMED,
				'label' => __( 'Framed', 'html-social-share-buttons' ),
				'help'  => __( 'Add a clean, shape-aware outline around each button.', 'html-social-share-buttons' ),
			),
			array(
				'value' => ButtonAppearance::SOFT_SHADOW,
				'label' => __( 'Soft shadow', 'html-social-share-buttons' ),
				'help'  => __( 'Place each icon on a quiet raised surface with a subtle shadow.', 'html-social-share-buttons' ),
			),
		);
	}

	/**
	 * Value => label, as the list that the settings screen reads.
	 */
	private function choices( array $labels ) {
		$choices = array();
		foreach ( $labels as $value => $label ) {
			$choices[] = array(
				'value' => $value,
				'label' => $label,
			);
		}

		return $choices;
	}

	private function availablePostTypes() {
		$items = array();
		if ( function_exists( 'get_post_types' ) ) {
			$objects = get_post_types( array( 'public' => true ), 'objects' );
			if ( is_array( $objects ) ) {
				foreach ( $objects as $slug => $object ) {
					if ( 'attachment' === (string) $slug ) {
						continue;
					}
					$label = ( is_object( $object ) && isset( $object->labels->name ) && is_string( $object->labels->name ) && '' !== $object->labels->name )
						? $object->labels->name
						: ucfirst( (string) $slug );
					$items[] = array(
						'slug'  => (string) $slug,
						'label' => $label,
					);
				}
			}
		}

		if ( empty( $items ) ) {
			return array(
				array(
					'slug'  => 'post',
					'label' => __( 'Posts', 'html-social-share-buttons' ),
				),
				array(
					'slug'  => 'page',
					'label' => __( 'Pages', 'html-social-share-buttons' ),
				),
			);
		}

		return $items;
	}

	private function mobileFloatingStyles() {
		return array(
			array(
				'value' => FloatingStyle::MOBILE_DEFAULT,
				'label' => __( 'Inline row at bottom (default)', 'html-social-share-buttons' ),
				'help'  => __( 'Floating rails enter document flow as centered wrapping rows on screens 600px and narrower.', 'html-social-share-buttons' ),
			),
			array(
				'value' => FloatingStyle::MOBILE_BAR,
				'label' => __( 'Fixed sticky bottom bar', 'html-social-share-buttons' ),
				'help'  => __( 'Pins enabled floating rails to a CSS-only sticky bar along the bottom edge on mobile screens. With both rails on, it shows the left one.', 'html-social-share-buttons' ),
			),
			array(
				'value' => FloatingStyle::MOBILE_HIDDEN,
				'label' => __( 'Hide on small screens', 'html-social-share-buttons' ),
				'help'  => __( 'Does not show the floating rails on screens 600px and narrower. Buttons above and below the content stay.', 'html-social-share-buttons' ),
			),
		);
	}

	private function floatingPositions() {
		return array(
			array(
				'value' => FloatingStyle::POSITION_TOP,
				'label' => __( 'Near the top', 'html-social-share-buttons' ),
			),
			array(
				'value' => FloatingStyle::POSITION_DEFAULT,
				'label' => __( 'Upper third (default)', 'html-social-share-buttons' ),
			),
			array(
				'value' => FloatingStyle::POSITION_MIDDLE,
				'label' => __( 'Middle', 'html-social-share-buttons' ),
			),
			array(
				'value' => FloatingStyle::POSITION_BOTTOM,
				'label' => __( 'Near the bottom', 'html-social-share-buttons' ),
			),
		);
	}

	private function interfaceStrings() {
		return array(
			'loading'                     => __( 'Loading settings...', 'html-social-share-buttons' ),
			'saving'                      => __( 'Saving...', 'html-social-share-buttons' ),
			'saved'                       => __( 'Settings saved.', 'html-social-share-buttons' ),
			'saveError'                   => __( 'Settings could not be saved. Try again.', 'html-social-share-buttons' ),
			'saveChanges'                 => __( 'Save Changes', 'html-social-share-buttons' ),
			'postTitle'                   => __( 'Post title', 'html-social-share-buttons' ),
			'postTitleDescription'        => __( 'The title of the shared post', 'html-social-share-buttons' ),
			'permalink'                   => __( 'Permalink', 'html-social-share-buttons' ),
			'permalinkDescription'        => __( 'The canonical post URL', 'html-social-share-buttons' ),
			'imageUrl'                    => __( 'Image URL', 'html-social-share-buttons' ),
			'imageUrlDescription'         => __( 'The share image, featured image or first content image of the post, or the default share image', 'html-social-share-buttons' ),
			'defaultTitle'                => __( 'Share this with your friends', 'html-social-share-buttons' ),
			'enabled'                     => __( 'Enabled', 'html-social-share-buttons' ),
			'disabled'                    => __( 'Disabled', 'html-social-share-buttons' ),
			'buttonShape'                 => __( 'Button shape', 'html-social-share-buttons' ),
			'profileLinks'                => __( 'Profile links', 'html-social-share-buttons' ),
			'profileLinksInherit'         => __( 'Show configured profile links', 'html-social-share-buttons' ),
			'profileLinksNone'            => __( 'Hide profile links in this placement', 'html-social-share-buttons' ),
			'header'                      => __( 'Header', 'html-social-share-buttons' ),
			'headerDescription'           => __( 'Set the text shown with the share buttons and choose pages where buttons should stay hidden.', 'html-social-share-buttons' ),
			'headingTag'                  => __( 'Type of the title', 'html-social-share-buttons' ),
			'headingTagHelp'              => __( 'Choose the level that fits the headings of your posts. Plain text keeps the title out of an automatic table of contents. The titles of classic widgets follow your theme.', 'html-social-share-buttons' ),
			'enterTitle'                  => __( 'Enter a title', 'html-social-share-buttons' ),
			'excludeContent'              => __( 'Exclude pages or posts', 'html-social-share-buttons' ),
			'excludeHelp'                 => __( 'Search published pages and posts, or press Enter to add a custom value.', 'html-social-share-buttons' ),
			'excludePlaceholder'          => __( 'Search pages, posts, or add a custom value', 'html-social-share-buttons' ),
			'appearance'                  => __( 'Appearance', 'html-social-share-buttons' ),
			'appearanceDescription'       => __( 'Choose the icon set and how the buttons are presented on your site. A block, shortcode, widget or builder element can choose its own size, color, names and alignment.', 'html-social-share-buttons' ),
			'iconSet'                     => __( 'Icon set', 'html-social-share-buttons' ),
			'buttonAppearance'            => __( 'Button appearance', 'html-social-share-buttons' ),
			'buttonSize'                  => __( 'Button size', 'html-social-share-buttons' ),
			'buttonColor'                 => __( 'Button color', 'html-social-share-buttons' ),
			'ownColor'                    => __( 'Your own color', 'html-social-share-buttons' ),
			'pickOwnColor'                => __( 'Pick your own color', 'html-social-share-buttons' ),
			'ownColorHelp'                => __( 'For buttons with the color "Your own color", here and in blocks, shortcodes and page builders. Write it as a hex code, such as #1d2327.', 'html-social-share-buttons' ),
			'buttonAlignment'             => __( 'Button alignment', 'html-social-share-buttons' ),
			'buttonAlignmentHelp'         => __( 'Moves the buttons and the heading above them. Floating rails and the titles of classic widgets stay where they are.', 'html-social-share-buttons' ),
			'showLabels'                  => __( 'Show network names', 'html-social-share-buttons' ),
			'showLabelsHelp'              => __( 'Adds the name beside each share icon. Floating side bars and profile links keep icons only.', 'html-social-share-buttons' ),
			'backup'                      => __( 'Export, import and reset', 'html-social-share-buttons' ),
			'backupDescription'           => __( 'Move these settings to another site. Per-post options are not included.', 'html-social-share-buttons' ),
			'exportSettings'              => __( 'Export settings', 'html-social-share-buttons' ),
			'exportHelp'                  => __( 'Export downloads the saved settings. Save your changes first.', 'html-social-share-buttons' ),
			'importSettings'              => __( 'Import settings', 'html-social-share-buttons' ),
			'importConfirm'               => __( 'Replace the current settings with this file?', 'html-social-share-buttons' ),
			'exportError'                 => __( 'Settings could not be exported. Try again.', 'html-social-share-buttons' ),
			'importError'                 => __( 'Settings could not be imported. Try again.', 'html-social-share-buttons' ),
			'resetSettings'               => __( 'Reset settings', 'html-social-share-buttons' ),
			'resetHelp'                   => __( 'Reset gives every setting on this page the value it has on a new site. Posts, widgets, blocks and shortcodes keep their own choices.', 'html-social-share-buttons' ),
			'resetConfirm'                => __( 'Reset all settings on this page? You can export them first to get them back later.', 'html-social-share-buttons' ),
			'resetError'                  => __( 'Settings could not be reset. Try again.', 'html-social-share-buttons' ),
			'preview'                     => __( 'Preview', 'html-social-share-buttons' ),
			'previewSample'               => __( 'Preview sample', 'html-social-share-buttons' ),
			'previewHelp'                 => __( 'Uses sample content without saving or opening a share service. Live URLs may differ if another plugin customizes sharing.', 'html-social-share-buttons' ),
			'previewSampleContent'        => __( 'Sample content', 'html-social-share-buttons' ),
			'previewLoading'              => __( 'Preparing preview…', 'html-social-share-buttons' ),
			'previewError'                => __( 'Preview could not be loaded. Try again. Your settings have not changed.', 'html-social-share-buttons' ),
			'previewDefault'              => __( 'Resolved URL using the default template:', 'html-social-share-buttons' ),
			'previewResolved'             => __( 'Resolved URL:', 'html-social-share-buttons' ),
			'previewEmpty'                => __( 'This template does not produce a usable link.', 'html-social-share-buttons' ),
			'postDescription'             => __( 'Share text or site tagline', 'html-social-share-buttons' ),
			'postDescriptionHelp'         => __( "The post's own share text, or the tagline from Settings > General", 'html-social-share-buttons' ),
			'displayPlacement'            => __( 'Display placement', 'html-social-share-buttons' ),
			'displayPlacementDescription' => __( 'Turn each placement on or off, and pick its shape and its buttons.', 'html-social-share-buttons' ),
			'postTypes'                   => __( 'Automatic placement post types', 'html-social-share-buttons' ),
			'postTypesHelp'               => __( 'Choose which public post types show automatic share buttons. Keeping "All public post types" selected also includes post types added later.', 'html-social-share-buttons' ),
			'allPostTypes'                => __( 'All public post types (recommended — includes future post types)', 'html-social-share-buttons' ),
			'mobileFloatingStyle'         => __( 'Mobile floating rail layout', 'html-social-share-buttons' ),
			'mobileFloatingStyleHelp'     => __( 'Choose how floating left/right rails behave on screens 600px and narrower (CSS-only, zero JavaScript).', 'html-social-share-buttons' ),
			'floatingPosition'            => __( 'Floating rail position', 'html-social-share-buttons' ),
			'floatingPositionHelp'        => __( 'Where the left and right rails stand on screens wider than 600px.', 'html-social-share-buttons' ),
			'floatingSingularOnly'        => __( 'Show floating rails only on single posts and pages', 'html-social-share-buttons' ),
			'floatingSingularOnlyHelp'    => __( 'Hides them on the blog page, archives, the shop page, search results and 404 pages.', 'html-social-share-buttons' ),
			'productSummary'              => __( 'Show the buttons under the product summary', 'html-social-share-buttons' ),
			'productSummaryHelp'          => __( 'On product pages, one row of buttons stands below the price and the cart button. It takes the place of the rows in the description. It has the shape and the profile links of After post, and also shows when products are off in the list above.', 'html-social-share-buttons' ),
			'hideOnCustomerPages'         => __( 'Hide automatic buttons on the cart, checkout and account pages', 'html-social-share-buttons' ),
			'hideOnCustomerPagesHelp'     => __( 'Blocks, shortcodes and widgets that you put on these pages stay.', 'html-social-share-buttons' ),
			'productSummaryButtons'       => __( 'Share buttons under the product summary', 'html-social-share-buttons' ),
			'wooCommerceInactive'         => __( 'WooCommerce is not active, so these options do nothing.', 'html-social-share-buttons' ),
			'shareButtons'                => __( 'Share buttons', 'html-social-share-buttons' ),
			'shareButtonsOfSite'          => __( 'Same as under Social Networks', 'html-social-share-buttons' ),
			'shareButtonsOfAfterPost'     => __( 'Same as After post', 'html-social-share-buttons' ),
			'shareButtonsOwn'             => __( 'Choose for this placement', 'html-social-share-buttons' ),
			'shareButtonsNone'            => __( 'No share button is chosen, so only profile links can show here.', 'html-social-share-buttons' ),
			'networkInPlacement'          => __( 'Only a placement with its own choice shows this button.', 'html-social-share-buttons' ),
			'leftSide'                    => __( 'Left side', 'html-social-share-buttons' ),
			'leftSideDescription'         => __( 'A vertical rail on the left edge of the screen.', 'html-social-share-buttons' ),
			'beforePost'                  => __( 'Before post', 'html-social-share-buttons' ),
			'beforePostDescription'       => __( 'A row of buttons placed above post content.', 'html-social-share-buttons' ),
			'rightSide'                   => __( 'Right side', 'html-social-share-buttons' ),
			'rightSideDescription'        => __( 'A vertical rail on the right edge of the screen.', 'html-social-share-buttons' ),
			'afterPost'                   => __( 'After post', 'html-social-share-buttons' ),
			'afterPostDescription'        => __( 'A row of buttons placed below post content.', 'html-social-share-buttons' ),
			'socialNetworks'              => __( 'Social Networks', 'html-social-share-buttons' ),
			'socialNetworksDescription'   => __( 'Select the share buttons that should be available in the output.', 'html-social-share-buttons' ),
			'buttonOrder'                 => __( 'Button order', 'html-social-share-buttons' ),
			'buttonOrderHelp'             => __( 'The automatic buttons and the code generator follow this order. A placement, block, shortcode, widget or Elementor element with its own list keeps the order of that list. A WPBakery element takes this order when you save it.', 'html-social-share-buttons' ),
			/* translators: %s is the social network name. */
			'moveEarlier'                 => __( 'Move %s earlier', 'html-social-share-buttons' ),
			/* translators: %s is the social network name. */
			'moveLater'                   => __( 'Move %s later', 'html-social-share-buttons' ),
			/* translators: 1: social network name, 2: position, 3: number of buttons. */
			'buttonMoved'                 => __( '%1$s is now button %2$s of %3$s.', 'html-social-share-buttons' ),
			'shareByEmail'                => __( 'Share the current page by email.', 'html-social-share-buttons' ),
			'shareByTextMessage'          => __( 'Share the current page by text message. Phones have an app for it, many computers do not.', 'html-social-share-buttons' ),
			/* translators: %s is the social network name. */
			'shareOnNetwork'              => __( 'Share the current page on %s.', 'html-social-share-buttons' ),
			/* translators: %s is the social network name. */
			'shareTemplate'               => __( '%s share template', 'html-social-share-buttons' ),
			'restoreDefaults'             => __( 'Restore defaults', 'html-social-share-buttons' ),
			'shareUrl'                    => __( 'Share URL', 'html-social-share-buttons' ),
			'shareParameters'             => __( 'Share parameters', 'html-social-share-buttons' ),
			'parameterNamesManaged'       => __( 'Parameter names are managed automatically', 'html-social-share-buttons' ),
			'parameter'                   => __( 'Parameter', 'html-social-share-buttons' ),
			/* translators: 1: social network name, 2: parameter name. */
			'parameterValueLabel'         => __( '%1$s %2$s value', 'html-social-share-buttons' ),
			'customTemplateSaved'         => __( 'Custom template saved for this platform.', 'html-social-share-buttons' ),
			'canonicalTemplateUsed'       => __( 'Using the canonical template shown as the placeholder.', 'html-social-share-buttons' ),
			'socialProfileLinks'          => __( 'Social profile links', 'html-social-share-buttons' ),
			'profileLinksDescription'     => __( 'Add direct profile or contact destinations beside the share buttons. Leave a field empty to hide it.', 'html-social-share-buttons' ),
			'emailDestination'            => __( 'Email destination', 'html-social-share-buttons' ),
			/* translators: %s is the social network name. */
			'profileUrl'                  => __( '%s profile URL', 'html-social-share-buttons' ),
			'rssFeedUrl'                  => __( 'RSS feed URL', 'html-social-share-buttons' ),
			'emailDestinationHelp'        => __( 'Use one mailto: address without subject or body parameters.', 'html-social-share-buttons' ),
			'httpsLinksOnly'              => __( 'HTTPS links only.', 'html-social-share-buttons' ),
			'profileIconMissing'          => __( 'The chosen icon set has no icon for this network, so the link does not show.', 'html-social-share-buttons' ),
			'audience'                    => __( 'Audience', 'html-social-share-buttons' ),
			'audienceDescription'         => __( 'Choose which visitors can see share buttons across automatic placements, blocks, shortcodes, widgets, and builder integrations.', 'html-social-share-buttons' ),
			'audienceCacheNotice'         => __( 'Note: Audience rules are evaluated on the server. Sites using full-page caching (WP Rocket, LiteSpeed, Cloudflare APO, Nginx FastCGI) serve cached HTML unless logged-in users bypass page cache.', 'html-social-share-buttons' ),
			'currentUser'                 => __( 'Current user (content author)', 'html-social-share-buttons' ),
			'loggedInUser'                => __( 'Other logged-in users', 'html-social-share-buttons' ),
			'loggedOutUser'               => __( 'Logged-out users', 'html-social-share-buttons' ),
			'advancedOptions'             => __( 'Advanced options', 'html-social-share-buttons' ),
			'advancedOptionsDescription'  => __( 'Fine tune behavior and link output.', 'html-social-share-buttons' ),
			'analyticsRetired'            => __( 'Google Social analytics has been retired. The plugin no longer adds tracking scripts.', 'html-social-share-buttons' ),
			'autoHide'                    => __( 'Auto hide button', 'html-social-share-buttons' ),
			'canonicalUrls'               => __( 'Sharing uses WordPress canonical URLs, including any configured port.', 'html-social-share-buttons' ),
			'noFollow'                    => __( 'No follow social link', 'html-social-share-buttons' ),
			'deleteDataOnUninstall'       => __( 'Remove plugin data on uninstall', 'html-social-share-buttons' ),
			'deleteDataOnUninstallHelp'   => __( 'When enabled, deleting this plugin from WordPress also deletes its saved settings, classic widget instances, and per-post sharing options.', 'html-social-share-buttons' ),
			'useBrowserUrl'               => __( 'Use browser URL for sharing', 'html-social-share-buttons' ),
			'useBrowserUrlHelp'           => __( 'Adds JavaScript to public pages so eligible automatic share links use the exact browser address at click time, including query strings and fragments. Custom, post-specific, and archive links keep their server-generated URL. So do links on the cart, checkout and account pages of WooCommerce.', 'html-social-share-buttons' ),
			'campaignName'                => __( 'Campaign name for shared links', 'html-social-share-buttons' ),
			'campaignNameHelp'            => __( 'Type a name, such as Share buttons, to see in your statistics which button brought a visitor. Each share link then gets the tags utm_source (the network), utm_medium and utm_campaign (this name). They take the place of the utm_ tags and ad click IDs that a visitor arrived with. Copy link, Native share, BetterLinks short links and custom URLs get no tags. LinkedIn and Facebook can share your page without the tags. Leave the name empty to add nothing.', 'html-social-share-buttons' ),
			'openInPopup'                 => __( 'Open share links in a small window', 'html-social-share-buttons' ),
			'openInPopupHelp'             => __( 'Visitors stay on your page while they share. Phones and tablets keep opening a new tab.', 'html-social-share-buttons' ),
			'openInPopupBadgeHelp'        => __( 'Loads a small script on pages that show share buttons. Without JavaScript the links open in a new tab.', 'html-social-share-buttons' ),
			'announceNewTab'              => __( 'Tell screen readers that a link opens in a new tab', 'html-social-share-buttons' ),
			'announceNewTabHelp'          => __( 'Adds "(opens in a new tab)" to the name of these share and profile links. Nothing changes for visitors who see the page.', 'html-social-share-buttons' ),
			'socialPreviewTags'           => __( 'Add social preview tags', 'html-social-share-buttons' ),
			'socialPreviewTagsHelp'       => __( 'Adds Open Graph and X card tags to posts, pages, the home page, and the lists of a category, tag, author or post type, so a shared link shows a title, text and image. The share title, text and image of a post come first. Leave this off if your theme already adds these tags.', 'html-social-share-buttons' ),
			/* translators: %s is the name of an active plugin, such as Yoast SEO. */
			'socialPreviewTagsProvider'   => __( '%s already adds these tags. This option does nothing while that plugin is active.', 'html-social-share-buttons' ),
			'defaultShareImage'           => __( 'Default share image URL', 'html-social-share-buttons' ),
			'defaultShareImageHelp'       => __( 'For a page without a share image, a featured image and an image in its content. Social preview tags and the Pinterest button use it. A size of 1200 by 630 pixels fits most networks.', 'html-social-share-buttons' ),
			'chooseImage'                 => __( 'Choose image', 'html-social-share-buttons' ),
			'useBetterLinks'              => __( 'Share BetterLinks short links', 'html-social-share-buttons' ),
			'useBetterLinksHelp'          => __( 'Share buttons use the BetterLinks short link of the post when it has a published one. Custom URLs, posts without a short link, and links with a password, expiry, or dynamic redirect are shared as before. A short link takes priority over the browser URL.', 'html-social-share-buttons' ),
			'betterLinksInactive'         => __( 'Needs the BetterLinks plugin, Free or Pro. BetterLinks is not active, so post URLs are shared as before.', 'html-social-share-buttons' ),
			'createBetterLinks'           => __( 'Create missing BetterLinks short links', 'html-social-share-buttons' ),
			'createBetterLinksHelp'       => __( 'Creates a short link when a post without one is published or updated. Requires the option above and BetterLinks 3.1.1 or newer.', 'html-social-share-buttons' ),
			'frontendJsBadge'             => __( 'Adds frontend JavaScript', 'html-social-share-buttons' ),
			'frontendJsBadgeHelp'         => __( 'Enabling this feature adds JavaScript to public pages on your site.', 'html-social-share-buttons' ),
			'useBrowserUrlBadgeHelp'      => __( 'Uses the browser address for page-level sharing. Includes query parameters and fragments. Custom URLs and post-specific links keep their existing targets.', 'html-social-share-buttons' ),
			'nativeShareDescription'      => __( 'Open the device sharing menu, with a Copy link fallback.', 'html-social-share-buttons' ),
			'nativeShareBadgeHelp'        => __( 'Loads a local script only where Native share is shown. Unsupported browsers use Copy link.', 'html-social-share-buttons' ),
			'nativeShareHelp'             => __( 'Shares the resolved page URL. Without JavaScript a page link is available. It has no share template.', 'html-social-share-buttons' ),
			'copyLinkDescription'         => __( 'Copy the shared page link to the clipboard.', 'html-social-share-buttons' ),
			'copyLinkBadgeHelp'           => __( 'Loads a small script on pages that show the Copy link button. Without JavaScript the button is a plain link to the page.', 'html-social-share-buttons' ),
			'copyLinkHelp'                => __( 'Copies the same URL the other buttons share. It has no share template.', 'html-social-share-buttons' ),
			'printPageDescription'        => __( 'Open the print dialog of the browser.', 'html-social-share-buttons' ),
			'printPageBadgeHelp'          => __( 'Loads a small script on pages that show the Print button. Without JavaScript the button is a plain link to the page.', 'html-social-share-buttons' ),
			'printPageHelp'               => __( 'Prints the page in front of the visitor, without the buttons. It has no share template.', 'html-social-share-buttons' ),
			'codeGenerator'               => __( 'Code generator', 'html-social-share-buttons' ),
			'codeGeneratorDescription'    => __( 'Generate embed code from the same icon set and selected networks.', 'html-social-share-buttons' ),
			'getPhpCode'                  => __( 'Get PHP Code', 'html-social-share-buttons' ),
			'getShortcode'                => __( 'Get Shortcode', 'html-social-share-buttons' ),
			'copyCode'                    => __( 'Copy code', 'html-social-share-buttons' ),
			'codeCopied'                  => __( 'Copied!', 'html-social-share-buttons' ),
			'close'                       => __( 'Close', 'html-social-share-buttons' ),
			'insertPlaceholder'           => __( 'Insert share parameter placeholder', 'html-social-share-buttons' ),
		);
	}
}
