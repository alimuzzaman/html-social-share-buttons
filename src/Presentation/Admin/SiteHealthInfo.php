<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Application\Content\ExcludedContentPolicy;
use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsStateStore;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\IconSet\IconSetRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\BetterLinks;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration\WooCommerce;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend\SocialPreviewTags;

/**
 * The settings under Tools > Site Health > Info. People copy that page into public forums, so
 * it holds no address, no typed text and no name of a page. The values stay in English for the
 * same reason.
 */
final class SiteHealthInfo {
	private $settings;
	private $iconSets;
	private $config;
	private $excluded;

	public function __construct( SettingsStateStore $settings, IconSetRegistry $iconSets, PluginConfig $config, ExcludedContentPolicy $excluded ) {
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->config = $config;
		$this->excluded = $excluded;
	}

	public function registerHooks() {
		add_filter( 'debug_information', array( $this, 'describe' ) );
	}

	public function describe( $sections ) {
		if ( ! is_array( $sections ) ) {
			return $sections;
		}
		$settings = $this->settings->load();
		$placements = $settings->placements();
		$postTypes = $settings->postTypes();
		$style = $settings->buttonStyle();
		$color = ButtonStyle::COLOR_OWN === $style->color() ? $style->color() . ' ' . $style->ownColor() : $style->color();

		$fields = array(
			'saved'         => array( __( 'Settings saved', 'html-social-share-buttons' ), is_array( $this->settings->readStored( null ) ) ? 'yes' : 'no, the defaults are in use' ),
			'icon_set'      => array( __( 'Icon set', 'html-social-share-buttons' ), $this->iconSets->has( $settings->iconSetId() ) ? $settings->iconSetId() : $this->names( array( $settings->iconSetId() ) ) . ' (not available)' ),
			'appearance'    => array( __( 'Button appearance', 'html-social-share-buttons' ), $settings->buttonAppearance() ),
			'size'          => array( __( 'Button size', 'html-social-share-buttons' ), $style->size() ),
			'color'         => array( __( 'Button color', 'html-social-share-buttons' ), $color ),
			'left'          => array( __( 'Left side', 'html-social-share-buttons' ), $this->buttons( $settings, Placement::LEFT, $placements[ Placement::LEFT ] ) ),
			'right'         => array( __( 'Right side', 'html-social-share-buttons' ), $this->buttons( $settings, Placement::RIGHT, $placements[ Placement::RIGHT ] ) ),
			'before_post'   => array( __( 'Before post', 'html-social-share-buttons' ), $this->buttons( $settings, Placement::BEFORE_CONTENT, $placements[ Placement::BEFORE_CONTENT ] ) ),
			'after_post'    => array( __( 'After post', 'html-social-share-buttons' ), $this->buttons( $settings, Placement::AFTER_CONTENT, $placements[ Placement::AFTER_CONTENT ] ) ),
			'product'       => array(
				__( 'Share buttons under the product summary', 'html-social-share-buttons' ),
				$this->buttons( $settings, Placement::PRODUCT_SUMMARY, $settings->productSummary() ) .
					( $settings->productSummary() && ! WooCommerce::isActive() ? ' (WooCommerce is not active)' : '' ),
			),
			'profile_links' => array( __( 'Social profile links', 'html-social-share-buttons' ), $this->networks( $settings->profileLinks() ) ),
			'post_types'    => array( __( 'Automatic placement post types', 'html-social-share-buttons' ), $postTypes ? $this->names( $postTypes ) : 'all' ),
			'preview_tags'  => array( __( 'Add social preview tags', 'html-social-share-buttons' ), $this->previewTags( $settings ) ),
			'short_links'   => array(
				__( 'Share BetterLinks short links', 'html-social-share-buttons' ),
				$this->state( $settings->useBetterLinks() ) . ( $settings->useBetterLinks() && ! BetterLinks::isActive() ? ' (BetterLinks is not active)' : '' ),
			),
			'browser_url'   => array( __( 'Use browser URL for sharing', 'html-social-share-buttons' ), $this->state( $settings->useBrowserUrl() ) ),
			'small_window'  => array( __( 'Open share links in a small window', 'html-social-share-buttons' ), $this->state( $settings->openInPopup() ) ),
			'checkout'      => array( __( 'Hide automatic buttons on the cart, checkout and account pages', 'html-social-share-buttons' ), $this->state( $settings->hideOnCustomerPages() ) ),
			'excluded'      => array( __( 'Exclude pages or posts', 'html-social-share-buttons' ), (string) count( $this->excluded->identifiers( $settings->excludedContent() ) ) ),
			'author'        => array( __( 'Current user (content author)', 'html-social-share-buttons' ), $this->audience( $settings->showForCurrentUser() ) ),
			'logged_in'     => array( __( 'Other logged-in users', 'html-social-share-buttons' ), $this->audience( $settings->showForLoggedInUser() ) ),
			'logged_out'    => array( __( 'Logged-out users', 'html-social-share-buttons' ), $this->audience( $settings->showForLoggedOutUser() ) ),
			'remove_data'   => array( __( 'Remove plugin data on uninstall', 'html-social-share-buttons' ), $this->state( $settings->deleteDataOnUninstall() ) ),
		);

		$sections[ $this->config->textDomain() ] = array(
			'label'  => __( 'HTML Social Share Buttons', 'html-social-share-buttons' ),
			'fields' => array_map(
				static function ( $field ) {
					return array(
						'label' => $field[0],
						'value' => $field[1],
					);
				},
				$fields
			),
		);

		return $sections;
	}

	private function buttons( Settings $settings, $placement, $isOn ) {
		// Automatic buttons show every listed network, also one with the value false.
		return $isOn ? $this->networks( $settings->networksFor( $placement ) ) : 'off';
	}

	private function previewTags( Settings $settings ) {
		$provider = $settings->socialPreviewTags() ? SocialPreviewTags::activeProvider() : '';

		return $this->state( $settings->socialPreviewTags() ) . ( '' === $provider ? '' : ' (' . $provider . ' prints its own)' );
	}

	/**
	 * An old option can have `twitter` beside `x`.
	 */
	private function networks( array $networks ) {
		$old = isset( $networks['twitter'] );
		unset( $networks['twitter'] );

		return $this->names( array_keys( $networks + ( $old ? array( 'x' => true ) : array() ) ) );
	}

	/**
	 * A damaged option can hold any text in place of a name.
	 */
	private function names( array $ids ) {
		$names = array();
		foreach ( $ids as $id ) {
			$names[] = preg_match( '/^[a-z0-9_-]+$/iD', (string) $id ) ? (string) $id : 'unknown';
		}

		return $names ? implode( ', ', array_unique( $names ) ) : 'none';
	}

	private function audience( $sees ) {
		return $sees ? 'see the buttons' : 'do not see the buttons';
	}

	private function state( $isOn ) {
		return $isOn ? 'on' : 'off';
	}
}
