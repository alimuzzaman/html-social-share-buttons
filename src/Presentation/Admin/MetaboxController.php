<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Admin;

use Alimuzzaman\HtmlSocialShareButtons\Bootstrap\PluginConfig;
use Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Rendering\PostShareDetails;

final class MetaboxController {
	/**
	 * Pages of the networks that show the preview of an address and read it again.
	 */
	const PREVIEW_TOOLS = array(
		'Facebook Sharing Debugger' => 'https://developers.facebook.com/tools/debug/?q=',
		'LinkedIn Post Inspector'   => 'https://www.linkedin.com/post-inspector/inspect/',
	);

	private $config;

	public function __construct( PluginConfig $config ) {
		$this->config = $config;
	}

	public function registerHooks() {
		add_action( 'load-post.php', array( $this, 'registerPostHooks' ) );
		add_action( 'load-post-new.php', array( $this, 'registerPostHooks' ) );
	}

	public function registerPostHooks() {
		add_action( 'add_meta_boxes', array( $this, 'addMetaBox' ) );
		add_action( 'save_post', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueImageChooser' ) );
	}

	/**
	 * The button that takes the share image from the media library. Without it, the address can be typed.
	 */
	public function enqueueImageChooser() {
		if ( ! current_user_can( 'upload_files' ) || ! $this->supportsPostType( get_post_type() ) ) {
			return;
		}
		// WordPress loads the window once. It needs the post to list and attach its uploads.
		wp_enqueue_media( array( 'post' => get_post() ) );
		wp_enqueue_script( $this->config->shareImageScriptHandle(), $this->config->shareImageScriptUrl(), array( 'media-views' ), $this->config->version(), true );
	}

	public function addMetaBox( $postType ) {
		if ( ! $this->supportsPostType( $postType ) ) {
			return;
		}
		add_meta_box(
			$this->config->metaboxId(),
			__( 'HTML Social Share', 'html-social-share-buttons' ),
			array( $this, 'render' ),
			$postType,
			'side',
			'high'
		);
	}

	/**
	 * Historical controller entry point retained for integrations that obtained
	 * the service directly. The legacy global facade delegates here as well.
	 */
	public function add_meta_box( $postType ) {
		return $this->addMetaBox( $postType );
	}

	public function save( $postId ) {
		$nonceField = $this->config->metaboxNonceField();
		if ( ! isset( $_POST[ $nonceField ] ) || ! is_string( $_POST[ $nonceField ] ) ) {
			return $postId;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonceField ] ) );
		if ( ! wp_verify_nonce( $nonce, $this->config->metaboxNonceAction() ) ) {
			return $postId;
		}
		if (
			( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
			wp_is_post_revision( $postId ) ||
			( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $postId ) )
		) {
			return $postId;
		}

		$postType = function_exists( 'get_post_type' ) ? (string) get_post_type( $postId ) : '';
		if ( '' === $postType && isset( $_POST['post_type'] ) && is_string( $_POST['post_type'] ) ) {
			$postType = sanitize_key( wp_unslash( $_POST['post_type'] ) );
		}
		if ( 'page' === $postType ) {
			if ( ! current_user_can( 'edit_page', $postId ) ) {
				return $postId;
			}
		} elseif ( ! current_user_can( 'edit_post', $postId ) ) {
			return $postId;
		}

		$metaKey  = $this->config->disabledMetaKey();
		$disabled = ( isset( $_POST[ $metaKey ] ) && is_string( $_POST[ $metaKey ] ) )
			? sanitize_text_field( wp_unslash( $_POST[ $metaKey ] ) )
			: '';
		if ( 'on' === $disabled ) {
			update_post_meta( $postId, $metaKey, 'on' );
		} else {
			delete_post_meta( $postId, $metaKey );
		}

		foreach ( array( PostShareDetails::TITLE, PostShareDetails::TEXT, PostShareDetails::IMAGE ) as $detailKey ) {
			// A missing field is a partial form, not a request to clear the value.
			if ( isset( $_POST[ $detailKey ] ) && is_string( $_POST[ $detailKey ] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PostShareDetails::save() sanitizes per field.
				PostShareDetails::save( $postId, $detailKey, wp_unslash( $_POST[ $detailKey ] ) );
			}
		}

		return $postId;
	}

	private function supportsPostType( $postType ) {
		$postType = (string) $postType;
		if ( '' === $postType || 'attachment' === $postType ) {
			return false;
		}
		if ( in_array( $postType, array( 'post', 'page' ), true ) ) {
			return true;
		}
		if ( ! function_exists( 'get_post_types' ) ) {
			return false;
		}

		$public = get_post_types( array( 'public' => true ), 'names' );
		unset( $public['attachment'] );

		return in_array( $postType, $public, true );
	}

	public function render( $post ) {
		wp_nonce_field( $this->config->metaboxNonceAction(), $this->config->metaboxNonceField() );
		$value = get_post_meta( $post->ID, $this->config->disabledMetaKey(), true );
		$checked = checked( $value, 'on', false );

		echo '<input type="checkbox" id="' . esc_attr( $this->config->disabledMetaKey() ) . '" name="' . esc_attr( $this->config->disabledMetaKey() ) . '" ' . wp_kses_post( $checked ) . ' />';
		echo '<label for="' . esc_attr( $this->config->disabledMetaKey() ) . '">';
		esc_html_e( 'Disable Social share for this page', 'html-social-share-buttons' );
		echo '</label> ';

		$this->renderDetail(
			$post,
			PostShareDetails::TITLE,
			__( 'Share title', 'html-social-share-buttons' ),
			__( 'Used instead of the post title.', 'html-social-share-buttons' )
		);
		$this->renderDetail(
			$post,
			PostShareDetails::TEXT,
			__( 'Share text', 'html-social-share-buttons' ),
			__( 'Replaces the site tagline in share templates that use %%description%%. Social preview tags use it as the description.', 'html-social-share-buttons' )
		);
		$this->renderDetail(
			$post,
			PostShareDetails::IMAGE,
			__( 'Share image URL', 'html-social-share-buttons' ),
			__( 'Used by Pinterest and by social preview tags. If it is empty, they use the featured image, then the first image in the content, then the default share image from the settings.', 'html-social-share-buttons' ),
			true
		);
		$this->renderPreviewTools( $post );
	}

	private function renderDetail( $post, $key, $label, $help, $isImage = false ) {
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $label ) . '</strong></label>';
		echo '<input type="' . ( $isImage ? 'url' : 'text' ) . '" class="widefat" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( PostShareDetails::get( $post->ID, $key ) ) . '" aria-describedby="' . esc_attr( $key ) . '-help"';
		if ( $isImage ) {
			// The script makes the button from this label.
			echo ' data-hssb-choose-image="' . esc_attr__( 'Choose image', 'html-social-share-buttons' ) . '"';
		}
		echo ' /> ';
		echo '<span class="description" id="' . esc_attr( $key ) . '-help">' . esc_html( $help ) . '</span></p>';
	}

	/**
	 * Networks keep the preview they have seen first. Their own tools show it and read the page again.
	 */
	private function renderPreviewTools( $post ) {
		$status = get_post_status_object( (string) get_post_status( $post ) );
		if ( ! $status || ! $status->public || ! is_post_type_viewable( (string) get_post_type( $post ) ) ) {
			return;
		}
		echo '<p><strong>' . esc_html__( 'Check the link preview', 'html-social-share-buttons' ) . '</strong>';
		foreach ( self::PREVIEW_TOOLS as $name => $address ) {
			echo '<br /><a href="' . esc_url( $address . rawurlencode( (string) get_permalink( $post ) ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $name ) . '</a>';
		}
		echo '<br /><span class="description">' . esc_html__( 'These pages show what the network knows about this post, and can read it again. They open in a new tab and ask you to log in.', 'html-social-share-buttons' ) . '</span></p>';
	}

	/**
	 * Historical meta-box callback name.
	 */
	public function render_meta_box_content( $post ) {
		return $this->render( $post );
	}
}
