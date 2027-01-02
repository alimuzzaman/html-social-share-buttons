<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\FloatingStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\HeadingTag;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;

/**
 * Translates the established settings form keys to the canonical request.
 */
final class OptionSettingsRequestMapper {
	private $placements = array(
		'show_left'        => Placement::LEFT,
		'show_right'       => Placement::RIGHT,
		'show_before_post' => Placement::BEFORE_CONTENT,
		'show_after_post'  => Placement::AFTER_CONTENT,
	);
	private $coreNetworkKeys = array(
		'facebook',
		'x',
		'twitter',
		'linkedin',
		'pinterest',
		'telegram',
		'bluesky',
		'whatsapp',
		'reddit',
		'threads',
		'mastodon',
		'line',
		'teams',
		'tumblr',
		'flipboard',
		'hackernews',
		'xing',
		'copy',
		'print',
		'native',
		'mail',
		'sms',
	);
	/** Only `profile_links` can hold these. They have no share button. */
	private $coreProfileOnlyKeys = array(
		'instagram',
		'youtube',
		'tiktok',
		'github',
		'rss',
	);
	private $scalarFields = array(
		'title',
		'heading_tag',
		'iconset',
		'button_appearance',
		'button_size',
		'button_color',
		'button_own_color',
		'button_alignment',
		'show_labels',
		'iconset_type',
		'excludes',
		'show_left',
		'show_right',
		'show_before_post',
		'show_after_post',
		'auto_hide_btn',
		'nofollow',
		'use_browser_url',
		'campaign_name',
		'default_share_image',
		'post_types',
		'mobile_floating_style',
		'floating_position',
		'floating_singular_only',
		'product_summary',
		'hide_on_customer_pages',
		'delete_data_on_uninstall',
		'use_betterlinks',
		'create_betterlinks',
		'social_preview_tags',
		'open_in_popup',
		'announce_new_tab',
		'show_for_current_user',
		'show_for_logged_in_user',
		'show_for_logged_out_user',
	);
	private $allowedNetworkKeys;
	private $allowedProfileKeys;

	/**
	 * @param string[]      $registeredNetworkIds Networks with a share button.
	 * @param string[]|null $profileOnlyIds       Networks without one. Null means those of this plugin.
	 */
	public function __construct( array $registeredNetworkIds = array(), $profileOnlyIds = null ) {
		$this->allowedNetworkKeys = $this->withRegistered( $this->coreNetworkKeys, $registeredNetworkIds );
		$this->allowedProfileKeys = $this->withRegistered(
			$this->allowedNetworkKeys,
			is_array( $profileOnlyIds ) ? $profileOnlyIds : $this->coreProfileOnlyKeys
		);
	}

	/**
	 * The mapper for a settings file. The entries of add-ons never leave the site or
	 * get replaced, also when an add-on took the ID of a network of this plugin. An
	 * address without a field on this site stays too, as when somebody saves. The own
	 * buttons of a placement go as one list. A site ignores the networks it does not have.
	 *
	 * @param string[] $profileOnlyIds Networks without a share button on this site.
	 * @param string[] $replacedIds    Networks of this plugin whose ID an add-on took.
	 */
	public function forBackup( array $profileOnlyIds, array $replacedIds ) {
		$mapper = new self( array(), array_intersect( $this->coreProfileOnlyKeys, $profileOnlyIds ) );
		$mapper->allowedNetworkKeys = array_diff( $mapper->allowedNetworkKeys, $replacedIds );
		$mapper->allowedProfileKeys = array_diff( $mapper->allowedProfileKeys, $replacedIds );

		return $mapper;
	}

	public function toCanonical( array $input ) {
		$placements = array();
		$placementShapes = array();
		$submittedPlacements = isset( $input['show_in'] ) && is_array( $input['show_in'] )
			? $input['show_in']
			: array();
		foreach ( $this->placements as $storedKey => $canonicalKey ) {
			$placements[ $canonicalKey ] = isset( $submittedPlacements[ $storedKey ] )
				? OptionSettingsTruthiness::isTruthy( $submittedPlacements[ $storedKey ] )
				: false;
			if ( isset( $input[ $storedKey ] ) ) {
				$placementShapes[ $canonicalKey ] = $input[ $storedKey ];
			}
		}

		$networks = isset( $input['icons'] ) && is_array( $input['icons'] ) ? $input['icons'] : array();
		if ( isset( $networks['twitter'] ) && ! isset( $networks['x'] ) ) {
			$networks['x'] = $networks['twitter'];
		}
		$profileLinks = isset( $input['profile_links'] ) && is_array( $input['profile_links'] )
			? $input['profile_links']
			: array();
		if ( isset( $profileLinks['twitter'] ) && ! isset( $profileLinks['x'] ) ) {
			$profileLinks['x'] = $profileLinks['twitter'];
			unset( $profileLinks['twitter'] );
		}
		$profileLinkPlacements = array();
		$submittedProfileLinkPlacements = isset( $input['profile_link_placements'] ) && is_array( $input['profile_link_placements'] )
			? $input['profile_link_placements']
			: array();
		foreach ( $this->placements as $storedKey => $canonicalPlacement ) {
			if ( isset( $submittedProfileLinkPlacements[ $storedKey ] ) ) {
				$profileLinkPlacements[ $canonicalPlacement ] = $submittedProfileLinkPlacements[ $storedKey ];
			}
		}

		return array(
			'title'                    => isset( $input['title'] ) ? $input['title'] : '',
			'heading_tag'              => isset( $input['heading_tag'] ) ? $input['heading_tag'] : '',
			'icon_set'                 => isset( $input['iconset'] ) ? $input['iconset'] : '',
			'button_appearance'        => isset( $input['button_appearance'] ) ? $input['button_appearance'] : '',
			'button_size'              => isset( $input['button_size'] ) ? $input['button_size'] : '',
			'button_color'             => isset( $input['button_color'] ) ? $input['button_color'] : '',
			'button_own_color'         => isset( $input['button_own_color'] ) ? $input['button_own_color'] : '',
			'button_alignment'         => isset( $input['button_alignment'] ) ? $input['button_alignment'] : '',
			'show_labels'              => isset( $input['show_labels'] ) ? $input['show_labels'] : false,
			'icon_shape'               => isset( $input['iconset_type'] ) ? $input['iconset_type'] : '',
			'placements'               => $placements,
			'placement_shapes'         => $placementShapes,
			'networks'                 => $networks,
			'placement_networks'       => OptionSettingsCodec::placementNetworks( $input ),
			'share_templates'          => isset( $input['share_templates'] ) && is_array( $input['share_templates'] )
				? $input['share_templates']
				: array(),
			'profile_links'            => $profileLinks,
			'profile_link_placements'  => $profileLinkPlacements,
			'excluded_content'         => isset( $input['excludes'] ) ? $input['excludes'] : '',
			'analytics_enabled'        => isset( $input['g_analytics'] )
				? OptionSettingsTruthiness::isTruthy( $input['g_analytics'] )
				: false,
			'auto_hide_enabled'        => isset( $input['auto_hide_btn'] )
				? OptionSettingsTruthiness::isTruthy( $input['auto_hide_btn'] )
				: false,
			'preserve_url_port'        => isset( $input['use_port'] )
				? OptionSettingsTruthiness::isTruthy( $input['use_port'] )
				: false,
			'no_follow'                => isset( $input['nofollow'] )
			? OptionSettingsTruthiness::isTruthy( $input['nofollow'] )
			: false,
			'use_browser_url'          => isset( $input['use_browser_url'] )
			? OptionSettingsTruthiness::isStrictBoolean( $input['use_browser_url'] )
			: false,
			'campaign_name'            => isset( $input['campaign_name'] ) ? $input['campaign_name'] : '',
			'default_share_image'      => isset( $input['default_share_image'] ) ? $input['default_share_image'] : '',
			'post_types'               => isset( $input['post_types'] ) && is_array( $input['post_types'] )
				? array_values( $input['post_types'] )
				: array(),
			'mobile_floating_style'    => isset( $input['mobile_floating_style'] ) && is_scalar( $input['mobile_floating_style'] )
				? (string) $input['mobile_floating_style']
				: 'inline',
			'floating_position'        => isset( $input['floating_position'] ) ? $input['floating_position'] : '',
			'floating_singular_only'   => isset( $input['floating_singular_only'] ) ? $input['floating_singular_only'] : false,
			'product_summary'          => isset( $input['product_summary'] ) ? $input['product_summary'] : false,
			'hide_on_customer_pages'   => isset( $input['hide_on_customer_pages'] ) ? $input['hide_on_customer_pages'] : false,
			'delete_data_on_uninstall' => isset( $input['delete_data_on_uninstall'] )
				? OptionSettingsTruthiness::isStrictBoolean( $input['delete_data_on_uninstall'] )
				: false,
			'use_betterlinks'          => isset( $input['use_betterlinks'] )
			? OptionSettingsTruthiness::isStrictBoolean( $input['use_betterlinks'] )
			: false,
			'create_betterlinks'       => isset( $input['create_betterlinks'] )
			? OptionSettingsTruthiness::isStrictBoolean( $input['create_betterlinks'] )
			: false,
			'social_preview_tags'      => isset( $input['social_preview_tags'] )
			? OptionSettingsTruthiness::isStrictBoolean( $input['social_preview_tags'] )
			: false,
			'open_in_popup'            => isset( $input['open_in_popup'] )
			? OptionSettingsTruthiness::isStrictBoolean( $input['open_in_popup'] )
			: false,
			'announce_new_tab'         => isset( $input['announce_new_tab'] ) ? $input['announce_new_tab'] : false,
			'show_for_current_user'    => $this->audienceInput( $input, 'show_for_current_user' ),
			'show_for_logged_in_user'  => $this->audienceInput( $input, 'show_for_logged_in_user' ),
			'show_for_logged_out_user' => $this->audienceInput( $input, 'show_for_logged_out_user' ),
		);
	}

	public function toStoredSubmission( Settings $settings, array $input ) {
		return $this->mapStoredSubmission( $settings, $input, false );
	}

	/**
	 * The part of a stored option that this mapper replaces, in the form an
	 * exported file holds. Filtering that result again changes nothing, which is
	 * how an import tells a real file from a damaged one.
	 */
	public function ownedFields( array $stored ) {
		$owned = array();
		foreach ( $this->scalarFields as $field ) {
			if ( 'post_types' !== $field && isset( $stored[ $field ] ) && is_scalar( $stored[ $field ] ) ) {
				$owned[ $field ] = $stored[ $field ];
			}
		}
		if ( isset( $stored['post_types'] ) && is_array( $stored['post_types'] ) ) {
			$owned['post_types'] = array_filter( $stored['post_types'], 'is_string' );
		}
		if ( isset( $stored['icons'] ) && is_array( $stored['icons'] ) ) {
			$owned['icons'] = $this->ownedIcons( $stored['icons'] );
		}
		$nested = array(
			'show_in'                 => array( array_keys( $this->placements ), 'is_scalar' ),
			'profile_link_placements' => array( array_keys( $this->placements ), 'is_string' ),
			'placement_icons'         => array( array_keys( OptionSettingsCodec::PLACEMENT_ICON_KEYS ), 'is_string' ),
			'share_templates'         => array( $this->allowedNetworkKeys, 'is_string' ),
			'profile_links'           => array( $this->allowedProfileKeys, 'is_string' ),
		);
		foreach ( $nested as $field => $rule ) {
			if ( isset( $stored[ $field ] ) && is_array( $stored[ $field ] ) ) {
				$owned[ $field ] = array_filter( array_intersect_key( $stored[ $field ], array_flip( $rule[0] ) ), $rule[1] );
			}
		}
		// Rendering reads a legacy twitter template as the X template.
		if ( isset( $owned['share_templates']['twitter'] ) ) {
			$owned['share_templates'] += array( 'x' => $owned['share_templates']['twitter'] );
			unset( $owned['share_templates']['twitter'] );
		}

		return $owned;
	}

	/**
	 * Saved values can be any text, but the save path accepts only a few, so
	 * write each network the way rendering reads it. An off value stays, because
	 * automatic placement still shows that network.
	 */
	private function ownedIcons( array $icons ) {
		$owned = array();
		foreach ( array_intersect_key( $icons, array_flip( $this->allowedNetworkKeys ) ) as $networkKey => $value ) {
			if ( ! in_array( $networkKey, OptionSettingsTruthiness::OPT_IN_NETWORKS, true ) ) {
				$owned[ $networkKey ] = OptionSettingsTruthiness::isTruthy( $value ) ? '1' : false;
			} elseif ( OptionSettingsTruthiness::isStrictBoolean( $value ) ) {
				$owned[ $networkKey ] = '1';
			}
		}

		return $owned;
	}

	/**
	 * Replace core-owned form fields while retaining opaque extension data.
	 */
	public function toStoredReplacement( Settings $settings, array $input, array $stored ) {
		// Retired controls are owned by stored data, never by admin input.
		unset( $input['g_analytics'], $input['use_port'] );
		$replacement = $stored;
		foreach ( $this->scalarFields as $field ) {
			unset( $replacement[ $field ] );
		}

		$placementKeys = array_keys( $this->placements );
		$this->removeOwnedNestedKeys( $replacement, 'show_in', $placementKeys );
		$this->removeOwnedNestedKeys( $replacement, 'profile_link_placements', $placementKeys );
		$this->removeOwnedNestedKeys( $replacement, 'placement_icons', array_keys( OptionSettingsCodec::PLACEMENT_ICON_KEYS ) );
		$this->removeOwnedNestedKeys( $replacement, 'icons', $this->replaceableIconKeys( $stored, $input ) );
		$this->removeOwnedNestedKeys( $replacement, 'share_templates', $this->allowedNetworkKeys );
		$this->removeOwnedNestedKeys( $replacement, 'profile_links', $this->allowedProfileKeys );

		foreach ( $this->mapStoredSubmission( $settings, $input, true ) as $key => $value ) {
			if ( is_array( $value ) && isset( $replacement[ $key ] ) && is_array( $replacement[ $key ] ) ) {
				$replacement[ $key ] = $value + $replacement[ $key ];
			} else {
				$replacement[ $key ] = $value;
			}
		}

		return $replacement;
	}

	private function mapStoredSubmission( Settings $settings, array $input, $strictAdmin ) {
		$sanitized = array();
		$booleanFields = array(
			'g_analytics'              => $settings->analyticsEnabled(),
			'auto_hide_btn'            => $settings->autoHideEnabled(),
			'use_port'                 => $settings->preserveUrlPort(),
			'nofollow'                 => $settings->noFollow(),
			'use_browser_url'          => $settings->useBrowserUrl(),
			'floating_singular_only'   => $settings->floatingSingularOnly(),
			'product_summary'          => $settings->productSummary(),
			'hide_on_customer_pages'   => $settings->hideOnCustomerPages(),
			'delete_data_on_uninstall' => $settings->deleteDataOnUninstall(),
			'use_betterlinks'          => $settings->useBetterLinks(),
			'create_betterlinks'       => $settings->createBetterLinks(),
			'social_preview_tags'      => $settings->socialPreviewTags(),
			'open_in_popup'            => $settings->openInPopup(),
			'announce_new_tab'         => $settings->announceNewTab(),
			'show_labels'              => $settings->buttonStyle()->showLabels(),
		);
		$audienceFields = array(
			'show_for_current_user',
			'show_for_logged_in_user',
			'show_for_logged_out_user',
		);
		$placementStates = $settings->placements();
		$placementShapes = $settings->placementShapes();

		foreach ( $input as $key => $value ) {
			if ( 'show_in' === $key ) {
				if ( is_array( $value ) ) {
					foreach ( $value as $storedPlacement => $enabled ) {
						if ( ! is_string( $storedPlacement ) || 1 !== preg_match( '/^[a-z0-9_-]+$/i', $storedPlacement ) ) {
							continue;
						}
						$canonicalPlacement = isset( $this->placements[ $storedPlacement ] )
							? $this->placements[ $storedPlacement ]
							: null;
						if ( $strictAdmin && null === $canonicalPlacement ) {
							continue;
						}
						if ( $enabled && ( null === $canonicalPlacement || ! empty( $placementStates[ $canonicalPlacement ] ) ) ) {
							$sanitized['show_in'][ $storedPlacement ] = '1';
						}
					}
				}
			} elseif ( 'icons' === $key ) {
				if ( is_array( $value ) ) {
					$icons = $this->sanitizeIcons( $this->inChosenOrder( $value, $input ), $strictAdmin );
					if ( ! empty( $icons ) ) {
						$sanitized['icons'] = $icons;
					}
				}
			} elseif ( 'placement_icons' === $key ) {
				$placementIcons = OptionSettingsCodec::placementIcons( $settings );
				if ( ! empty( $placementIcons ) ) {
					$sanitized['placement_icons'] = $placementIcons;
				}
			} elseif ( 'share_templates' === $key ) {
				if ( is_array( $value ) ) {
					$sanitized['share_templates'] = $settings->shareTemplates();
				}
			} elseif ( 'profile_links' === $key ) {
				if ( is_array( $value ) ) {
					$profileLinks = $settings->profileLinks();
					if ( isset( $profileLinks['x'] ) && array_key_exists( 'twitter', $value ) && ! array_key_exists( 'x', $value ) ) {
						$profileLinks['twitter'] = $profileLinks['x'];
						unset( $profileLinks['x'] );
					}
					if ( ! empty( $profileLinks ) ) {
						$sanitized['profile_links'] = $profileLinks;
					}
				}
			} elseif ( 'profile_link_placements' === $key ) {
				if ( is_array( $value ) ) {
					$placementModes = array();
					foreach ( $this->placements as $storedPlacement => $canonicalPlacement ) {
						if ( 'none' === $settings->profileLinkMode( $canonicalPlacement ) ) {
							$placementModes[ $storedPlacement ] = 'none';
						}
					}
					if ( ! empty( $placementModes ) ) {
						$sanitized['profile_link_placements'] = $placementModes;
					}
				}
			} elseif ( in_array( $key, $audienceFields, true ) ) {
				$sanitized[ $key ] = $this->audienceInput( $input, $key );
			} elseif ( 'title' === $key ) {
				$sanitized['title'] = $settings->title();
			} elseif ( 'heading_tag' === $key ) {
				if ( HeadingTag::DEFAULT_TAG !== $settings->headingTag() ) {
					$sanitized['heading_tag'] = $settings->headingTag();
				}
			} elseif ( 'excludes' === $key ) {
				$sanitized['excludes'] = $settings->excludedContent();
			} elseif ( 'iconset' === $key ) {
				if ( $strictAdmin ) {
					$sanitized['iconset'] = $settings->iconSetId();
				} else {
					$iconSet = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
					$sanitized['iconset'] = '' !== $iconSet ? $iconSet : $settings->iconSetId();
				}
			} elseif ( 'iconset_type' === $key ) {
				$sanitized['iconset_type'] = $strictAdmin
					? $settings->defaultIconShape()
					: $this->sanitizeShape( $value, $settings->defaultIconShape() );
			} elseif ( 'button_appearance' === $key ) {
				$sanitized['button_appearance'] = $settings->buttonAppearance();
			} elseif ( 'button_size' === $key ) {
				if ( ButtonStyle::SIZE_DEFAULT !== $settings->buttonStyle()->size() ) {
					$sanitized['button_size'] = $settings->buttonStyle()->size();
				}
			} elseif ( 'button_color' === $key ) {
				if ( ButtonStyle::COLOR_BRAND !== $settings->buttonStyle()->color() ) {
					$sanitized['button_color'] = $settings->buttonStyle()->color();
				}
			} elseif ( 'button_own_color' === $key ) {
				if ( ButtonStyle::DEFAULT_OWN_COLOR !== $settings->buttonStyle()->ownColor() ) {
					$sanitized['button_own_color'] = $settings->buttonStyle()->ownColor();
				}
			} elseif ( 'button_alignment' === $key ) {
				if ( ButtonStyle::ALIGN_DEFAULT !== $settings->buttonStyle()->alignment() ) {
					$sanitized['button_alignment'] = $settings->buttonStyle()->alignment();
				}
			} elseif ( 'mobile_floating_style' === $key ) {
				if ( FloatingStyle::MOBILE_DEFAULT !== $settings->mobileFloatingStyle() ) {
					$sanitized['mobile_floating_style'] = $settings->mobileFloatingStyle();
				}
			} elseif ( 'floating_position' === $key ) {
				if ( FloatingStyle::POSITION_DEFAULT !== $settings->floatingPosition() ) {
					$sanitized['floating_position'] = $settings->floatingPosition();
				}
			} elseif ( 'campaign_name' === $key ) {
				if ( '' !== $settings->campaignName() ) {
					$sanitized['campaign_name'] = $settings->campaignName();
				}
			} elseif ( 'default_share_image' === $key ) {
				if ( '' !== $settings->defaultShareImage() ) {
					$sanitized['default_share_image'] = $settings->defaultShareImage();
				}
			} elseif ( 'post_types' === $key ) {
				$postTypes = $settings->postTypes();
				if ( ! empty( $postTypes ) ) {
					$sanitized['post_types'] = $postTypes;
				}
			} elseif ( isset( $this->placements[ $key ] ) ) {
				$canonicalPlacement = $this->placements[ $key ];
				$fallbackShape = isset( $placementShapes[ $canonicalPlacement ] )
					? $placementShapes[ $canonicalPlacement ]
					: $settings->defaultIconShape();
				$sanitized[ $key ] = $strictAdmin
					? $fallbackShape
					: $this->sanitizeShape( $value, $fallbackShape );
			} elseif ( isset( $booleanFields[ $key ] ) ) {
				if ( $booleanFields[ $key ] ) {
					$sanitized[ $key ] = true;
				}
			} elseif ( ! $strictAdmin && 'icon_order' !== $key && is_string( $key ) && 1 === preg_match( '/^[a-z0-9_-]+$/i', $key ) && isset( $input[ $key ] ) && $input[ $key ] ) {
				$sanitized[ $key ] = true;
			}
		}

		return $sanitized;
	}

	/**
	 * The settings screen sends its switches column by column, and the chosen
	 * order in a field of its own. The option keeps the networks in that order.
	 */
	private function inChosenOrder( array $icons, array $input ) {
		if ( ! isset( $input['icon_order'] ) || ! is_string( $input['icon_order'] ) ) {
			return $icons;
		}
		$order = array_flip( explode( ',', $input['icon_order'] ) );

		return array_replace( array_intersect_key( $order, $icons ), $icons );
	}

	private function sanitizeShape( $value, $fallback ) {
		if ( ! is_scalar( $value ) ) {
			return $fallback;
		}
		$shape = trim( (string) $value );
		if ( '' === $shape || 1 !== preg_match( '/^[a-z0-9_-]+$/i', $shape ) ) {
			return $fallback;
		}

		return strtolower( $shape );
	}

	private function sanitizeIcons( array $icons, $strictAdmin ) {
		$sanitized = array();
		foreach ( $icons as $networkKey => $networkValue ) {
			if ( ! is_string( $networkKey ) || 1 !== preg_match( '/^[a-z0-9_-]+$/i', $networkKey ) ) {
				continue;
			}
			$cleanKey = strtolower( $networkKey );
			if ( $strictAdmin ) {
				if ( ! in_array( $cleanKey, $this->allowedNetworkKeys, true ) ) {
					continue;
				}
				if ( is_bool( $networkValue ) || 0 === $networkValue || 1 === $networkValue || in_array( $networkValue, array( '0', '1', 'on' ), true ) ) {
					$sanitized[ $cleanKey ] = $networkValue;
				}
				continue;
			}

			if ( is_bool( $networkValue ) || is_int( $networkValue ) ) {
				$sanitized[ $cleanKey ] = $networkValue;
			} elseif ( is_string( $networkValue ) ) {
				$cleaned = function_exists( 'sanitize_text_field' )
					? sanitize_text_field( $networkValue )
					: trim( (string) preg_replace( '/<(script|style)\b[^>]*>.*?<\/\1>|<[^>]*>/is', '', $networkValue ) );
				if ( '' !== $cleaned || '' === trim( $networkValue ) ) {
					$sanitized[ $cleanKey ] = $cleaned;
				}
			}
		}

		return $sanitized;
	}

	private function replaceableIconKeys( array $stored, array $input ) {
		$storedIcons = isset( $stored['icons'] ) && is_array( $stored['icons'] ) ? $stored['icons'] : array();
		$submittedIcons = isset( $input['icons'] ) && is_array( $input['icons'] ) ? $input['icons'] : array();
		$keys = array();

		foreach ( $this->allowedNetworkKeys as $networkKey ) {
			if (
				in_array( $networkKey, OptionSettingsTruthiness::OPT_IN_NETWORKS, true ) &&
				array_key_exists( $networkKey, $storedIcons ) &&
				! array_key_exists( $networkKey, $submittedIcons ) &&
				! $this->isRecognizedBooleanToken( $storedIcons[ $networkKey ] )
			) {
				continue;
			}
			$keys[] = $networkKey;
		}

		return $keys;
	}

	private function isRecognizedBooleanToken( $value ) {
		if ( is_bool( $value ) || 0 === $value || 1 === $value ) {
			return true;
		}
		if ( ! is_string( $value ) ) {
			return false;
		}

		return in_array(
			strtolower( trim( $value ) ),
			array( '', '0', '1', 'true', 'false', 'on', 'off', 'yes', 'no' ),
			true
		);
	}

	private function removeOwnedNestedKeys( array &$stored, $field, array $ownedKeys ) {
		if ( ! isset( $stored[ $field ] ) || ! is_array( $stored[ $field ] ) ) {
			unset( $stored[ $field ] );

			return;
		}
		foreach ( $ownedKeys as $key ) {
			unset( $stored[ $field ][ $key ] );
		}
		if ( empty( $stored[ $field ] ) ) {
			unset( $stored[ $field ] );
		}
	}

	private function withRegistered( array $keys, array $registeredIds ) {
		foreach ( $registeredIds as $networkId ) {
			if ( is_string( $networkId ) && 1 === preg_match( '/^[a-z0-9_-]+$/i', $networkId ) ) {
				$keys[] = strtolower( $networkId );
			}
		}

		return array_values( array_unique( $keys ) );
	}

	private function audienceInput( array $input, $key ) {
		return array_key_exists( $key, $input )
			? OptionSettingsTruthiness::isTruthy( $input[ $key ] )
			: true;
	}
}
