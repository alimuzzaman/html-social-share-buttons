<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend;

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Frontend\FrontendFeatureRegistry;

/**
 * Collects the assets used by rendered button groups during one request.
 *
 * Rendering can happen from the content filter, a shortcode, or a builder
 * integration before the footer is reached.  Keeping this state in a small
 * request-scoped object lets the frontend controller emit each stylesheet and
 * background rule once without coupling the renderer to WordPress output.
 */
final class AssetCollector {
	private $stylesheets = array();
	private $printedIcons = array();
	private $styledRules = array();
	private $iconStyleCount = 0;
	private $fallbackStylesheet;
	private $version;
	private $buttonAppearanceStyleHandle;
	private $frontendScriptUrl;
	private $frontendScriptHandle;
	private $featureScripts;
	private $requiresFrontendJs = false;
	private $frontendFeatures = array();

	/**
	 * @param array $featureScripts Frontend feature ID => array( handle, url )
	 *                              for features other than browser URL.
	 */
	public function __construct( $fallbackStylesheet, $version = '4.0.5', $buttonAppearanceStyleHandle = 'hssb-button-appearance', $frontendScriptUrl = '', $frontendScriptHandle = 'hssb-browser-url', array $featureScripts = array() ) {
		$this->fallbackStylesheet = (string) $fallbackStylesheet;
		$this->version = (string) $version;
		$this->buttonAppearanceStyleHandle = (string) $buttonAppearanceStyleHandle;
		$this->frontendScriptUrl = (string) $frontendScriptUrl;
		$this->frontendScriptHandle = (string) $frontendScriptHandle;
		$this->featureScripts = $featureScripts;
	}

	/**
	 * @param object $outcome A render outcome exposing stylesheets() and printedIcons().
	 */
	public function collect( $outcome ) {
		if ( ! is_object( $outcome ) ) {
			return;
		}

		if ( method_exists( $outcome, 'stylesheets' ) ) {
			foreach ( (array) $outcome->stylesheets() as $id => $stylesheet ) {
				$id = sanitize_key( (string) $id );
				if ( '' !== $id && is_scalar( $stylesheet ) ) {
					$this->stylesheets[ $id ] = (string) $stylesheet;
				}
			}
		}

		if ( method_exists( $outcome, 'printedIcons' ) ) {
			foreach ( (array) $outcome->printedIcons() as $key => $icon ) {
				if ( is_array( $icon ) ) {
					$this->printedIcons[ (string) $key ] = $icon;
				}
			}
		}

		if ( method_exists( $outcome, 'requiresFrontendJs' ) && $outcome->requiresFrontendJs() ) {
			$this->requiresFrontendJs = true;
		}
		if ( method_exists( $outcome, 'frontendFeatures' ) ) {
			foreach ( (array) $outcome->frontendFeatures() as $featureId ) {
				$featureId = (string) $featureId;
				if ( FrontendFeatureRegistry::requiresFrontendJs( $featureId ) ) {
					$this->frontendFeatures[ $featureId ] = $featureId;
				}
			}
		}
	}

	/**
	 * Create isolated collection state for a public object that historically
	 * owned its own render session. Normal controller rendering continues to
	 * use this request-scoped instance.
	 */
	public function fresh() {
		return new self( $this->fallbackStylesheet, $this->version, $this->buttonAppearanceStyleHandle, $this->frontendScriptUrl, $this->frontendScriptHandle, $this->featureScripts );
	}

	public function hasCollectedAssets() {
		return ! empty( $this->stylesheets )
			|| ! empty( $this->printedIcons )
			|| $this->requiresFrontendJs
			|| ! empty( $this->frontendFeatures );
	}

	public function enqueueStyles() {
		$stylesheets = $this->stylesheets;
		if ( empty( $stylesheets ) && '' !== $this->fallbackStylesheet ) {
			$stylesheets = array( 'default' => $this->fallbackStylesheet );
		}

		// Keep core and native-share overrides after every pack, including packs collected later.
		foreach ( array( $this->buttonAppearanceStyleHandle, 'hssb-native-share' ) as $trailingId ) {
			if ( isset( $stylesheets[ $trailingId ] ) ) {
				$trailingStylesheet = $stylesheets[ $trailingId ];
				unset( $stylesheets[ $trailingId ] );
				$stylesheets[ $trailingId ] = $trailingStylesheet;
			}
		}

		foreach ( $stylesheets as $id => $stylesheet ) {
			$handle = $this->buttonAppearanceStyleHandle === $id
				? $this->buttonAppearanceStyleHandle
				: 'social-share-' . sanitize_key( $id );
			wp_enqueue_style(
				$handle,
				(string) $stylesheet,
				array(),
				$this->version
			);
		}
	}

	public function enqueueScripts() {
		if ( ! $this->requiresFrontendJs ) {
			return;
		}

		foreach ( $this->scriptsToEnqueue() as $script ) {
			wp_enqueue_script( $script[0], $script[1], array(), $this->version, true );
		}
	}

	/**
	 * One script per collected feature. An outcome that reports frontend JS
	 * without naming a feature keeps the historical browser-URL script.
	 */
	private function scriptsToEnqueue() {
		$scripts = array();
		$features = empty( $this->frontendFeatures )
			? array( FrontendFeatureRegistry::BROWSER_URL )
			: array_values( $this->frontendFeatures );
		foreach ( $features as $featureId ) {
			if ( FrontendFeatureRegistry::BROWSER_URL === $featureId ) {
				$script = array( $this->frontendScriptHandle, $this->frontendScriptUrl );
			} elseif ( isset( $this->featureScripts[ $featureId ] ) && is_array( $this->featureScripts[ $featureId ] ) ) {
				$script = array_values( $this->featureScripts[ $featureId ] );
			} else {
				continue;
			}
			if ( isset( $script[0], $script[1] ) && '' !== (string) $script[0] && '' !== (string) $script[1] ) {
				$scripts[] = array( (string) $script[0], (string) $script[1] );
			}
		}

		return $scripts;
	}

	/**
	 * The icons are background pictures, and their rules have no stylesheet. As a style of WordPress
	 * they stand beside the stylesheets: in the head when the page was rendered before it, or moved
	 * there from the footer by WordPress 6.9 and later. WordPress prints a style once, so rules that
	 * are new after the head get another one. An add-on can still change a network by then.
	 *
	 * @param array[] $expected Icons that the page prints later, in the form of printedIcons().
	 */
	public function enqueueIconStyles( $autoHideEnabled, array $expected = array() ) {
		$rules = array_diff( $this->iconRules( $this->printedIcons + $expected ), $this->styledRules );
		$css = implode( '', $rules );
		if ( 0 === $this->iconStyleCount ) {
			$css .= $this->floatingRules( $autoHideEnabled ) . $this->printRules();
		}
		if ( '' === $css ) {
			return;
		}

		++$this->iconStyleCount;
		$handle = 1 === $this->iconStyleCount ? 'hssb-icons' : 'hssb-icons-' . $this->iconStyleCount;
		wp_register_style( $handle, false, array(), $this->version );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, $css );
		$this->styledRules = array_merge( $this->styledRules, $rules );
	}

	/**
	 * All rules collected so far, for a preview that WordPress prints no styles for.
	 */
	public function inlineIconStyles( $autoHideEnabled ) {
		$css = implode( '', $this->iconRules( $this->printedIcons ) ) . $this->floatingRules( $autoHideEnabled );

		return '' === $css ? '' : '<style>' . $css . '</style>';
	}

	private function iconRules( array $icons ) {
		$rules = array();
		foreach ( $icons as $iconSet ) {
			$iconSetId = isset( $iconSet['iconset_id'] ) ? $iconSet['iconset_id'] : '';
			$iconSetType = isset( $iconSet['iconset_type'] ) ? $iconSet['iconset_type'] : '';
			$iconSetUrl = isset( $iconSet['iconset_url'] ) ? $iconSet['iconset_url'] : '';
			$className = isset( $iconSet['class'] ) ? $iconSet['class'] : '';
			$image = isset( $iconSet['image'] ) ? $iconSet['image'] : '';

			if ( '' === $iconSetId || '' === $iconSetType || '' === $className || '' === $image ) {
				continue;
			}

			$rules[] = '.zmshbt.' . esc_attr( $iconSetId ) . '.' . esc_attr( $iconSetType ) .
				' .' . esc_attr( $className ) . " {background-image:url('" .
				esc_url( $iconSetUrl . $iconSetType . '/' . $image ) . "');}";
		}

		return $rules;
	}

	private function floatingRules( $autoHideEnabled ) {
		return $autoHideEnabled ? '' : '.zmshbt.left{left:0 !important;}.zmshbt.right{right:0 !important;}';
	}

	/**
	 * Nobody can use a button on paper, and browsers leave out background pictures there. The
	 * page would show a title above an empty line.
	 */
	private function printRules() {
		return '@media print{.zmshbt[class],.hssb-heading,.widget_' . PluginConfig::WIDGET_ID_BASE . '{display:none!important}}';
	}

	/**
	 * Keep the long-lived public compatibility object byte-compatible without
	 * imposing its historical whitespace on the canonical frontend response.
	 */
	public function historicalInlineIconStyles( $autoHideEnabled ) {
		if ( empty( $this->printedIcons ) ) {
			return '';
		}

		$css = '<style>';
		foreach ( $this->printedIcons as $iconSet ) {
			$iconSetId = isset( $iconSet['iconset_id'] ) ? $iconSet['iconset_id'] : '';
			$iconSetType = isset( $iconSet['iconset_type'] ) ? $iconSet['iconset_type'] : '';
			$iconSetUrl = isset( $iconSet['iconset_url'] ) ? $iconSet['iconset_url'] : '';
			$className = isset( $iconSet['class'] ) ? $iconSet['class'] : '';
			$image = isset( $iconSet['image'] ) ? $iconSet['image'] : '';

			if ( '' === $iconSetId || '' === $iconSetType || '' === $className || '' === $image ) {
				continue;
			}

			$css .= "\n\t\t\t.zmshbt." . esc_attr( $iconSetId ) . '.' . esc_attr( $iconSetType ) .
				' .' . esc_attr( $className ) . " {\n\t\t\t\t\tbackground-image:url('" .
				esc_url( $iconSetUrl . $iconSetType . '/' . $image ) . "');\n\t\t\t}\n\t\t\t";
		}
		if ( ! $autoHideEnabled ) {
			$css .= "\n\t\t\t\t.zmshbt.left{\n\t\t\t\t\tleft: 0 !important;\n\t\t\t\t}\n\t\t\t\t.zmshbt.right {\n\t\t\t\t\tright: 0 !important;\n\t\t\t\t}\n\t\t\t";
		}

		return $css . '</style>';
	}

	public function stylesheets() {
		return $this->stylesheets;
	}

	public function printedIcons() {
		return $this->printedIcons;
	}
}
