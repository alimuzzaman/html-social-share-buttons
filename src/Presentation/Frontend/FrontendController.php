<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend;

use Alimuzzaman\HtmlSocialShareButtons\Application\Content\ExcludedContentPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Application\Frontend\ContentPlacementComposer;
use Alimuzzaman\HtmlSocialShareButtons\Application\Frontend\FloatingPlacementPlanner;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderPlacement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\WooCommerce;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Translation\TranslationLoader;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\ViewerVisibilityPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\VisibleContent;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ShareQuote;

/**
 * The canonical owner of automatic frontend placement and frontend assets.
 *
 * Public/legacy callbacks are intentionally expected to delegate into this
 * object.  It never reaches through a global runtime or compatibility layer.
 */
final class FrontendController {
	private $settings;
	private $renderer;
	private $contentPlacement;
	private $floatingPlacement;
	private $excludedContent;
	private $translations;
	private $assets;
	private $disabledMetaKey;
	private $optionCodec;
	private $legacyTextDomain;
	private $excluded = false;
	private $productSummaryPlace = '';
	private $preparedProductSummary = '';
	private $registered = false;
	private $translationsLoaded = false;
	private $legacyTranslationFilterRegistered = false;
	private $visibility;
	private $iconSets;
	private $iconAssets;
	private $config;

	/**
	 * @param SettingsCodec|null        $optionCodec Optional durable-option codec.
	 * @param IconSetRegistry|null      $iconSets Optional icon-set registry for head pre-enqueuing.
	 * @param IconSetAssetResolver|null $iconAssets Optional asset resolver for head pre-enqueuing.
	 * @param PluginConfig|null         $config Optional plugin config for head pre-enqueuing.
	 */
	public function __construct(
		SettingsRepository $settings,
		RenderFacade $renderer,
		ContentPlacementComposer $contentPlacement,
		FloatingPlacementPlanner $floatingPlacement,
		ExcludedContentPolicy $excludedContent,
		TranslationLoader $translations,
		AssetCollector $assets,
		$disabledMetaKey,
		$optionCodec = null,
		$legacyTextDomain = '',
		$visibility = null,
		$iconSets = null,
		$iconAssets = null,
		$config = null
	) {
		$this->settings = $settings;
		$this->renderer = $renderer;
		$this->contentPlacement = $contentPlacement;
		$this->floatingPlacement = $floatingPlacement;
		$this->excludedContent = $excludedContent;
		$this->translations = $translations;
		$this->assets = $assets;
		$this->disabledMetaKey = (string) $disabledMetaKey;
		$this->optionCodec = $optionCodec ? $optionCodec : new OptionSettingsCodec();
		$this->legacyTextDomain = (string) $legacyTextDomain;
		$this->visibility = $visibility ? $visibility : new ViewerVisibilityPolicy();
		$this->iconSets = $iconSets instanceof IconSetRegistry ? $iconSets : null;
		$this->iconAssets = $iconAssets instanceof IconSetAssetResolver ? $iconAssets : null;
		$this->config = $config instanceof PluginConfig ? $config : null;
	}

	public function registerHooks() {
		if ( $this->registered ) {
			return;
		}

		add_action( 'wp_footer', array( $this, 'footer' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueueHeadStyles' ) );
		add_filter( 'script_loader_tag', array( $this, 'filterScriptLoaderTag' ), 10, 2 );
		add_action( 'widgets_init', array( $this, 'loadTranslations' ), 5 );
		add_action( 'init', array( $this, 'loadTranslations' ), 2 );
		add_action( 'wp', array( $this, 'detectExclusion' ) );
		// WooCommerce asks for this template when visitors get its "Coming soon" page instead.
		add_filter( 'coming-soon_template', array( $this, 'excludeThisPage' ) );

		$placements = $this->settings()->placements();
		if (
			! empty( $placements[ Placement::BEFORE_CONTENT ] ) ||
			! empty( $placements[ Placement::AFTER_CONTENT ] )
		) {
			add_filter( 'the_content', array( $this, 'filterContent' ) );
		}
		if ( $this->settings()->productSummary() ) {
			add_action( 'woocommerce_share', array( $this, 'printProductSummary' ) );
			// Last, because other filters name the product that a block shows.
			add_filter( 'render_block_context', array( $this, 'prepareProductSummary' ), PHP_INT_MAX, 2 );
			add_filter( 'render_block', array( $this, 'addProductSummary' ), 10, 3 );
		}

		$this->registered = true;
	}

	public function loadTranslations() {
		if ( $this->translationsLoaded ) {
			return;
		}
		$this->translationsLoaded = true;
		if ( '' !== $this->legacyTextDomain ) {
			$this->translations->loadDomain( $this->legacyTextDomain );
		}
		$this->translations->load();
		if ( ! $this->legacyTranslationFilterRegistered ) {
			// WordPress 5.5 added a filter per text domain, which skips every other string.
			$hook = version_compare( (string) get_bloginfo( 'version' ), '5.5', '>=' )
				? 'gettext_' . $this->translations->textDomain()
				: 'gettext';
			add_filter( $hook, array( $this, 'translateLegacyDomain' ), 10, 3 );
			$this->legacyTranslationFilterRegistered = true;
		}
	}

	/**
	 * An installed historic catalog may fill only canonical strings WordPress
	 * has not already translated for the current site.
	 */
	public function translateLegacyDomain( $translation, $text, $domain ) {
		if (
			$this->translations->textDomain() !== $domain ||
			$translation !== $text ||
			'' === $this->legacyTextDomain
		) {
			return $translation;
		}

		$legacyTranslation = get_translations_for_domain( $this->legacyTextDomain )
			->translate( $text );

		return $legacyTranslation !== $text ? $legacyTranslation : $translation;
	}

	public function detectExclusion() {
		$this->excluded = false;
		$this->productSummaryPlace = '';
		$post = $this->currentPost();
		if ( ! $post ) {
			return;
		}

		$settings = $this->settings();
		if (
			$this->excludedContent->matches(
				$post->ID,
				isset( $post->post_name ) ? $post->post_name : '',
				isset( $post->post_title ) ? $post->post_title : '',
				$settings->excludedContent()
			)
		) {
			$this->excluded = true;
			return;
		}

		$this->excluded = 'on' === get_post_meta( $post->ID, $this->disabledMetaKey, true );
	}

	/**
	 * The buttons would name the page behind this address, and visitors may not see it yet.
	 */
	public function excludeThisPage( $template ) {
		$this->excluded = true;

		return $template;
	}

	public function filterContent( $content ) {
		if ( '' !== $this->productSummaryPlace || is_feed() || is_embed() || ! is_main_query() || ! $this->isInMainContentContext() ) {
			return $content;
		}

		return $this->filterContentWithSettings( $content, $this->settings() );
	}

	/**
	 * Classic templates of WooCommerce run this action right after the product meta. For block
	 * templates WooCommerce runs it too, while it filters a block, and at another place.
	 */
	public function printProductSummary() {
		if ( ! doing_filter( 'render_block' ) ) {
			echo wp_kses_post( $this->productSummary( 'woocommerce_share' ) );
		}
	}

	/**
	 * In a block template the row stands after the product meta. When the product details come
	 * first, it stands above them. They hold the description, which must know of the row, so the
	 * row is made before WordPress renders them.
	 */
	public function prepareProductSummary( $context, $block ) {
		if ( 'woocommerce/product-details' === $block['blockName'] && $this->isAboutThisPage( $context ) ) {
			$this->preparedProductSummary = $this->productSummary( $block['blockName'], $block );
		}

		return $context;
	}

	/**
	 * @param \WP_Block|null $instance WordPress passes the block itself since version 5.9.
	 */
	public function addProductSummary( $html, $block, $instance = null ) {
		$isMeta = 'woocommerce/product-meta' === $block['blockName'];
		if (
			( ! $isMeta && 'woocommerce/product-details' !== $block['blockName'] ) ||
			! $this->isAboutThisPage( isset( $instance->context ) ? $instance->context : array() )
		) {
			return $html;
		}
		if ( $isMeta ) {
			return $html . $this->productSummary( $block['blockName'], $block );
		}
		$html = $this->preparedProductSummary . $html;
		$this->preparedProductSummary = '';

		return $html;
	}

	/**
	 * A block can show another product, as in the block Single Product or in a list of products.
	 */
	private function isAboutThisPage( $context ) {
		return empty( $context['postId'] ) || get_queried_object_id() === (int) $context['postId'];
	}

	/**
	 * The first place on the page decides where the row stands. A template can have that place
	 * twice, such as in one group for phones and in one for wide screens, so each gets the row.
	 * WordPress can also hide a block by itself. That does not hide the row beside it, so such a
	 * block gets the row only when it comes first, and then no other block gets one.
	 */
	private function productSummary( $place, array $block = array() ) {
		$isHiddenByItself = isset( $block['attrs']['metadata']['blockVisibility'] );
		if (
			! is_main_query() ||
			! $this->hasProductSummary( $this->settings() ) ||
			( '' !== $this->productSummaryPlace && ( $place !== $this->productSummaryPlace || $isHiddenByItself ) )
		) {
			return '';
		}
		$this->productSummaryPlace = $isHiddenByItself ? 'beside a hidden block' : $place;

		return (string) $this->renderPlacement( Placement::PRODUCT_SUMMARY, 'in_widget' );
	}

	/**
	 * Compose automatic placement from the durable option shape supplied by a
	 * public compatibility adapter without making the canonical controller
	 * depend on an adapter-owned runtime.
	 */
	public function filterContentWithOptions( $content, array $options ) {
		return $this->filterContentWithOptionsAndAssets( $content, $options, null );
	}

	/**
	 * Canonical rendering path for an isolated public-object render session.
	 */
	/**
	 * @param AssetCollector|null $assets Optional isolated asset collector.
	 */
	public function filterContentWithOptionsAndAssets( $content, array $options, $assets = null ) {
		return $this->filterContentWithSettings(
			$content,
			$this->optionCodec->decode( $options ),
			$assets,
			$options
		);
	}

	/**
	 * @param AssetCollector|null $assets Optional isolated asset collector.
	 */
	private function filterContentWithSettings( $content, Settings $settings, $assets = null, array $fallbackOptions = array() ) {
		if (
			is_feed() ||
			is_embed() ||
			$this->excluded ||
			! $this->visibility->allows( $settings, $this->currentPostId() ) ||
			$this->hidesOnThisPage( $settings ) ||
			! $this->allowsCurrentPostType( $settings )
		) {
			return $content;
		}

		$browserEligible = is_singular();

		return $this->contentPlacement->compose(
			$content,
			$settings,
			function ( $placement ) use ( $settings, $assets, $fallbackOptions, $browserEligible ) {
				return $this->renderWithOptions(
					$this->placementOptionsFor( $settings, $placement, 'in_widget', $browserEligible ),
					$this->currentPostId(),
					$assets,
					$fallbackOptions
				);
			},
			$browserEligible
		);
	}

	public function footer() {
		if ( is_admin() ) {
			return;
		}

		$settings = $this->settings();
		if (
			$this->excluded ||
			! $this->visibility->allows( $settings, $this->currentPostId() ) ||
			$this->hidesOnThisPage( $settings ) ||
			( is_singular() && ! $this->allowsCurrentPostType( $settings ) )
		) {
			if ( $this->assets->hasCollectedAssets() ) {
				$this->flushFooterAssets( $settings );
			}

			return;
		}

		foreach ( $this->floatingPlacements( $settings ) as $placement ) {
			echo wp_kses_post( $this->renderPlacement( $placement, $placement ) );
		}

		if ( $this->assets->hasCollectedAssets() ) {
			$this->flushFooterAssets( $settings );
		}
	}

	/**
	 * Pre-enqueue CSS in <head> when automatic placements or detected post
	 * blocks/shortcodes are expected on the current request to minimize
	 * Cumulative Layout Shift (CLS).
	 *
	 * A block theme renders its whole template before the head. What stands in it is known by now,
	 * also in a header, a synced pattern or a list of posts.
	 */
	public function enqueueHeadStyles() {
		if ( is_admin() || null === $this->iconSets || null === $this->iconAssets || null === $this->config ) {
			return;
		}

		$settings = $this->settings();
		$detected = $this->withRenderedStyles( $this->detectPostPlacementRequirements( $settings ) );
		$automatic = $this->automaticIcons( $settings );
		$icons = array_merge( array(), ...array_values( $automatic ) );
		$iconSetIds = $detected['iconsets'] + array_column( $icons, 'iconset_id', 'iconset_id' );

		if ( $detected['quote'] ) {
			ShareQuote::enqueueLayoutRule();
		}
		if ( empty( $iconSetIds ) ) {
			return;
		}

		foreach ( $iconSetIds as $iconSetId ) {
			if ( ! $this->iconSets->has( $iconSetId ) ) {
				continue;
			}
			$iconSet = $this->iconSets->get( $iconSetId );
			wp_enqueue_style(
				'social-share-' . sanitize_key( $iconSet->id() ),
				$this->iconAssets->stylesheetUrl( $iconSet ),
				array(),
				$this->config->version()
			);
		}

		if (
			$settings->needsAppearanceStylesheet() ||
			! empty( $detected['appearance'] ) ||
			( array_intersect( array( Placement::LEFT, Placement::RIGHT ), array_keys( $automatic ) ) && array() !== $settings->floatingModifiers() )
		) {
			wp_enqueue_style(
				$this->config->buttonAppearanceStyleHandle(),
				$this->config->buttonAppearanceStyleUrl(),
				array(),
				$this->config->version()
			);
		}

		$needsNativeStyle = ! empty( $detected['native'] ) || in_array( 'native', array_column( $icons, 'id' ), true );
		if ( $needsNativeStyle && '' !== $this->config->nativeShareStylesheet() ) {
			wp_enqueue_style(
				'social-share-hssb-native-share',
				$this->config->nativeShareStylesheet(),
				array(),
				$this->config->version()
			);
		}
		if ( $icons || $this->assets->hasCollectedAssets() ) {
			$this->assets->enqueueIconStyles( $settings->autoHideEnabled(), $icons );
		}
	}

	/**
	 * Prevent Cloudflare Rocket Loader and Autoptimize from deferring
	 * immediate click interception on HSSB's opt-in local micro-scripts.
	 */
	public function filterScriptLoaderTag( $tag, $handle ) {
		if ( ! is_string( $tag ) || null === $this->config ) {
			return $tag;
		}

		$handles = array(
			$this->config->browserUrlScriptHandle(),
			$this->config->copyLinkScriptHandle(),
			$this->config->nativeShareScriptHandle(),
			$this->config->printPageScriptHandle(),
			$this->config->sharePopupScriptHandle(),
		);
		if ( ! in_array( (string) $handle, $handles, true ) ) {
			return $tag;
		}

		$attributes = '';
		if ( 1 !== preg_match( '/\bdata-cfasync\s*=/i', $tag ) ) {
			$attributes .= ' data-cfasync="false"';
		}
		if ( 1 !== preg_match( '/\bdata-noptimize\s*=/i', $tag ) ) {
			$attributes .= ' data-noptimize="1"';
		}
		if ( '' === $attributes ) {
			return $tag;
		}

		return (string) preg_replace( '/<script\b/i', '<script' . $attributes, $tag, 1 );
	}

	/**
	 * Public rendering entry point for thin integration and legacy bridges.
	 */
	public function render( array $options, $contextPostId = 0 ) {
		return $this->renderWithOptions( $options, $contextPostId );
	}

	/**
	 * Render through a supplied request-local collector when a public object
	 * owns an isolated render session; normal runtime calls omit it.
	 */
	/**
	 * @param AssetCollector|null $assets Optional isolated asset collector.
	 */
	public function renderWithOptions( array $options, $contextPostId = 0, $assets = null, array $fallbackOptions = array() ) {
		if ( $this->excluded ) {
			return null;
		}

		if ( 'none' === $this->profileLinksMode( $options ) ) {
			$options['profile_links'] = array();
		} elseif ( ! array_key_exists( 'profile_links', $options ) && isset( $fallbackOptions['profile_links'] ) && is_array( $fallbackOptions['profile_links'] ) ) {
			$options['profile_links'] = $fallbackOptions['profile_links'];
		} elseif ( ! array_key_exists( 'profile_links', $options ) ) {
			$options['profile_links'] = $this->settings()->profileLinks();
		}
		$outcome = $this->renderer->render( $options, (int) $contextPostId );
		if ( ! empty( $options['needs_a_button'] ) && array() === $outcome->printedIcons() ) {
			return '';
		}
		( $assets ? $assets : $this->assets )->collect( $outcome );

		return $outcome->html();
	}

	public function renderPlacement( $placement, $className ) {
		$isSingular = is_singular();
		$isPageLevelFloating = $this->isPageLevelFloatingPlacement( $placement );
		$browserUrlEligible = $isPageLevelFloating || $isSingular;
		$browserUrlSource = $isPageLevelFloating
			? ( $isSingular ? 'automatic_singular' : 'automatic_page' )
			: ( $isSingular ? 'automatic_singular' : '' );

		return $this->render(
			$this->placementOptions( $placement, $className, $browserUrlEligible, $browserUrlSource ),
			$isSingular ? $this->currentPostId() : 0
		);
	}

	public function createAssetCollector() {
		return $this->assets->fresh();
	}

	/**
	 * Generate footer output from an isolated option/asset session. The normal
	 * request footer remains below and retains its request-scoped collector.
	 */
	public function footerWithOptions( array $options, AssetCollector $assets ) {
		if ( is_admin() ) {
			return '';
		}

		$settings = $this->optionCodec->decode( $options );
		$placements = $this->floatingPlacements( $settings );
		if (
			$this->excluded ||
			! $this->visibility->allows( $settings, $this->currentPostId() ) ||
			$this->hidesOnThisPage( $settings ) ||
			( is_singular() && ! $this->allowsCurrentPostType( $settings ) ) ||
			( array() === $placements && $settings->floatingSingularOnly() )
		) {
			if ( $assets->hasCollectedAssets() ) {
				$assets->enqueueStyles();
				$assets->enqueueScripts();

				return $assets->historicalInlineIconStyles( $settings->autoHideEnabled() );
			}

			return '';
		}

		$html = '';
		$isSingular = is_singular();
		foreach ( $placements as $placement ) {
			$isPageLevelFloating = $this->isPageLevelFloatingPlacement( $placement );
			$placementOptions = $this->placementOptionsFor(
				$settings,
				$placement,
				$placement,
				$isPageLevelFloating || $isSingular,
				$isPageLevelFloating ? ( $isSingular ? 'automatic_singular' : 'automatic_page' ) : ( $isSingular ? 'automatic_singular' : '' )
			);
			/* The public footer historically passed each group through wp_kses_post(). */
			$html .= wp_kses_post(
				$this->renderWithOptions(
					$placementOptions,
					$isSingular ? $this->currentPostId() : 0,
					$assets,
					$options
				)
			);
		}

		$assets->enqueueStyles();
		$assets->enqueueScripts();

		return $html . $assets->historicalInlineIconStyles( $settings->autoHideEnabled() );
	}

	public function enqueueCollectedAssets( AssetCollector $assets ) {
		$assets->enqueueStyles();
		$assets->enqueueScripts();
	}

	public function historicalCollectedIconStyles( $autoHideEnabled, AssetCollector $assets ) {
		return $assets->historicalInlineIconStyles( $autoHideEnabled );
	}

	public function isExcluded() {
		return $this->excluded;
	}

	public function assets() {
		return $this->assets;
	}

	private function placementOptions( $placement, $className, $browserUrlEligible = false, $browserUrlSource = '' ) {
		return $this->placementOptionsFor( $this->settings(), $placement, $className, $browserUrlEligible, $browserUrlSource );
	}

	private function placementOptionsFor( Settings $settings, $placement, $className, $browserUrlEligible = false, $browserUrlSource = '' ) {
		$renderPlacement = array(
			Placement::LEFT           => RenderPlacement::FLOATING_LEFT,
			Placement::RIGHT          => RenderPlacement::FLOATING_RIGHT,
			Placement::BEFORE_CONTENT => RenderPlacement::BEFORE_CONTENT,
			Placement::AFTER_CONTENT  => RenderPlacement::AFTER_CONTENT,
		);
		$showOn = array(
			Placement::LEFT           => 'show_left',
			Placement::RIGHT          => 'show_right',
			Placement::BEFORE_CONTENT => 'show_before_post',
			Placement::AFTER_CONTENT  => 'show_after_post',
		);
		$shapes = $settings->placementShapes();
		/*
		 * The keys decide, not the values. Some options from before the rewrite keep a network with
		 * the value false, and the old automatic buttons showed it.
		 */
		$networks = $settings->networksFor( $placement );
		if ( Placement::PRODUCT_SUMMARY === $placement ) {
			$placement = Placement::AFTER_CONTENT;
		}

		return array(
			'title'                => $settings->title(),
			'iconset'              => $settings->iconSetId(),
			'iconset_type'         => isset( $shapes[ $placement ] )
				? $shapes[ $placement ] : $settings->defaultIconShape(),
			'icons'                => $networks,
			'share_templates'      => $settings->shareTemplates(),
			'nofollow'             => $settings->noFollow(),
			'profile_links'        => $settings->profileLinks(),
			'profile_links_mode'   => $settings->profileLinkMode( $placement ),
			'class'                => (string) $className,
			'show_on'              => isset( $showOn[ $placement ] ) ? $showOn[ $placement ] : 'show_left',
			'placement'            => isset( $renderPlacement[ $placement ] )
				? $renderPlacement[ $placement ] : RenderPlacement::PHP_API,
			'browser_url_eligible' => (bool) $browserUrlEligible,
			'browser_url_source'   => $browserUrlEligible ? (string) ( $browserUrlSource ? $browserUrlSource : 'automatic_singular' ) : '',
			// The heading alone would announce buttons that are not there.
			'needs_a_button'       => true,
		);
	}

	private function isPageLevelFloatingPlacement( $placement ) {
		return in_array( $placement, array( Placement::LEFT, Placement::RIGHT ), true );
	}

	private function settings() {
		return $this->settings->load();
	}

	private function profileLinksMode( array $options ) {
		$mode = isset( $options['profile_links_mode'] ) && is_scalar( $options['profile_links_mode'] )
			? strtolower( trim( (string) $options['profile_links_mode'] ) )
			: 'inherit';

		return in_array( $mode, array( 'inherit', 'none', 'custom' ), true ) ? $mode : 'inherit';
	}

	private function flushFooterAssets( Settings $settings ) {
		$this->assets->enqueueStyles();
		$this->assets->enqueueIconStyles( $settings->autoHideEnabled() );
		$this->assets->enqueueScripts();
	}

	private function isInMainContentContext() {
		if ( in_the_loop() ) {
			return true;
		}

		return $this->isMainSingularPostContentBlock();
	}

	private function isMainSingularPostContentBlock() {
		if ( ! is_singular() || ! class_exists( 'WP_Block_Supports' ) || ! property_exists( 'WP_Block_Supports', 'block_to_render' ) ) {
			return false;
		}

		$block = \WP_Block_Supports::$block_to_render;
		if ( ! is_array( $block ) || ! isset( $block['blockName'] ) || 'core/post-content' !== $block['blockName'] ) {
			return false;
		}

		$queriedId = (int) get_queried_object_id();

		return $queriedId > 0 && (int) get_the_ID() === $queriedId;
	}

	private function currentPost() {
		$object = get_queried_object();
		if (
			$object instanceof \WP_Post ||
			( is_object( $object ) && isset( $object->ID, $object->post_type ) && (int) $object->ID > 0 )
		) {
			return $object;
		}

		if ( is_singular() ) {
			$postId = get_queried_object_id();

			return $postId ? get_post( $postId ) : null;
		}

		return null;
	}

	private function currentPostId() {
		$post = $this->currentPost();

		return $post ? (int) $post->ID : 0;
	}

	/**
	 * A product with the checkout in its description is a customer page too.
	 */
	private function hasProductSummary( Settings $settings ) {
		return $settings->productSummary() && WooCommerce::isProduct() && ! $this->hidesOnThisPage( $settings );
	}

	private function hidesOnThisPage( Settings $settings ) {
		return $settings->hideOnCustomerPages() && WooCommerce::isCustomerPage();
	}

	private function allowsCurrentPostType( Settings $settings ) {
		$post = $this->currentPost();
		if ( ! $post || empty( $post->post_type ) ) {
			return true;
		}

		return $settings->allowsPostType( $post->post_type );
	}

	/**
	 * The shop of WooCommerce is a list of products, even where the theme shows it as a page.
	 */
	private function floatingPlacements( Settings $settings ) {
		$isShop = function_exists( 'is_shop' ) && is_shop();

		return $this->floatingPlacement->enabled( $settings, is_singular() && ! $isShop );
	}

	/**
	 * The icons that the settings alone put on this page.
	 *
	 * @return array[] Icons by placement, for each placement that prints any.
	 */
	private function automaticIcons( Settings $settings ) {
		if ( $this->excluded || ! $this->visibility->allows( $settings, $this->currentPostId() ) || $this->hidesOnThisPage( $settings ) ) {
			return array();
		}
		$isSingular = is_singular();
		$placements = array();
		if ( ! $isSingular || $this->allowsCurrentPostType( $settings ) ) {
			$placements = $this->floatingPlacements( $settings );
			if ( $isSingular ) {
				$inContent = array( Placement::BEFORE_CONTENT, Placement::AFTER_CONTENT );
				$placements = array_merge( $placements, array_intersect( $inContent, array_keys( array_filter( $settings->placements() ) ) ) );
			}
		}
		if ( $this->hasProductSummary( $settings ) ) {
			$placements[] = Placement::PRODUCT_SUMMARY;
		}

		$icons = array();
		foreach ( $placements as $placement ) {
			$icons[ $placement ] = $this->renderer->iconsFor( $this->placementOptionsFor( $settings, $placement, $placement ) );
		}

		return array_filter( $icons );
	}

	private function withRenderedStyles( array $result ) {
		foreach ( array_keys( $this->assets->stylesheets() ) as $id ) {
			if ( $this->config->buttonAppearanceStyleHandle() === $id ) {
				$result['appearance'] = true;
			} elseif ( 'hssb-native-share' === $id ) {
				$result['native'] = true;
			} else {
				$result['iconsets'][ $id ] = $id;
			}
		}

		return $result;
	}

	private function detectPostPlacementRequirements( Settings $settings ) {
		$nothing = array(
			'iconsets'   => array(),
			'native'     => false,
			'appearance' => false,
			'quote'      => false,
		);
		if ( null === $this->config || null === $this->iconSets ) {
			return $nothing;
		}
		$post = $this->currentPost();
		if ( ! $post || ! isset( $post->post_content ) || ! is_string( $post->post_content ) || '' === $post->post_content ) {
			return $nothing;
		}
		// Without the password of a post, its own page shows a form in place of the content. A shop shows the text of its page.
		if ( is_singular() && post_password_required( $post ) ) {
			return $nothing;
		}

		$result = $nothing;
		foreach ( array_merge( array( $post->post_content ), $this->patternContents( $post->post_content ) ) as $content ) {
			$this->requireStylesOfContent( $content, $settings, $result );
		}

		// A quote stays where its buttons are hidden.
		return $this->visibility->allows( $settings, (int) $post->ID ) ? $result : array( 'quote' => $result['quote'] ) + $nothing;
	}

	/**
	 * What is saved in the synced patterns of this content. The page prints it as if it stood there.
	 *
	 * @return string[]
	 */
	private function patternContents( $content ) {
		$contents = array();
		if ( has_block( 'core/block', $content ) ) {
			foreach ( array_keys( VisibleContent::shownPatterns( parse_blocks( $content ) ) ) as $id ) {
				$contents[] = get_post( $id )->post_content;
			}
		}

		return $contents;
	}

	private function requireStylesOfContent( $content, Settings $settings, array &$result ) {
		if ( function_exists( 'has_block' ) && function_exists( 'parse_blocks' ) ) {
			$hasShareBlock = has_block( $this->config->shareBlockName(), $content );
			$hasLinksBlock = has_block( $this->config->socialLinksBlockName(), $content );
			$hasQuoteBlock = has_block( $this->config->shareQuoteBlockName(), $content );
			if ( $hasShareBlock || $hasLinksBlock || $hasQuoteBlock ) {
				$this->collectBlockRequirements( parse_blocks( $content ), $settings, $result );
			}
		}

		if ( function_exists( 'has_shortcode' ) && function_exists( 'get_shortcode_regex' ) && function_exists( 'shortcode_parse_atts' ) ) {
			$aliases = $this->config->shortcodeAliases();
			$matchedTags = array();
			foreach ( array_merge( $aliases, array( $this->config->shareQuoteShortcode(), $this->config->profileLinksShortcode() ) ) as $shortcode ) {
				if ( has_shortcode( $content, $shortcode ) ) {
					$matchedTags[] = $shortcode;
				}
			}
			if ( ! empty( $matchedTags ) ) {
				$pattern = get_shortcode_regex( $matchedTags );
				if ( preg_match_all( '/' . $pattern . '/s', $content, $matches, PREG_SET_ORDER ) ) {
					foreach ( $matches as $match ) {
						$atts = shortcode_parse_atts( isset( $match[3] ) ? $match[3] : '' );
						$atts = is_array( $atts ) ? $atts : array();
						$text = isset( $match[5] ) ? trim( $match[5] ) : '';
						if ( '' !== $text && $this->config->shareQuoteShortcode() === $match[2] ) {
							$result['quote'] = true;
						}
						if ( ! $this->canPrintButtons( $match[2], $atts, $text, $settings ) ) {
							continue;
						}
						// The oldest shortcode without an icon set prints the oldest set, not the one in the settings.
						$this->requireStyles( $atts + array( 'iconset' => in_array( $match[2], $aliases, true ) ? 'default' : 'inherit' ), $settings, $result );
						// A filter can give every shortcode a size, a color, names or an alignment.
						if ( has_filter( 'shortcode_atts_' . $match[2] ) ) {
							$result['appearance'] = true;
						}
						if ( isset( $atts['icons'] ) && is_string( $atts['icons'] ) ) {
							$iconList = array_map( 'trim', explode( ',', strtolower( $atts['icons'] ) ) );
							if ( in_array( 'native', $iconList, true ) ) {
								$result['native'] = true;
							}
						}
					}
				}
			}
		}
	}

	/**
	 * A quote without text or icons and profile links without an address need no styles. A filter can add
	 * icons and addresses.
	 */
	private function canPrintButtons( $shortcode, array $attributes, $text, Settings $settings ) {
		$isFiltered = has_filter( 'shortcode_atts_' . $shortcode );
		if ( $this->config->shareQuoteShortcode() === $shortcode ) {
			return '' !== $text && ( $isFiltered || ! isset( $attributes['icons'] ) || '' !== trim( $attributes['icons'] ) );
		}

		return $isFiltered
			|| $this->config->profileLinksShortcode() !== $shortcode
			|| ! empty( $settings->profileLinks() )
			|| ! empty( preg_grep( '#^\s*https:|@#i', $attributes ) );
	}

	/**
	 * The icon set and the size, color, name or alignment choice of one block or shortcode.
	 */
	private function requireStyles( array $attributes, Settings $settings, array &$result ) {
		$iconSetId = isset( $attributes['iconset'] ) && is_scalar( $attributes['iconset'] ) ? sanitize_key( (string) $attributes['iconset'] ) : 'inherit';
		$iconSetId = 'inherit' === $iconSetId ? $settings->iconSetId() : $iconSetId;
		$iconSetId = $this->iconSets->has( $iconSetId ) ? $iconSetId : 'default';
		$result['iconsets'][ $iconSetId ] = $iconSetId;
		if ( array() !== $settings->buttonStyle()->with( $attributes )->modifiers() ) {
			$result['appearance'] = true;
		}
	}

	private function collectBlockRequirements( array $blocks, Settings $settings, array &$result ) {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
			$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			if ( $this->config->shareBlockName() === $name ) {
				if ( empty( $attrs['respect_exclusions'] ) || ! $this->excluded ) {
					$this->requireStyles( $attrs, $settings, $result );
					if ( isset( $attrs['icons'] ) && is_array( $attrs['icons'] ) && in_array( 'native', $attrs['icons'], true ) ) {
						$result['native'] = true;
					}
				}
			} elseif ( $this->config->socialLinksBlockName() === $name ) {
				$mode = isset( $attrs['profile_links_mode'] ) ? sanitize_key( (string) $attrs['profile_links_mode'] ) : 'inherit';
				$hasProfiles = ( 'inherit' === $mode && ! empty( $settings->profileLinks() ) )
					|| ( 'custom' === $mode && ! empty( $attrs['profile_links'] ) && is_array( $attrs['profile_links'] ) );
				if ( $hasProfiles ) {
					$this->requireStyles( $attrs, $settings, $result );
				}
			} elseif (
				$this->config->shareQuoteBlockName() === $name &&
				isset( $attrs['quote'] ) && is_string( $attrs['quote'] ) && '' !== trim( sanitize_textarea_field( $attrs['quote'] ) )
			) {
				$result['quote'] = true;
				if ( ! isset( $attrs['icons'] ) || ! empty( $attrs['icons'] ) ) {
					$this->requireStyles( $attrs, $settings, $result );
				}
				if ( isset( $attrs['icons'] ) && is_array( $attrs['icons'] ) && in_array( 'native', $attrs['icons'], true ) ) {
					$result['native'] = true;
				}
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$this->collectBlockRequirements( $block['innerBlocks'], $settings, $result );
			}
		}
	}
}
