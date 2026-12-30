<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\WpBakery;

use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\AssetCollector;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ShareQuote;

/**
 * Registers the existing WPBakery element and normalizes its historic
 * established shortcode attributes without depending on a callback. The two
 * newer elements write the shortcodes for a share quote and for profile links.
 */
final class WpBakeryRegistrar {
	private $renderer;
	private $settings;
	private $iconSets;
	private $networks;
	private $assets;
	private $config;

	public function __construct(
		RenderFacade $renderer,
		SettingsRepository $settings,
		IconSetRegistry $iconSets,
		NetworkRegistry $networks,
		AssetCollector $assets,
		PluginConfig $config
	) {
		$this->renderer = $renderer;
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->networks = $networks;
		$this->assets = $assets;
		$this->config = $config;
	}

	public function registerHooks() {
		add_action( $this->config->wpBakeryHook(), array( $this, 'registerElement' ) );
	}

	public function registerElement() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		$currentIconSet = $this->currentIconSet();
		$params = array(
			array(
				'type'        => 'textfield',
				'holder'      => 'div',
				'class'       => '',
				'heading'     => __( 'Title', 'html-social-share-buttons' ),
				'param_name'  => 'title',
				'value'       => __( 'Share this page', 'html-social-share-buttons' ),
				'description' => __( 'Add social share button', 'html-social-share-buttons' ),
			),
			array(
				'type'        => 'dropdown',
				'holder'      => 'div',
				'class'       => '',
				'heading'     => __( 'Iconset', 'html-social-share-buttons' ),
				'param_name'  => 'iconset',
				'value'       => $this->iconSetChoices(),
				'description' => __( 'Select iconset to use', 'html-social-share-buttons' ),
			),
			array(
				'type'        => 'dropdown',
				'holder'      => 'div',
				'class'       => '',
				'heading'     => __( 'Iconset type', 'html-social-share-buttons' ),
				'param_name'  => 'iconset_type',
				'value'       => $currentIconSet->shapes(),
				'description' => __( 'Select iconset type', 'html-social-share-buttons' ),
			),
			array(
				'type'        => 'checkbox',
				'holder'      => 'div',
				'class'       => '',
				'heading'     => __( 'Icons', 'html-social-share-buttons' ),
				'param_name'  => 'icons',
				'value'       => $this->networkChoices( $currentIconSet->id() ),
				'description' => __( 'Select icons. Copy link, Print and Native share add frontend JavaScript.', 'html-social-share-buttons' ),
			),
			array(
				'type'        => 'dropdown',
				'holder'      => 'div',
				'class'       => '',
				'heading'     => __( 'Profile links', 'html-social-share-buttons' ),
				'param_name'  => 'profile_links_mode',
				'value'       => array(
					__( 'Show configured profile links', 'html-social-share-buttons' ) => 'inherit',
					__( 'Hide profile links in this element', 'html-social-share-buttons' ) => 'none',
				),
				'std'         => 'inherit',
				'description' => __( 'Choose whether this element displays globally configured profile links.', 'html-social-share-buttons' ),
			),
		);
		vc_map(
			array(
				'name'        => __( 'Html Social Share', 'html-social-share-buttons' ),
				'description' => __( 'Html Social Share', 'html-social-share-buttons' ),
				'base'        => $this->config->wpBakeryBase(),
				'class'       => $this->config->wpBakeryClass(),
				'controls'    => 'full',
				'category'    => __( 'Content', 'html-social-share-buttons' ),
				'params'      => array_merge( $params, $this->styleParams( BuilderLabels::styleFields() ) ),
			)
		);
		vc_map( $this->shareQuoteElement() );
		vc_map( $this->profileLinksElement() );
	}

	/**
	 * WPBakery leaves a default value out of a saved element. So a default is that of the shortcode, or
	 * the field has `save_always`.
	 */
	private function shareQuoteElement() {
		$networks = array();
		foreach ( $this->networks->inOrder( array_keys( $this->settings->load()->networkStates() ) ) as $network ) {
			if ( ! in_array( $network->id(), ShareQuote::NETWORKS_WITHOUT_TEXT, true ) ) {
				$networks[ BuilderLabels::wpBakeryNetwork( $network->id(), $network->label() ) ] = $network->id();
			}
		}

		return array(
			'name'        => __( 'HTML Share Quote', 'html-social-share-buttons' ),
			'description' => __( 'A quote that readers can share', 'html-social-share-buttons' ),
			'base'        => $this->config->shareQuoteShortcode(),
			'controls'    => 'full',
			'category'    => __( 'Content', 'html-social-share-buttons' ),
			'params'      => array_merge(
				array(
					// WPBakery puts the text of this type between the tags of the shortcode.
					array(
						'type'        => 'textarea_html',
						'holder'      => 'div',
						'heading'     => __( 'Quote', 'html-social-share-buttons' ),
						'param_name'  => 'content',
						'value'       => '<p>' . __( 'Write the quote…', 'html-social-share-buttons' ) . '</p>',
						'description' => __( 'The quote shows without formatting such as bold text.', 'html-social-share-buttons' ),
					),
					array(
						'type'       => 'textfield',
						'heading'    => __( 'Quote source', 'html-social-share-buttons' ),
						'param_name' => 'citation',
					),
					array(
						'type'        => 'checkbox',
						'heading'     => __( 'Networks', 'html-social-share-buttons' ),
						'param_name'  => 'icons',
						'value'       => $networks,
						'std'         => implode( ',', ShareQuote::DEFAULT_NETWORKS ),
						'save_always' => true,
						'description' => __( 'Without a network the quote shows no buttons. Native share adds frontend JavaScript.', 'html-social-share-buttons' ),
					),
				),
				$this->iconSetParams(),
				$this->styleParams( BuilderLabels::styleFields() )
			),
		);
	}

	private function profileLinksElement() {
		$labels = array();
		foreach ( $this->networks->forProfileLinks() as $networkId => $network ) {
			$labels[ $networkId ] = BuilderLabels::network( $networkId, $network->label() );
		}
		$params = array_merge(
			array(
				array(
					'type'        => 'textfield',
					'holder'      => 'div',
					'heading'     => __( 'Title', 'html-social-share-buttons' ),
					'param_name'  => 'title',
					'value'       => __( 'Follow us', 'html-social-share-buttons' ),
					'save_always' => true,
				),
				array(
					'type'        => 'checkbox',
					'heading'     => __( 'Links', 'html-social-share-buttons' ),
					'param_name'  => 'links',
					'value'       => array_flip( $labels ),
					'description' => __( 'If you tick none, the links with an address under Addresses show. Without such an address, all profile links in the plugin settings show.', 'html-social-share-buttons' ),
				),
			),
			$this->iconSetParams(),
			$this->styleParams( array_diff_key( BuilderLabels::styleFields(), array( 'labels' => '' ) ) )
		);
		// The network of an add-on can have the name of another field. Its address is that in the settings.
		foreach ( array_diff_key( $labels, array_flip( array_column( $params, 'param_name' ) ) ) as $networkId => $label ) {
			$params[] = array(
				'type'       => 'textfield',
				'heading'    => $label,
				'param_name' => $networkId,
				'group'      => __( 'Addresses', 'html-social-share-buttons' ),
			);
		}

		return array(
			'name'        => __( 'HTML Social Links', 'html-social-share-buttons' ),
			'description' => __( 'Links to your social profiles', 'html-social-share-buttons' ),
			'base'        => $this->config->profileLinksShortcode(),
			'controls'    => 'full',
			'category'    => __( 'Content', 'html-social-share-buttons' ),
			'params'      => $params,
		);
	}

	private function iconSetParams() {
		$iconSets = array( __( 'Inherit from plugin settings', 'html-social-share-buttons' ) => 'inherit' );
		$shapes = array();
		foreach ( IconSetSelectionPolicy::choices( $this->iconSets, $this->settings->load()->iconSetId() ) as $iconSet ) {
			$iconSets[ BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() ) ] = $iconSet->id();
			foreach ( $iconSet->shapes() as $shape ) {
				$shapes[ BuilderLabels::shape( $shape, ucfirst( $shape ) ) ] = $shape;
			}
		}

		return array(
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Icon set', 'html-social-share-buttons' ),
				'param_name' => 'iconset',
				'value'      => $iconSets,
				'std'        => 'inherit',
			),
			array(
				'type'       => 'dropdown',
				'heading'    => __( 'Button shape', 'html-social-share-buttons' ),
				'param_name' => 'iconset_type',
				'value'      => $shapes,
				'std'        => 'square',
			),
		);
	}

	private function styleParams( array $fields ) {
		$params = array();
		foreach ( $fields as $name => $field ) {
			$params[] = array(
				'type'       => 'dropdown',
				'heading'    => $field['label'],
				'param_name' => $name,
				'value'      => array_flip( $field['options'] ),
				'std'        => 'inherit',
			);
		}

		return $params;
	}

	/** Historical bridge entry point. */
	public function integrate() {
		return $this->registerElement();
	}

	/**
	 * Direct canonical rendering for integrations that deserialize a WPBakery
	 * element without routing through the legacy shortcode callback.
	 */
	public function render( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$settings = $this->settings->load();
		$icons = $this->normalizeIcons(
			isset( $attributes['icons'] ) ? $attributes['icons'] : $this->defaultNetworks()
		);
		if ( empty( $icons ) ) {
			return '';
		}

		$outcome = $this->renderer->render(
			array(
				'title'              => sanitize_text_field(
					$this->scalar( isset( $attributes['title'] ) ? $attributes['title'] : '', '' )
				),
				'iconset'            => $this->iconSetId(
					isset( $attributes['iconset'] ) ? $attributes['iconset'] : $settings->iconSetId()
				),
				'iconset_type'       => sanitize_key(
					$this->scalar(
						isset( $attributes['iconset_type'] ) ? $attributes['iconset_type'] : $settings->defaultIconShape(),
						'square'
					)
				),
				'icons'              => $icons,
				'url'                => $this->url( isset( $attributes['url'] ) ? $attributes['url'] : '' ),
				'class'              => $this->config->wpBakeryWrapperClass(),
				'profile_links'      => $this->profileLinks( $attributes, $settings ),
				'profile_links_mode' => $this->profileLinksMode(
					isset( $attributes['profile_links_mode'] ) ? $attributes['profile_links_mode'] : 'inherit'
				),
			) + ButtonStyle::choicesIn( $attributes )
		);
		$this->assets->collect( $outcome );

		return $outcome->html();
	}

	private function currentIconSet() {
		$settings = $this->settings->load();
		if ( $this->iconSets->has( $settings->iconSetId() ) ) {
			return $this->iconSets->get( $settings->iconSetId() );
		}

		return $this->iconSets->get( 'default' );
	}

	private function iconSetChoices() {
		$choices = array();
		/*
		 * WPBakery also registers one shared parameter schema. Include the legacy
		 * value for stored shortcode hydration; the editor bundle hides it for a
		 * new element and reveals it only when that element already selected it.
		 */
		foreach ( IconSetSelectionPolicy::choices( $this->iconSets, IconSetSelectionPolicy::LEGACY_DEFAULT_ID ) as $iconSet ) {
			$choices[ BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() ) ] = $iconSet->id();
		}

		return $choices;
	}

	private function networkChoices( $iconSetId ) {
		$choices = array();
		$iconSet = $this->iconSets->get( $iconSetId );
		// WPBakery saves a selection in the order of this list.
		foreach ( $this->networks->inOrder( array_keys( $this->settings->load()->networkStates() ) ) as $network ) {
			if ( $iconSet->hasIcon( $network->id() ) ) {
				$label = BuilderLabels::wpBakeryNetwork( $network->id(), $network->label() );
				$choices[ $label ] = $network->id();
			}
		}

		return $choices;
	}

	private function defaultNetworks() {
		return array( 'facebook', 'x', 'linkedin', 'pinterest', 'mail' );
	}

	private function normalizeIcons( $icons ) {
		if ( is_string( $icons ) ) {
			$icons = explode( ',', $icons );
		}
		if ( ! is_array( $icons ) ) {
			return $this->defaultNetworks();
		}
		if ( empty( $icons ) ) {
			return array();
		}

		$keys = array_keys( $icons );
		$networkIds = range( 0, count( $keys ) - 1 ) === $keys ? $icons : $keys;
		$normalized = array();
		foreach ( $networkIds as $networkId ) {
			if ( ! is_scalar( $networkId ) ) {
				continue;
			}
			$networkId = sanitize_key( (string) $networkId );
			if ( 'twitter' === $networkId ) {
				$networkId = 'x';
			}
			if ( '' !== $networkId && $this->networks->has( $networkId ) ) {
				$normalized[ $networkId ] = 'on';
			}
		}

		return $normalized;
	}

	private function iconSetId( $iconSetId ) {
		$iconSetId = sanitize_key( $this->scalar( $iconSetId, 'default' ) );

		return $this->iconSets->has( $iconSetId ) ? $iconSetId : 'default';
	}

	private function url( $url ) {
		$url = trim( $this->scalar( $url, '' ) );
		return '%%permalink%%' === $url ? '' : esc_url_raw( $url );
	}

	private function profileLinks( array $attributes, $settings ) {
		if ( array_key_exists( 'profile_links', $attributes ) ) {
			return is_array( $attributes['profile_links'] ) ? $attributes['profile_links'] : array();
		}

		return $settings->profileLinks();
	}

	private function profileLinksMode( $value ) {
		$mode = strtolower( $this->scalar( $value, 'inherit' ) );

		return in_array( $mode, array( 'inherit', 'none', 'custom' ), true ) ? $mode : 'inherit';
	}

	private function scalar( $value, $fallback ) {
		return is_scalar( $value ) ? (string) $value : (string) $fallback;
	}
}
