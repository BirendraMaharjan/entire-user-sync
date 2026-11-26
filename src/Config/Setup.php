<?php
/**
 * Handles plugin activation and deactivation routines.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Config;

use EntireUserSync\Common\Traits\Singleton;
use EntireUserSync\Logger\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Setup
 *
 * Registered via register_activation_hook() and register_deactivation_hook()
 * in the main plugin file.
 *
 * @version 1.0.0
 * @since   1.0.0
 */
final class Setup {

	use Singleton;

	/**
	 * Runs on plugin activation.
	 *
	 * - Creates required database tables.
	 * - Flushes rewrite rules.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	public static function activation(): void {
		Logger::maybe_upgrade();

		self::maybe_create_secret();

		flush_rewrite_rules();
	}

	/**
	 * Create a per-install signing secret the first time the plugin is activated.
	 *
	 * Every site in a sync group must share the same secret, so the value is
	 * only generated when no secret exists yet; it is never overwritten.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	private static function maybe_create_secret(): void {
		$integrations = get_option( 'entireus_integrations' );
		$secret       = is_array( $integrations ) && isset( $integrations['secret_key'] )
			? $integrations['secret_key']
			: '';

		if ( is_string( $secret ) && strlen( trim( $secret ) ) >= 32 ) {
			return;
		}

		if ( ! is_array( $integrations ) ) {
			$integrations = array();
		}

		$integrations['secret_key'] = wp_generate_password( 32, false, false );

		update_option( 'entireus_integrations', $integrations, false );
	}

	/**
	 * Runs on plugin deactivation.
	 *
	 * - Clears scheduled cron events.
	 * - Flushes rewrite rules.
	 *
	 * Note: data is intentionally preserved on deactivation.
	 * Tables and options are only removed on uninstall (uninstall.php).
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	public static function deactivation(): void {
		// Custom table cleanup remains disabled on deactivation.

		wp_clear_scheduled_hook( 'entireus_scheduled_sync' );

		flush_rewrite_rules();
	}
}
