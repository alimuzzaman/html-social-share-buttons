<?php

declare( strict_types=1 );

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Settings;

final class Settings {
	private $title;
	private $iconSetId;
	private $defaultIconShape;
	private $placements;
	private $placementShapes;
	private $networkStates;
	private $shareTemplates;
	private $excludedContent;
	private $analyticsEnabled;
	private $autoHideEnabled;
	private $preserveUrlPort;
	private $noFollow;
	private $profileLinks;
	private $profileLinkPlacements;
	private $showForCurrentUser;
	private $showForLoggedInUser;
	private $showForLoggedOutUser;
	private $buttonAppearance;
	private $useBrowserUrl;
	private $postTypes;
	private $mobileFloatingStyle;
	private $deleteDataOnUninstall;
	private $useBetterLinks;
	private $createBetterLinks;
	private $buttonStyle;
	private $socialPreviewTags;
	private $openInPopup;
	private $floatingPosition;
	private $floatingSingularOnly;
	private $productSummary;
	private $hideOnCustomerPages;
	private $campaignName;
	private $defaultShareImage;
	private $headingTag;
	private $announceNewTab;
	private $placementNetworks;

	public function __construct(
		$title,
		$iconSetId,
		$defaultIconShape,
		array $placements,
		array $placementShapes,
		array $networkStates,
		array $shareTemplates,
		$excludedContent,
		$analyticsEnabled,
		$autoHideEnabled,
		$preserveUrlPort,
		$noFollow,
		array $profileLinks = array(),
		array $profileLinkPlacements = array(),
		$showForCurrentUser = true,
		$showForLoggedInUser = true,
		$showForLoggedOutUser = true,
		$buttonAppearance = ButtonAppearance::LEGACY,
		$useBrowserUrl = false,
		array $postTypes = array(),
		$mobileFloatingStyle = FloatingStyle::MOBILE_DEFAULT,
		$deleteDataOnUninstall = false,
		$useBetterLinks = false,
		$createBetterLinks = false,
		$buttonStyle = null,
		$socialPreviewTags = false,
		$openInPopup = false,
		$floatingPosition = FloatingStyle::POSITION_DEFAULT,
		$floatingSingularOnly = false,
		$productSummary = false,
		$hideOnCustomerPages = false,
		$campaignName = '',
		$defaultShareImage = '',
		$headingTag = HeadingTag::DEFAULT_TAG,
		$announceNewTab = false,
		array $placementNetworks = array()
	) {
		$this->title             = (string) $title;
		$this->iconSetId         = (string) $iconSetId;
		$this->defaultIconShape  = (string) $defaultIconShape;
		$this->placements        = $placements;
		$this->placementShapes   = $placementShapes;
		$this->networkStates     = $networkStates;
		$this->shareTemplates    = $shareTemplates;
		$this->excludedContent   = (string) $excludedContent;
		$this->analyticsEnabled  = (bool) $analyticsEnabled;
		$this->autoHideEnabled   = (bool) $autoHideEnabled;
		$this->preserveUrlPort   = (bool) $preserveUrlPort;
		$this->noFollow          = (bool) $noFollow;
		$this->profileLinks           = $profileLinks;
		$this->profileLinkPlacements  = $profileLinkPlacements;
		$this->showForCurrentUser     = (bool) $showForCurrentUser;
		$this->showForLoggedInUser    = (bool) $showForLoggedInUser;
		$this->showForLoggedOutUser   = (bool) $showForLoggedOutUser;
		$this->buttonAppearance       = ButtonAppearance::normalize( $buttonAppearance );
		$this->useBrowserUrl          = (bool) $useBrowserUrl;
		$this->postTypes              = $this->normalizePostTypes( $postTypes );
		$this->mobileFloatingStyle    = FloatingStyle::mobile( $mobileFloatingStyle );
		$this->deleteDataOnUninstall  = (bool) $deleteDataOnUninstall;
		$this->useBetterLinks         = (bool) $useBetterLinks;
		$this->createBetterLinks      = (bool) $createBetterLinks;
		$this->buttonStyle            = $buttonStyle instanceof ButtonStyle ? $buttonStyle : new ButtonStyle();
		$this->socialPreviewTags      = (bool) $socialPreviewTags;
		$this->openInPopup            = (bool) $openInPopup;
		$this->floatingPosition       = FloatingStyle::position( $floatingPosition );
		$this->floatingSingularOnly   = (bool) $floatingSingularOnly;
		$this->productSummary         = (bool) $productSummary;
		$this->hideOnCustomerPages    = (bool) $hideOnCustomerPages;
		$this->campaignName           = CampaignTags::name( $campaignName );
		$this->defaultShareImage      = is_string( $defaultShareImage ) ? $defaultShareImage : '';
		$this->headingTag             = HeadingTag::normalize( $headingTag );
		$this->announceNewTab         = (bool) $announceNewTab;
		$this->placementNetworks      = PlacementNetworks::normalize( $placementNetworks );
	}

	public function title() {
		return $this->title;
	}

	public function iconSetId() {
		return $this->iconSetId;
	}

	public function defaultIconShape() {
		return $this->defaultIconShape;
	}

	public function placements() {
		return $this->placements;
	}

	public function placementShapes() {
		return $this->placementShapes;
	}

	public function networkStates() {
		return $this->networkStates;
	}

	/**
	 * The share buttons of an automatic placement, in the form of networkStates(). Without a list of its
	 * own it shows those of the site, and the row on a product page shows those after the content.
	 */
	public function networksFor( $placement ) {
		if ( Placement::PRODUCT_SUMMARY === $placement && ! isset( $this->placementNetworks[ $placement ] ) ) {
			$placement = Placement::AFTER_CONTENT;
		}

		return isset( $this->placementNetworks[ $placement ] )
			? array_fill_keys( $this->placementNetworks[ $placement ], true )
			: $this->networkStates;
	}

	/**
	 * @return array[] Network IDs by placement, for each placement with a list of its own.
	 */
	public function placementNetworks() {
		return $this->placementNetworks;
	}

	public function shareTemplates() {
		return $this->shareTemplates;
	}

	public function excludedContent() {
		return $this->excludedContent;
	}

	public function analyticsEnabled() {
		return $this->analyticsEnabled;
	}

	public function autoHideEnabled() {
		return $this->autoHideEnabled;
	}

	public function preserveUrlPort() {
		return $this->preserveUrlPort;
	}

	public function noFollow() {
		return $this->noFollow;
	}

	public function profileLinks() {
		return $this->profileLinks;
	}

	/**
	 * An absent automatic-placement preference inherits global profile links.
	 * This keeps every pre-existing option value output-compatible.
	 */
	public function profileLinkMode( $placement ) {
		return isset( $this->profileLinkPlacements[ $placement ] )
			&& 'none' === $this->profileLinkPlacements[ $placement ]
			? 'none'
			: 'inherit';
	}

	public function profileLinkPlacements() {
		return $this->profileLinkPlacements;
	}

	public function showForCurrentUser() {
		return $this->showForCurrentUser;
	}

	public function showForLoggedInUser() {
		return $this->showForLoggedInUser;
	}

	public function showForLoggedOutUser() {
		return $this->showForLoggedOutUser;
	}

	public function buttonAppearance() {
		return $this->buttonAppearance;
	}

	public function buttonStyle() {
		return $this->buttonStyle;
	}

	/**
	 * The pack stylesheet alone is enough only for the legacy look.
	 */
	public function needsAppearanceStylesheet() {
		return ButtonAppearance::LEGACY !== $this->buttonAppearance || array() !== $this->buttonStyle->modifiers();
	}

	public function useBrowserUrl() {
		return $this->useBrowserUrl;
	}

	public function useBetterLinks() {
		return $this->useBetterLinks;
	}

	public function createBetterLinks() {
		return $this->createBetterLinks;
	}

	public function socialPreviewTags() {
		return $this->socialPreviewTags;
	}

	public function openInPopup() {
		return $this->openInPopup;
	}

	/**
	 * Empty array means all public singular post types are allowed, preserving
	 * backwards compatibility for existing sites that have not restricted types.
	 */
	public function postTypes() {
		return $this->postTypes;
	}

	public function allowsPostType( $postType ) {
		if ( empty( $this->postTypes ) ) {
			return true;
		}
		$postType = (string) $postType;

		return '' !== $postType && in_array( $postType, $this->postTypes, true );
	}

	public function mobileFloatingStyle() {
		return $this->mobileFloatingStyle;
	}

	public function floatingPosition() {
		return $this->floatingPosition;
	}

	public function floatingSingularOnly() {
		return $this->floatingSingularOnly;
	}

	/**
	 * One row under the product summary of WooCommerce, in place of the rows in the description.
	 */
	public function productSummary() {
		return $this->productSummary;
	}

	/**
	 * No automatic buttons on the cart, checkout and account pages of WooCommerce.
	 */
	public function hideOnCustomerPages() {
		return $this->hideOnCustomerPages;
	}

	/**
	 * The campaign that share links name to statistics tools. Empty means that links stay plain.
	 */
	public function campaignName() {
		return $this->campaignName;
	}

	/**
	 * The address of the picture for a page that has none of its own. Empty means no picture.
	 */
	public function defaultShareImage() {
		return $this->defaultShareImage;
	}

	/**
	 * The HTML element of the title above the buttons.
	 */
	public function headingTag() {
		return $this->headingTag;
	}

	/**
	 * Whether the name of a link says that it opens in a new tab.
	 */
	public function announceNewTab() {
		return $this->announceNewTab;
	}

	public function floatingModifiers() {
		return FloatingStyle::modifiers( $this->autoHideEnabled, $this->mobileFloatingStyle, $this->floatingPosition );
	}

	public function deleteDataOnUninstall() {
		return $this->deleteDataOnUninstall;
	}

	private function normalizePostTypes( array $postTypes ) {
		$normalized = array();
		foreach ( $postTypes as $postType ) {
			if ( ! is_scalar( $postType ) ) {
				continue;
			}
			$slug = strtolower( trim( (string) $postType ) );
			if ( '' !== $slug && 1 === preg_match( '/^[a-z0-9_-]+$/', $slug ) && 'attachment' !== $slug ) {
				$normalized[ $slug ] = $slug;
			}
		}

		return array_values( $normalized );
	}
}
