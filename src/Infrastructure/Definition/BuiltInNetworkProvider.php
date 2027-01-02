<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\Definition;

use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\Network;
use Alimuzzaman\HtmlSocialShareButtons\Domain\Network\NetworkRegistry;

final class BuiltInNetworkProvider {
	/** Added in 3.7.0, 4.0.0 and 4.1.0. An add-on that already registers one keeps working. */
	const REPLACEABLE = array(
		'line',
		'teams',
		'instagram',
		'youtube',
		'tiktok',
		'github',
		'rss',
		'tumblr',
		'flipboard',
		'hackernews',
		'xing',
		'print',
		'sms',
	);

	public function createRegistry() {
		$registry = new NetworkRegistry();

		foreach ( $this->definitions() as $definition ) {
			$registry->register(
				new Network(
					$definition['id'],
					$definition['label'],
					$definition['css_class'],
					$definition['template'],
					$definition['placeholders'],
					$definition['enabled_by_default'],
					isset( $definition['kind'] ) ? $definition['kind'] : Network::KIND_SHARE
				),
				in_array( $definition['id'], self::REPLACEABLE, true )
			);
		}

		return $registry;
	}

	private function definitions() {
		return array(
			array(
				'id'                 => 'facebook',
				'label'              => 'Facebook',
				'css_class'          => 'facebook',
				'template'           => 'https://www.facebook.com/sharer/sharer.php?u=%%permalink%%',
				'placeholders'       => array( '%%permalink%%' ),
				'enabled_by_default' => true,
			),
			array(
				'id'                 => 'x',
				'label'              => 'X',
				'css_class'          => 'x',
				'template'           => 'https://x.com/intent/tweet?url=%%permalink%%&text=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => true,
			),
			array(
				'id'                 => 'linkedin',
				'label'              => 'LinkedIn',
				'css_class'          => 'linkedin',
				'template'           => 'https://www.linkedin.com/sharing/share-offsite/?url=%%permalink%%',
				'placeholders'       => array( '%%permalink%%' ),
				'enabled_by_default' => true,
			),
			array(
				'id'                 => 'pinterest',
				'label'              => 'Pinterest',
				'css_class'          => 'pinterest',
				'template'           => 'https://www.pinterest.com/pin/create/button/?url=%%permalink%%&media=%%imageurl%%&description=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%imageurl%%', '%%title%%' ),
				'enabled_by_default' => true,
			),
			array(
				'id'                 => 'telegram',
				'label'              => 'Telegram',
				'css_class'          => 'telegram',
				'template'           => 'https://t.me/share/url?url=%%permalink%%&text=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'bluesky',
				'label'              => 'Bluesky',
				'css_class'          => 'bluesky',
				'template'           => 'https://bsky.app/intent/compose?text=%%title%%%0A%%permalink%%',
				'placeholders'       => array( '%%title%%', '%%permalink%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'whatsapp',
				'label'              => 'WhatsApp',
				'css_class'          => 'whatsapp',
				'template'           => 'https://wa.me/?text=%%title%%%20%%permalink%%',
				'placeholders'       => array( '%%title%%', '%%permalink%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'reddit',
				'label'              => 'Reddit',
				'css_class'          => 'reddit',
				'template'           => 'https://www.reddit.com/submit?url=%%permalink%%&title=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'threads',
				'label'              => 'Threads',
				'css_class'          => 'threads',
				'template'           => 'https://www.threads.com/intent/post?url=%%permalink%%&text=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'mastodon',
				'label'              => 'Mastodon',
				'css_class'          => 'mastodon',
				'template'           => 'https://share.joinmastodon.org/?text=%%title%%%20%%permalink%%',
				'placeholders'       => array( '%%title%%', '%%permalink%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'line',
				'label'              => 'LINE',
				'css_class'          => 'line',
				'template'           => 'https://social-plugins.line.me/lineit/share?url=%%permalink%%&text=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'teams',
				'label'              => 'Microsoft Teams',
				'css_class'          => 'teams',
				'template'           => 'https://teams.microsoft.com/share?href=%%permalink%%&msgText=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'tumblr',
				'label'              => 'Tumblr',
				'css_class'          => 'tumblr',
				'template'           => 'https://www.tumblr.com/widgets/share/tool?posttype=link&canonicalUrl=%%permalink%%&title=%%title%%&content=%%permalink%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'flipboard',
				'label'              => 'Flipboard',
				'css_class'          => 'flipboard',
				'template'           => 'https://share.flipboard.com/bookmarklet/popout?v=2&title=%%title%%&url=%%permalink%%',
				'placeholders'       => array( '%%title%%', '%%permalink%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'hackernews',
				'label'              => 'Hacker News',
				'css_class'          => 'hackernews',
				'template'           => 'https://news.ycombinator.com/submitlink?u=%%permalink%%&t=%%title%%',
				'placeholders'       => array( '%%permalink%%', '%%title%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'xing',
				'label'              => 'XING',
				'css_class'          => 'xing',
				'template'           => 'https://www.xing.com/social/share/spi?url=%%permalink%%',
				'placeholders'       => array( '%%permalink%%' ),
				'enabled_by_default' => false,
			),
			array(
				'id'                 => 'instagram',
				'label'              => 'Instagram',
				'css_class'          => 'instagram',
				'template'           => '',
				'placeholders'       => array(),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_PROFILE,
			),
			array(
				'id'                 => 'youtube',
				'label'              => 'YouTube',
				'css_class'          => 'youtube',
				'template'           => '',
				'placeholders'       => array(),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_PROFILE,
			),
			array(
				'id'                 => 'tiktok',
				'label'              => 'TikTok',
				'css_class'          => 'tiktok',
				'template'           => '',
				'placeholders'       => array(),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_PROFILE,
			),
			array(
				'id'                 => 'github',
				'label'              => 'GitHub',
				'css_class'          => 'github',
				'template'           => '',
				'placeholders'       => array(),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_PROFILE,
			),
			array(
				'id'                 => 'rss',
				'label'              => 'RSS',
				'css_class'          => 'rss',
				'template'           => '',
				'placeholders'       => array(),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_PROFILE,
			),
			array(
				'id'                 => 'copy',
				'label'              => 'Copy link',
				'css_class'          => 'copy',
				'template'           => '%%permalink%%',
				'placeholders'       => array( '%%permalink%%' ),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_COPY,
			),
			array(
				'id'                 => 'print',
				'label'              => 'Print',
				// Some themes hide everything with the class "print" on the screen.
				'css_class'          => 'hssb-print',
				'template'           => '%%permalink%%',
				'placeholders'       => array( '%%permalink%%' ),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_PRINT,
			),
			array(
				'id'                 => 'native',
				'label'              => 'Native share',
				'css_class'          => 'native',
				'template'           => '%%permalink%%',
				'placeholders'       => array( '%%permalink%%' ),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_NATIVE,
			),
			array(
				'id'                 => 'mail',
				'label'              => 'Email',
				'css_class'          => 'mail',
				'template'           => 'mailto:?subject=%%title%%&body=%%permalink%%',
				'placeholders'       => array( '%%title%%', '%%permalink%%' ),
				'enabled_by_default' => true,
			),
			// Android reads "?body=" and iPhones read "&body=", so the address has both signs. No standard describes this form.
			array(
				'id'                 => 'sms',
				'label'              => 'Text message',
				'css_class'          => 'sms',
				'template'           => 'sms:?&body=%%title%%%20%%permalink%%',
				'placeholders'       => array( '%%title%%', '%%permalink%%' ),
				'enabled_by_default' => false,
				'kind'               => Network::KIND_MESSAGE,
			),
		);
	}
}
