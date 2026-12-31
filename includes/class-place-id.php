<?php
/**
 * Turns what people paste (a Google Maps link, a Facebook link, a bare ID) into a source ID.
 *
 * @package IsuDev\Reviews
 */

declare( strict_types = 1 );

namespace IsuDev\Reviews;

defined( 'ABSPATH' ) || exit;

/**
 * Works offline for full Maps links; only short links (maps.app.goo.gl, g.page…) need requests to follow the redirect.
 */
final class Place_Id {

	const MAX_REDIRECTS = 5;

	/**
	 * Platform and ID from user input.
	 *
	 * @param string $input Pasted link or ID.
	 * @return array{platform: string, external_id: string}|\WP_Error
	 */
	public static function parse( string $input ) {
		$input = \trim( $input );

		if ( \preg_match( '~^(https?://|www\.|maps\.|goo\.gl/|g\.page/|share\.google/|facebook\.com/)~i', $input ) ) {
			$url = \preg_match( '~^https?://~i', $input ) ? $input : 'https://' . $input;

			return self::is_host( $url, '(facebook|fb)\.com' ) ? self::from_facebook( $url ) : self::from_google( $url );
		}

		// A Facebook page ID is digits only, a Google Place ID never is.
		if ( \preg_match( '/^\d{5,}$/', $input ) ) {
			return self::result( 'facebook', $input );
		}

		if ( \preg_match( '/^[A-Za-z0-9_-]{20,191}$/', $input ) ) {
			return self::result( 'google', $input );
		}

		return new \WP_Error( 'isurev_bad_link', \__( 'This is not a link to a business. Open your business in Google Maps, choose Share, copy the link and paste it here.', 'isudev-reviews' ) );
	}

	/**
	 * Place ID from a Google link, following short links.
	 *
	 * @param string $url URL.
	 * @return array{platform: string, external_id: string}|\WP_Error
	 */
	private static function from_google( string $url ) {
		for ( $hop = 0; $hop <= self::MAX_REDIRECTS; $hop++ ) {
			// Only Google's own hosts, also after a redirect.
			if ( ! self::is_host( $url, 'google\.(com|[a-z]{2}|com?\.[a-z]{2})|goo\.gl|g\.page|share\.google|g\.co' ) ) {
				return new \WP_Error( 'isurev_bad_link', \__( 'This is not a Google Maps link. Open your business in Google Maps, choose Share, copy the link and paste it here.', 'isudev-reviews' ) );
			}

			$id = self::from_google_url( $url );
			if ( '' !== $id ) {
				return self::result( 'google', $id );
			}

			$response = \wp_safe_remote_get(
				$url,
				array(
					'timeout'             => 10,
					'redirection'         => 0,
					'limit_response_size' => 1024,
				)
			);
			if ( \is_wp_error( $response ) ) {
				return new \WP_Error( 'isurev_link_unreachable', \__( 'The short link could not be opened. Open it in your browser and paste the full address from the address bar.', 'isudev-reviews' ) );
			}

			$next = \wp_remote_retrieve_header( $response, 'location' );
			$next = (string) ( \is_array( $next ) ? \end( $next ) : $next );
			if ( '' === $next ) {
				break;
			}
			$url = \WP_Http::make_absolute_url( $next, $url );
		}

		return new \WP_Error( 'isurev_no_place', \__( 'This link does not point to one business. In Google Maps click your business, so its panel with reviews opens, then choose Share and copy the link.', 'isudev-reviews' ) );
	}

	/**
	 * Place ID contained in a Google URL, '' when there is none.
	 *
	 * @param string $url URL.
	 */
	public static function from_google_url( string $url ): string {
		// Twice: the EU consent page carries the real address encoded in ?continue=.
		$url = \rawurldecode( \rawurldecode( $url ) );

		if ( \preg_match( '/(?:place_?id[=:]|!19s)([A-Za-z0-9_-]{20,191})/i', $url, $match ) ) {
			return $match[1];
		}

		// The last pair: a link opened from a city search lists the city first.
		if ( \preg_match_all( '/(?:!1s|ftid=)0x([0-9a-f]{1,16}):0x([0-9a-f]{1,16})/i', $url, $matches, PREG_SET_ORDER ) ) {
			$last = \end( $matches );
			return self::from_feature_id( $last[1], $last[2] );
		}

		return '';
	}

	/**
	 * A ChIJ… Place ID is base64url of a small protobuf message with the two numbers Maps links carry
	 * as 0x<cell>:0x<cid> (both little-endian fixed64), so no lookup is needed.
	 *
	 * @param string $cell Hex cell ID without 0x.
	 * @param string $cid  Hex customer ID without 0x.
	 */
	private static function from_feature_id( string $cell, string $cid ): string {
		$fixed64 = static fn( string $hex ): string => \strrev( (string) \hex2bin( \str_pad( $hex, 16, '0', STR_PAD_LEFT ) ) );
		$binary  = "\x0a\x12\x09" . $fixed64( $cell ) . "\x11" . $fixed64( $cid );

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Place ID format.
		return \rtrim( \strtr( \base64_encode( $binary ), '+/', '-_' ), '=' );
	}

	/**
	 * Numeric page ID from a Facebook link.
	 *
	 * @param string $url URL.
	 * @return array{platform: string, external_id: string}|\WP_Error
	 */
	private static function from_facebook( string $url ) {
		if ( \preg_match( '~(?:[?&]id=|/pages/(?:[^/]+/)*|/p/[^/]*-|\.com/)(\d{5,})(?:[/?&#]|$)~', $url, $match ) ) {
			return self::result( 'facebook', $match[1] );
		}

		return new \WP_Error( 'isurev_no_page_id', \__( 'This Facebook link has no page number. On the page open About, then Page transparency, and paste the Page ID from there.', 'isudev-reviews' ) );
	}

	/**
	 * Whether the URL's host is (a subdomain of) a domain.
	 *
	 * @param string $url     URL.
	 * @param string $pattern Regex for the registrable domain.
	 */
	private static function is_host( string $url, string $pattern ): bool {
		return 1 === \preg_match( '~^(?:[a-z0-9-]+\.)*(?:' . $pattern . ')$~i', (string) \wp_parse_url( $url, PHP_URL_HOST ) );
	}

	/**
	 * Result shape.
	 *
	 * @param string $platform google|facebook.
	 * @param string $id       External ID.
	 * @return array{platform: string, external_id: string}
	 */
	private static function result( string $platform, string $id ): array {
		return array(
			'platform'    => $platform,
			'external_id' => $id,
		);
	}
}
