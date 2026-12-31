<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Application\Rendering;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Rendering\ShareContext;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Settings\CampaignTags;

final class ResolveShareUrl implements ShareUrlResolver {
	/**
	 * Browser descriptor for Copy link: the browser address replaces the
	 * whole value unencoded, because it is the copied URL itself.
	 */
	public static function copyDescriptor() {
		return array(
			'permalink_slot' => '%%permalink%%',
			'template'       => '%%permalink%%',
			'encoding'       => 'raw',
		);
	}

	public function resolve(
		Network $network,
		ShareContext $context,
		$templateOverride = '',
		$permalinkOverride = '',
		$campaignName = ''
	) {
		$template = is_string( $templateOverride ) && '' !== trim( $templateOverride )
			? $templateOverride
			: $network->defaultShareTemplate();
		$permalink = is_string( $permalinkOverride ) && '' !== $permalinkOverride
			? $permalinkOverride
			: $context->permalink();
		$tags = CampaignTags::forNetwork( $network, $campaignName, $template );
		if ( null !== $tags ) {
			$permalink = CampaignTags::apply( $permalink, $tags );
		}
		if ( $network->isCopyAction() || $network->isNativeAction() ) {
			return $permalink;
		}

		return str_replace(
			array( '%%permalink%%', '%%title%%', '%%description%%', '%%imageurl%%' ),
			array(
				rawurlencode( $permalink ),
				rawurlencode( $context->title() ),
				rawurlencode( $context->description() ),
				rawurlencode( $context->imageUrl() ),
			),
			$template
		);
	}
}
