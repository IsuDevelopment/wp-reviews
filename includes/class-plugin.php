<?php
/**
 * Wires the plugin together.
 *
 * @package IsuDev\Reviews
 */

declare( strict_types = 1 );

namespace IsuDev\Reviews;

use IsuDev\Reviews\Vendor\IsuDev\PluginSdk\Config;
use IsuDev\Reviews\Vendor\IsuDev\PluginSdk\License;
use IsuDev\Reviews\Vendor\IsuDev\PluginSdk\Sdk;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	/**
	 * Feature slugs the plugin understands in the license response.
	 */
	const FEATURES = array( 'auto_sync', 'facebook', 'unlimited', 'pro_templates', 'multiple_sources' );

	/**
	 * Cloud SDK (API client, site registration, license).
	 *
	 * @var Sdk|null
	 */
	private static ?Sdk $cloud = null;

	/**
	 * Hooks everything up. Runs on plugins_loaded.
	 */
	public static function boot(): void {
		Schema::maybe_upgrade();

		Cron::register();
		( new Rest_Controller() )->register();
		Block::register();

		if ( \is_admin() ) {
			( new Admin\Admin() )->register();
		}

		if ( \defined( 'WP_CLI' ) && WP_CLI ) {
			Cli::register();
		}

		// After Cli::register(): the SDK adds `register` and `license` under `wp isurev`.
		self::cloud()->register();

		Update_Checker::register();
	}

	/**
	 * Activation: tables and cron.
	 */
	public static function activate(): void {
		Schema::install();
		Cron::schedule();
	}

	/**
	 * Deactivation: stop cron. Data stays until uninstall.
	 */
	public static function deactivate(): void {
		Cron::unschedule();
	}

	/**
	 * Shared sync service with the default provider registry.
	 */
	public static function sync_service(): Sync_Service {
		return new Sync_Service( new Source_Repository(), new Review_Repository(), new Providers\Provider_Registry() );
	}

	/**
	 * Cloud SDK, configured for the reviews product.
	 */
	public static function cloud(): Sdk {
		self::$cloud ??= new Sdk(
			new Config(
				product: 'reviews',
				prefix: 'isurev',
				agent: 'isudev-reviews/' . VERSION,
				api_url: static fn(): string => Settings::get( 'api_url' ),
				license_key: static fn(): string => Settings::get( 'license_key' ),
				features: self::FEATURES,
				// Until the platform answered once; then its links (admin → Products) win.
				links: array(
					'pricing' => 'https://accounts.isudev.com/buy/reviews',
					'account' => 'https://accounts.isudev.com',
				),
			)
		);

		return self::$cloud;
	}

	/**
	 * Product link from the platform: pricing (where to buy Pro), account, docs or download.
	 *
	 * @param string $name Link name.
	 */
	public static function link( string $name ): string {
		return self::cloud()->links()->get( $name );
	}

	/**
	 * Whether the license includes a feature. For visitors only the stored state counts: a stale license
	 * must never make a page view wait for the API. The hourly cron and the admin keep the state fresh.
	 *
	 * @param string $feature One of FEATURES.
	 */
	public static function has( string $feature ): bool {
		$can_refresh = \is_admin() || \wp_doing_cron() || ( \defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( \defined( 'WP_CLI' ) && WP_CLI );
		if ( $can_refresh ) {
			return self::license()->has( $feature );
		}

		$state = (array) \get_option( self::cloud()->config()->option( 'license' ), array() );
		$has   = 'active' === ( $state['status'] ?? '' ) && \in_array( $feature, (array) ( $state['features'] ?? array() ), true );

		/** This filter is documented in the SDK's License::has(). */
		return (bool) \apply_filters( 'isurev_has_feature', $has, $feature );
	}

	/**
	 * License state (tier, features).
	 */
	public static function license(): License {
		return self::cloud()->license();
	}
}
