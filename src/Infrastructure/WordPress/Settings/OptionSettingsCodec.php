<?php

declare( strict_types=1 );

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonAppearance;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\FloatingStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\HeadingTag;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;

/**
 * The storage codec for the durable WordPress option shape.
 *
 * Its field names intentionally mirror the pre-rewrite option. This is an
 * infrastructure concern, not a legacy runtime dependency.
 */
final class OptionSettingsCodec implements SettingsCodec {
	/** The keys of `placement_icons`, with the placement that shows these share buttons. */
	const PLACEMENT_ICON_KEYS = array(
		'show_left'        => Placement::LEFT,
		'show_right'       => Placement::RIGHT,
		'show_before_post' => Placement::BEFORE_CONTENT,
		'show_after_post'  => Placement::AFTER_CONTENT,
		'product_summary'  => Placement::PRODUCT_SUMMARY,
	);

	public function decode( array $stored ) {
		return $this->fromArray( $stored );
	}

	public function encode( Settings $settings, array $original ) {
		return $this->toArray( $settings, $original );
	}

	public function fromArray( array $stored ) {
		$defaults = SettingsDefaults::create();
		$showIn = isset( $stored['show_in'] ) && is_array( $stored['show_in'] )
			? $stored['show_in']
			: array();
		$icons = isset( $stored['icons'] ) && is_array( $stored['icons'] )
			? $stored['icons']
			: array();
		$profileLinks = isset( $stored['profile_links'] ) && is_array( $stored['profile_links'] )
			? $stored['profile_links']
			: array();
		$profileLinkPlacements = isset( $stored['profile_link_placements'] ) && is_array( $stored['profile_link_placements'] )
			? $stored['profile_link_placements']
			: array();

		if ( array_key_exists( 'twitter', $icons ) ) {
			// The site shows X where the first of its two keys is. The new key says whether it is on.
			$end = 1 + array_search( 'twitter', array_keys( $icons ), true );
			$state = array_key_exists( 'x', $icons ) ? $icons['x'] : $icons['twitter'];
			$icons = array_slice( $icons, 0, $end, true ) + array( 'x' => $state ) + $icons;
		}
		if ( array_key_exists( 'twitter', $profileLinks ) && ! array_key_exists( 'x', $profileLinks ) ) {
			$profileLinks['x'] = $profileLinks['twitter'];
			unset( $profileLinks['twitter'] );
		}

		return new Settings(
			isset( $stored['title'] ) ? $stored['title'] : $defaults->title(),
			isset( $stored['iconset'] ) ? $stored['iconset'] : IconSetSelectionPolicy::LEGACY_DEFAULT_ID,
			isset( $stored['iconset_type'] ) ? $stored['iconset_type'] : $defaults->defaultIconShape(),
			array(
				Placement::LEFT           => $this->toBoolean( isset( $showIn['show_left'] ) ? $showIn['show_left'] : false ),
				Placement::RIGHT          => $this->toBoolean( isset( $showIn['show_right'] ) ? $showIn['show_right'] : false ),
				Placement::BEFORE_CONTENT => $this->toBoolean( isset( $showIn['show_before_post'] ) ? $showIn['show_before_post'] : false ),
				Placement::AFTER_CONTENT  => $this->toBoolean( isset( $showIn['show_after_post'] ) ? $showIn['show_after_post'] : false ),
			),
			array(
				Placement::LEFT           => isset( $stored['show_left'] ) ? $stored['show_left'] : 'square',
				Placement::RIGHT          => isset( $stored['show_right'] ) ? $stored['show_right'] : 'square',
				Placement::BEFORE_CONTENT => isset( $stored['show_before_post'] ) ? $stored['show_before_post'] : 'square',
				Placement::AFTER_CONTENT  => isset( $stored['show_after_post'] ) ? $stored['show_after_post'] : 'square',
			),
			$this->networkStates( $icons ),
			isset( $stored['share_templates'] ) && is_array( $stored['share_templates'] ) ? $stored['share_templates'] : array(),
			isset( $stored['excludes'] ) ? $stored['excludes'] : '',
			$this->toBoolean( isset( $stored['g_analytics'] ) ? $stored['g_analytics'] : false ),
			$this->toBoolean( isset( $stored['auto_hide_btn'] ) ? $stored['auto_hide_btn'] : false ),
			$this->toBoolean( isset( $stored['use_port'] ) ? $stored['use_port'] : false ),
			$this->toBoolean( isset( $stored['nofollow'] ) ? $stored['nofollow'] : false ),
			$this->profileLinks( $profileLinks ),
			$this->profileLinkPlacements( $profileLinkPlacements ),
			$this->audienceValue( $stored, 'show_for_current_user' ),
			$this->audienceValue( $stored, 'show_for_logged_in_user' ),
			$this->audienceValue( $stored, 'show_for_logged_out_user' ),
			ButtonAppearance::normalize(
				isset( $stored['button_appearance'] ) ? $stored['button_appearance'] : null
			),
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['use_browser_url'] ) ? $stored['use_browser_url'] : false ),
			isset( $stored['post_types'] ) && is_array( $stored['post_types'] ) ? $stored['post_types'] : array(),
			isset( $stored['mobile_floating_style'] ) && is_scalar( $stored['mobile_floating_style'] )
				? (string) $stored['mobile_floating_style']
				: 'inline',
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['delete_data_on_uninstall'] ) ? $stored['delete_data_on_uninstall'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['use_betterlinks'] ) ? $stored['use_betterlinks'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['create_betterlinks'] ) ? $stored['create_betterlinks'] : false ),
			new ButtonStyle(
				isset( $stored['button_size'] ) ? $stored['button_size'] : null,
				isset( $stored['button_color'] ) ? $stored['button_color'] : null,
				OptionSettingsTruthiness::isStrictBoolean( isset( $stored['show_labels'] ) ? $stored['show_labels'] : false ),
				isset( $stored['button_alignment'] ) ? $stored['button_alignment'] : null,
				isset( $stored['button_own_color'] ) ? $stored['button_own_color'] : null
			),
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['social_preview_tags'] ) ? $stored['social_preview_tags'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['open_in_popup'] ) ? $stored['open_in_popup'] : false ),
			isset( $stored['floating_position'] ) ? $stored['floating_position'] : null,
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['floating_singular_only'] ) ? $stored['floating_singular_only'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['product_summary'] ) ? $stored['product_summary'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['hide_on_customer_pages'] ) ? $stored['hide_on_customer_pages'] : false ),
			isset( $stored['campaign_name'] ) ? $stored['campaign_name'] : '',
			isset( $stored['default_share_image'] ) ? $stored['default_share_image'] : '',
			isset( $stored['heading_tag'] ) ? $stored['heading_tag'] : null,
			OptionSettingsTruthiness::isStrictBoolean( isset( $stored['announce_new_tab'] ) ? $stored['announce_new_tab'] : false ),
			self::placementNetworks( $stored )
		);
	}

	/**
	 * The field `placement_icons` of a stored or submitted option, by placement.
	 */
	public static function placementNetworks( array $stored ) {
		$lists = array();
		if ( isset( $stored['placement_icons'] ) && is_array( $stored['placement_icons'] ) ) {
			foreach ( array_intersect_key( self::PLACEMENT_ICON_KEYS, $stored['placement_icons'] ) as $key => $placement ) {
				$lists[ $placement ] = $stored['placement_icons'][ $key ];
			}
		}

		return $lists;
	}

	/**
	 * The same field as the option holds it. A placement without a list of its own has no key.
	 */
	public static function placementIcons( Settings $settings ) {
		$lists = $settings->placementNetworks();
		$icons = array();
		foreach ( self::PLACEMENT_ICON_KEYS as $key => $placement ) {
			if ( isset( $lists[ $placement ] ) ) {
				$icons[ $key ] = implode( ',', $lists[ $placement ] );
			}
		}

		return $icons;
	}

	public function toArray( Settings $settings, array $original = array() ) {
		$placements = $settings->placements();
		$shapes = $settings->placementShapes();

		$original['title'] = $settings->title();
		$original['iconset'] = $settings->iconSetId();
		/*
		 * Keep pre-appearance options byte-for-byte stable when their effective
		 * value is Legacy. A non-Legacy selection still writes the new field so
		 * the setting can be introduced on an existing installation.
		 */
		if (
			array_key_exists( 'button_appearance', $original ) ||
			ButtonAppearance::LEGACY !== $settings->buttonAppearance()
		) {
			$original['button_appearance'] = $settings->buttonAppearance();
		}
		$original['excludes'] = $settings->excludedContent();
		if ( array_key_exists( 'iconset_type', $original ) ) {
			$original['iconset_type'] = $settings->defaultIconShape();
		}
		$original['show_in'] = array_filter(
			array(
				'show_left'        => ! empty( $placements[ Placement::LEFT ] ) ? '1' : null,
				'show_right'       => ! empty( $placements[ Placement::RIGHT ] ) ? '1' : null,
				'show_before_post' => ! empty( $placements[ Placement::BEFORE_CONTENT ] ) ? '1' : null,
				'show_after_post'  => ! empty( $placements[ Placement::AFTER_CONTENT ] ) ? '1' : null,
			)
		);
		$original['show_left'] = isset( $shapes[ Placement::LEFT ] ) ? $shapes[ Placement::LEFT ] : 'square';
		$original['show_right'] = isset( $shapes[ Placement::RIGHT ] ) ? $shapes[ Placement::RIGHT ] : 'square';
		$original['show_before_post'] = isset( $shapes[ Placement::BEFORE_CONTENT ] ) ? $shapes[ Placement::BEFORE_CONTENT ] : 'square';
		$original['show_after_post'] = isset( $shapes[ Placement::AFTER_CONTENT ] ) ? $shapes[ Placement::AFTER_CONTENT ] : 'square';
		$original['icons'] = $this->storedNetworkStates(
			$settings->networkStates(),
			isset( $original['icons'] ) && is_array( $original['icons'] ) ? $original['icons'] : array()
		);
		$original['share_templates'] = $settings->shareTemplates();
		$this->writeProfileLinks( $original, $settings->profileLinks() );
		$this->writeProfileLinkPlacements( $original, $settings->profileLinkPlacements() );
		$this->writeBoolean( $original, 'g_analytics', $settings->analyticsEnabled() );
		$this->writeBoolean( $original, 'auto_hide_btn', $settings->autoHideEnabled() );
		$this->writeBoolean( $original, 'use_port', $settings->preserveUrlPort() );
		$this->writeBoolean( $original, 'nofollow', $settings->noFollow() );
		$this->writeBoolean( $original, 'use_browser_url', $settings->useBrowserUrl() );
		$this->writeBoolean( $original, 'delete_data_on_uninstall', $settings->deleteDataOnUninstall() );
		if ( ! empty( $settings->postTypes() ) ) {
			$original['post_types'] = $settings->postTypes();
		} else {
			unset( $original['post_types'] );
		}
		if (
			array_key_exists( 'mobile_floating_style', $original ) ||
			FloatingStyle::MOBILE_DEFAULT !== $settings->mobileFloatingStyle()
		) {
			$original['mobile_floating_style'] = $settings->mobileFloatingStyle();
		}
		unset( $original['floating_position'] );
		if ( FloatingStyle::POSITION_DEFAULT !== $settings->floatingPosition() ) {
			$original['floating_position'] = $settings->floatingPosition();
		}
		$this->writeBoolean( $original, 'floating_singular_only', $settings->floatingSingularOnly() );
		$this->writeBoolean( $original, 'product_summary', $settings->productSummary() );
		$this->writeBoolean( $original, 'hide_on_customer_pages', $settings->hideOnCustomerPages() );
		unset( $original['campaign_name'] );
		if ( '' !== $settings->campaignName() ) {
			$original['campaign_name'] = $settings->campaignName();
		}
		unset( $original['default_share_image'] );
		if ( '' !== $settings->defaultShareImage() ) {
			$original['default_share_image'] = $settings->defaultShareImage();
		}
		unset( $original['heading_tag'] );
		if ( HeadingTag::DEFAULT_TAG !== $settings->headingTag() ) {
			$original['heading_tag'] = $settings->headingTag();
		}
		$this->writeBoolean( $original, 'announce_new_tab', $settings->announceNewTab() );
		$this->writePlacementIcons( $original, self::placementIcons( $settings ) );
		$style = $settings->buttonStyle();
		unset( $original['button_size'], $original['button_color'], $original['button_own_color'], $original['button_alignment'] );
		if ( ButtonStyle::SIZE_DEFAULT !== $style->size() ) {
			$original['button_size'] = $style->size();
		}
		if ( ButtonStyle::COLOR_BRAND !== $style->color() ) {
			$original['button_color'] = $style->color();
		}
		if ( ButtonStyle::DEFAULT_OWN_COLOR !== $style->ownColor() ) {
			$original['button_own_color'] = $style->ownColor();
		}
		if ( ButtonStyle::ALIGN_DEFAULT !== $style->alignment() ) {
			$original['button_alignment'] = $style->alignment();
		}
		$this->writeBoolean( $original, 'show_labels', $style->showLabels() );
		$this->writeBoolean( $original, 'use_betterlinks', $settings->useBetterLinks() );
		$this->writeBoolean( $original, 'create_betterlinks', $settings->createBetterLinks() );
		$this->writeBoolean( $original, 'social_preview_tags', $settings->socialPreviewTags() );
		$this->writeBoolean( $original, 'open_in_popup', $settings->openInPopup() );
		$this->writeAudience( $original, 'show_for_current_user', $settings->showForCurrentUser() );
		$this->writeAudience( $original, 'show_for_logged_in_user', $settings->showForLoggedInUser() );
		$this->writeAudience( $original, 'show_for_logged_out_user', $settings->showForLoggedOutUser() );

		return $original;
	}

	private function networkStates( array $stored ) {
		$states = array();
		foreach ( $stored as $networkId => $value ) {
			if (
				in_array( (string) $networkId, OptionSettingsTruthiness::OPT_IN_NETWORKS, true ) &&
				! OptionSettingsTruthiness::isStrictBoolean( $value )
			) {
				continue;
			}
			$states[ (string) $networkId ] = $this->toBoolean( $value );
		}

		return $states;
	}

	private function profileLinks( array $stored ) {
		$links = array();
		foreach ( $stored as $networkId => $url ) {
			if ( is_string( $url ) && '' !== trim( $url ) ) {
				$links[ (string) $networkId ] = trim( $url );
			}
		}

		return $links;
	}

	private function writeProfileLinks( array &$target, array $profileLinks ) {
		if ( empty( $profileLinks ) ) {
			unset( $target['profile_links'] );

			return;
		}

		$original = isset( $target['profile_links'] ) && is_array( $target['profile_links'] )
			? $target['profile_links']
			: array();
		if ( isset( $profileLinks['x'] ) && array_key_exists( 'twitter', $original ) && ! array_key_exists( 'x', $original ) ) {
			$profileLinks['twitter'] = $profileLinks['x'];
			unset( $profileLinks['x'] );
		}
		$target['profile_links'] = $profileLinks;
	}

	private function profileLinkPlacements( array $stored ) {
		$placements = array();
		$keys = array(
			'show_left'        => Placement::LEFT,
			'show_right'       => Placement::RIGHT,
			'show_before_post' => Placement::BEFORE_CONTENT,
			'show_after_post'  => Placement::AFTER_CONTENT,
		);
		foreach ( $keys as $storedKey => $placement ) {
			if ( isset( $stored[ $storedKey ] ) && 'none' === (string) $stored[ $storedKey ] ) {
				$placements[ $placement ] = 'none';
			}
		}

		return $placements;
	}

	private function writeProfileLinkPlacements( array &$target, array $placements ) {
		$keys = array(
			Placement::LEFT           => 'show_left',
			Placement::RIGHT          => 'show_right',
			Placement::BEFORE_CONTENT => 'show_before_post',
			Placement::AFTER_CONTENT  => 'show_after_post',
		);
		/* Keep extension-owned nested keys intact when canonical settings save. */
		$stored = isset( $target['profile_link_placements'] ) && is_array( $target['profile_link_placements'] )
			? $target['profile_link_placements']
			: array();
		foreach ( $keys as $placement => $storedKey ) {
			unset( $stored[ $storedKey ] );
			if ( isset( $placements[ $placement ] ) && 'none' === $placements[ $placement ] ) {
				$stored[ $storedKey ] = 'none';
			}
		}
		if ( empty( $stored ) ) {
			unset( $target['profile_link_placements'] );

			return;
		}
		$target['profile_link_placements'] = $stored;
	}

	private function writePlacementIcons( array &$target, array $icons ) {
		// An extension can keep keys of its own beside these.
		if ( isset( $target['placement_icons'] ) && is_array( $target['placement_icons'] ) ) {
			$icons += array_diff_key( $target['placement_icons'], self::PLACEMENT_ICON_KEYS );
		}
		unset( $target['placement_icons'] );
		if ( ! empty( $icons ) ) {
			$target['placement_icons'] = $icons;
		}
	}

	private function storedNetworkStates( array $states, array $original ) {
		$stored = $original;
		foreach ( $states as $networkId => $enabled ) {
			if ( 'x' === $networkId && array_key_exists( 'twitter', $original ) && ! array_key_exists( 'x', $original ) ) {
				if ( $enabled ) {
					$stored['twitter'] = $this->toBoolean( $original['twitter'] ) ? $original['twitter'] : '1';
				} else {
					unset( $stored['twitter'] );
				}

				continue;
			}

			if ( $enabled ) {
				$stored[ $networkId ] = array_key_exists( $networkId, $original ) && $this->toBoolean( $original[ $networkId ] ) ? $original[ $networkId ] : '1';
			} elseif ( ! array_key_exists( $networkId, $original ) || $this->toBoolean( $original[ $networkId ] ) ) {
				unset( $stored[ $networkId ] );
			}
		}

		return $stored;
	}

	private function toBoolean( $value ) {
		return OptionSettingsTruthiness::isTruthy( $value );
	}

	private function writeBoolean( array &$target, $key, $enabled ) {
		if ( $enabled ) {
			$target[ $key ] = true;

			return;
		}
		unset( $target[ $key ] );
	}

	private function audienceValue( array $stored, $key ) {
		return array_key_exists( $key, $stored )
			? $this->toBoolean( $stored[ $key ] )
			: true;
	}

	private function writeAudience( array &$target, $key, $enabled ) {
		if ( array_key_exists( $key, $target ) || ! $enabled ) {
			$target[ $key ] = (bool) $enabled;
		}
	}
}
