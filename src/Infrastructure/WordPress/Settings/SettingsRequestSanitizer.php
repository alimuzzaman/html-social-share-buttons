<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\MailLink;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonAppearance;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsSchema;

final class SettingsRequestSanitizer {
	private $schema;
	private $profileOnlyIds;
	private $pageActionIds;

	/**
	 * @param array $profileOnlyIds Networks that have a profile link and no share button.
	 * @param array $pageActionIds  Networks whose button works on the page itself.
	 */
	public function __construct(
		SettingsSchema $schema,
		array $profileOnlyIds = array(),
		array $pageActionIds = array( 'copy', 'native', 'print' )
	) {
		$this->schema = $schema;
		$this->profileOnlyIds = $profileOnlyIds;
		$this->pageActionIds = $pageActionIds;
	}

	public function sanitize( array $input ) {
		$defaults = SettingsDefaults::create();
		$iconSetId = isset( $input['icon_set'] ) ? sanitize_key( $input['icon_set'] ) : '';
		if ( ! $this->schema->supportsIconSet( $iconSetId ) ) {
			$iconSetId = $defaults->iconSetId();
		}
		$iconShape = isset( $input['icon_shape'] ) ? sanitize_key( $input['icon_shape'] ) : '';
		if ( ! $this->schema->supportsIconShape( $iconShape ) ) {
			$iconShape = $defaults->defaultIconShape();
		}

		$placements = array();
		$placementShapes = array();
		$submittedPlacements = isset( $input['placements'] ) && is_array( $input['placements'] )
			? $input['placements']
			: array();
		$submittedShapes = isset( $input['placement_shapes'] ) && is_array( $input['placement_shapes'] )
			? $input['placement_shapes']
			: array();
		foreach ( $this->schema->placementIds() as $placement ) {
			$placements[ $placement ] = $this->toBoolean(
				isset( $submittedPlacements[ $placement ] )
					? $submittedPlacements[ $placement ]
					: false
			);
			$shape = isset( $submittedShapes[ $placement ] )
				? sanitize_key( $submittedShapes[ $placement ] )
				: $iconShape;
			$placementShapes[ $placement ] = $this->schema->supportsIconShape( $shape )
				? $shape
				: $iconShape;
		}

		$submittedNetworks = isset( $input['networks'] ) && is_array( $input['networks'] )
			? $input['networks']
			: array();
		$networkStates = array();
		$shareTemplates = array();
		$profileLinks = array();
		$submittedTemplates = isset( $input['share_templates'] ) && is_array( $input['share_templates'] )
			? $input['share_templates']
			: array();
		$submittedProfileLinks = isset( $input['profile_links'] ) && is_array( $input['profile_links'] )
			? $input['profile_links']
			: array();
		$submittedProfileLinkPlacements = isset( $input['profile_link_placements'] ) && is_array( $input['profile_link_placements'] )
			? $input['profile_link_placements']
			: array();
		$profileLinkPlacements = array();
		foreach ( $this->schema->placementIds() as $placement ) {
			if ( isset( $submittedProfileLinkPlacements[ $placement ] ) && 'none' === $submittedProfileLinkPlacements[ $placement ] ) {
				$profileLinkPlacements[ $placement ] = 'none';
			}
		}
		foreach ( $this->schema->networkIds() as $networkId ) {
			$networkStates[ $networkId ] = $this->toBoolean(
				isset( $submittedNetworks[ $networkId ] )
					? $submittedNetworks[ $networkId ]
					: false
			);
			if ( in_array( $networkId, OptionSettingsTruthiness::OPT_IN_NETWORKS, true ) ) {
				$networkStates[ $networkId ] = isset( $submittedNetworks[ $networkId ] ) && OptionSettingsTruthiness::isStrictBoolean( $submittedNetworks[ $networkId ] );
			}
			// These have no share service: no template and no profile link.
			if ( in_array( $networkId, $this->pageActionIds, true ) ) {
				continue;
			}
			if ( isset( $submittedTemplates[ $networkId ] ) && is_string( $submittedTemplates[ $networkId ] ) ) {
				$shareTemplates[ $networkId ] = ShareTemplateSanitizer::sanitize(
					$submittedTemplates[ $networkId ]
				);
			}
			$profileLinks[ $networkId ] = $this->submittedProfileLink( $networkId, $submittedProfileLinks );
		}
		foreach ( $this->profileOnlyIds as $networkId ) {
			$profileLinks[ $networkId ] = $this->submittedProfileLink( $networkId, $submittedProfileLinks );
		}

		return new Settings(
			isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : $defaults->title(),
			$iconSetId,
			$iconShape,
			$placements,
			$placementShapes,
			$networkStates,
			$shareTemplates,
			isset( $input['excluded_content'] )
				? sanitize_textarea_field( $input['excluded_content'] )
				: '',
			$this->toBoolean( isset( $input['analytics_enabled'] ) ? $input['analytics_enabled'] : false ),
			$this->toBoolean( isset( $input['auto_hide_enabled'] ) ? $input['auto_hide_enabled'] : false ),
			$this->toBoolean( isset( $input['preserve_url_port'] ) ? $input['preserve_url_port'] : false ),
			$this->toBoolean( isset( $input['no_follow'] ) ? $input['no_follow'] : false ),
			array_filter( $profileLinks ),
			$profileLinkPlacements,
			$this->audienceValue( $input, 'show_for_current_user', $defaults->showForCurrentUser() ),
			$this->audienceValue( $input, 'show_for_logged_in_user', $defaults->showForLoggedInUser() ),
			$this->audienceValue( $input, 'show_for_logged_out_user', $defaults->showForLoggedOutUser() ),
			ButtonAppearance::normalize(
				isset( $input['button_appearance'] ) ? $input['button_appearance'] : null
			),
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['use_browser_url'] ) ? $input['use_browser_url'] : false ),
			$this->sanitizePostTypes( isset( $input['post_types'] ) ? $input['post_types'] : array() ),
			isset( $input['mobile_floating_style'] ) ? $input['mobile_floating_style'] : null,
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['delete_data_on_uninstall'] ) ? $input['delete_data_on_uninstall'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['use_betterlinks'] ) ? $input['use_betterlinks'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['create_betterlinks'] ) ? $input['create_betterlinks'] : false ),
			new ButtonStyle(
				isset( $input['button_size'] ) ? $input['button_size'] : null,
				isset( $input['button_color'] ) ? $input['button_color'] : null,
				OptionSettingsTruthiness::isStrictBoolean( isset( $input['show_labels'] ) ? $input['show_labels'] : false ),
				isset( $input['button_alignment'] ) ? $input['button_alignment'] : null,
				isset( $input['button_own_color'] ) ? $input['button_own_color'] : null
			),
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['social_preview_tags'] ) ? $input['social_preview_tags'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['open_in_popup'] ) ? $input['open_in_popup'] : false ),
			isset( $input['floating_position'] ) ? $input['floating_position'] : null,
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['floating_singular_only'] ) ? $input['floating_singular_only'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['product_summary'] ) ? $input['product_summary'] : false ),
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['hide_on_customer_pages'] ) ? $input['hide_on_customer_pages'] : false ),
			isset( $input['campaign_name'] ) ? $input['campaign_name'] : '',
			isset( $input['default_share_image'] ) && is_string( $input['default_share_image'] )
				? esc_url_raw( trim( $input['default_share_image'] ), array( 'http', 'https' ) )
				: '',
			isset( $input['heading_tag'] ) ? $input['heading_tag'] : null,
			OptionSettingsTruthiness::isStrictBoolean( isset( $input['announce_new_tab'] ) ? $input['announce_new_tab'] : false ),
			isset( $input['placement_networks'] ) && is_array( $input['placement_networks'] ) ? $input['placement_networks'] : array()
		);
	}

	private function sanitizePostTypes( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$sanitized = array();
		foreach ( $raw as $value ) {
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			$slug = sanitize_key( (string) $value );
			if ( '' !== $slug && 'attachment' !== $slug ) {
				$sanitized[ $slug ] = $slug;
			}
		}

		return array_values( $sanitized );
	}

	private function submittedProfileLink( $networkId, array $submitted ) {
		return isset( $submitted[ $networkId ] )
			? $this->sanitizeProfileLink( $networkId, $submitted[ $networkId ] )
			: '';
	}

	private function sanitizeProfileLink( $networkId, $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );
		if ( '' === $value || preg_match( '/[\r\n]/', $value ) ) {
			return '';
		}

		if ( 'mail' === $networkId ) {
			if ( 0 !== stripos( $value, 'mailto:' ) ) {
				return '';
			}

			$address = substr( $value, 7 );
			if (
				false !== strpos( $address, '?' ) ||
				false !== strpos( $address, '#' ) ||
				preg_match( '/%(?:0a|0d)/i', $address )
			) {
				return '';
			}

			$address = rawurldecode( $address );
			$validated = is_email( $address );

			return false !== $validated ? MailLink::to( $validated ) : '';
		}

		$url = esc_url_raw( $value, array( 'https' ) );
		$parts = $url ? wp_parse_url( $url ) : false;
		if (
			! is_array( $parts ) ||
			empty( $parts['host'] ) ||
			empty( $parts['scheme'] ) ||
			'https' !== strtolower( $parts['scheme'] )
		) {
			return '';
		}

		return $url;
	}

	private function toBoolean( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return 0.0 !== (float) $value;
		}
		if ( is_string( $value ) ) {
			return ! in_array(
				strtolower( trim( $value ) ),
				array( '', '0', 'false', 'off', 'no' ),
				true
			);
		}

		return ! empty( $value );
	}

	private function audienceValue( array $input, $key, $fallback ) {
		return array_key_exists( $key, $input )
			? $this->toBoolean( $input[ $key ] )
			: (bool) $fallback;
	}
}
