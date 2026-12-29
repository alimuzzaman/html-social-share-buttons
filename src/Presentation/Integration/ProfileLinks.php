<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Presentation\Integration;

/**
 * Links to the profiles of a site: those in the plugin settings or some of its own.
 */
final class ProfileLinks extends ButtonRow {
	/**
	 * @param array $links      Network ID => address. They show in the usual order of the networks.
	 * @param array $attributes `title` and the choices of the row.
	 */
	public function render( array $links, array $attributes, $className, $contextPostId = 0 ) {
		return $this->links( $links, $attributes, $className, $contextPostId, false );
	}

	/**
	 * @param array $chosen Network ID => address, in the order of printing. An empty address means the one
	 *                      in the plugin settings. An empty list means all links in the settings.
	 */
	public function renderChosen( array $chosen, array $attributes, $className ) {
		$links = $this->settings()->profileLinks();

		return array() === $chosen
			? $this->render( $links, $attributes, $className )
			: $this->links( $this->resolve( $chosen, $links ), $attributes, $className, 0, true );
	}

	private function links( array $links, array $attributes, $className, $contextPostId, $inOrder ) {
		return $this->row(
			array(
				'title'                  => $this->line( $attributes, 'title' ),
				'icons'                  => array(),
				'profile_links'          => array_map( array( $this, 'clean' ), $links ),
				'profile_links_in_order' => $inOrder,
				'profiles_only'          => true,
			),
			$attributes,
			$className,
			$contextPostId
		);
	}

	private function resolve( array $links, array $siteLinks ) {
		foreach ( $links as $networkId => $address ) {
			$address = is_scalar( $address ) ? trim( (string) $address ) : '';
			if ( '' === $address ) {
				$links[ $networkId ] = isset( $siteLinks[ $networkId ] ) ? $siteLinks[ $networkId ] : '';
			} elseif ( 'mail' === $networkId && is_email( $address ) ) {
				$links[ $networkId ] = 'mailto:' . rawurlencode( $address );
			}
		}

		return $links;
	}

	/**
	 * Tidies an address. RenderRequest leaves out the ones that cannot stand in a link.
	 */
	private function clean( $address ) {
		$address = is_scalar( $address ) ? trim( (string) $address ) : '';

		return 0 === stripos( $address, 'mailto:' ) ? $address : esc_url_raw( $address, array( 'https' ) );
	}
}
