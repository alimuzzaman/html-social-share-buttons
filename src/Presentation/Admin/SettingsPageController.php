<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;

final class SettingsPageController {
	private $ajax;
	private $assets;
	private $config;

	public function __construct(
		SettingsAjaxController $ajax,
		SettingsAssetEnqueuer $assets,
		PluginConfig $config
	) {
		$this->ajax = $ajax;
		$this->assets = $assets;
		$this->config = $config;
	}

	public function registerHooks() {
		add_action( 'admin_menu', array( $this, 'registerMenu' ) );
		add_action( 'admin_init', array( $this, 'registerSettings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueAssets' ), 20 );
		add_filter(
			'plugin_action_links_' . plugin_basename( $this->config->paths()->file() ),
			array( $this, 'pluginActionLinks' )
		);
		$this->ajax->registerHooks();
	}

	public function registerMenu() {
		add_submenu_page(
			'options-general.php',
			__( 'HTML Social Share', 'html-social-share-buttons' ),
			__( 'HTML Social Share', 'html-social-share-buttons' ),
			'manage_options',
			$this->config->settingsPage(),
			array( $this, 'renderPage' )
		);
	}

	public function registerSettings() {
		register_setting(
			$this->config->settingsGroup(),
			$this->config->optionName(),
			array( $this, 'sanitizeAdmin' )
		);
	}

	public function enqueueAssets( $hook ) {
		$this->assets->enqueue( $hook );
	}

	public function sanitizeAdmin( $input ) {
		// register_setting also filters programmatic option writes in admin requests.
		// Only the Settings API form owns the retired-control preservation policy.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress options.php verifies the settings nonce before calling sanitize_callback.
		$optionPage = ( isset( $_POST['option_page'] ) && is_string( $_POST['option_page'] ) )
			? sanitize_key( wp_unslash( $_POST['option_page'] ) )
			: '';
		$action     = ( isset( $_POST['action'] ) && is_string( $_POST['action'] ) )
			? sanitize_key( wp_unslash( $_POST['action'] ) )
			: '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if (
			$this->config->settingsGroup() === $optionPage &&
			'update' === $action
		) {
			return $this->ajax->sanitizeAdmin( is_array( $input ) ? $input : array() );
		}

		return $this->sanitize( $input );
	}

	public function sanitize( $input ) {
		return is_array( $input ) ? $this->ajax->sanitize( $input ) : array();
	}

	public function pluginActionLinks( $links ) {
		$links = is_array( $links ) ? $links : array();
		$settingsLink = '<a href="options-general.php?page=' .
			esc_attr( $this->config->settingsPage() ) . '">' .
			__( 'Settings', 'html-social-share-buttons' ) .
			'</a>';
		array_unshift( $links, $settingsLink );

		return $links;
	}

	/** Historical public callback aliases; the canonical controller retains ownership. */
	public function searchContent() {
		return $this->ajax->search();
	}

	public function saveSettings() {
		return $this->ajax->save();
	}

	public function iconSet() {
		return $this->ajax->iconSet();
	}

	public function iconSetPreview() {
		return $this->ajax->iconSetPreview();
	}

	public function iconSetDetails() {
		return $this->ajax->iconSetDetails();
	}

	public function renderPage() {
		?>
		<div class="wrap zmsh-settings-wrap">
			<div class="zm_settings_page_header">
				<h1 class="zm_options_page_heading"><?php esc_html_e( 'HTML Social Share Buttons', 'html-social-share-buttons' ); ?></h1>
				<p class="zm_settings_page_subtitle"><?php esc_html_e( 'Configure share buttons, placement, and output format from a single settings page.', 'html-social-share-buttons' ); ?></p>
			</div>
			<form id="zm-social-share-settings" class="zm_settings" method="post" action="options.php">
				<?php settings_fields( $this->config->settingsGroup() ); ?>
				<div id="zmsh-react-settings-root">
					<div class="zm_settings_loader zm_settings_loader--html" role="status" aria-live="polite">
						<span class="zm_settings_loader_spinner" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Loading settings...', 'html-social-share-buttons' ); ?></span>
					</div>
					<noscript>
						<p class="notice notice-error"><?php esc_html_e( 'JavaScript is required to load and save HTML Social Share Buttons settings.', 'html-social-share-buttons' ); ?></p>
					</noscript>
				</div>
				<?php submit_button( __( 'Save Changes', 'html-social-share-buttons' ), 'primary', 'submit', true, array( 'disabled' => 'disabled' ) ); ?>
			</form>
		</div>
		<?php
	}
}
