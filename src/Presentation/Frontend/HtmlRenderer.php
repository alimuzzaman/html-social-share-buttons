<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Frontend;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\ButtonAppearance;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderPlacement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderRequest;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\RenderResult;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ResolvedButton;
use Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration\BuilderLabels;

/**
 * Canonical frontend markup renderer.
 *
 * The deliberately old-looking class names, quote style and newlines are
 * public HTML compatibility, rather than a dependency on old PHP classes.
 */
final class HtmlRenderer {
	public function render(
		RenderRequest $request,
		RenderResult $result,
		$wrapperClass = '',
		$iconSetClass = '',
		$shapeClass = ''
	) {
		$output = '';
		if ( '' !== trim( $request->heading() ) && ( $request->showHeading() || $this->showsHeading( $request->placement() ) ) ) {
			$tag = $request->headingTag();
			$output = '<' . $tag . " class='" . esc_attr( trim( 'hssb-heading ' . $request->alignmentModifier() ) ) . "'>" .
				esc_html( $request->heading() ) . '</' . $tag . '>';
		}

		$appearanceClass = ButtonAppearance::modifier( $request->buttonAppearance() );

		$output .= "<div class='zmshbt " .
			esc_attr(
				'' !== $wrapperClass
					? $wrapperClass
					: $this->wrapperClass( $request->placement() )
			) . ' ' .
			esc_attr( '' !== $iconSetClass ? $iconSetClass : $request->iconSetId() ) . ' ' .
			esc_attr( '' !== $shapeClass ? $shapeClass : $result->shape() );
		if ( '' !== $appearanceClass ) {
			$output .= ' ' . esc_attr( $appearanceClass );
		}
		foreach ( array_merge( $request->floatingModifiers(), $request->styleModifiers() ) as $modifier ) {
			$output .= ' ' . esc_attr( $modifier );
		}
		if ( $request->browserUrlEnabled() && $this->hasBrowserDescriptors( $result ) ) {
			$output .= "' data-hssb-browser-url='1";
		}
		if ( $request->openInPopup() && $result->hasExternalShareLink() ) {
			$output .= "' data-hssb-popup='1";
		}
		$output .= "'>";

		$hasCopy = false;
		foreach ( $result->buttons() as $button ) {
			$hasCopy = $hasCopy || $button->network()->isCopyAction();
		}
		foreach ( $result->buttons() as $button ) {
			$visibleLabel = $request->showLabels() ? $this->visibleLabel( $button->network() ) : '';
			if ( $button->network()->isNativeAction() ) {
				$output .= $this->nativeShare( $button, $hasCopy, $visibleLabel );
				continue;
			}
			if ( $button->network()->isCopyAction() ) {
				$output .= $this->copyLink( $button, $result, $visibleLabel );
				continue;
			}
			if ( $button->network()->isPrintAction() ) {
				$output .= $this->printLink( $button, $result, $visibleLabel );
				continue;
			}
			$opensApp = $button->network()->opensApp();
			$label = $opensApp
				? $this->appLabel( $button->network() )
				: $this->newTabName(
					sprintf(
						/* translators: %s is the social network name. */
						__( 'Share on %s', 'html-social-share-buttons' ),
						$button->network()->label()
					),
					$request,
					$request->openInPopup()
				);
			$target = $opensApp ? "' href='" : "' target='_blank' href='";
			$output .= "<a class='" .
				esc_attr( $this->cssClass( $button->network() ) ) .
				$target .
				$this->buttonUrl( $button ) .
				$this->browserDescriptorAttributes( $button ) .
				"' rel='" .
				esc_attr( implode( ' ', $result->relTokens() ) ) .
				"' aria-label='" .
				esc_attr( $label ) .
				"'>" . $visibleLabel . "</a>\n";
		}

		if ( ! empty( $result->buttons() ) && ! empty( $result->profileLinks() ) ) {
			$output .= "<span class='zmshbt-profile-separator' aria-hidden='true'></span>\n";
		}

		foreach ( $result->profileLinks() as $profileLink ) {
			$network = $profileLink->network();
			$networkId = $network->id();
			$output .= "<a class='" .
				esc_attr( $this->cssClass( $network ) . ' zmshbt-profile-link' ) .
				"' data-zmshbt-kind='profile'";
			if ( 'mail' !== $networkId ) {
				// Mastodon marks the address of a site as verified when the site links back with rel="me".
				$relTokens = array_merge( 'mastodon' === $networkId ? array( 'me' ) : array(), $result->relTokens() );
				$output .= " target='_blank' rel='" . esc_attr( implode( ' ', $relTokens ) ) . "'";
			}
			$output .= " href='" . esc_url( $profileLink->url() ) . "' aria-label='" .
				esc_attr(
					'mail' === $networkId
						? $this->profileLabel( $network )
						: $this->newTabName( $this->profileLabel( $network ), $request )
				) . "'></a>\n";
		}

		return $output . '</div>';
	}

	/**
	 * The name of a link that leaves the page. Whoever does not see the page can hear that first.
	 */
	private function newTabName( $name, RenderRequest $request, $opensWindow = false ) {
		if ( ! $request->announceNewTab() ) {
			return $name;
		}
		/* translators: %s is the name of a link, such as Share on Facebook. */
		$inWindow = __( '%s (opens in a new window)', 'html-social-share-buttons' );
		/* translators: %s is the name of a link, such as Share on Facebook. */
		$inTab = __( '%s (opens in a new tab)', 'html-social-share-buttons' );

		return sprintf( $opensWindow ? $inWindow : $inTab, $name );
	}

	private function appLabel( Network $network ) {
		return $network->isTextMessage()
			? __( 'Share by text message', 'html-social-share-buttons' )
			: __( 'Share by email', 'html-social-share-buttons' );
	}

	private function profileLabel( Network $network ) {
		if ( 'mail' === $network->id() ) {
			return __( 'Contact us by email', 'html-social-share-buttons' );
		}
		if ( 'rss' === $network->id() && $network->isProfileOnly() ) {
			return __( 'Subscribe to our RSS feed', 'html-social-share-buttons' );
		}

		return sprintf(
			/* translators: %s is the social network name. */
			__( 'Visit our %s profile', 'html-social-share-buttons' ),
			$network->label()
		);
	}

	/**
	 * The browser script renames the Native share fallback, so its label starts
	 * with the action that works without JavaScript.
	 */
	private function visibleLabel( Network $network ) {
		$id = $network->isNativeAction() ? 'copy' : $network->id();

		return "<span class='hssb-label'>" . esc_html( BuilderLabels::network( $id, $network->label() ) ) . '</span>';
	}

	private function nativeShare( ResolvedButton $button, $hasCopy, $visibleLabel = '' ) {
		$tag = $hasCopy ? 'span' : 'a';
		$attributes = $hasCopy ? " hidden style='display:none'" : " href='" . $this->buttonUrl( $button ) . "'";

		return '<' . $tag . " class='native'" . $attributes .
			" data-hssb-native-share='1' data-hssb-native-url='" . $this->buttonUrl( $button ) .
			$this->browserDescriptorAttributes( $button ) .
			"' data-hssb-native-title='" . esc_attr( $button->title() ) .
			"' data-hssb-native-has-copy='" . ( $hasCopy ? '1' : '0' ) .
			"' data-hssb-share-label='" . esc_attr__( 'Share…', 'html-social-share-buttons' ) .
			"' data-hssb-native-failed-label='" . esc_attr__( 'Could not open sharing. Use Copy link.', 'html-social-share-buttons' ) .
			"' data-hssb-copy-label='" . esc_attr__( 'Copy link', 'html-social-share-buttons' ) .
			"' data-hssb-copied-label='" . esc_attr__( 'Link copied', 'html-social-share-buttons' ) .
			"' data-hssb-copy-failed-label='" . esc_attr__( 'Could not copy the link', 'html-social-share-buttons' ) .
			"' aria-label='" . esc_attr__( 'Copy link', 'html-social-share-buttons' ) .
			"'>" . $visibleLabel . '</' . $tag . ">\n";
	}

	/**
	 * Copy link is a real same-tab link to the shared URL, so it still works
	 * (and can be copied from the context menu) when the clipboard script is
	 * unavailable. The script intercepts plain clicks and copies the href.
	 */
	private function copyLink( ResolvedButton $button, RenderResult $result, $visibleLabel = '' ) {
		return "<a class='" .
			esc_attr( $this->cssClass( $button->network() ) ) .
			"' href='" .
			$this->buttonUrl( $button ) .
			$this->browserDescriptorAttributes( $button ) .
			"' data-hssb-copy-link='1' data-hssb-copied-label='" .
			esc_attr__( 'Link copied', 'html-social-share-buttons' ) .
			"' data-hssb-copy-failed-label='" .
			esc_attr__( 'Could not copy the link', 'html-social-share-buttons' ) .
			"' rel='" .
			esc_attr( implode( ' ', $result->relTokens() ) ) .
			"' aria-label='" .
			esc_attr__( 'Copy link', 'html-social-share-buttons' ) .
			"'>" . $visibleLabel . "</a>\n";
	}

	/**
	 * A link to the page, so the button does something without JavaScript too. The script opens the
	 * print dialog for a plain click.
	 */
	private function printLink( ResolvedButton $button, RenderResult $result, $visibleLabel = '' ) {
		return "<a class='" .
			esc_attr( $this->cssClass( $button->network() ) ) .
			"' href='" .
			$this->buttonUrl( $button ) .
			"' data-hssb-print='1' rel='" .
			esc_attr( implode( ' ', $result->relTokens() ) ) .
			"' aria-label='" .
			esc_attr__( 'Print this page', 'html-social-share-buttons' ) .
			"'>" . $visibleLabel . "</a>\n";
	}

	/**
	 * Keep the Bluesky separator through WordPress URL escaping.
	 *
	 * The public template intentionally remains `%0A` for backwards
	 * compatibility, but WordPress strips encoded line breaks in esc_url().
	 * An encoded space is safe in the query and preserves a readable boundary
	 * between the title and permalink in the rendered share intent.
	 */
	private function buttonUrl( ResolvedButton $button ) {
		return ShareUrlPresentation::escape( $button->network()->id(), $button->url() );
	}

	private function browserDescriptorAttributes( ResolvedButton $button ) {
		$descriptor = $button->browserUrlDescriptor();
		if (
			empty( $descriptor['template'] ) ||
			'%%permalink%%' !== ( isset( $descriptor['permalink_slot'] ) ? $descriptor['permalink_slot'] : '' ) ||
			false === strpos( (string) $descriptor['template'], '%%permalink%%' )
		) {
			return '';
		}

		$json = function_exists( 'wp_json_encode' )
			? wp_json_encode( $descriptor )
			: ( function_exists( 'json_encode' ) ? json_encode( $descriptor ) : false );
		if ( ! is_string( $json ) || '' === $json ) {
			return '';
		}

		return "' data-hssb-browser-descriptor='" . esc_attr( $json ) .
			"' data-hssb-server-href='" . esc_attr( $this->buttonUrl( $button ) );
	}

	private function hasBrowserDescriptors( RenderResult $result ) {
		foreach ( $result->buttons() as $button ) {
			if ( ! empty( $button->browserUrlDescriptor() ) ) {
				return true;
			}
		}

		return false;
	}

	public function cssClass( Network $network ) {
		/* X retained the historical twitter CSS class in shipped markup. */
		return 'x' === $network->id() ? 'twitter' : $network->cssClass();
	}

	private function showsHeading( $placement ) {
		return in_array(
			$placement,
			array(
				RenderPlacement::BEFORE_CONTENT,
				RenderPlacement::AFTER_CONTENT,
				RenderPlacement::SHORTCODE,
				RenderPlacement::WPBAKERY,
			),
			true
		);
	}

	private function wrapperClass( $placement ) {
		$classes = array(
			RenderPlacement::FLOATING_LEFT  => 'left',
			RenderPlacement::FLOATING_RIGHT => 'right',
			RenderPlacement::BEFORE_CONTENT => 'in_widget',
			RenderPlacement::AFTER_CONTENT  => 'in_widget',
			RenderPlacement::SHORTCODE      => 'in_shortcode',
			RenderPlacement::WIDGET         => 'in_widget',
			RenderPlacement::BLOCK          => 'in_block',
			RenderPlacement::ELEMENTOR      => 'in_elementor',
			RenderPlacement::WPBAKERY       => 'in_shortcode',
			RenderPlacement::PHP_API        => 'in_php_function',
		);

		return $classes[ $placement ];
	}
}
