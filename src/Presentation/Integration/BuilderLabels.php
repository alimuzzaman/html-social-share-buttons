<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonStyle;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\HeadingTag;

/**
 * Localized labels for bundled builder choices.
 *
 * Third-party extensions can retain their registered labels; only identifiers
 * shipped by this plugin are translated here.
 */
final class BuilderLabels {
	private function __construct() {
	}

	public static function network( $networkId, $fallback ) {
		$labels = array(
			'facebook'   => __( 'Facebook', 'html-social-share-buttons' ),
			'x'          => __( 'X', 'html-social-share-buttons' ),
			'linkedin'   => __( 'LinkedIn', 'html-social-share-buttons' ),
			'pinterest'  => __( 'Pinterest', 'html-social-share-buttons' ),
			'telegram'   => __( 'Telegram', 'html-social-share-buttons' ),
			'bluesky'    => __( 'Bluesky', 'html-social-share-buttons' ),
			'whatsapp'   => __( 'WhatsApp', 'html-social-share-buttons' ),
			'reddit'     => __( 'Reddit', 'html-social-share-buttons' ),
			'threads'    => __( 'Threads', 'html-social-share-buttons' ),
			'mastodon'   => __( 'Mastodon', 'html-social-share-buttons' ),
			'line'       => __( 'LINE', 'html-social-share-buttons' ),
			'teams'      => __( 'Microsoft Teams', 'html-social-share-buttons' ),
			'tumblr'     => __( 'Tumblr', 'html-social-share-buttons' ),
			'flipboard'  => __( 'Flipboard', 'html-social-share-buttons' ),
			'hackernews' => __( 'Hacker News', 'html-social-share-buttons' ),
			'xing'       => __( 'XING', 'html-social-share-buttons' ),
			'instagram'  => __( 'Instagram', 'html-social-share-buttons' ),
			'youtube'    => __( 'YouTube', 'html-social-share-buttons' ),
			'tiktok'     => __( 'TikTok', 'html-social-share-buttons' ),
			'github'     => __( 'GitHub', 'html-social-share-buttons' ),
			'rss'        => __( 'RSS', 'html-social-share-buttons' ),
			'copy'       => __( 'Copy link', 'html-social-share-buttons' ),
			'print'      => __( 'Print', 'html-social-share-buttons' ),
			'native'     => __( 'Native share', 'html-social-share-buttons' ),
			'mail'       => __( 'Email', 'html-social-share-buttons' ),
			'sms'        => __( 'Text message', 'html-social-share-buttons' ),
		);

		$networkId = (string) $networkId;

		return isset( $labels[ $networkId ] ) ? $labels[ $networkId ] : (string) $fallback;
	}

	public static function wpBakeryNetwork( $networkId, $fallback ) {
		if ( 'x' === (string) $networkId ) {
			return __( 'X (formerly Twitter)', 'html-social-share-buttons' );
		}

		return self::network( $networkId, $fallback );
	}

	public static function iconSet( $iconSetId, $fallback ) {
		$labels = array(
			'default'         => __( 'Default (legacy)', 'html-social-share-buttons' ),
			'flat'            => __( 'Flat', 'html-social-share-buttons' ),
			'long-shadows'    => __( 'Long Shadows', 'html-social-share-buttons' ),
			'prajin'          => __( 'Prajin', 'html-social-share-buttons' ),
			'bootstrap-solid' => __( 'Bootstrap Solid', 'html-social-share-buttons' ),
			'tabler-outline'  => __( 'Tabler Outline', 'html-social-share-buttons' ),
		);

		$iconSetId = (string) $iconSetId;

		return isset( $labels[ $iconSetId ] ) ? $labels[ $iconSetId ] : (string) $fallback;
	}

	public static function shape( $shape, $fallback ) {
		$labels = array(
			'square' => __( 'Square', 'html-social-share-buttons' ),
			'circle' => __( 'Circle', 'html-social-share-buttons' ),
		);

		$shape = (string) $shape;

		return isset( $labels[ $shape ] ) ? $labels[ $shape ] : (string) $fallback;
	}

	public static function sizes() {
		return array(
			ButtonStyle::SIZE_DEFAULT => __( 'Icon set default', 'html-social-share-buttons' ),
			ButtonStyle::SIZE_SMALL   => __( 'Small (28 pixels)', 'html-social-share-buttons' ),
			ButtonStyle::SIZE_LARGE   => __( 'Large (48 pixels)', 'html-social-share-buttons' ),
		);
	}

	public static function colors() {
		return array(
			ButtonStyle::COLOR_BRAND => __( 'Brand colors', 'html-social-share-buttons' ),
			ButtonStyle::COLOR_MONO  => __( 'Gray, brand color on hover', 'html-social-share-buttons' ),
			ButtonStyle::COLOR_OWN   => __( 'Your own color', 'html-social-share-buttons' ),
			ButtonStyle::COLOR_WHITE => __( 'White, for dark backgrounds', 'html-social-share-buttons' ),
		);
	}

	public static function alignments() {
		return array(
			ButtonStyle::ALIGN_LEFT   => __( 'Left', 'html-social-share-buttons' ),
			ButtonStyle::ALIGN_CENTER => __( 'Center', 'html-social-share-buttons' ),
			ButtonStyle::ALIGN_RIGHT  => __( 'Right', 'html-social-share-buttons' ),
		);
	}

	public static function headingTags() {
		$labels = array();
		foreach ( HeadingTag::TAGS as $tag ) {
			$labels[ $tag ] = HeadingTag::PLAIN_TEXT === $tag
				? __( 'Plain text', 'html-social-share-buttons' )
				/* translators: %s is the level of a heading, from 2 to 6. */
				: sprintf( __( 'Heading %s', 'html-social-share-buttons' ), $tag[1] );
		}

		return $labels;
	}

	/**
	 * Label and options of each choice in ButtonStyle::CHOICES, for the settings
	 * of one block, widget or builder element.
	 */
	public static function styleFields() {
		$inherit = array( 'inherit' => __( 'Inherit from plugin settings', 'html-social-share-buttons' ) );
		$colors = self::colors();
		// Beside a block nobody can see where that color comes from.
		$colors[ ButtonStyle::COLOR_OWN ] = __( 'Your own color from the plugin settings', 'html-social-share-buttons' );

		return array(
			'size'      => array(
				'label'   => __( 'Button size', 'html-social-share-buttons' ),
				'options' => $inherit + self::sizes(),
			),
			'color'     => array(
				'label'   => __( 'Button color', 'html-social-share-buttons' ),
				'options' => $inherit + $colors,
			),
			'labels'    => array(
				'label'   => __( 'Network names', 'html-social-share-buttons' ),
				'options' => $inherit + array(
					'show' => __( 'Show', 'html-social-share-buttons' ),
					'hide' => __( 'Hide', 'html-social-share-buttons' ),
				),
			),
			'alignment' => array(
				'label'   => __( 'Button alignment', 'html-social-share-buttons' ),
				'options' => $inherit + self::alignments(),
			),
		);
	}
}
