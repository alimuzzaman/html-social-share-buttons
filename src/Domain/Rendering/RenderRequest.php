<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonAppearance;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\FloatingStyle;
use InvalidArgumentException;

final class RenderRequest {
	private $iconSetId;
	private $shape;
	private $placement;
	private $heading;
	private $networkIds;
	private $templateOverrides;
	private $permalinkOverride;
	private $noFollow;
	private $profileLinks;
	private $showHeading;
	private $buttonAppearance;
	private $autoHideEnabled;
	private $browserUrlEnabled;
	private $mobileFloatingStyle;
	private $buttonStyle;
	private $openInPopup;
	private $floatingPosition;
	private $campaignName;

	public function __construct(
		$iconSetId,
		$shape,
		$placement,
		$heading,
		array $networkIds,
		array $templateOverrides = array(),
		$permalinkOverride = '',
		$noFollow = false,
		array $profileLinks = array(),
		$showHeading = false,
		$buttonAppearance = ButtonAppearance::LEGACY,
		$autoHideEnabled = false,
		$browserUrlEnabled = false,
		$mobileFloatingStyle = FloatingStyle::MOBILE_DEFAULT,
		$buttonStyle = null,
		$openInPopup = false,
		$floatingPosition = FloatingStyle::POSITION_DEFAULT,
		$campaignName = ''
	) {
		RenderPlacement::assertValid( $placement );

		$normalizedNetworkIds = array();
		foreach ( $networkIds as $networkId ) {
			$networkId = (string) $networkId;
			if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $networkId ) ) {
				throw new InvalidArgumentException( 'Render network IDs must be lowercase slugs.' );
			}
			$normalizedNetworkIds[ $networkId ] = $networkId;
		}

		$normalizedOverrides = array();
		foreach ( $templateOverrides as $networkId => $template ) {
			if ( is_string( $template ) && '' !== trim( $template ) ) {
				$normalizedOverrides[ (string) $networkId ] = $template;
			}
		}

		$normalizedProfileLinks = array();
		foreach ( $profileLinks as $networkId => $url ) {
			$networkId = (string) $networkId;
			if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $networkId ) ) {
				throw new InvalidArgumentException( 'Profile-link network IDs must be lowercase slugs.' );
			}
			if ( is_string( $url ) && '' !== trim( $url ) ) {
				$normalizedProfileLinks[ $networkId ] = $this->normalizeProfileUrl(
					$networkId,
					trim( $url )
				);
			}
		}

		$this->iconSetId = (string) $iconSetId;
		$this->shape = (string) $shape;
		$this->placement = (string) $placement;
		$this->heading = (string) $heading;
		$this->networkIds = array_values( $normalizedNetworkIds );
		$this->templateOverrides = $normalizedOverrides;
		$this->permalinkOverride = (string) $permalinkOverride;
		$this->noFollow = (bool) $noFollow;
		$this->profileLinks = $normalizedProfileLinks;
		$this->showHeading = (bool) $showHeading;
		$this->buttonAppearance = ButtonAppearance::normalize( $buttonAppearance );
		$this->autoHideEnabled = (bool) $autoHideEnabled;
		$this->browserUrlEnabled = (bool) $browserUrlEnabled;
		$this->mobileFloatingStyle = $mobileFloatingStyle;
		$this->buttonStyle = $buttonStyle instanceof ButtonStyle ? $buttonStyle : new ButtonStyle();
		$this->openInPopup = (bool) $openInPopup;
		$this->floatingPosition = $floatingPosition;
		$this->campaignName = (string) $campaignName;
	}

	public function iconSetId() {
		return $this->iconSetId;
	}

	public function shape() {
		return $this->shape;
	}

	public function placement() {
		return $this->placement;
	}

	public function heading() {
		return $this->heading;
	}

	public function networkIds() {
		return $this->networkIds;
	}

	public function templateOverrides() {
		return $this->templateOverrides;
	}

	public function permalinkOverride() {
		return $this->permalinkOverride;
	}

	public function noFollow() {
		return $this->noFollow;
	}

	public function profileLinks() {
		return $this->profileLinks;
	}

	/**
	 * Profile-only dynamic blocks may opt into a heading without changing the
	 * historic share-button block's no-heading output contract.
	 */
	public function showHeading() {
		return $this->showHeading;
	}

	public function buttonAppearance() {
		return $this->buttonAppearance;
	}

	public function browserUrlEnabled() {
		return $this->browserUrlEnabled;
	}

	public function isFloating() {
		return in_array( $this->placement, array( RenderPlacement::FLOATING_LEFT, RenderPlacement::FLOATING_RIGHT ), true );
	}

	/**
	 * Wrapper classes for the size, color, label and alignment choices of this placement.
	 */
	public function styleModifiers() {
		return $this->buttonStyle->modifiers( $this->isFloating() );
	}

	public function alignmentModifier() {
		return $this->buttonStyle->alignmentModifier();
	}

	/**
	 * Wrapper classes that only a left or right rail has.
	 */
	public function floatingModifiers() {
		return $this->isFloating()
			? FloatingStyle::modifiers( $this->autoHideEnabled, $this->mobileFloatingStyle, $this->floatingPosition )
			: array();
	}

	public function openInPopup() {
		return $this->openInPopup;
	}

	public function campaignName() {
		return $this->campaignName;
	}

	public function showLabels() {
		return $this->buttonStyle->showLabels() && ! $this->isFloating();
	}

	private function normalizeProfileUrl( $networkId, $url ) {
		if ( preg_match( '/[\r\n]/', $url ) ) {
			throw new InvalidArgumentException( 'Profile-link URLs cannot contain line breaks.' );
		}

		if ( 'mail' === $networkId ) {
			if ( 0 !== stripos( $url, 'mailto:' ) ) {
				throw new InvalidArgumentException( 'Email profile links must use mailto.' );
			}
			$address = substr( $url, 7 );
			if (
				false !== strpos( $address, '?' ) ||
				false !== strpos( $address, '#' ) ||
				preg_match( '/%(?:0a|0d)/i', $address )
			) {
				throw new InvalidArgumentException( 'Email profile links cannot contain headers.' );
			}
			$address = rawurldecode( $address );
			if ( false === filter_var( $address, FILTER_VALIDATE_EMAIL ) ) {
				throw new InvalidArgumentException( 'Email profile links require a valid address.' );
			}

			return 'mailto:' . $address;
		}

		if (
			false === filter_var( $url, FILTER_VALIDATE_URL ) ||
			0 !== stripos( $url, 'https://' )
		) {
			throw new InvalidArgumentException( 'Social profile links must use an absolute HTTPS URL.' );
		}

		return $url;
	}
}
