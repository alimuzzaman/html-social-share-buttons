<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Elementor;

use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\AssetCollector;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ShareQuote;

final class ElementorRegistrar {
	/* Styles without a file. WordPress prints the stylesheets they need instead. */
	const SITE_ICON_SET_STYLE   = 'hssb-site-icon-set';
	const SITE_APPEARANCE_STYLE = 'hssb-site-appearance';
	/* One line of CSS for a quote in its element, or nothing. The theme of the moment decides. */
	const QUOTE_STYLE = 'hssb-quote-element';

	private $renderer;
	private $settings;
	private $iconSets;
	private $networks;
	private $assets;
	private $assetResolver;
	private $config;

	public function __construct(
		RenderFacade $renderer,
		SettingsRepository $settings,
		IconSetRegistry $iconSets,
		NetworkRegistry $networks,
		AssetCollector $assets,
		IconSetAssetResolver $assetResolver,
		PluginConfig $config
	) {
		$this->renderer = $renderer;
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->networks = $networks;
		$this->assets = $assets;
		$this->assetResolver = $assetResolver;
		$this->config = $config;
	}

	public function registerHooks() {
		add_action( $this->config->elementorHook(), array( $this, 'registerWidget' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueueEditorAssets' ) );
		add_action( 'elementor/preview/init', array( $this, 'enqueuePreviewStyles' ) );
	}

	/**
	 * The page inside the editor gets its elements after it has loaded. WordPress adds the look that a
	 * block theme gives to quotes only when it knows of a quote before that.
	 */
	public function enqueuePreviewStyles() {
		ShareQuote::enqueueStyles();
	}

	public function enqueueEditorAssets() {
		$assetPath = $this->config->paths()->directory() . 'build/vc-scripts.asset.php';
		$asset = file_exists( $assetPath ) ? require $assetPath : array();
		$version = isset( $asset['version'] ) ? $asset['version'] : $this->config->version();
		wp_enqueue_script(
			$this->config->adminElementorScriptHandle(),
			plugins_url( 'build/vc-scripts.js', $this->config->paths()->file() ),
			array( 'jquery', 'elementor-editor' ),
			$version,
			true
		);
		wp_localize_script(
			$this->config->adminElementorScriptHandle(),
			$this->config->adminWpBakeryObject(),
			array(
				'nonce'           => wp_create_nonce( $this->config->adminNonceAction() ),
				'elementorWidget' => $this->config->elementorWidgetName(),
				'legacyIconsets'  => array(
					'default' => __( 'Default (legacy)', 'html-social-share-buttons' ),
				),
			)
		);
	}

	public function registerWidget( $widgetsManager ) {
		if ( ! class_exists( '\\Elementor\\Widget_Base' ) || ! is_object( $widgetsManager ) ) {
			return;
		}
		$this->registerStyles();
		ElementorElement::configureDependencies(
			$this->renderer,
			$this->settings,
			$this->iconSets,
			$this->networks,
			$this->assets,
			$this->config
		);
		$method = method_exists( $widgetsManager, 'register' ) ? 'register' : 'register_widget_type';
		if ( ! method_exists( $widgetsManager, $method ) ) {
			return;
		}
		foreach ( array( new ElementorShareWidget(), new ElementorShareQuote(), new ElementorProfileLinks() ) as $widget ) {
			$widgetsManager->{$method}( $widget );
		}
	}

	/** Historical bridge entry point. */
	public function register( $widgetsManager ) {
		return $this->registerWidget( $widgetsManager );
	}

	private function registerStyles() {
		foreach ( $this->iconSets->all() as $iconSet ) {
			wp_register_style(
				'social-share-' . sanitize_key( $iconSet->id() ),
				$this->assetResolver->stylesheetUrl( $iconSet ),
				array(),
				$this->config->version()
			);
		}
		wp_register_style(
			$this->config->buttonAppearanceStyleHandle(),
			$this->config->buttonAppearanceStyleUrl(),
			array(),
			$this->config->version()
		);
		wp_register_style(
			'social-share-hssb-native-share',
			$this->config->nativeShareStylesheet(),
			array(),
			$this->config->version()
		);

		$settings = $this->settings->load();
		$iconSetId = $this->iconSets->has( $settings->iconSetId() ) ? $settings->iconSetId() : 'default';
		wp_register_style(
			self::SITE_ICON_SET_STYLE,
			false,
			array( 'social-share-' . sanitize_key( $iconSetId ) ),
			$this->config->version()
		);
		wp_register_style(
			self::SITE_APPEARANCE_STYLE,
			false,
			$settings->needsAppearanceStylesheet() ? array( $this->config->buttonAppearanceStyleHandle() ) : array(),
			$this->config->version()
		);
		$this->registerQuoteStyle();
	}

	/**
	 * A browser moves a quote in on both sides, and Elementor has no field that takes this away. In a
	 * classic theme it can be all that marks a quote, so there it stays.
	 *
	 * This is no style of a control. Elementor keeps those in a file, and its older versions keep the file
	 * when the theme changes.
	 */
	private function registerQuoteStyle() {
		$isNew = wp_register_style( self::QUOTE_STYLE, false, array(), $this->config->version() );
		if ( $isNew && function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			wp_add_inline_style(
				self::QUOTE_STYLE,
				'.elementor-widget-' . $this->config->elementorShareQuoteName() . ' .' . ShareQuote::CSS_CLASS
					. '>blockquote{margin-top:0;margin-left:0;margin-right:0}'
			);
		}
	}
}
