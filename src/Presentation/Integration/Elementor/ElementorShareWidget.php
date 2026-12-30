<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Elementor;

use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetSelectionPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;

/**
 * Canonical Elementor implementation for the historic widget type.
 */
class ElementorShareWidget extends ElementorElement {
	const DEFAULT_NETWORKS = array( 'facebook', 'x', 'linkedin', 'pinterest', 'mail' );

	public function get_name() {
		return $this->config->elementorWidgetName();
	}

	public function get_title() {
		return esc_html__( 'Html Social Share', 'html-social-share-buttons' );
	}

	public function get_icon() {
		return 'eicon-share';
	}

	protected function stylesOfElement( array $settings ) {
		$icons = $this->chosenNetworks( $settings, self::DEFAULT_NETWORKS );

		return empty( $icons ) ? array() : $this->stylesOfRow( $settings, isset( $icons['native'] ) );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => esc_html__( 'Share buttons', 'html-social-share-buttons' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => esc_html__( 'Title', 'html-social-share-buttons' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Share this page', 'html-social-share-buttons' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => esc_html__( 'Show the title above the buttons', 'html-social-share-buttons' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		/*
		 * Elementor caches one control schema for both new and stored widgets.
		 * Keep the legacy value in that schema so old elements can hydrate it;
		 * the editor-only script hides it unless the current element selected it.
		 */
		$this->addIconSetControls( $this->iconSetOptions( IconSetSelectionPolicy::LEGACY_DEFAULT_ID ) );

		$this->add_control(
			'icons',
			array(
				'label'       => esc_html__( 'Networks', 'html-social-share-buttons' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'multiple'    => true,
				'description' => esc_html__(
					'Keep at least one network selected. Clearing all networks hides this widget on the frontend. Copy link, Print and Native share add frontend JavaScript.',
					'html-social-share-buttons'
				),
				'options'     => $this->networkOptions(),
				'default'     => self::DEFAULT_NETWORKS,
				'label_block' => true,
			)
		);

		$this->add_control(
			'profile_links_mode',
			array(
				'label'   => esc_html__( 'Profile links', 'html-social-share-buttons' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'inherit' => esc_html__( 'Show configured profile links', 'html-social-share-buttons' ),
					'none'    => esc_html__( 'Hide profile links in this widget', 'html-social-share-buttons' ),
				),
				'default' => 'inherit',
			)
		);

		$this->end_controls_section();
		$this->addStyleControls( BuilderLabels::styleFields() );
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		$icons = $this->chosenNetworks( $settings, self::DEFAULT_NETWORKS );
		if ( empty( $icons ) ) {
			return;
		}

		$outcome = $this->renderer->render(
			array(
				'title'              => sanitize_text_field(
					$this->scalar( isset( $settings['title'] ) ? $settings['title'] : '', '' )
				),
				'show_title'         => isset( $settings['show_title'] ) && 'yes' === $settings['show_title'],
				'iconset'            => $this->resolveIconSet(
					isset( $settings['iconset'] ) ? $settings['iconset'] : 'inherit'
				),
				'iconset_type'       => $this->resolveShape(
					isset( $settings['iconset_type'] ) ? $settings['iconset_type'] : 'square'
				),
				'icons'              => $icons,
				'class'              => $this->config->elementorWrapperClass(),
				'profile_links'      => $this->profileLinks( $settings ),
				'profile_links_mode' => $this->profileLinksMode(
					isset( $settings['profile_links_mode'] ) ? $settings['profile_links_mode'] : 'inherit'
				),
			) + ButtonStyle::choicesIn( $settings )
		);
		$this->assets->collect( $outcome );
		$this->printElement( $outcome->html() );
	}

	private function resolveIconSet( $iconSet ) {
		$iconSet = $this->ownIconSet( $iconSet );

		return '' === $iconSet ? $this->settings->load()->iconSetId() : $iconSet;
	}

	private function resolveShape( $shape ) {
		$shape = sanitize_key( $this->scalar( $shape, 'square' ) );

		return '' === $shape ? 'square' : $shape;
	}

	private function profileLinks( array $settings ) {
		if ( array_key_exists( 'profile_links', $settings ) ) {
			return is_array( $settings['profile_links'] ) ? $settings['profile_links'] : array();
		}

		return $this->settings->load()->profileLinks();
	}

	private function profileLinksMode( $value ) {
		$mode = strtolower( $this->scalar( $value, 'inherit' ) );

		return in_array( $mode, array( 'inherit', 'none', 'custom' ), true ) ? $mode : 'inherit';
	}
}
