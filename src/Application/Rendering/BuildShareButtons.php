<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Application\Rendering;

use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderRequest;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderResult;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ResolvedButton;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ResolvedProfileLink;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\CampaignTags;

final class BuildShareButtons {
	private $networks;
	private $iconSets;
	private $urlResolver;

	public function __construct(
		NetworkRegistry $networks,
		IconSetRegistry $iconSets,
		ShareUrlResolver $urlResolver
	) {
		$this->networks = $networks;
		$this->iconSets = $iconSets;
		$this->urlResolver = $urlResolver;
	}

	/**
	 * What a request prints, before any address is made: the icon set, its shape, the networks of the
	 * share buttons and those of the profile links.
	 *
	 * @return array `iconSet`, `shape`, `networks` and `profiles`.
	 */
	public function select( RenderRequest $request ) {
		$iconSetId = $this->iconSets->has( $request->iconSetId() )
			? $request->iconSetId()
			: 'default';
		$iconSet = $this->iconSets->get( $iconSetId );
		$networks = array();
		$profiles = array();

		foreach ( $request->networkIds() as $networkId ) {
			if ( $this->networks->has( $networkId ) && $iconSet->hasIcon( $networkId ) ) {
				$networks[] = $this->networks->get( $networkId );
			}
		}
		$links = $request->profileLinks();
		$linkNetworks = array_intersect_key( $this->networks->forProfileLinks(), $links );
		if ( $request->profileLinksInOrder() ) {
			$linkNetworks = array_replace( array_intersect_key( $links, $linkNetworks ), $linkNetworks );
		}
		foreach ( $linkNetworks as $network ) {
			if ( $iconSet->hasProfileIcon( $network ) ) {
				$profiles[] = $network;
			}
		}

		return array(
			'iconSet'  => $iconSet,
			'shape'    => in_array( $request->shape(), $iconSet->shapes(), true ) ? $request->shape() : $iconSet->shapes()[0],
			'networks' => $networks,
			'profiles' => $profiles,
		);
	}

	public function build( RenderRequest $request, ShareContext $context ) {
		$selection = $this->select( $request );
		$iconSet = $selection['iconSet'];
		$overrides = $request->templateOverrides();
		$buttons = array();
		$profileLinks = array();

		foreach ( $selection['networks'] as $network ) {
			$networkId = $network->id();
			$templateOverride = isset( $overrides[ $networkId ] ) ? $overrides[ $networkId ] : '';
			$resolved = $this->resolveButton(
				$network,
				$context,
				$templateOverride,
				$request->permalinkOverride(),
				$request->browserUrlEnabled(),
				$request->campaignName()
			);
			$buttons[] = new ResolvedButton(
				$network,
				$resolved['url'],
				$iconSet->iconFile( $networkId ),
				$resolved['descriptor'],
				$context->title()
			);
		}

		foreach ( $selection['profiles'] as $network ) {
			$profileLinks[] = new ResolvedProfileLink(
				$network,
				$request->profileLinks()[ $network->id() ],
				$iconSet->iconFile( $network->id() )
			);
		}

		$relTokens = array( 'noopener', 'noreferrer' );
		if ( $request->noFollow() ) {
			array_unshift( $relTokens, 'nofollow' );
		}

		return new RenderResult(
			$iconSet,
			$selection['shape'],
			$request->placement(),
			$request->heading(),
			$relTokens,
			$buttons,
			$profileLinks
		);
	}

	private function browserUrlDescriptor( $network, ShareContext $context, $templateOverride, $campaignName ) {
		if ( $network->isPrintAction() ) {
			return array();
		}
		if ( method_exists( $this->urlResolver, 'browserUrlDescriptor' ) ) {
			return $this->urlResolver->browserUrlDescriptor( $network, $context, $templateOverride, $campaignName );
		}

		$template = is_string( $templateOverride ) && '' !== trim( $templateOverride )
			? $templateOverride
			: $network->defaultShareTemplate();
		$descriptor = $network->isPageAction()
			? ResolveShareUrl::copyDescriptor()
			: array(
				'permalink_slot' => '%%permalink%%',
				'template'       => $context->fill( $template ),
			);
		$tags = CampaignTags::forNetwork( $network, $campaignName, $template );

		return null === $tags ? $descriptor : $descriptor + array( 'tags' => $tags );
	}

	private function resolveButton( $network, ShareContext $context, $templateOverride, $permalinkOverride, $browserUrlEnabled, $campaignName ) {
		if ( $browserUrlEnabled && method_exists( $this->urlResolver, 'resolveWithBrowserDescriptor' ) ) {
			$resolved = $this->urlResolver->resolveWithBrowserDescriptor(
				$network,
				$context,
				$templateOverride,
				$permalinkOverride,
				$campaignName
			);
			if ( is_array( $resolved ) && isset( $resolved['url'] ) ) {
				return array(
					'url'        => $resolved['url'],
					'descriptor' => isset( $resolved['descriptor'] ) ? $resolved['descriptor'] : array(),
				);
			}
		}

		$url = $this->urlResolver->resolve(
			$network,
			$context,
			$templateOverride,
			$permalinkOverride,
			$campaignName
		);

		return array(
			'url'        => $url,
			'descriptor' => $browserUrlEnabled ? $this->browserUrlDescriptor( $network, $context, $templateOverride, $campaignName ) : array(),
		);
	}
}
