<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Elementor;

use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ProfileLinks;

/**
 * Links to the profiles of a site as an Elementor element.
 */
final class ElementorProfileLinks extends ElementorElement {
	/* Elementor leaves a default value out of a saved element. */
	const DEFAULT_NETWORK = 'facebook';

	public function get_name() {
		return $this->config->elementorProfileLinksName();
	}

	public function get_title() {
		return esc_html__( 'HTML Social Links', 'html-social-share-buttons' );
	}

	public function get_icon() {
		return 'eicon-social-icons';
	}

	/**
	 * Also for a site without profile links. They can come later, and the page keeps its list.
	 */
	protected function stylesOfElement( array $settings ) {
		return $this->stylesOfRow( $settings );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => esc_html__( 'Profile links', 'html-social-share-buttons' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => esc_html__( 'Title', 'html-social-share-buttons' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Follow us', 'html-social-share-buttons' ),
				'label_block' => true,
			)
		);

		$networks = $this->profileNetworkOptions();
		$link = new \Elementor\Repeater();
		$link->add_control(
			'network',
			array(
				'label'   => esc_html__( 'Network', 'html-social-share-buttons' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $networks,
				'default' => self::DEFAULT_NETWORK,
			)
		);
		$link->add_control(
			'address',
			array(
				'label'       => esc_html__( 'Address', 'html-social-share-buttons' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => 'https://',
				'description' => esc_html__( 'Leave it empty to use the address in the plugin settings.', 'html-social-share-buttons' ),
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_control(
			'links',
			array(
				'label'         => esc_html__( 'Links', 'html-social-share-buttons' ),
				'type'          => \Elementor\Controls_Manager::REPEATER,
				'fields'        => $link->get_controls(),
				// The name of a network can hold the characters that end this template.
				'title_field'   => '<# var names = ' . wp_json_encode( $networks, JSON_HEX_TAG ) . '; #>{{ names[ network ] || network }}',
				'default'       => array(),
				'prevent_empty' => false,
			)
		);
		// Elementor prints no description under a list.
		$this->add_control(
			'links_help',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Without a link here, all profile links in the plugin settings show.', 'html-social-share-buttons' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->addIconSetControls( $this->iconSetOptions( $this->settings->load()->iconSetId() ) );
		$this->end_controls_section();
		$this->addStyleControls( array_diff_key( BuilderLabels::styleFields(), array( 'labels' => '' ) ) );
	}

	protected function render() {
		$settings = $this->settingsOfRow();
		$chosen = array();
		foreach ( isset( $settings['links'] ) && is_array( $settings['links'] ) ? $settings['links'] : array() as $link ) {
			$networkId = $this->scalar( isset( $link['network'] ) ? $link['network'] : null, self::DEFAULT_NETWORK );
			$chosen += array( $networkId => isset( $link['address'] ) ? $link['address'] : '' );
		}
		$links = new ProfileLinks( $this->renderer, $this->settings, $this->iconSets, $this->assets );

		$this->printElement( $links->renderChosen( $chosen, $settings, $this->config->elementorWrapperClass() ) );
	}

	private function profileNetworkOptions() {
		$options = array();
		foreach ( $this->networks->forProfileLinks() as $networkId => $network ) {
			$options[ $networkId ] = BuilderLabels::network( $networkId, $network->label() );
		}

		return $options;
	}
}
