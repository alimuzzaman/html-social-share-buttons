<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;

/**
 * Builds the old browser payload from canonical icon-set and network metadata.
 */
final class IconSetPayloadBuilder {
	private $iconSets;
	private $networks;
	private $assets;

	public function __construct(
		IconSetRegistry $iconSets,
		NetworkRegistry $networks,
		IconSetAssetResolver $assets
	) {
		$this->iconSets = $iconSets;
		$this->networks = $networks;
		$this->assets = $assets;
	}

	public function settingsPayload( $selectedId = '' ) {
		$payload = array();
		foreach ( IconSetSelectionPolicy::choices( $this->iconSets, $selectedId ) as $iconSet ) {
			$payload[] = $this->settingsIconSet( $iconSet );
		}

		return $payload;
	}

	public function legacyObjectPayload( $id ) {
		$iconSet = $this->iconSets->get( $id );
		$icons = array();
		foreach ( $iconSet->iconFiles() as $networkId => $fileName ) {
			$icons[ $networkId ] = array(
				'id'    => $networkId,
				'name'  => BuilderLabels::wpBakeryNetwork( $networkId, $this->networks->get( $networkId )->label() ),
				'image' => $fileName,
				'url'   => '',
			);
		}

		return array(
			'id'              => $iconSet->id(),
			'name'            => BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() ),
			'types'           => $iconSet->shapes(),
			'icons'           => $icons,
			'stylesheet'      => $iconSet->stylesheet(),
			'preview_img'     => $iconSet->preview(),
			'stylesheet_url'  => $this->assets->stylesheetUrl( $iconSet ),
			'preview_img_url' => $this->assets->previewUrl( $iconSet ),
		);
	}

	/**
	 * The networks of an icon set. Those in $order come first, in that order.
	 */
	public function iconNames( $id, array $order = array() ) {
		$iconSet = $this->iconSets->get( $id );
		$names = array();
		foreach ( $this->networks->inOrder( $order ) as $network ) {
			if ( $iconSet->hasIcon( $network->id() ) ) {
				$names[ $network->id() ] = BuilderLabels::wpBakeryNetwork( $network->id(), $network->label() );
			}
		}

		return $names;
	}

	public function previewUrl( $id ) {
		return $this->assets->previewUrl( $this->iconSets->get( $id ) );
	}

	private function settingsIconSet( IconSet $iconSet ) {
		$icons = array();
		$shapes = $iconSet->shapes();
		$defaultShape = reset( $shapes );
		foreach ( array_keys( $iconSet->iconFiles() ) as $networkId ) {
			$previewUrls = array();
			foreach ( $shapes as $shape ) {
				$previewUrls[ $shape ] = esc_url_raw(
					$this->assets->iconUrl( $iconSet, $shape, $networkId )
				);
			}
			$icons[] = array(
				'id'           => $networkId,
				'name'         => BuilderLabels::wpBakeryNetwork( $networkId, $this->networks->get( $networkId )->label() ),
				'preview_url'  => $previewUrls[ $defaultShape ],
				'preview_urls' => $previewUrls,
			);
		}

		return array(
			'id'           => $iconSet->id(),
			'name'         => BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() ),
			'preview_img'  => esc_url_raw( $this->assets->previewUrl( $iconSet ) ),
			'preview_size' => $this->assets->previewSize( $iconSet ),
			'types'        => $shapes,
			'icons'        => $icons,
		);
	}
}
