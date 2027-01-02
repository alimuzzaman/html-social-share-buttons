<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering;

use Alimuzzaman\HtmlSocialShareButtons\Application\Rendering\BuildShareButtons;
use Alimuzzaman\HtmlSocialShareButtons\Application\Rendering\ResolveShareUrl;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderRequest;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderPlacement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonAppearance;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\FloatingStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\HeadingTag;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Frontend\FrontendFeatureRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Extension\ExtensionHooks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\BetterLinks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\WooCommerce;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\HookedShareUrlResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ShareContextFactory;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ViewerVisibilityPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\HtmlRenderer;

/**
 * Single canonical rendering entrypoint for shortcode, block, builder and
 * public-PHP adapters. It accepts their established option shape at the
 * presentation edge, then works only with canonical registries and values.
 */
final class RenderFacade {
	private $networks;
	private $assets;
	private $mapper;
	private $renderer;
	private $builder;
	private $contexts;
	private $extensions;
	private $settings;
	private $visibility;
	private $buttonAppearanceStylesheet;
	private $buttonAppearanceStyleHandle;
	private $nativeShareStylesheet;
	private $shortLinks;

	/**
	 * @param ExtensionHooks|null       $extensions Optional extension hooks.
	 * @param ShareContextFactory|null  $contexts Optional context factory.
	 * @param RenderRequestMapper|null  $mapper Optional request mapper.
	 * @param HtmlRenderer|null         $renderer Optional HTML renderer.
	 * @param BetterLinks|null          $shortLinks Optional short-link provider.
	 */
	public function __construct(
		NetworkRegistry $networks,
		IconSetRegistry $iconSets,
		IconSetAssetResolver $assets,
		$extensions = null,
		$contexts = null,
		$mapper = null,
		$renderer = null,
		$settings = null,
		$visibility = null,
		$buttonAppearanceStylesheet = '',
		$buttonAppearanceStyleHandle = 'hssb-button-appearance',
		$nativeShareStylesheet = '',
		$shortLinks = null
	) {
		$this->networks = $networks;
		$this->assets = $assets;
		$this->extensions = $extensions ? $extensions : new ExtensionHooks();
		$this->mapper = $mapper ? $mapper : new RenderRequestMapper();
		$this->renderer = $renderer ? $renderer : new HtmlRenderer();
		$this->settings = $settings instanceof SettingsRepository ? $settings : null;
		$this->contexts = $contexts ? $contexts : new ShareContextFactory( null, $this->extensions, $this->settings );
		$this->visibility = $visibility ? $visibility : new ViewerVisibilityPolicy();
		$this->buttonAppearanceStylesheet = (string) $buttonAppearanceStylesheet;
		$this->buttonAppearanceStyleHandle = (string) $buttonAppearanceStyleHandle;
		$this->nativeShareStylesheet = (string) $nativeShareStylesheet;
		$this->shortLinks = $shortLinks instanceof BetterLinks ? $shortLinks : null;
		$this->builder = new BuildShareButtons(
			$networks,
			$iconSets,
			new HookedShareUrlResolver( new ResolveShareUrl(), $this->extensions )
		);
	}

	/**
	 * The icons that these options print, by the rules of render() and without looking at a post.
	 */
	public function iconsFor( array $options ) {
		$selection = $this->builder->select( $this->mapper->map( $options ) );

		return $this->printedIcons(
			$selection['iconSet'],
			$selection['shape'],
			array_merge( $selection['networks'], $selection['profiles'] ),
			$this->buttonStyle( $options )
		);
	}

	/**
	 * @param ShareContext|null $context Optional explicit render context.
	 */
	public function render( array $options, $contextPostId = 0, $context = null ) {
		$settings = $this->settings ? $this->settings->load() : null;
		if (
			$settings &&
			! $this->visibility->allows( $settings, $contextPostId )
		) {
			return new RenderOutcome( '', array(), array() );
		}
		$options['button_appearance'] = $settings
			? $settings->buttonAppearance()
			: ButtonAppearance::LEGACY;
		$options['button_style'] = $this->buttonStyle( $options );
		$options['open_in_popup'] = $settings ? $settings->openInPopup() : false;
		$options['heading_tag'] = $settings ? $settings->headingTag() : HeadingTag::DEFAULT_TAG;
		$options['announce_new_tab'] = $settings ? $settings->announceNewTab() : false;
		$options['auto_hide_enabled'] = $settings
			? $settings->autoHideEnabled()
			: false;
		$options['mobile_floating_style'] = $settings
			? $settings->mobileFloatingStyle()
			: FloatingStyle::MOBILE_DEFAULT;
		$options['floating_position'] = $settings
			? $settings->floatingPosition()
			: FloatingStyle::POSITION_DEFAULT;
		if ( $settings && ! array_key_exists( 'nofollow', $options ) ) {
			$options['nofollow'] = $settings->noFollow();
		}
		if ( $settings && ! array_key_exists( 'share_templates', $options ) ) {
			$options['share_templates'] = $settings->shareTemplates();
			if ( ! empty( $options['shared_text'] ) ) {
				// A saved template without a text placeholder would drop the text.
				$options['share_templates'] = array_filter(
					$options['share_templates'],
					static function ( $template ) {
						return false !== strpos( $template, '%%title%%' ) || false !== strpos( $template, '%%description%%' );
					}
				);
			}
		}
		$explicitUrl = isset( $options['url'] ) && is_scalar( $options['url'] )
			? trim( (string) $options['url'] )
			: '';
		$browserUrlSource = isset( $options['browser_url_source'] ) && is_scalar( $options['browser_url_source'] )
			? (string) $options['browser_url_source']
			: '';
		$pageLevelBrowserUrl = 'automatic_page' === $browserUrlSource &&
			$this->isPageLevelFloatingOptions( $options ) &&
			( '' === $explicitUrl || $this->usesCurrentPostPermalink( $explicitUrl ) );
		$singularBrowserUrl = 'automatic_singular' === $browserUrlSource &&
			$this->isSingularRequest() &&
			$this->isCurrentSingularPost( $contextPostId ) &&
			$this->usesCurrentPostPermalink( $explicitUrl );
		$options['browser_url_enabled'] = $settings && $settings->useBrowserUrl()
			&& ! empty( $options['browser_url_eligible'] )
			&& in_array( $browserUrlSource, array( 'automatic_singular', 'automatic_page' ), true )
			&& null === $context
			&& ( $singularBrowserUrl || $pageLevelBrowserUrl )
			&& ! WooCommerce::isCustomerPage();
		if ( $pageLevelBrowserUrl ) {
			$options['url'] = $this->contexts->pagePermalink();
		}
		$shortUrl = $this->shortLinks && null === $context && ! $pageLevelBrowserUrl && $this->usesCurrentPostPermalink( $explicitUrl )
			? $this->shortLinks->shortUrl( $this->contexts->permalink( $contextPostId ), $contextPostId )
			: '';
		// An address that the site owner wrote and a short link stay as they are.
		$options['campaign_name'] = $settings && null === $context && '' === $shortUrl && $this->usesCurrentPostPermalink( $explicitUrl )
			? $settings->campaignName()
			: '';
		$options = $this->normalizeOptions( $options, $contextPostId );
		if ( '' !== $shortUrl ) {
			$options['url'] = $shortUrl;
			// The browser script would replace the short link with the page address.
			$options['browser_url_enabled'] = false;
		}
		$request = $this->mapper->map( $options );
		$context = $context
			? $context
			: ( $pageLevelBrowserUrl ? $this->contexts->createPage() : $this->contexts->create( $contextPostId ) );
		if ( isset( $options['shared_text'] ) && is_string( $options['shared_text'] ) && '' !== $options['shared_text'] ) {
			$context = $context->withSharedText( $options['shared_text'] );
		}
		$result = $this->builder->build( $request, $context );
		$iconSet = $result->iconSet();

		$stylesheets = array( $iconSet->id() => $this->assets->stylesheetUrl( $iconSet ) );
		if (
			( ButtonAppearance::LEGACY !== $request->buttonAppearance() ||
				array() !== $request->styleModifiers() ||
				array() !== $request->floatingModifiers() ) &&
			'' !== $this->buttonAppearanceStylesheet
		) {
			$stylesheets[ $this->buttonAppearanceStyleHandle ] = $this->buttonAppearanceStylesheet;
		}

		$frontendFeatures = array();
		if ( $request->browserUrlEnabled() && $this->hasBrowserDescriptors( $result ) ) {
			$frontendFeatures[] = FrontendFeatureRegistry::BROWSER_URL;
		}
		if ( $request->openInPopup() && $result->hasExternalShareLink() ) {
			$frontendFeatures[] = FrontendFeatureRegistry::SHARE_POPUP;
		}
		if ( $this->hasButton( $result, Network::KIND_COPY ) ) {
			$frontendFeatures[] = FrontendFeatureRegistry::COPY_LINK;
		}
		if ( $this->hasButton( $result, Network::KIND_PRINT ) ) {
			$frontendFeatures[] = FrontendFeatureRegistry::PRINT_PAGE;
		}
		if ( $this->hasButton( $result, Network::KIND_NATIVE ) ) {
			$frontendFeatures[] = FrontendFeatureRegistry::NATIVE_SHARE;
			if ( '' !== $this->nativeShareStylesheet ) {
				$stylesheets['hssb-native-share'] = $this->nativeShareStylesheet;
			}
		}

		return new RenderOutcome(
			$this->renderer->render(
				$request,
				$result,
				$this->wrapperClass( $options ),
				$this->iconSetClass( $request, $iconSet->id() ),
				$result->shape()
			),
			$stylesheets,
			$this->printedIcons(
				$iconSet,
				$result->shape(),
				array_map(
					static function ( $button ) {
						return $button->network();
					},
					array_merge( $result->buttons(), $result->profileLinks() )
				),
				$options['button_style']
			),
			! empty( $frontendFeatures ),
			$frontendFeatures
		);
	}

	/**
	 * The style of the site with the choices of one block, shortcode or builder element.
	 */
	private function buttonStyle( array $options ) {
		$style = $this->settings ? $this->settings->load()->buttonStyle() : new ButtonStyle();

		return $style->with( $options );
	}

	private function hasButton( $result, $kind ) {
		foreach ( $result->buttons() as $button ) {
			if ( $kind === $button->network()->kind() ) {
				return true;
			}
		}

		return false;
	}

	private function hasBrowserDescriptors( $result ) {
		foreach ( $result->buttons() as $button ) {
			if ( ! empty( $button->browserUrlDescriptor() ) ) {
				return true;
			}
		}

		return false;
	}

	private function normalizeOptions( array $options, $contextPostId ) {
		$url = isset( $options['url'] ) && is_scalar( $options['url'] )
			? trim( (string) $options['url'] )
			: '';
		$options['url'] = $this->usesCurrentPostPermalink( $url )
			? $this->contexts->permalink( $contextPostId )
			: str_ireplace( '%20', ' ', $url );
		$options['share_templates'] = $this->filteredTemplates( $options );

		return $options;
	}

	private function filteredTemplates( array $options ) {
		$submitted = isset( $options['share_templates'] ) && is_array( $options['share_templates'] )
			? $options['share_templates']
			: array();
		$templates = array();
		foreach ( $this->networks->all() as $network ) {
			$id = $network->id();
			if ( 'x' === $id && isset( $submitted['twitter'] ) && ! isset( $submitted['x'] ) ) {
				$templates[ $id ] = $submitted['twitter'];
			} elseif ( isset( $submitted[ $id ] ) ) {
				$templates[ $id ] = $submitted[ $id ];
			} else {
				$templates[ $id ] = $network->defaultShareTemplate();
			}
		}
		$templates = $this->extensions->shareTemplates( $templates );

		return is_array( $templates ) ? $templates : array();
	}

	private function printedIcons( $iconSet, $shape, array $networks, ButtonStyle $style ) {
		$printed = array();
		$colors = $style->iconColors();
		foreach ( $networks as $network ) {
			$networkId = $network->id();
			$key = $iconSet->id() . '_' . $shape . "\0_" . $networkId;
			$painted = $colors ? $this->assets->paintedIcon( $iconSet, $shape, $networkId, $colors ) : '';
			// One page can show a button in several colors.
			$printed[ '' === $painted ? $key : $key . "\0_" . $style->color() ] = array(
				'id'             => $networkId,
				'name'           => $network->label(),
				'class'          => $this->renderer->cssClass( $network ),
				'image'          => $iconSet->iconFile( $networkId ),
				'url'            => $network->defaultShareTemplate(),
				'iconset_id'     => $iconSet->id(),
				'iconset_url'    => $this->assets->setUrl( $iconSet ),
				'iconset_type'   => $shape,
				'icon_asset_url' => $this->assets->iconUrl( $iconSet, $shape, $networkId ),
				'color_class'    => '' === $painted ? '' : ButtonStyle::COLOR_CLASS . $style->color(),
				'painted'        => $painted,
			);
		}

		return $printed;
	}

	private function wrapperClass( array $options ) {
		$class = isset( $options['class'] ) && is_scalar( $options['class'] )
			? (string) $options['class']
			: 'left';

		return function_exists( 'sanitize_html_class' ) ? sanitize_html_class( $class ) : $class;
	}

	/**
	 * Historical markup retained a valid requested icon-set slug even when the
	 * renderer selected Default as the usable icon-set fallback. Stylesheets and
	 * icon URLs must follow the resolved set; the wrapper class is public HTML.
	 */
	private function iconSetClass( RenderRequest $request, $resolvedIconSetId ) {
		$requested = $request->iconSetId();

		return '' !== $requested ? $requested : $resolvedIconSetId;
	}

	private function usesCurrentPostPermalink( $url ) {
		$url = $this->decodeUrl( $url );
		return in_array(
			$url,
			array( '', '%%permalink%%', 'http://%%permalink%%', 'https://%%permalink%%' ),
			true
		);
	}

	private function decodeUrl( $url ) {
		$url = (string) $url;
		for ( $attempt = 0; $attempt < 2; $attempt++ ) {
			$decoded = rawurldecode( $url );
			if ( $decoded === $url ) {
				break;
			}
			$url = $decoded;
		}

		return $url;
	}

	private function isSingularRequest() {
		return function_exists( 'is_singular' ) && is_singular();
	}

	private function isPageLevelFloatingOptions( array $options ) {
		$placement = isset( $options['placement'] ) && is_scalar( $options['placement'] )
			? (string) $options['placement']
			: '';

		return in_array( $placement, array( RenderPlacement::FLOATING_LEFT, RenderPlacement::FLOATING_RIGHT ), true );
	}

	private function isCurrentSingularPost( $contextPostId ) {
		if ( ! function_exists( 'get_queried_object_id' ) ) {
			return false;
		}

		$queriedPostId = absint( get_queried_object_id() );

		return 0 < $queriedPostId && absint( $contextPostId ) === $queriedPostId;
	}
}
