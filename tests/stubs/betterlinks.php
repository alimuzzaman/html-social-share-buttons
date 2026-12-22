<?php
// phpcs:ignoreFile -- In-memory stand-in for the BetterLinks methods the plugin calls.

namespace BetterLinks {
	if ( ! defined( 'BETTERLINKS_VERSION' ) ) {
		define( 'BETTERLINKS_VERSION', '3.1.9' );
	}

	class Helper {
		public static $links = array();

		public static function get_link_by_permalink( $target_url, $fields = '*' ) {
			foreach ( self::$links as $link ) {
				if ( $link['target_url'] === $target_url ) {
					return $link;
				}
			}

			return array();
		}

		public static function get_link_by_ID( $id ) {
			return isset( self::$links[ $id ] ) ? array( self::$links[ $id ] ) : array();
		}
	}
}

namespace BetterLinks\Link {
	class Utils {
		public static $suffix = '';

		public function create_new_link( $title, $target_url, $settings, $render = true ) {
			$id = count( \BetterLinks\Helper::$links ) + 1;
			if ( '' !== self::$suffix ) {
				$target_url .= ( false === strpos( $target_url, '?' ) ? '?' : '&' ) . self::$suffix;
			}
			\BetterLinks\Helper::$links[ $id ] = array(
				'ID'          => $id,
				'short_url'   => 'go/link' . $id,
				'target_url'  => $target_url,
				'link_status' => 'publish',
			);

			return array( 'id' => $id, 'short_url' => 'go/link' . $id );
		}
	}
}
