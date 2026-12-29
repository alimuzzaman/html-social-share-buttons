<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Block;

use Alimuzzaman\HtmlSocialShareButtons\Application\Content\ExcludedContentPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSet;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Asset\IconSetAssetResolver;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\AssetCollector;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;

/**
 * Registers dynamic editor blocks from their metadata and delegates only
 * frontend rendering to the canonical presentation facade.
 */
final class BlockRegistrar {
	private $pluginRoot;
	private $renderer;
	private $settings;
	private $iconSets;
	private $assets;
	private $networks;
	private $assetCollector;
	private $config;
	private $excludedContent;

	public function __construct(
		$pluginRoot,
		RenderFacade $renderer,
		SettingsRepository $settings,
		IconSetRegistry $iconSets,
		IconSetAssetResolver $assets,
		NetworkRegistry $networks,
		AssetCollector $assetCollector,
		PluginConfig $config,
		$excludedContent = null
	) {
		$this->pluginRoot = rtrim( (string) $pluginRoot, '/\\' );
		$this->renderer = $renderer;
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->assets = $assets;
		$this->networks = $networks;
		$this->assetCollector = $assetCollector;
		$this->config = $config;
		$this->excludedContent = $excludedContent instanceof ExcludedContentPolicy ? $excludedContent : new ExcludedContentPolicy();
	}

	public function registerHooks() {
		if ( function_exists( 'add_action' ) ) {
			add_action( 'init', array( $this, 'registerBlocks' ) );
			add_action( 'enqueue_block_editor_assets', array( $this, 'localizeEditorScripts' ) );
		}
	}

	public function register() {
		$this->registerHooks();
	}

	public function registerBlocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$this->registerEditorStyle();
		$this->registerEditorScript(
			$this->config->shareBlockEditorHandle(),
			'social-share'
		);
		$this->registerEditorScript(
			$this->config->socialLinksBlockEditorHandle(),
			'social-links'
		);
		$this->registerEditorScript(
			$this->config->shareQuoteBlockEditorHandle(),
			'share-quote'
		);

		$this->registerMetadata(
			$this->pluginRoot . '/block.json',
			array( $this, 'renderShareBlock' ),
			$this->config->shareBlockEditorHandle()
		);
		$this->registerMetadata(
			$this->pluginRoot . '/blocks/social-links/block.json',
			array( $this, 'renderSocialLinksBlock' ),
			$this->config->socialLinksBlockEditorHandle()
		);
		$this->registerMetadata(
			$this->pluginRoot . '/blocks/share-quote/block.json',
			array( $this, 'renderShareQuoteBlock' ),
			$this->config->shareQuoteBlockEditorHandle()
		);
	}

	/**
	 * Attach the editor data only where an editor loads: building it reads every
	 * icon set, and block registration runs on every request.
	 */
	public function localizeEditorScripts() {
		$objects = array(
			$this->config->shareBlockEditorHandle()       => 'hssbShareBlock',
			$this->config->socialLinksBlockEditorHandle() => 'hssbSocialLinksBlock',
			$this->config->shareQuoteBlockEditorHandle()  => 'hssbShareQuoteBlock',
		);
		$config = null;
		foreach ( $objects as $handle => $objectName ) {
			if ( false !== strpos( (string) wp_scripts()->get_data( $handle, 'data' ), 'var ' . $objectName . ' =' ) ) {
				continue;
			}
			if ( null === $config ) {
				$config = $this->editorConfig();
			}
			wp_localize_script( $handle, $objectName, $config );
		}
	}

	/**
	 * Historical public callback shape, for bridges that still invoke it.
	 */
	public function render( $attributes, $contextPostId = 0 ) {
		return $this->renderShare( $attributes, $contextPostId );
	}

	public function renderShareBlock( $attributes, $content = '', $block = null ) {
		return $this->renderShare( $attributes, $this->contextPostId( $block ) );
	}

	public function renderSocialLinksBlock( $attributes, $content = '', $block = null ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$settings = $this->settings->load();
		$mode = $this->key(
			isset( $attributes['profile_links_mode'] ) ? $attributes['profile_links_mode'] : 'inherit',
			'inherit'
		);
		$profileLinks = array();
		if ( 'inherit' === $mode ) {
			$profileLinks = $settings->profileLinks();
		} elseif ( 'custom' === $mode ) {
			$profileLinks = $this->profileLinks(
				isset( $attributes['profile_links'] ) && is_array( $attributes['profile_links'] )
					? $attributes['profile_links']
					: array()
			);
		}

		if ( empty( $profileLinks ) ) {
			return '';
		}

		$options = array(
			'title'         => $this->text(
				isset( $attributes['title'] ) ? $attributes['title'] : '',
				''
			),
			'iconset'       => $this->resolvedIconSet(
				isset( $attributes['iconset'] ) ? $attributes['iconset'] : 'inherit'
			),
			'iconset_type'  => $this->key(
				isset( $attributes['iconset_type'] ) ? $attributes['iconset_type'] : 'square',
				'square'
			),
			'icons'         => array(),
			'class'         => 'in_block',
			'profile_links' => $profileLinks,
			'profiles_only' => true,
			'show_heading'  => true,
		) + ButtonStyle::choicesIn( $attributes );

		return $this->renderOutcome( $options, $this->contextPostId( $block ) );
	}

	/**
	 * The quote stays visible when its buttons are hidden for the visitor.
	 */
	public function renderShareQuoteBlock( $attributes, $content = '', $block = null ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$quote = isset( $attributes['quote'] ) && is_string( $attributes['quote'] )
			? trim( sanitize_textarea_field( $attributes['quote'] ) )
			: '';
		if ( '' === $quote ) {
			return '';
		}
		$citation = $this->text( isset( $attributes['citation'] ) ? $attributes['citation'] : '', '' );
		$icons = isset( $attributes['icons'] ) && is_array( $attributes['icons'] )
			? $attributes['icons']
			: array( 'x', 'bluesky', 'threads', 'whatsapp' );

		$html = '<blockquote class="wp-block-quote"><p>' . nl2br( esc_html( $quote ) ) . '</p>';
		if ( '' !== $citation ) {
			$html .= '<cite>' . esc_html( $citation ) . '</cite>';
		}
		$html .= '</blockquote>';
		if ( ! empty( $icons ) ) {
			$outcome = $this->renderer->render(
				array(
					'title'              => '',
					'shared_text'        => '“' . $quote . '”' . ( '' !== $citation ? ' — ' . $citation : '' ),
					'iconset'            => $this->resolvedIconSet(
						isset( $attributes['iconset'] ) ? $attributes['iconset'] : 'inherit'
					),
					'iconset_type'       => $this->key(
						isset( $attributes['iconset_type'] ) ? $attributes['iconset_type'] : 'square',
						'square'
					),
					'icons'              => $this->icons( $icons ),
					'class'              => 'in_block',
					'profile_links_mode' => 'none',
				) + ButtonStyle::choicesIn( $attributes ),
				$this->contextPostId( $block )
			);
			$this->assetCollector->collect( $outcome );
			$html .= $outcome->html();
		}

		return $this->wrapBlock( $html, 'figure', array( 'class' => 'hssb-quote' ) );
	}

	public function builderIconSetAssets() {
		$assets = array();
		foreach ( $this->iconSets->all() as $iconSet ) {
			$assets[ $iconSet->id() ] = array(
				'types'        => $iconSet->shapes(),
				'icons'        => $this->iconUrls( $iconSet, array_keys( $iconSet->iconFiles() ) ),
				'profileIcons' => $this->iconUrls( $iconSet, $iconSet->profileIconIds( $this->networks ) ),
			);
		}

		return $assets;
	}

	private function iconUrls( IconSet $iconSet, array $networkIds ) {
		$urls = array();
		foreach ( $networkIds as $networkId ) {
			foreach ( $iconSet->shapes() as $shape ) {
				$urls[ $networkId ][ $shape ] = $this->assets->iconUrl( $iconSet, $shape, $networkId );
			}
		}

		return $urls;
	}

	private function renderShare( $attributes, $contextPostId ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$icons = isset( $attributes['icons'] ) && is_array( $attributes['icons'] )
			? $attributes['icons']
			: array( 'facebook', 'x', 'linkedin', 'pinterest', 'mail' );
		if ( empty( $icons ) ) {
			return '';
		}

		$settings = $this->settings->load();
		if ( ! empty( $attributes['respect_exclusions'] ) && $this->isPostExcluded( $contextPostId, $settings ) ) {
			return '';
		}
		$options = array(
			'title'              => $this->text(
				isset( $attributes['title'] ) ? $attributes['title'] : 'Share this page',
				'Share this page'
			),
			'show_title'         => ! empty( $attributes['show_title'] ),
			'iconset'            => $this->resolvedIconSet(
				isset( $attributes['iconset'] ) ? $attributes['iconset'] : 'inherit'
			),
			'iconset_type'       => $this->key(
				isset( $attributes['iconset_type'] ) ? $attributes['iconset_type'] : 'square',
				'square'
			),
			'icons'              => $this->icons( $icons ),
			'class'              => 'in_block',
			'profile_links'      => $settings->profileLinks(),
			'profile_links_mode' => $this->profileLinksMode(
				isset( $attributes['profile_links_mode'] ) ? $attributes['profile_links_mode'] : 'inherit'
			),
		) + ButtonStyle::choicesIn( $attributes );

		return $this->renderOutcome( $options, $contextPostId );
	}

	private function registerMetadata( $metadataPath, $callback, $editorScript ) {
		if ( ! file_exists( $metadataPath ) ) {
			return;
		}

		$args = array( 'render_callback' => $callback );
		if ( 3 === $this->supportedBlockApiVersion() && function_exists( 'register_block_type_from_metadata' ) ) {
			call_user_func( 'register_block_type_from_metadata', $metadataPath, $args );

			return;
		}

		if ( ! is_readable( $metadataPath ) || ! function_exists( 'file_get_contents' ) || ! function_exists( 'json_decode' ) ) {
			return;
		}
		$rawMetadata = file_get_contents( $metadataPath );
		$metadata = is_string( $rawMetadata ) ? json_decode( $rawMetadata, true ) : null;
		if ( ! is_array( $metadata ) || empty( $metadata['name'] ) ) {
			return;
		}
		$fallback = array(
			'attributes'    => isset( $metadata['attributes'] ) ? $metadata['attributes'] : array(),
			'editor_script' => $editorScript,
			'editor_style'  => $this->config->blockEditorStyleHandle(),
		);
		if ( class_exists( 'WP_Block_Type' ) && property_exists( 'WP_Block_Type', 'uses_context' ) && isset( $metadata['usesContext'] ) ) {
			$fallback['uses_context'] = $metadata['usesContext'];
		}
		if ( isset( $metadata['supports'] ) && is_array( $metadata['supports'] ) ) {
			$fallback['supports'] = $metadata['supports'];
		}
		register_block_type( $metadata['name'], array_merge( $args, $fallback ) );
	}

	private function renderOutcome( array $options, $contextPostId ) {
		$outcome = $this->renderer->render( $options, $contextPostId );
		$this->assetCollector->collect( $outcome );

		return '' === $outcome->html() ? '' : $this->wrapBlock( $outcome->html() );
	}

	private function wrapBlock( $html, $tag = 'div', array $extraAttributes = array() ) {
		if (
			function_exists( 'get_block_wrapper_attributes' ) &&
			class_exists( 'WP_Block_Supports' ) &&
			property_exists( 'WP_Block_Supports', 'block_to_render' ) &&
			is_array( \WP_Block_Supports::$block_to_render ) &&
			! empty( \WP_Block_Supports::$block_to_render )
		) {
			$wrapperAttributes = get_block_wrapper_attributes( $extraAttributes );
			if ( is_string( $wrapperAttributes ) && '' !== $wrapperAttributes ) {
				return '<' . $tag . ' ' . $wrapperAttributes . '>' . $html . '</' . $tag . '>';
			}
		}

		return empty( $extraAttributes['class'] )
			? $html
			: '<' . $tag . ' class="' . esc_attr( $extraAttributes['class'] ) . '">' . $html . '</' . $tag . '>';
	}

	private function fileVersion( $path ) {
		if ( file_exists( $path ) && function_exists( 'filemtime' ) ) {
			$modified = filemtime( $path );
			if ( false !== $modified ) {
				return $modified;
			}
		}

		return $this->config->version();
	}

	/**
	 * The preview uses the stylesheets of the public page. As the editor style of
	 * each block they also load inside the frame of the editor, where a style from
	 * `enqueue_block_editor_assets` does not.
	 *
	 * They have handles of their own. WordPress keeps the first registration of a
	 * handle, and a theme may register its own stylesheet for a public one.
	 */
	private function registerEditorStyle() {
		$editorHandle = $this->config->blockEditorStyleHandle();
		$iconSetHandles = array();
		foreach ( $this->iconSets->all() as $iconSet ) {
			$handle = $editorHandle . '-' . $iconSet->id();
			wp_register_style( $handle, $this->assets->stylesheetUrl( $iconSet ), array(), $this->config->version() );
			$iconSetHandles[] = $handle;
		}
		wp_register_style(
			$editorHandle,
			$this->config->buttonAppearanceStyleUrl(),
			$iconSetHandles,
			$this->config->version()
		);
	}

	private function registerEditorScript( $handle, $entry ) {
		$assetPath = $this->pluginRoot . '/build/' . $entry . '.asset.php';
		$asset = file_exists( $assetPath ) ? require $assetPath : array();
		$dependencies = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
			? $asset['dependencies']
			: array();
		$dependencies = array_values(
			array_unique(
				array_merge(
					array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
					$dependencies
				)
			)
		);
		$scriptPath = $this->pluginRoot . '/build/' . $entry . '.js';
		$version = isset( $asset['version'] ) ? $asset['version'] : $this->fileVersion( $scriptPath );

		wp_register_script(
			$handle,
			plugins_url( 'build/' . $entry . '.js', $this->pluginRoot . '/html-social-share.php' ),
			$dependencies,
			$version,
			true
		);
		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( $handle, 'html-social-share-buttons', $this->pluginRoot . '/languages' );
		}
	}

	private function editorConfig() {
		$settings = $this->settings->load();
		$buttonStyle = $settings->buttonStyle();
		$iconSets = array(
			'inherit' => __( 'Inherit from plugin settings', 'html-social-share-buttons' ),
		);
		foreach ( IconSetSelectionPolicy::choices( $this->iconSets, $settings->iconSetId() ) as $iconSet ) {
			$iconSets[ $iconSet->id() ] = BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() );
		}
		$legacyIconSets = array();
		if ( $this->iconSets->has( IconSetSelectionPolicy::LEGACY_DEFAULT_ID ) ) {
			$legacy = $this->iconSets->get( IconSetSelectionPolicy::LEGACY_DEFAULT_ID );
			$legacyIconSets[ $legacy->id() ] = BuilderLabels::iconSet( $legacy->id(), $legacy->label() );
		}

		return array(
			'apiVersion'       => $this->supportedBlockApiVersion(),
			'networks'         => $this->networkNames( $this->networks->all() ),
			'profileNetworks'  => $this->networkNames( $this->networks->forProfileLinks() ),
			'iconsets'         => $iconSets,
			'legacyIconsets'   => $legacyIconSets,
			'iconsetAssets'    => $this->builderIconSetAssets(),
			'inheritedIconset' => $this->resolvedIconSet( 'inherit' ),
			'headingTag'       => $settings->headingTag(),
			'buttonAppearance' => $settings->buttonAppearance(),
			'buttonStyle'      => array(
				'size'      => $buttonStyle->size(),
				'color'     => $buttonStyle->color(),
				'labels'    => $buttonStyle->showLabels() ? 'show' : 'hide',
				'alignment' => $buttonStyle->alignment(),
			),
			'styleFields'      => BuilderLabels::styleFields(),
			'profileLinks'     => $settings->profileLinks(),
		);
	}

	private function networkNames( array $networks ) {
		$names = array();
		foreach ( $networks as $network ) {
			$names[] = array(
				'id'    => $network->id(),
				'label' => BuilderLabels::network( $network->id(), $network->label() ),
			);
		}

		return $names;
	}

	private function supportedBlockApiVersion() {
		$wordpressVersion = function_exists( 'get_bloginfo' ) ? get_bloginfo( 'version' ) : '';

		return version_compare( (string) $wordpressVersion, '6.3', '>=' ) ? 3 : 1;
	}

	private function resolvedIconSet( $value ) {
		$value = $this->key( $value, 'inherit' );
		if ( 'inherit' === $value ) {
			$value = $this->settings->load()->iconSetId();
		}

		return $this->iconSets->has( $value ) ? $value : 'default';
	}

	private function icons( array $icons ) {
		$normalized = array();
		foreach ( $icons as $key => $value ) {
			$networkId = is_int( $key ) ? $value : $key;
			if ( ! is_scalar( $networkId ) ) {
				continue;
			}
			$networkId = $this->key( $networkId, '' );
			$networkId = 'twitter' === $networkId ? 'x' : $networkId;
			if ( '' !== $networkId ) {
				$normalized[ $networkId ] = 'on';
			}
		}

		return $normalized;
	}

	private function profileLinks( array $profileLinks ) {
		$normalized = array();
		foreach ( $profileLinks as $networkId => $url ) {
			$networkId = $this->key( $networkId, '' );
			$networkId = 'twitter' === $networkId ? 'x' : $networkId;
			if ( '' === $networkId || ! is_scalar( $url ) ) {
				continue;
			}
			$url = trim( (string) $url );
			if ( 'mail' === $networkId ) {
				if ( 0 !== stripos( $url, 'mailto:' ) ) {
					continue;
				}
				$address = substr( $url, 7 );
				if ( false === strpos( $address, '?' ) && false === strpos( $address, '#' ) && function_exists( 'is_email' ) && is_email( rawurldecode( $address ) ) ) {
					$normalized[ $networkId ] = 'mailto:' . rawurldecode( $address );
				}
				continue;
			}
			if ( function_exists( 'esc_url_raw' ) ) {
				$url = esc_url_raw( $url, array( 'https' ) );
			}
			if ( 0 === strpos( strtolower( $url ), 'https://' ) ) {
				$normalized[ $networkId ] = $url;
			}
		}

		return $normalized;
	}

	private function profileLinksMode( $value ) {
		$mode = strtolower( $this->key( $value, 'inherit' ) );

		return in_array( $mode, array( 'inherit', 'none', 'custom' ), true ) ? $mode : 'inherit';
	}

	private function contextPostId( $block ) {
		return is_object( $block ) && isset( $block->context['postId'] ) ? absint( $block->context['postId'] ) : 0;
	}

	private function text( $value, $fallback ) {
		$value = is_scalar( $value ) ? (string) $value : (string) $fallback;

		return function_exists( 'sanitize_text_field' ) ? sanitize_text_field( $value ) : $value;
	}

	private function key( $value, $fallback ) {
		$value = is_scalar( $value ) ? (string) $value : (string) $fallback;

		return function_exists( 'sanitize_key' ) ? sanitize_key( $value ) : strtolower( $value );
	}

	private function isPostExcluded( $contextPostId, $settings ) {
		$postId = absint( $contextPostId );
		if ( ! $postId && function_exists( 'in_the_loop' ) && in_the_loop() && function_exists( 'get_the_ID' ) ) {
			$postId = absint( get_the_ID() );
		}
		if ( ! $postId && function_exists( 'get_queried_object' ) ) {
			$queriedObject = get_queried_object();
			if ( $queriedObject instanceof \WP_Post ) {
				$postId = absint( $queriedObject->ID );
			}
		}
		if ( ! $postId ) {
			return false;
		}
		if ( function_exists( 'get_post_meta' ) && 'on' === get_post_meta( $postId, $this->config->disabledMetaKey(), true ) ) {
			return true;
		}
		if ( function_exists( 'get_post' ) ) {
			$post = get_post( $postId );
			if ( $post instanceof \WP_Post ) {
				return $this->excludedContent->matches(
					$post->ID,
					$post->post_name,
					$post->post_title,
					$settings->excludedContent()
				);
			}
		}

		return false;
	}
}
