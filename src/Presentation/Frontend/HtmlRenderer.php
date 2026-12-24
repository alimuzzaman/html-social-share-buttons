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
			$output = '<h3>' . esc_html( $request->heading() ) . '</h3>';
		}

		$appearanceClass = ButtonAppearance::modifier( $request->buttonAppearance() );
		$isFloating = $request->isFloating();
		$autoHideClass = '';
		if ( $request->autoHideEnabled() && $isFloating ) {
			$autoHideClass = 'hssb-rail--auto-hide';
		}
		$mobileFloatingClass = '';
		if ( 'fixed_bottom' === $request->mobileFloatingStyle() && $isFloating ) {
			$mobileFloatingClass = 'hssb-mobile--fixed-bottom';
		}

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
		if ( '' !== $autoHideClass ) {
			$output .= ' ' . esc_attr( $autoHideClass );
		}
		if ( '' !== $mobileFloatingClass ) {
			$output .= ' ' . esc_attr( $mobileFloatingClass );
		}
		foreach ( $request->styleModifiers() as $modifier ) {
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
			$label = sprintf(
				/* translators: %s is the social network name. */
				__( 'Share on %s', 'html-social-share-buttons' ),
				$button->network()->label()
			);
			$target = 'mail' !== $button->network()->id() ? "' target='_blank' href='" : "' href='";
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
			$label = 'mail' === $networkId
				? __( 'Contact us by email', 'html-social-share-buttons' )
				: sprintf(
					/* translators: %s is the social network name. */
					__( 'Visit our %s profile', 'html-social-share-buttons' ),
					$network->label()
				);
			$output .= "<a class='" .
				esc_attr( $this->cssClass( $network ) . ' zmshbt-profile-link' ) .
				"' data-zmshbt-kind='profile'";
			if ( 'mail' !== $networkId ) {
				$output .= " target='_blank' rel='" .
					esc_attr( implode( ' ', $result->relTokens() ) ) . "'";
			}
			$output .= " href='" . esc_url( $profileLink->url() ) . "' aria-label='" .
				esc_attr( $label ) . "'></a>\n";
		}

		return $output . '</div>';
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
