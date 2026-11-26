<?php
/**
 * Requester trait.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Common\Traits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trait Requester
 *
 * Provides helper methods to identify the current WordPress request context.
 * Import this trait into any class that needs to branch behaviour by context.
 *
 * Usage:
 *   if ( $this->is_request( 'admin' ) ) { ... }
 *
 * Supported types: installing_wp | frontend | admin | rest | cron | cli
 *
 * @version 1.0.0
 * @since   1.0.0
 */
trait Requester {

	/**
	 * Determine whether the current request matches a given context type.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @param string $type One of: installing_wp, frontend, admin, rest, cron, cli.
	 *
	 * @throws \InvalidArgumentException When an unrecognised type is passed.
	 *
	 * @return bool True if the request matches the given type.
	 */
	public function is_request( string $type ): bool {
		switch ( $type ) {
			case 'installing_wp':
				return $this->is_installing_wp();

			case 'frontend':
				return $this->is_frontend();

			case 'admin':
				return $this->is_admin_backend();

			case 'rest':
				return $this->is_rest();

			case 'cron':
				return $this->is_cron();

			case 'cli':
				return $this->is_cli();

			default:
				throw new \InvalidArgumentException(
					sprintf(
					/* translators: %s: unknown request type string */
						esc_html__( 'Unknown request type: "%s". Expected one of: installing_wp, frontend, admin, rest, cron, cli.', 'entire-user-sync' ),
						esc_html( $type )
					)
				);
		}
	}

	/**
	 * Whether WordPress is currently being installed.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return bool True if WordPress is being installed.
	 */
	public function is_installing_wp(): bool {
		return defined( 'WP_INSTALLING' ) && WP_INSTALLING;
	}

	/**
	 * Whether this is a regular frontend (theme) request.
	 *
	 * Returns true only when it is none of: admin, REST, cron, or CLI.
	 * This mirrors how WooCommerce and other major plugins define "frontend".
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return bool True for frontend requests.
	 */
	public function is_frontend(): bool {
		return ! $this->is_admin_backend()
				&& ! $this->is_rest()
				&& ! $this->is_cron()
				&& ! $this->is_cli();
	}

	/**
	 * Whether this is a wp-admin backend request.
	 *
	 * Uses `is_admin()` as the canonical check. Authentication state is
	 * intentionally not required: plugins and themes can load before
	 * authentication runs, and logged-out admin pages are still wp-admin.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return bool True for wp-admin requests.
	 */
	public function is_admin_backend(): bool {
		return is_admin();
	}

	/**
	 * Whether this is a REST API request.
	 *
	 * REST_REQUEST is defined by WordPress core before any plugin code runs
	 * during a REST request, so this is reliable at any hook priority.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return bool True for REST API requests.
	 */
	public function is_rest(): bool {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	/**
	 * Whether this is a WP-Cron request.
	 *
	 * Prefers `wp_doing_cron()` (available since WP 4.8) and falls back to
	 * the raw constant for environments that define it directly.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return bool True for WP-Cron requests.
	 */
	public function is_cron(): bool {
		return wp_doing_cron();
	}

	/**
	 * Whether this is a WP-CLI request.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return bool True for WP-CLI requests.
	 */
	public function is_cli(): bool {
		return defined( 'WP_CLI' ) && WP_CLI;
	}
}
