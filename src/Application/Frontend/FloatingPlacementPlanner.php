<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Application\Frontend;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Placement;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\Settings;

final class FloatingPlacementPlanner {
	/**
	 * @param bool $isSingular Whether the page shows one post, page or other single item.
	 */
	public function enabled( Settings $settings, $isSingular ) {
		$enabled = array();
		if ( $settings->floatingSingularOnly() && ! $isSingular ) {
			return $enabled;
		}
		$states = $settings->placements();

		foreach ( array( Placement::LEFT, Placement::RIGHT ) as $placement ) {
			if ( ! empty( $states[ $placement ] ) ) {
				$enabled[] = $placement;
			}
		}

		return $enabled;
	}
}
