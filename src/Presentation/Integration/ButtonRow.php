<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\AssetCollector;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;

/**
 * One row of buttons with the icon set, shape and style that a block, a shortcode or a page builder
 * element chose.
 */
abstract class ButtonRow {
	private $renderer;
	private $settings;
	private $iconSets;
	private $assets;

	public function __construct(
		RenderFacade $renderer,
		SettingsRepository $settings,
		IconSetRegistry $iconSets,
		AssetCollector $assets
	) {
		$this->renderer = $renderer;
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->assets = $assets;
	}

	protected function settings() {
		return $this->settings->load();
	}

	/**
	 * Empty when no button shows, so nothing stands around an empty row.
	 */
	protected function row( array $options, array $choices, $className, $contextPostId ) {
		$iconSetId = $this->key( $choices, 'iconset', 'inherit' );
		$iconSetId = 'inherit' === $iconSetId ? $this->settings()->iconSetId() : $iconSetId;
		$outcome = $this->renderer->render(
			$options + array(
				'iconset'      => $this->iconSets->has( $iconSetId ) ? $iconSetId : 'default',
				'iconset_type' => $this->key( $choices, 'iconset_type', 'square' ),
				'class'        => $className,
			) + ButtonStyle::choicesIn( $choices ),
			$contextPostId
		);
		if ( array() === $outcome->printedIcons() ) {
			return '';
		}
		$this->assets->collect( $outcome );

		return $outcome->html();
	}

	protected function line( array $source, $name ) {
		return sanitize_text_field( isset( $source[ $name ] ) ? $source[ $name ] : '' );
	}

	private function key( array $source, $name, $fallback ) {
		return sanitize_key( isset( $source[ $name ] ) && is_scalar( $source[ $name ] ) ? (string) $source[ $name ] : $fallback );
	}
}
