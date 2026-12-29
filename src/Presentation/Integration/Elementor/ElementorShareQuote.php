<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Elementor;

use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\ShareQuote;

/**
 * The share quote as an Elementor element.
 */
final class ElementorShareQuote extends ElementorElement {
	public function get_name() {
		return $this->config->elementorShareQuoteName();
	}

	public function get_title() {
		return esc_html__( 'HTML Share Quote', 'html-social-share-buttons' );
	}

	public function get_icon() {
		return 'eicon-blockquote';
	}

	protected function stylesOfElement( array $settings ) {
		$icons = $this->chosenNetworks( $settings, ShareQuote::DEFAULT_NETWORKS );
		$isEmpty = isset( $settings['quote'] ) && '' === trim( $this->scalar( $settings['quote'], '' ) );

		return $isEmpty || empty( $icons ) ? array() : $this->stylesOfRow( $settings, isset( $icons['native'] ) );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => esc_html__( 'Quote', 'html-social-share-buttons' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'quote',
			array(
				'label'   => esc_html__( 'Quote', 'html-social-share-buttons' ),
				'type'    => \Elementor\Controls_Manager::TEXTAREA,
				'default' => esc_html__( 'Write the quote…', 'html-social-share-buttons' ),
			)
		);

		$this->add_control(
			'citation',
			array(
				'label'       => esc_html__( 'Quote source', 'html-social-share-buttons' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Add a source (optional)', 'html-social-share-buttons' ),
				'default'     => '',
				'label_block' => true,
			)
		);

		$this->addIconSetControls( $this->iconSetOptions( $this->settings->load()->iconSetId() ) );

		$this->add_control(
			'icons',
			array(
				'label'       => esc_html__( 'Networks', 'html-social-share-buttons' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'multiple'    => true,
				'description' => esc_html__(
					'Without a network the quote shows no buttons. Native share adds frontend JavaScript.',
					'html-social-share-buttons'
				),
				'options'     => array_diff_key( $this->networkOptions(), array_flip( ShareQuote::NETWORKS_WITHOUT_TEXT ) ),
				'default'     => ShareQuote::DEFAULT_NETWORKS,
				'label_block' => true,
			)
		);

		// A browser moves a quote in on both sides, and Elementor has no field that takes this away. In a
		// classic theme it can be all that marks a quote, so there it stays.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			$this->add_control(
				'quote_margins',
				array(
					'type'      => \Elementor\Controls_Manager::HIDDEN,
					'default'   => 'none',
					'selectors' => array( '{{WRAPPER}} blockquote' => 'margin-top: 0; margin-left: 0; margin-right: 0;' ),
				)
			);
		}

		$this->end_controls_section();
		$this->addStyleControls( BuilderLabels::styleFields() );
	}

	protected function render() {
		$quote = new ShareQuote( $this->renderer, $this->settings, $this->iconSets, $this->assets );

		$this->printElement( $quote->render( $this->settingsOfRow(), $this->config->elementorWrapperClass() ) );
	}
}
