<?php
/**
 * Plain, translated messages for API errors.
 *
 * @package IsuDev\Reviews
 */

declare( strict_types = 1 );

namespace IsuDev\Reviews;

defined( 'ABSPATH' ) || exit;

/**
 * The platform answers in English with developer wording; the site owner needs to know what to do.
 */
final class Api_Errors {

	/**
	 * Same error code, readable message. Unknown errors keep the original text.
	 *
	 * @param \WP_Error $error Error from the SDK or a provider.
	 */
	public static function readable( \WP_Error $error ): \WP_Error {
		$message = self::message( (string) $error->get_error_code() );

		return '' === $message ? $error : new \WP_Error( $error->get_error_code(), $message, $error->get_error_data() );
	}

	/**
	 * Message for a code, '' when unknown.
	 *
	 * @param string $code Error code.
	 */
	private static function message( string $code ): string {
		switch ( $code ) {
			case 'isurev_api_site_unreachable':
			case 'isurev_api_site_verification_failed':
				return \__( 'isuDev Cloud cannot reach this site. It has to be public: not a local site, no password and no maintenance mode. On a local site use the sample reviews.', 'isudev-reviews' );
			case 'isurev_api_site_blocked':
				return \__( 'This site is blocked in isuDev Cloud. Contact isuDev support.', 'isudev-reviews' );
			case 'isurev_api_rate_limited':
				return Plugin::license()->is_pro()
					? \__( 'The daily import limit is used up. Reviews on your site stay as they are; try again tomorrow.', 'isudev-reviews' )
					: \__( 'The free imports are used up (4 in 30 days). Reviews on your site stay as they are. Try again later, or get Pro for automatic updates.', 'isudev-reviews' );
			case 'isurev_api_pro_required':
				return \__( 'This needs an active Pro license.', 'isudev-reviews' );
			case 'isurev_api_not_configured':
				return \__( 'isuDev Cloud does not support this kind of source yet.', 'isudev-reviews' );
			case 'isurev_api_upstream_error':
				return \__( 'No reviews came back for this business. Check that the link opens the right business, or try again in a few minutes.', 'isudev-reviews' );
			case 'http_request_failed':
			case 'isurev_api_invalid':
			case 'isurev_register_failed':
				return \__( 'Could not connect. Reviews on your site stay as they are; try again in a few minutes.', 'isudev-reviews' );
		}

		return '';
	}
}
