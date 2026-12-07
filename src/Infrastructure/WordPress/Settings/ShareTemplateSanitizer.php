<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Settings;

/** Keep supported literal placeholders and valid URL percent-encodings intact during WordPress textarea cleanup. */
final class ShareTemplateSanitizer {
	public static function sanitize( $template ) {
		$template = (string) $template;
		$tokens = array( '%%permalink%%', '%%title%%', '%%description%%', '%%imageurl%%' );
		// A fresh marker avoids collisions even when cleanup joins user text.
		$prefix = 'HSSBTOKEN' . str_replace( '-', '', wp_generate_uuid4() );
		while ( false !== strpos( $template, $prefix ) ) {
			$prefix .= 'X';
		}
		$markers = array();
		foreach ( $tokens as $index => $token ) {
			$markers[] = $prefix . $index . 'END';
		}

		$protected = str_replace( $tokens, $markers, $template );

		/*
		 * WordPress sanitize_textarea_field() strips all %XX octets, which
		 * corrupts legitimate template separators such as %20, %0A, or %23.
		 * Protect valid non-null percent-encoded bytes (outside encoded %%
		 * token attempts like %25%25) across sanitization, then restore them.
		 */
		$octets = array();
		$protected = (string) preg_replace_callback(
			'/%([0-9a-f]{2})/i',
			static function ( $matches ) use ( $prefix, &$octets ) {
				$hex = strtoupper( $matches[1] );
				if ( '00' === $hex || '25' === $hex ) {
					return $matches[0];
				}
				$key = $prefix . 'OCT' . count( $octets ) . 'END';
				$octets[ $key ] = $matches[0];

				return $key;
			},
			$protected
		);

		$cleaned = sanitize_textarea_field( $protected );
		if ( ! empty( $octets ) ) {
			$cleaned = str_replace( array_keys( $octets ), array_values( $octets ), $cleaned );
		}

		return str_replace( $markers, $tokens, $cleaned );
	}
}
