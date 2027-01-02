<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsRepository;

/**
 * A suggestion for the privacy policy of the site, under Settings > Privacy > Policy Guide.
 */
final class PrivacyPolicyText {
	private $settings;

	public function __construct( SettingsRepository $settings ) {
		$this->settings = $settings;
	}

	public function registerHooks() {
		add_action( 'admin_init', array( $this, 'suggest' ) );
	}

	public function suggest() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'HTML Social Share Buttons', 'html-social-share-buttons' ),
			wp_kses_post( $this->text() )
		);
	}

	private function text() {
		$paragraphs = array(
			__( 'Our share buttons and profile links are plain links. When you open a page, they send nothing to the social networks. They store no cookies, and they do not record who shares what.', 'html-social-share-buttons' ),
			__( 'When you use a share button, your browser or an app on your device opens the service that you chose. That service gets the address of the page, and often its title and an image. A profile link opens our page at a service. In both cases the service also gets what your browser always sends, such as your IP address. From then on the privacy policy of that service applies. The buttons for email and text messages open a draft in an app, and nobody gets it until you send it. The buttons that copy the link or print the page do their work on your device.', 'html-social-share-buttons' ),
		);
		if ( $this->settings->load()->useBetterLinks() ) {
			$paragraphs[] = __( 'The links that you share may be short links of this site. When somebody opens one, this site can count that visit.', 'html-social-share-buttons' );
		}

		return '<p class="privacy-policy-tutorial">' .
			esc_html__( 'This plugin collects no personal data. An icon set or a button from another plugin can behave differently, so check those too.', 'html-social-share-buttons' ) .
			'</p><p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'html-social-share-buttons' ) . '</strong> ' .
			implode( '</p><p>', array_map( 'esc_html', $paragraphs ) ) . '</p>';
	}
}
