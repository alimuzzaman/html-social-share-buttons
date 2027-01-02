<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Shortcode;

use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\CssClasses;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\AssetCollector;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ProfileLinks;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ShareQuote;

/**
 * The shortcodes: the historical one for share buttons, the share quote and the profile links.
 *
 * The legacy global callback is intentionally a small bridge to this class.
 */
final class ShortcodeController {
	private $renderer;
	private $settings;
	private $iconSets;
	private $assets;
	private $config;
	private $networks;
	private $shareQuote;
	private $profileLinks;

	public function __construct(
		RenderFacade $renderer,
		SettingsRepository $settings,
		IconSetRegistry $iconSets,
		AssetCollector $assets,
		PluginConfig $config,
		NetworkRegistry $networks
	) {
		$this->renderer = $renderer;
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->assets = $assets;
		$this->config = $config;
		$this->networks = $networks;
		$this->shareQuote = new ShareQuote( $renderer, $settings, $iconSets, $assets );
		$this->profileLinks = new ProfileLinks( $renderer, $settings, $iconSets, $assets );
	}

	public function registerHooks() {
		if ( function_exists( 'add_shortcode' ) ) {
			foreach ( $this->config->shortcodeAliases() as $shortcode ) {
				add_shortcode( $shortcode, array( $this, 'render' ) );
			}
			add_shortcode( $this->config->shareQuoteShortcode(), array( $this, 'renderShareQuote' ) );
			add_shortcode( $this->config->profileLinksShortcode(), array( $this, 'renderProfileLinks' ) );
		}
	}

	public function register() {
		$this->registerHooks();
	}

	/**
	 * Preserve the historical shortcode attributes while forwarding a normalized
	 * request directly to the canonical renderer.
	 */
	public function render( $attributes = array(), $content = null, $tag = '' ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		// WPBakery saves its element under this name, and never under the longer one.
		if ( $this->config->shortcode() === $tag ) {
			$attributes = $this->written( $attributes );
		}
		$defaults = array(
			'title'              => '',
			'iconset'            => 'default',
			'url'                => '',
			'icons'              => array(
				'facebook'  => 'on',
				'x'         => 'on',
				'linkedin'  => 'on',
				'pinterest' => 'on',
				'mail'      => 'on',
			),
			'iconset_type'       => 'square',
			'class'              => 'in_shortcode',
			'profile_links_mode' => 'inherit',
		) + array_fill_keys( array_keys( ButtonStyle::CHOICES ), 'inherit' );
		$shortcode = in_array( $tag, $this->config->shortcodeAliases(), true )
			? $tag
			: $this->config->shortcode();
		$attributes = function_exists( 'shortcode_atts' )
			? shortcode_atts( $defaults, $attributes, $shortcode )
			: array_merge( $defaults, $attributes );

		$options = array(
			'title'              => $this->text( $attributes['title'], '' ),
			'iconset'            => $this->iconSet( $attributes['iconset'], 'default' ),
			'url'                => $this->url( $attributes['url'] ),
			'icons'              => $this->icons( $attributes['icons'] ),
			'iconset_type'       => $this->key( $attributes['iconset_type'], 'square' ),
			'class'              => $this->className( $attributes['class'], 'in_shortcode' ),
			'profile_links_mode' => $this->profileLinksMode( $attributes['profile_links_mode'] ),
			/* Existing shortcode calls inherited these links from the runtime settings. */
			'profile_links'      => $this->settings->load()->profileLinks(),
		) + ButtonStyle::choicesIn( $attributes );

		$outcome = $this->renderer->render( $options );
		$this->assets->collect( $outcome );

		return $outcome->html();
	}

	/**
	 * A quote with buttons that share its text, which stands between the tags.
	 */
	public function renderShareQuote( $attributes = array(), $content = null ) {
		$attributes = shortcode_atts(
			array(
				'citation' => '',
				'icons'    => ShareQuote::DEFAULT_NETWORKS,
			) + $this->rowDefaults(),
			$this->written( $attributes ),
			$this->config->shareQuoteShortcode()
		);
		$attributes['icons'] = $this->icons( $attributes['icons'] );
		$attributes['quote'] = $this->textWithLines( do_shortcode( (string) $content ) );

		return $this->shareQuote->render( $attributes, 'in_shortcode' );
	}

	/**
	 * `links` names the links and gives their order. The address of a link stands in an attribute with
	 * the name of its network, or else in the plugin settings. Without `links` only the links with an
	 * address of their own show, and without such an address all links in the settings.
	 */
	public function renderProfileLinks( $attributes = array() ) {
		$written = $this->written( $attributes );
		$choices = array(
			'title' => '',
			'links' => '',
		) + array_diff_key( $this->rowDefaults(), array( 'labels' => '' ) );
		$networks = array_fill_keys( array_keys( $this->networks->forProfileLinks() ), '' ) + array( 'twitter' => '' );
		// An add-on can name a network like a choice. Such a link has the address in the settings.
		$networks = array_diff_key( $networks, $choices );
		$attributes = shortcode_atts( $choices + $networks, $written, $this->config->profileLinksShortcode() );

		$addresses = array();
		foreach ( array_filter( array_intersect_key( array_replace( $written, $attributes ), $networks ) ) as $name => $address ) {
			$addresses[ 'twitter' === $name ? 'x' : $name ] = $address;
		}
		$named = array_fill_keys( array_keys( $this->icons( $attributes['links'] ) ), '' );
		$chosen = $named ? array_replace( $named, array_intersect_key( $addresses, $named ) ) : $addresses;

		return $this->profileLinks->renderChosen( $chosen, $attributes, 'in_shortcode' );
	}

	/**
	 * Public builder helper retained for existing Elementor/WPBakery bridges.
	 */
	public function resolveBuilderIconSet( $iconSet = 'inherit' ) {
		$iconSet = $this->key( $iconSet, 'inherit' );
		if ( 'inherit' !== $iconSet ) {
			return $this->iconSets->has( $iconSet ) ? $iconSet : 'default';
		}

		$settings = $this->settings->load();
		$inherited = $settings->iconSetId();

		return $this->iconSets->has( $inherited ) ? $inherited : 'default';
	}

	/**
	 * Public builder helper retained for existing integrations.
	 */
	public function builderIconSetOptions() {
		$options = array(
			'inherit' => __( 'Inherit from plugin settings', 'html-social-share-buttons' ),
		);
		$selectedId = $this->settings->load()->iconSetId();
		foreach ( IconSetSelectionPolicy::choices( $this->iconSets, $selectedId ) as $iconSet ) {
			$options[ $iconSet->id() ] = BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() );
		}

		return $options;
	}

	/**
	 * WPBakery stores quotation marks and square brackets in an attribute as marks of its own. It turns
	 * them back only for its own shortcodes.
	 */
	private function written( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		foreach ( $attributes as $name => $value ) {
			if ( is_string( $value ) ) {
				$attributes[ $name ] = str_replace( array( '`{`', '`}`', '``' ), array( '[', ']', '"' ), $value );
			}
		}

		return $attributes;
	}

	private function rowDefaults() {
		return array(
			'iconset'      => 'inherit',
			'iconset_type' => 'square',
		) + array_fill_keys( array_keys( ButtonStyle::CHOICES ), 'inherit' );
	}

	/**
	 * WordPress turns the lines and paragraphs between the tags into HTML before a shortcode sees them.
	 */
	private function textWithLines( $html ) {
		return preg_replace( array( '#<br\b[^>]*>\s*#i', '#</p>\s*#i' ), array( "\n", "\n\n" ), $html );
	}

	private function icons( $icons ) {
		if ( ! is_array( $icons ) ) {
			$icons = explode( ',', (string) $icons );
		}

		$isList = ! empty( $icons ) && array_keys( $icons ) === range( 0, count( $icons ) - 1 );
		$icons = $isList ? $icons : array_keys( $icons );
		$normalized = array();
		foreach ( $icons as $icon ) {
			if ( ! is_scalar( $icon ) ) {
				continue;
			}
			$icon = $this->key( $icon, '' );
			$icon = 'twitter' === $icon ? 'x' : $icon;
			if ( '' !== $icon ) {
				$normalized[ $icon ] = 'on';
			}
		}

		return $normalized;
	}

	private function url( $value ) {
		$value = trim( $this->scalar( $value, '' ) );
		if ( '' === $value || '%%permalink%%' === $value ) {
			return '';
		}

		return function_exists( 'esc_url_raw' ) ? esc_url_raw( $value ) : $value;
	}

	private function text( $value, $fallback ) {
		$value = $this->scalar( $value, $fallback );

		return function_exists( 'sanitize_text_field' ) ? sanitize_text_field( $value ) : $value;
	}

	private function iconSet( $value, $fallback ) {
		$value = $this->key( $value, $fallback );

		return 'inherit' === $value ? $this->resolveBuilderIconSet( $value ) : $value;
	}

	private function className( $value, $fallback ) {
		return CssClasses::clean( $this->scalar( $value, $fallback ) );
	}

	private function profileLinksMode( $value ) {
		$value = strtolower( $this->scalar( $value, 'inherit' ) );

		return in_array( $value, array( 'inherit', 'none', 'custom' ), true ) ? $value : 'inherit';
	}

	private function key( $value, $fallback ) {
		$value = $this->scalar( $value, $fallback );

		return function_exists( 'sanitize_key' ) ? sanitize_key( $value ) : strtolower( $value );
	}

	private function scalar( $value, $fallback ) {
		return is_scalar( $value ) ? (string) $value : (string) $fallback;
	}
}
