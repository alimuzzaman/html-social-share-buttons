<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Application\Settings\SettingsStateStore;
use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\SettingsDefaults;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsCodec;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\OptionSettingsRequestMapper;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings\SettingsRequestSanitizer;
use InvalidArgumentException;

final class SettingsAjaxController {
	private $settings;
	private $sanitizer;
	private $mapper;
	private $content;
	private $iconSets;
	private $config;
	private $networks;
	private $ownNetworks;
	private $persistingReplacement = false;

	public function __construct(
		SettingsStateStore $settings,
		SettingsRequestSanitizer $sanitizer,
		OptionSettingsRequestMapper $mapper,
		ExcludedContentLookup $content,
		IconSetPayloadBuilder $iconSets,
		PluginConfig $config,
		NetworkRegistry $networks,
		NetworkRegistry $ownNetworks
	) {
		$this->settings = $settings;
		$this->sanitizer = $sanitizer;
		$this->mapper = $mapper;
		$this->content = $content;
		$this->iconSets = $iconSets;
		$this->config = $config;
		$this->networks = $networks;
		$this->ownNetworks = $ownNetworks;
	}

	public function registerHooks() {
		add_action( 'wp_ajax_' . $this->config->settingsAjaxSaveAction(), array( $this, 'save' ) );
		add_action( 'wp_ajax_' . $this->config->settingsAjaxSearchAction(), array( $this, 'search' ) );
		add_action( 'wp_ajax_' . $this->config->settingsAjaxExportAction(), array( $this, 'export' ) );
		add_action( 'wp_ajax_' . $this->config->settingsAjaxImportAction(), array( $this, 'import' ) );
		add_action( 'wp_ajax_' . $this->config->settingsAjaxResetAction(), array( $this, 'reset' ) );
		add_action( 'wp_ajax_' . $this->config->iconSetAjaxGetAction(), array( $this, 'iconSet' ) );
		add_action( 'wp_ajax_' . $this->config->iconSetAjaxPreviewAction(), array( $this, 'iconSetPreview' ) );
		add_action( 'wp_ajax_' . $this->config->iconSetAjaxDetailsAction(), array( $this, 'iconSetDetails' ) );
	}

	public function search() {
		$this->verifySettingsRequest(
			__( 'You are not allowed to search content.', 'html-social-share-buttons' )
		);
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified by verifySettingsRequest().
		$query = ( isset( $_POST['query'] ) && is_string( $_POST['query'] ) )
			? sanitize_text_field( wp_unslash( $_POST['query'] ) )
			: '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$query = trim( $query );
		if ( strlen( $query ) < 2 ) {
			wp_send_json_success( array() );
		}
		$query = function_exists( 'mb_substr' ) ? mb_substr( $query, 0, 100 ) : substr( $query, 0, 100 );
		wp_send_json_success( $this->content->search( $query ) );
	}

	public function save() {
		$this->verifySettingsRequest(
			__( 'You are not allowed to change these settings.', 'html-social-share-buttons' )
		);
		$serialized = isset( $_POST['settings'] ) && is_string( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '';
		$formData = array();
		parse_str( $serialized, $formData );
		if ( empty( $formData[ $this->config->optionName() ] ) || ! is_array( $formData[ $this->config->optionName() ] ) ) {
			wp_send_json_error( array( 'message' => __( 'No settings were received.', 'html-social-share-buttons' ) ), 400 );
		}

		$stored = $this->persist( $this->withKnownLists( $formData[ $this->config->optionName() ] ) );
		if ( false === $stored ) {
			wp_send_json_error( array( 'message' => __( 'Settings could not be saved. Try again.', 'html-social-share-buttons' ) ), 500 );
		}
		wp_send_json_success(
			array(
				'message' => __( 'Settings saved.', 'html-social-share-buttons' ),
				'options' => $stored,
			)
		);
	}

	public function export() {
		$this->verifySettingsRequest(
			__( 'You are not allowed to export these settings.', 'html-social-share-buttons' )
		);
		wp_send_json_success( $this->backup() );
	}

	public function import() {
		$this->verifySettingsRequest(
			__( 'You are not allowed to change these settings.', 'html-social-share-buttons' )
		);
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; persist() sanitizes every decoded field.
		$json = isset( $_POST['file'] ) && is_string( $_POST['file'] ) ? wp_unslash( $_POST['file'] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$this->answer( $this->restore( $json ) );
	}

	public function reset() {
		$this->verifySettingsRequest(
			__( 'You are not allowed to change these settings.', 'html-social-share-buttons' )
		);
		$this->answer( $this->restoreDefaults() );
	}

	/**
	 * The content of a settings file. Only this plugin's own settings leave the site: what
	 * add-ons store in the same option, networks included, is not part of the file.
	 */
	public function backup() {
		$mapper = $this->backupMapper();
		$stored = $this->settings->readStored( array() );
		$exported = is_array( $stored ) ? $mapper->ownedFields( $stored ) : array();

		return array(
			'plugin'   => $this->config->textDomain(),
			'version'  => $this->config->version(),
			// None of these settings may be saved yet. Then the file holds the values in use.
			'settings' => $exported ? $exported : $this->everyField( $this->settings->load(), $mapper ),
		);
	}

	/**
	 * A settings file goes through the same validation as the settings form.
	 *
	 * @param string $json The content of the file.
	 * @return array HTTP status and message. Only the status 200 means that the settings changed.
	 */
	public function restore( $json ) {
		// Some editors on Windows put a byte order mark before the text.
		$json = (string) preg_replace( '/^\xEF\xBB\xBF/', '', (string) $json );
		$data = '' !== $json && function_exists( 'json_decode' ) ? json_decode( $json, true ) : null;
		$isOurs = is_array( $data ) && isset( $data['plugin'] ) && $this->config->textDomain() === $data['plugin'];
		$settings = $isOurs && isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		// A damaged file must not reset the settings it fails to describe.
		$owned = ( new OptionSettingsRequestMapper() )->ownedFields( $settings );
		if ( empty( $settings ) || $owned !== $settings ) {
			$version = $isOurs && isset( $data['version'] ) && is_string( $data['version'] ) ? $data['version'] : '';
			if ( preg_match( '/^\d+(\.\d+)+$/', $version ) && version_compare( $version, $this->config->version(), '>' ) ) {
				/* translators: %s is a version number of this plugin, such as 4.1.2. */
				$message = __( 'This file comes from version %s of the plugin. Update the plugin on this site first.', 'html-social-share-buttons' );

				return array( 400, sprintf( $message, $version ) );
			}

			return array( 400, __( 'This is not an HTML Social Share Buttons settings file.', 'html-social-share-buttons' ) );
		}

		$mapper = $this->backupMapper();

		return false === $this->persist( $mapper->ownedFields( $settings ), $mapper )
			? array( 500, __( 'Settings could not be imported. Try again.', 'html-social-share-buttons' ) )
			: array( 200, __( 'Settings imported.', 'html-social-share-buttons' ) );
	}

	/**
	 * Gives every setting of this plugin the value it has on a new site. What add-ons store
	 * in the same option stays, networks included, because an export does not have it.
	 *
	 * @return array HTTP status and message, as for restore().
	 */
	public function restoreDefaults() {
		$mapper = $this->backupMapper();

		return false === $this->persist( $this->everyField( SettingsDefaults::create(), $mapper ), $mapper )
			? array( 500, __( 'Settings could not be reset. Try again.', 'html-social-share-buttons' ) )
			: array( 200, __( 'Settings reset.', 'html-social-share-buttons' ) );
	}

	public function iconSet() {
		$this->verifyIconSetRequest( 'iconsetId' );
		$id = sanitize_key( wp_unslash( $_POST['iconsetId'] ) );
		try {
			wp_send_json( $this->iconSets->legacyObjectPayload( $id ) );
		} catch ( InvalidArgumentException $exception ) {
			wp_die( 'Invalid iconset' );
		}
	}

	public function iconSetPreview() {
		$this->verifyIconSetRequest( 'iconsetId' );
		$id = sanitize_key( wp_unslash( $_POST['iconsetId'] ) );
		try {
			wp_die( esc_url( $this->iconSets->previewUrl( $id ) ) );
		} catch ( InvalidArgumentException $exception ) {
			wp_die( 'Invalid iconset' );
		}
	}

	public function iconSetDetails() {
		$this->verifyIconSetRequest( 'iconset' );
		$id = sanitize_key( wp_unslash( $_POST['iconset'] ) );
		try {
			wp_send_json( $this->iconSets->iconNames( $id, array_keys( $this->settings->load()->networkStates() ) ) );
		} catch ( InvalidArgumentException $exception ) {
			wp_die( 'Invalid iconset' );
		}
	}

	/**
	 * Public so the Settings API callback and thin legacy wrapper can delegate
	 * without duplicating validation or persistence rules.
	 */
	public function sanitize( array $input ) {
		if ( $this->persistingReplacement ) {
			return $input;
		}
		$settings = $this->sanitizer->sanitize( $this->mapper->toCanonical( $input ) );

		return $this->mapper->toStoredSubmission( $settings, $input );
	}

	public function sanitizeAdmin( array $input ) {
		if ( $this->persistingReplacement ) {
			return $input;
		}
		$settings = $this->sanitizer->sanitize( $this->mapper->toCanonical( $input ) );
		$stored = $this->settings->readStored( array() );

		return $this->mapper->toStoredReplacement( $settings, $input, is_array( $stored ) ? $stored : array() );
	}

	public function persist( array $input, $mapper = null ) {
		$mapper = $mapper instanceof OptionSettingsRequestMapper ? $mapper : $this->mapper;
		$settings = $this->sanitizer->sanitize( $mapper->toCanonical( $input ) );
		$storageBase = $this->settings->readStored( array() );
		$storageBase = is_array( $storageBase ) ? $storageBase : array();
		$replacement = $mapper->toStoredReplacement( $settings, $input, $storageBase );

		$this->persistingReplacement = true;
		try {
			return $this->settings->replaceStored( $replacement );
		} finally {
			$this->persistingReplacement = false;
		}
	}

	/**
	 * A settings page that was open during the update to 4.0.4 does not know that a placement can have
	 * buttons of its own. A newer page always sends the field, also without such a choice.
	 */
	private function withKnownLists( array $input ) {
		$stored = $this->settings->readStored( array() );
		$hasLists = is_array( $stored ) && isset( $stored['placement_icons'] );

		return $input + ( $hasLists ? array( 'placement_icons' => $stored['placement_icons'] ) : array() );
	}

	private function everyField( Settings $settings, OptionSettingsRequestMapper $mapper ) {
		$stored = ( new OptionSettingsCodec() )->encode( $settings, array( 'iconset_type' => '' ) );
		// Automatic placement also shows the networks listed as off here.
		$stored['icons'] = $settings->networkStates();

		return $mapper->ownedFields( $stored );
	}

	private function answer( array $result ) {
		list( $status, $message ) = $result;
		if ( 200 === $status ) {
			wp_send_json_success( array( 'message' => $message ) );
		}
		wp_send_json_error( array( 'message' => $message ), $status );
	}

	/**
	 * Asks for the networks now, because an old add-on can bring its own at any time.
	 */
	private function backupMapper() {
		return $this->mapper->forBackup( $this->networks->profileOnlyIds(), $this->networks->replacedIds( $this->ownNetworks ) );
	}

	private function verifySettingsRequest( $message ) {
		check_ajax_referer( $this->config->adminNonceAction(), 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => $message ), 403 );
		}
	}

	private function verifyIconSetRequest( $field ) {
		check_ajax_referer( $this->config->adminNonceAction(), 'nonce' );
		// Page builders ask for these read-only details on behalf of any editor.
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'Unauthorized' );
		}
		if ( ! isset( $_POST[ $field ] ) || ! is_string( $_POST[ $field ] ) ) {
			wp_die( 'Missing iconset' . ( 'iconsetId' === $field ? ' ID' : '' ) );
		}
	}
}
