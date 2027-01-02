<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\Widget;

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
 * The canonical implementation behind the historic widget public class.
 *
 * The public class name is supplied by the legacy API bridge. This class owns
 * neither that bridge nor any global state, so it is also safe to use from a
 * future namespaced widget registration.
 */
class ShareWidget extends \WP_Widget {
	private $renderer;
	private $settings;
	private $iconSets;
	private $networks;
	private $assets;
	private $config;

	public function __construct(
		RenderFacade $renderer,
		SettingsRepository $settings,
		IconSetRegistry $iconSets,
		NetworkRegistry $networks,
		AssetCollector $assets,
		PluginConfig $config
	) {
		$this->renderer = $renderer;
		$this->settings = $settings;
		$this->iconSets = $iconSets;
		$this->networks = $networks;
		$this->assets = $assets;
		$this->config = $config;

		parent::__construct(
			$this->config->widgetIdBase(),
			__( 'Html share button widget', 'html-social-share-buttons' ),
			array(
				'description' => __(
					'Display lightweight HTML and CSS social share buttons with local icons and no frontend JavaScript by default.',
					'html-social-share-buttons'
				),
			)
		);
	}

	public function widget( $arguments, $instance ) {
		$instance = is_array( $instance ) ? $instance : array();
		// Code can print a widget with the words that a shortcode accepts. The form knows only its own.
		$options = ButtonStyle::choicesIn( $instance ) + $this->options( $instance );
		$options['icons'] = $this->normalizeIconSelection( $options['icons'] );

		$beforeWidget = isset( $arguments['before_widget'] ) ? $arguments['before_widget'] : '';
		$afterWidget = isset( $arguments['after_widget'] ) ? $arguments['after_widget'] : '';
		$beforeTitle = isset( $arguments['before_title'] ) ? $arguments['before_title'] : '';
		$afterTitle = isset( $arguments['after_title'] ) ? $arguments['after_title'] : '';
		$title = apply_filters( 'widget_title', $options['title'] );
		$html = '';

		if ( ! empty( $options['icons'] ) ) {
			$options['class'] = $this->config->widgetWrapperClass();
			$outcome = $this->renderer->render( $options );
			$html = $outcome->html();
			if ( '' === $html ) {
				return;
			}
			$this->assets->collect( $outcome );
		}

		echo wp_kses_post( $beforeWidget );
		if ( '' !== $title ) {
			echo wp_kses_post( $beforeTitle ) . esc_html( $title ) . wp_kses_post( $afterTitle );
		}
		if ( '' !== $html ) {
			echo wp_kses_post( $html );
		}

		echo wp_kses_post( $afterWidget );
	}

	public function update( $newInstance, $oldInstance ) {
		$newInstance = is_array( $newInstance ) ? $newInstance : array();
		$icons = $this->normalizeIconSelection( isset( $newInstance['icons'] ) ? $newInstance['icons'] : array() );
		$oldIcons = $this->normalizeIconSelection( isset( $oldInstance['icons'] ) ? $oldInstance['icons'] : array() );
		if ( count( $icons ) === count( $oldIcons ) && ! array_diff_key( $icons, $oldIcons ) ) {
			// The form sends its networks in the order of the settings. The same ones as before keep their own order.
			$icons = $oldIcons;
		}

		$updated = array(
			'title'        => isset( $newInstance['title'] )
				? sanitize_text_field( $this->scalar( $newInstance['title'], '' ) )
				: '',
			'icons'        => $icons,
			'iconset_type' => sanitize_key(
				$this->scalar( isset( $newInstance['iconset_type'] ) ? $newInstance['iconset_type'] : '', 'square' )
			),
			'iconset'      => sanitize_key(
				$this->scalar(
					isset( $newInstance['iconset'] ) ? $newInstance['iconset'] : '',
					IconSetSelectionPolicy::NEW_DEFAULT_ID
				)
			),
		);
		if ( array_key_exists( 'profile_links_mode', $newInstance ) ) {
			$updated['profile_links_mode'] = $this->profileLinksMode( $newInstance['profile_links_mode'] );
		}

		return $updated + $this->styleChoices( $newInstance );
	}

	public function form( $instance ) {
		$options = $this->options( is_array( $instance ) ? $instance : array() );
		$options['icons'] = $this->normalizeIconSelection( $options['icons'] );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Enter a Title', 'html-social-share-buttons' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $options['title'] ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'iconset' ) ); ?>"><?php esc_html_e( 'Select Button Style', 'html-social-share-buttons' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'iconset' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'iconset' ) ); ?>">
				<?php foreach ( IconSetSelectionPolicy::choices( $this->iconSets, $options['iconset'] ) as $iconSet ) : ?>
					<option value="<?php echo esc_attr( $iconSet->id() ); ?>" <?php selected( $options['iconset'], $iconSet->id() ); ?>><?php echo esc_html( BuilderLabels::iconSet( $iconSet->id(), $iconSet->label() ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'iconset_type' ) ); ?>"><?php esc_html_e( 'Select Type', 'html-social-share-buttons' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'iconset_type' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'iconset_type' ) ); ?>">
				<?php foreach ( $this->shapesFor( $options['iconset'] ) as $shape ) : ?>
					<option value="<?php echo esc_attr( $shape ); ?>" <?php selected( $options['iconset_type'], $shape ); ?>><?php echo esc_html( BuilderLabels::shape( $shape, ucfirst( $shape ) ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<fieldset>
			<legend><?php esc_html_e( 'Select Buttons', 'html-social-share-buttons' ); ?></legend>
			<?php foreach ( $this->networks->inOrder( array_keys( $this->settings->load()->networkStates() ) ) as $network ) : ?>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'icons' ) ); ?>[<?php echo esc_attr( $network->id() ); ?>]" value="1" <?php checked( isset( $options['icons'][ $network->id() ] ) ); ?> />
					<?php echo esc_html( BuilderLabels::network( $network->id(), $network->label() ) ); ?>
				</label><br />
			<?php endforeach; ?>
			<p class="description"><?php esc_html_e( 'Copy link, Print and Native share add frontend JavaScript.', 'html-social-share-buttons' ); ?></p>
		</fieldset>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'profile_links_mode' ) ); ?>"><?php esc_html_e( 'Profile links', 'html-social-share-buttons' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'profile_links_mode' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'profile_links_mode' ) ); ?>">
				<option value="inherit" <?php selected( $options['profile_links_mode'], 'inherit' ); ?>><?php esc_html_e( 'Show configured profile links', 'html-social-share-buttons' ); ?></option>
				<option value="none" <?php selected( $options['profile_links_mode'], 'none' ); ?>><?php esc_html_e( 'Hide profile links in this widget', 'html-social-share-buttons' ); ?></option>
			</select>
		</p>
		<?php foreach ( BuilderLabels::styleFields() as $name => $field ) : ?>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( $name ) ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( $name ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( $name ) ); ?>">
					<?php foreach ( $field['options'] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( isset( $options[ $name ] ) ? $options[ $name ] : 'inherit', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endforeach; ?>
		<?php
	}

	private function options( array $instance ) {
		$settings = $this->settings->load();
		$defaults = array(
			'title'        => $settings->title(),
			'icons'        => $this->enabledNetworks( $settings->networkStates() ),
			'iconset_type' => $settings->defaultIconShape(),
			'iconset'      => $settings->iconSetId(),
		);
		$options = wp_parse_args( $instance, $defaults );
		$profileLinks = array_key_exists( 'profile_links', $instance )
			? ( is_array( $instance['profile_links'] ) ? $instance['profile_links'] : array() )
			: $settings->profileLinks();

		return array(
			'title'              => sanitize_text_field( $this->scalar( $options['title'], '' ) ),
			'icons'              => isset( $options['icons'] ) ? $options['icons'] : array(),
			'iconset_type'       => sanitize_key( $this->scalar( $options['iconset_type'], 'square' ) ),
			'iconset'            => sanitize_key( $this->scalar( $options['iconset'], 'default' ) ),
			'profile_links'      => $profileLinks,
			'profile_links_mode' => $this->profileLinksMode(
				isset( $options['profile_links_mode'] ) ? $options['profile_links_mode'] : 'inherit'
			),
		) + $this->styleChoices( $instance );
	}

	/**
	 * Only what differs from the plugin settings, so an untouched widget keeps
	 * the stored value it had before these choices existed.
	 */
	private function styleChoices( array $instance ) {
		$choices = array();
		foreach ( BuilderLabels::styleFields() as $name => $field ) {
			$choice = isset( $instance[ $name ] ) ? $this->scalar( $instance[ $name ], '' ) : '';
			if ( 'inherit' !== $choice && isset( $field['options'][ $choice ] ) ) {
				$choices[ $name ] = $choice;
			}
		}

		return $choices;
	}

	private function enabledNetworks( array $states ) {
		$enabled = array();
		foreach ( $states as $networkId => $state ) {
			if ( $state && $this->networks->has( $networkId ) ) {
				$enabled[ $networkId ] = '1';
			}
		}

		return $enabled;
	}

	private function normalizeIconSelection( $icons ) {
		if ( ! is_array( $icons ) || empty( $icons ) ) {
			return array();
		}

		$keys = array_keys( $icons );
		$networkIds = range( 0, count( $keys ) - 1 ) === $keys ? $icons : $keys;
		$normalized = array();
		foreach ( $networkIds as $networkId ) {
			if ( ! is_scalar( $networkId ) ) {
				continue;
			}

			$networkId = sanitize_key( (string) $networkId );
			if ( 'twitter' === $networkId ) {
				$networkId = 'x';
			}
			if ( '' !== $networkId && $this->networks->has( $networkId ) ) {
				$normalized[ $networkId ] = '1';
			}
		}

		return $normalized;
	}

	private function shapesFor( $iconSetId ) {
		if ( $this->iconSets->has( $iconSetId ) ) {
			return $this->iconSets->get( $iconSetId )->shapes();
		}

		return array( 'square' );
	}

	private function scalar( $value, $fallback ) {
		return is_scalar( $value ) ? (string) $value : (string) $fallback;
	}

	private function profileLinksMode( $value ) {
		$mode = strtolower( $this->scalar( $value, 'inherit' ) );

		return in_array( $mode, array( 'inherit', 'none', 'custom' ), true ) ? $mode : 'inherit';
	}
}
