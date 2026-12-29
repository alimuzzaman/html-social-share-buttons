<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Elementor;

use Alimuzzaman\HtmlSocialShareButtons\Presentation\Rendering\RenderFacade;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\AssetCollector;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;

/**
 * What the Elementor elements of this plugin have in common: their services, the styles they name and
 * the controls for the look of a button row.
 *
 * Elementor loads this class only after its Widget_Base class is available.
 */
abstract class ElementorElement extends \Elementor\Widget_Base {
	private static $configuredDependencies = array();
	protected $renderer;
	protected $settings;
	protected $iconSets;
	protected $networks;
	protected $assets;
	protected $config;
	/** The settings of one saved element. The widget type itself has none. */
	private $elementSettings = null;

	/**
	 * Elementor creates a new widget instance for each stored element using its
	 * standard ($data, $args) constructor.  The registrar configures the
	 * canonical services once before it registers the widget types.  The
	 * dependency-injected form remains available for direct integration callers
	 * and contract tests.
	 */
	public function __construct(
		$rendererOrData = array(),
		$settingsOrArgs = null,
		$iconSets = null,
		$networks = null,
		$assets = null,
		$config = null
	) {
		$elementData = array();
		$elementArgs = array();
		if ( $rendererOrData instanceof RenderFacade ) {
			$this->setDependencies(
				$rendererOrData,
				$settingsOrArgs,
				$iconSets,
				$networks,
				$assets,
				$config
			);
		} else {
			$this->setConfiguredDependencies();
			$elementData = is_array( $rendererOrData ) ? $rendererOrData : array();
			$elementArgs = is_array( $settingsOrArgs ) ? $settingsOrArgs : array();
			if ( ! empty( $elementData ) ) {
				$this->elementSettings = isset( $elementData['settings'] ) && is_array( $elementData['settings'] )
					? $elementData['settings'] : array();
			}
		}

		/* Elementor initializes its internal data in Widget_Base::__construct(). */
		if ( is_callable( array( get_parent_class( self::class ), '__construct' ) ) ) {
			parent::__construct( $elementData, $elementArgs );
		}
	}

	public static function configureDependencies(
		RenderFacade $renderer,
		SettingsRepository $settings,
		IconSetRegistry $iconSets,
		NetworkRegistry $networks,
		AssetCollector $assets,
		PluginConfig $config
	) {
		self::$configuredDependencies = array(
			'renderer' => $renderer,
			'settings' => $settings,
			'iconSets' => $iconSets,
			'networks' => $networks,
			'assets'   => $assets,
			'config'   => $config,
		);
	}

	private function setDependencies(
		$renderer,
		$settings,
		$iconSets,
		$networks,
		$assets,
		$config
	) {
		$this->renderer = $renderer;
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->networks = $networks;
		$this->assets = $assets;
		$this->config = $config;
	}

	private function setConfiguredDependencies() {
		$dependencies = self::$configuredDependencies;
		if (
			! isset( $dependencies['renderer'] ) ||
			! $dependencies['renderer'] instanceof RenderFacade ||
			! isset( $dependencies['settings'] ) ||
			! $dependencies['settings'] instanceof SettingsRepository ||
			! isset( $dependencies['iconSets'] ) ||
			! $dependencies['iconSets'] instanceof IconSetRegistry ||
			! isset( $dependencies['networks'] ) ||
			! $dependencies['networks'] instanceof NetworkRegistry ||
			! isset( $dependencies['assets'] ) ||
			! $dependencies['assets'] instanceof AssetCollector ||
			! isset( $dependencies['config'] ) ||
			! $dependencies['config'] instanceof PluginConfig
		) {
			throw new \RuntimeException( 'Elementor share widget dependencies have not been configured.' );
		}

		$this->setDependencies(
			$dependencies['renderer'],
			$dependencies['settings'],
			$dependencies['iconSets'],
			$dependencies['networks'],
			$dependencies['assets'],
			$dependencies['config']
		);
	}

	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Elementor asks a saved element for its styles when the page is saved, and loads the list in the
	 * head for visitors. For the page inside the editor it asks the widget type, which has no settings.
	 */
	public function get_style_depends() {
		return null === $this->elementSettings || $this->isPreviewPage()
			? $this->stylesOfEveryChoice()
			: $this->stylesOfElement( $this->elementSettings );
	}

	/**
	 * The styles of an element with these settings, which leave out what still has its default value.
	 *
	 * @return string[]
	 */
	abstract protected function stylesOfElement( array $settings );

	/**
	 * Elementor keeps the list with the page. What the plugin settings decide stands in it under a name
	 * of its own, so a later change of the settings needs no new list.
	 *
	 * @return string[]
	 */
	protected function stylesOfRow( array $settings, $hasNativeShare = false ) {
		$iconSet = $this->ownIconSet( isset( $settings['iconset'] ) ? $settings['iconset'] : 'inherit' );
		$handles = array(
			'' === $iconSet ? ElementorRegistrar::SITE_ICON_SET_STYLE : 'social-share-' . $iconSet,
			ElementorRegistrar::SITE_APPEARANCE_STYLE,
		);
		$ownStyle = new ButtonStyle();
		if ( array() !== $ownStyle->with( $settings )->modifiers() ) {
			$handles[] = $this->config->buttonAppearanceStyleHandle();
		}
		if ( $hasNativeShare ) {
			$handles[] = 'social-share-hssb-native-share';
		}

		return $handles;
	}

	protected function stylesOfEveryChoice() {
		$handles = array();
		foreach ( $this->iconSets->all() as $iconSet ) {
			$handles[] = 'social-share-' . sanitize_key( $iconSet->id() );
		}
		$settings = $this->settings->load();
		// The page inside the editor shows a choice before it is saved.
		$isPreviewPage = $this->isPreviewPage();
		if ( $settings->needsAppearanceStylesheet() || $isPreviewPage ) {
			$handles[] = $this->config->buttonAppearanceStyleHandle();
		}
		$networkStates = $settings->networkStates();
		if ( ! empty( $networkStates['native'] ) || $isPreviewPage ) {
			$handles[] = 'social-share-hssb-native-share';
		}

		return $handles;
	}

	protected function addIconSetControls( array $iconSets ) {
		$this->add_control(
			'iconset',
			array(
				'label'   => esc_html__( 'Icon set', 'html-social-share-buttons' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $iconSets,
				'default' => 'inherit',
			)
		);

		$this->add_control(
			'iconset_type',
			array(
				'label'   => esc_html__( 'Button shape', 'html-social-share-buttons' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $this->shapeOptions(),
				'default' => 'square',
			)
		);
	}

	protected function addStyleControls( array $fields ) {
		$this->start_controls_section(
			'style_section',
			array(
				'label' => esc_html__( 'Appearance', 'html-social-share-buttons' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		foreach ( $fields as $name => $field ) {
			$this->add_control(
				$name,
				array(
					'label'   => $field['label'],
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $field['options'],
					'default' => 'inherit',
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * @param string $selectedId The historical Default pack stands in the list only when this is its ID.
	 */
	protected function iconSetOptions( $selectedId ) {
		$options = array(
			'inherit' => __( 'Inherit from plugin settings', 'html-social-share-buttons' ),
		);
		foreach ( IconSetSelectionPolicy::choices( $this->iconSets, $selectedId ) as $iconSet ) {
			$options[ $iconSet->id() ] = BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() );
		}

		return $options;
	}

	private function shapeOptions() {
		$options = array();
		foreach ( $this->iconSets->all() as $iconSet ) {
			foreach ( $iconSet->shapes() as $shape ) {
				$options[ $shape ] = BuilderLabels::shape( $shape, ucfirst( $shape ) );
			}
		}

		return empty( $options ) ? array( 'square' => BuilderLabels::shape( 'square', 'Square' ) ) : $options;
	}

	protected function networkOptions() {
		$options = array();
		// Elementor saves a selection in the order of this list.
		foreach ( $this->networks->inOrder( array_keys( $this->settings->load()->networkStates() ) ) as $network ) {
			$options[ $network->id() ] = BuilderLabels::network( $network->id(), $network->label() );
		}

		return $options;
	}

	/**
	 * What a saved element prints with. An icon set that left with its add-on gives way to the one in the
	 * plugin settings, as in the list of styles.
	 */
	protected function settingsOfRow() {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		$iconSet = $this->ownIconSet( isset( $settings['iconset'] ) ? $settings['iconset'] : 'inherit' );

		return array( 'iconset' => '' === $iconSet ? 'inherit' : $iconSet ) + $settings;
	}

	/**
	 * The icon set that an element names itself, or nothing when it follows the plugin settings.
	 */
	protected function ownIconSet( $iconSet ) {
		$iconSet = sanitize_key( $this->scalar( $iconSet, 'inherit' ) );

		return 'inherit' !== $iconSet && $this->iconSets->has( $iconSet ) ? $iconSet : '';
	}

	/**
	 * The networks of an element, or the default ones when it has no list. An empty list stays empty.
	 */
	protected function chosenNetworks( array $settings, array $defaults ) {
		$icons = isset( $settings['icons'] ) && is_array( $settings['icons'] ) ? $settings['icons'] : $defaults;
		$normalized = array();
		foreach ( $icons as $networkId ) {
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

	protected function scalar( $value, $fallback ) {
		return is_scalar( $value ) ? (string) $value : (string) $fallback;
	}

	protected function printElement( $html ) {
		if ( '' === $html ) {
			return;
		}
		if ( $this->isEditorPreview() ) {
			echo $this->assets->inlineIconStyles( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo wp_kses_post( $html );
	}

	/**
	 * The editor asks for one widget again after each change.
	 */
	private function isEditorPreview() {
		return $this->elementorConfirms( 'editor', 'is_edit_mode' );
	}

	/**
	 * The page inside the editor's frame, which loads the styles of every widget.
	 */
	private function isPreviewPage() {
		return $this->elementorConfirms( 'preview', 'is_preview_mode' );
	}

	private function elementorConfirms( $part, $method ) {
		$elementor = class_exists( '\\Elementor\\Plugin' ) ? \Elementor\Plugin::$instance : null;

		return is_object( $elementor )
			&& isset( $elementor->{$part} )
			&& is_object( $elementor->{$part} )
			&& method_exists( $elementor->{$part}, $method )
			&& $elementor->{$part}->{$method}();
	}
}
