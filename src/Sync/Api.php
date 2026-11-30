<?php
/**
 * REST API endpoints for Entire User Sync.
 *
 * Exposes endpoints for getting user info, syncing users, syncing passwords and deleting users.
 *
 * @version 1.0.1
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Sync;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Class Api
 *
 * @version 1.0.0
 * @since   1.0.0
 */
class Api extends Sync {

	/**
	 * Register REST hooks on rest_api_init.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	public function register_routes(): void {
		$args = array(
			'permission_callback' => array( $this, 'verify_signature' ),
		);

		register_rest_route(
			$this->get_route_namespace(),
			'/get-user',
			array_merge(
				$args,
				array(
					'methods'  => WP_REST_Server::CREATABLE,
					'callback' => array( $this, 'handle_get_user' ),
				)
			)
		);

		register_rest_route(
			$this->get_route_namespace(),
			'/sync-user',
			array_merge(
				$args,
				array(
					'methods'  => WP_REST_Server::EDITABLE,
					'callback' => array( $this, 'handle_sync_user' ),
				)
			)
		);

		register_rest_route(
			$this->get_route_namespace(),
			'/sync-password',
			array_merge(
				$args,
				array(
					'methods'  => WP_REST_Server::CREATABLE,
					'callback' => array( $this, 'handle_sync_password' ),
				)
			)
		);

		register_rest_route(
			$this->get_route_namespace(),
			'/delete-user',
			array_merge(
				$args,
				array(
					'methods'  => WP_REST_Server::DELETABLE,
					'callback' => array( $this, 'handle_delete_user' ),
				)
			)
		);
	}

	/**
	 * Verify incoming request signature.
	 *
	 * The timestamp, source site and request body are included in the
	 * signed data to prevent tampering with authentication headers.
	 *
	 * @version 1.0.1
	 * @since   1.0.0
	 *
	 * @param WP_REST_Request $request REST request instance.
	 *
	 * @return true|WP_Error True if the signature is valid.
	 */
	public function verify_signature( WP_REST_Request $request ) {
		if ( ! is_ssl() ) {
			$request_data = (array) $request->get_json_params();

			if (
				'POST' !== strtoupper( $request->get_method() ) ||
				$this->route_path( 'sync-user' ) !== $request->get_route() ||
				array_key_exists( 'user_pass', $request_data )
			) {
				return $this->fail_auth(
					$request,
					'HTTP is allowed only for profile sync requests without a password. Use HTTPS for password sync, sign-on and deletion.'
				);
			}
		}

		$secret      = $this->get_secret();
		$signature   = (string) $request->get_header( 'X-EntireUS-Signature' );
		$source_site = (string) $request->get_header( 'X-EntireUS-Site' );
		$timestamp   = absint( $request->get_header( 'X-EntireUS-Timestamp' ) );
		$body        = (string) $request->get_body();

		// 1. Sync must be configured. Never fall back to a built-in key.
		if ( '' === $secret ) {
			return $this->fail_auth( $request, 'Sync is not configured. Set a shared secret key.' );
		}

		// 2. Required authentication data.
		if ( '' === $signature || '' === $source_site || ! $timestamp ) {
			return $this->fail_auth( $request, 'Missing authentication headers.' );
		}

		// 3. Allowlist.
		if ( ! $this->is_allowed_site( $source_site ) ) {
			return $this->fail_auth( $request, 'Unauthorized site.' );
		}

		// 4. Expiry.
		$now = time();
		if ( abs( $now - $timestamp ) > 300 || $timestamp + 300 <= $now ) {
			return $this->fail_auth( $request, 'Request expired.' );
		}

		/*
		 * 5. Verify the signature. The HTTP method and route are signed as
		 * well, so a captured request cannot be replayed against a different
		 * endpoint (for example, a read request cannot become a password reset).
		 */
		$signature_data = strtoupper( $request->get_method() ) . "\n" .
			$request->get_route() . "\n" .
			$timestamp . "\n" .
			$source_site . "\n" .
			$body;

		$expected_signature = hash_hmac( 'sha256', $signature_data, $secret );

		if ( ! hash_equals( $expected_signature, $signature ) ) {
			return $this->fail_auth( $request, 'Invalid signature.' );
		}

		// 6. Replay protection: the exact same signed request is only valid once.
		$replay_key = 'entireus_sig_' . hash( 'sha256', $signature );

		if ( get_transient( $replay_key ) ) {
			return $this->fail_auth( $request, 'Replayed request.' );
		}

		set_transient( $replay_key, 1, $timestamp + 300 - $now );

		return true;
	}

	/**
	 * Return the client IP address for rate limiting.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return string Client IP address.
	 */
	private function get_client_ip(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized on the next line.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';

		return is_string( $ip ) ? sanitize_text_field( $ip ) : '';
	}

	/**
	 * Build the rate-limit transient key for a credential check.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @param string $username Username or email.
	 *
	 * @return string Transient key.
	 */
	private function rate_limit_key( string $username ): string {
		return 'entireus_try_' . md5( strtolower( $username ) . '|' . $this->get_client_ip() );
	}

	/**
	 * Log a failed authentication attempt and return an error.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @param WP_REST_Request $request REST request.
	 * @param string          $message Failure message.
	 *
	 * @return WP_Error Authentication error.
	 */
	private function fail_auth( WP_REST_Request $request, string $message ): WP_Error {
		$source_site = $request->get_header( 'X-EntireUS-Site' );

		$this->write_log(
			array(
				'event'       => 'auth',
				'direction'   => 'incoming',
				'status'      => 'error',
				'message'     => $message,
				'source_site' => esc_url_raw( $source_site ),
				'target_site' => esc_url_raw( $this->get_site_url() ),
				'payload'     => wp_unslash( $request->get_json_params() ),
			)
		);

		return new WP_Error(
			'entireus_forbidden',
			$message,
			array( 'status' => 401 )
		);
	}

	/**
	 * Handle get-user endpoint.
	 *
	 * Authenticate then return limited user info.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response Response object.
	 */
	public function handle_get_user( WP_REST_Request $request ) {
		$params   = (array) $request->get_json_params();
		$username = sanitize_text_field( $params['username'] ?? '' );
		$password = isset( $params['user_pass'] ) && is_string( $params['user_pass'] )
			? $params['user_pass']
			: '';

		if ( ! $username || ! $password ) {
			return new WP_REST_Response(
				array(
					'message'  => 'Missing credentials.',
					'username' => $username,
					'status'   => 'error',
				),
				400
			);
		}

		/*
		 * Throttle credential checks so a peer (or anyone holding a key)
		 * cannot use this endpoint as a brute-force oracle.
		 */
		$rate_key = $this->rate_limit_key( $username );

		if ( (int) get_transient( $rate_key ) >= 5 ) {
			return new WP_REST_Response(
				array(
					'message' => 'Too many attempts. Try again later.',
					'status'  => 'error',
				),
				429
			);
		}

		set_transient( $rate_key, (int) get_transient( $rate_key ) + 1, 5 * MINUTE_IN_SECONDS );

		$user = get_user_by( 'login', $username );

		if ( ! $user ) {
			$user = get_user_by( 'email', $username );
		}

		if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
			return new WP_REST_Response(
				array(
					'message'  => 'Invalid credentials.',
					'username' => $username,
					'status'   => 'error',
				),
				401
			);
		}

		if ( ! $this->allow_sync( $user->ID ) ) {
			return new WP_REST_Response(
				array(
					'message'       => 'User does not have the required role for sync.',
					'hook'          => current_filter(),
					'user_email'    => $user->user_email,
					'username'      => $user->user_login,
					'user_role'     => $user->roles,
					'allowed_roles' => $this->get_roles(),
					'status'        => 'error',
				),
				403
			);
		}

		delete_transient( $rate_key );

		$meta_keys = $this->get_meta_keys();
		$meta      = array();

		foreach ( $meta_keys as $key ) {
			$meta[ $key ] = get_user_meta( $user->ID, $key, true );
		}

		return new WP_REST_Response(
			array(
				'user'   => array(
					'user_login'   => $user->user_login,
					'user_email'   => $user->user_email,
					'first_name'   => $user->first_name,
					'last_name'    => $user->last_name,
					'display_name' => $user->display_name,
					'user_url'     => $user->user_url,
					'description'  => $user->description,
					'roles'        => $user->roles,
					'meta'         => $meta,
					'site_url'     => get_site_url(),
				),
				'status' => 'success',
			),
			200
		);
	}

	/**
	 * Handle syncing (create/update) a user from remote.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response Sync result response.
	 */
	public function handle_sync_user( WP_REST_Request $request ): WP_REST_Response {
		$data = (array) $request->get_json_params();

		if ( empty( $data['user_email'] ) ) {
			return new WP_REST_Response(
				array(
					'message' => 'Missing user_email.',
					'status'  => 'error',
				),
				400
			);
		}

		$email = sanitize_email( $data['user_email'] );
		if ( ! is_email( $email ) ) {
			return new WP_REST_Response(
				array(
					'message' => 'Invalid user_email.',
					'status'  => 'error',
				),
				400
			);
		}

		$existing    = get_user_by( 'email', $email );
		$target_site = $data['target_site'] ?? '';
		$source_site = $data['source_site'] ?? '';

		$roles         = isset( $data['roles'] ) && is_array( $data['roles'] ) ?
			array_map( 'sanitize_key', $data['roles'] ) :
			array();
		$allowed_roles = $this->get_roles();

		if ( $existing ) {
			if ( ! $this->allow_sync( $existing->ID ) ) {
				return new WP_REST_Response(
					array(
						'message'       => 'User does not have the required role for sync.',
						'hook'          => current_filter(),
						'user_email'    => $existing->user_email,
						'user_role'     => $existing->roles,
						'allowed_roles' => $this->get_roles(),
						'status'        => 'error',
					),
					401
				);
			}
		} elseif (
			empty( $roles ) ||
			! array_intersect( $roles, $this->get_roles() )
		) {
			/*
			 * A new user must contain at least one allowed role.
			 */
			$valid_roles = array_intersect( $roles, $allowed_roles );

			if ( empty( $valid_roles ) ) {
				$this->write_log(
					array(
						'event'       => 'sync',
						'direction'   => 'incoming',
						'user_email'  => $email,
						'status'      => 'error',
						'target_site' => $target_site,
						'source_site' => $source_site,
						'message'     => 'User does not have the required role for sync.',
						'payload'     => array(
							'hook'                => current_filter(),
							'user_email'          => $email,
							'requested_user_role' => $roles,
							'allowed_roles'       => $this->get_roles(),
						),
					)
				);

				return new WP_REST_Response(
					array(
						'message'       => 'User does not have the required role for sync.',
						'user_role'     => $roles,
						'hook'          => current_filter(),
						'user_email'    => $email,
						'allowed_roles' => $this->get_roles(),
						'status'        => 'error',
					),
					403
				);
			}

			/*
			 * Only pass allowed roles to the user creation/update logic.
			 */
			$data['roles'] = array_values( $valid_roles );
		}

		self::$is_syncing = true;
		try {
			$local_user = $this->create_user( $data );
		} finally {
			self::$is_syncing = false;
		}

		$event = $existing ? 'update' : 'create';
		if ( is_wp_error( $local_user ) ) {
			$this->write_log(
				array(
					'event'       => $event,
					'direction'   => 'incoming',
					'user_email'  => $email,
					'source_site' => $data['source_site'] ?? '',
					'target_site' => $data['target_site'] ?? '',
					'message'     => $local_user->get_error_message(),
					'payload'     => $data,
					'status'      => 'error',
				)
			);

			return new WP_REST_Response(
				array(
					'message'    => $local_user->get_error_message(),
					'user_email' => $email,
					'status'     => 'error',
				),
				500
			);
		}

		$this->write_log(
			array(
				'event'       => $event,
				'direction'   => 'incoming',
				'user_email'  => $email,
				'source_site' => $data['source_site'] ?? '',
				'target_site' => $data['target_site'] ?? '',
				'message'     => $existing ? 'User updated from remote.' : 'User created from remote.',
				'payload'     => $data,
				'status'      => 'success',
			)
		);

		return new WP_REST_Response(
			array(
				'message'    => $existing ? 'User updated.' : 'User created.',
				'code'       => $existing ? 'user_updated' : 'user_created',
				'user_id'    => $local_user->ID,
				'user_email' => $local_user->user_email,
				'status'     => 'success',
			),
			200
		);
	}

	/**
	 * Handle syncing a plaintext password from a remote request.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response Password sync response.
	 */
	public function handle_sync_password( WP_REST_Request $request ): WP_REST_Response {
		$data     = (array) $request->get_json_params();
		$email    = sanitize_email( $data['user_email'] ?? '' );
		$password = $data['user_pass'] ?? '';

		if ( ! $email || ! is_email( $email ) || ! is_string( $password ) || '' === $password ) {
			return new WP_REST_Response(
				array(
					'message'    => 'Missing or invalid email or password.',
					'user_email' => $email,
					'status'     => 'error',
				),
				400
			);
		}

		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			return new WP_REST_Response(
				array(
					'message'    => 'User not found.',
					'user_email' => $email,
					'status'     => 'error',
				),
				404
			);
		}

		if ( ! $this->allow_sync( $user->ID ) ) {
			return new WP_REST_Response(
				array(
					'message'       => 'User does not have the required role for sync.',
					'hook'          => current_filter(),
					'user_email'    => $user->user_email,
					'user_role'     => $user->roles,
					'allowed_roles' => $this->get_roles(),
					'status'        => 'error',
				),
				403
			);
		}

		/**
		 * Filters whether remote requests may change an administrator's password.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $allow_administrator Whether administrator sync is allowed.
		 */
		$allow_administrator_password = (bool) apply_filters( 'entireus_allow_administrator_sync', false );

		if (
			in_array( 'administrator', (array) $user->roles, true ) &&
			! $allow_administrator_password
		) {
			return new WP_REST_Response(
				array(
					'message'    => 'Refusing to change an administrator password from a remote request.',
					'user_email' => $user->user_email,
					'status'     => 'error',
				),
				403
			);
		}

		self::$is_syncing = true;
		try {
			wp_set_password( $password, $user->ID );
		} finally {
			self::$is_syncing = false;
		}

		$this->write_log(
			array(
				'event'       => 'password',
				'direction'   => 'incoming',
				'user_email'  => $email,
				'source_site' => $data['source_site'] ?? '',
				'target_site' => $data['target_site'] ?? '',
				'status'      => 'success',
				'message'     => 'Password synced from remote.',
				'payload'     => $data,
			)
		);

		return new WP_REST_Response(
			array(
				'message'    => 'Password synced.',
				'code'       => 'password_synced',
				'user_id'    => $user->ID,
				'user_email' => $user->user_email,
				'roles'      => (array) $user->roles,
				'status'     => 'success',
			),
			200
		);
	}

	/**
	 * Handle deleting a local user from a remote request.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @param WP_REST_Request $request REST request.
	 *
	 * @return WP_REST_Response Delete result response.
	 */
	public function handle_delete_user( WP_REST_Request $request ): WP_REST_Response {
		$data  = (array) $request->get_json_params();
		$email = sanitize_email( $data['email'] ?? '' );

		if ( ! $email || ! is_email( $email ) ) {
			return new WP_REST_Response(
				array(
					'message' => 'Missing or invalid email.',
					'status'  => 'error',
				),
				400
			);
		}

		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			return new WP_REST_Response(
				array(
					'message'    => 'User not found.',
					'user_email' => $email,
					'status'     => 'error',
				),
				404
			);
		}

		if ( ! $this->allow_sync( $user->ID ) ) {
			return new WP_REST_Response(
				array(
					'message'       => 'User does not have the required role for sync.',
					'hook'          => current_filter(),
					'user_email'    => $user->user_email,
					'user_role'     => $user->roles,
					'allowed_roles' => $this->get_roles(),
					'status'        => 'error',
				),
				403
			);
		}

		/**
		 * Filters whether remote requests may delete an administrator.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $allow_administrator Whether administrator sync is allowed.
		 */
		$allow_administrator_delete = (bool) apply_filters( 'entireus_allow_administrator_sync', false );

		if (
			in_array( 'administrator', (array) $user->roles, true ) &&
			! $allow_administrator_delete
		) {
			return new WP_REST_Response(
				array(
					'message'    => 'Refusing to delete an administrator from a remote request.',
					'user_email' => $user->user_email,
					'status'     => 'error',
				),
				403
			);
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';
		self::$is_syncing = true;

		try {
			$deleted = wp_delete_user( $user->ID );
		} finally {
			self::$is_syncing = false;
		}

		$this->write_log(
			array(
				'event'       => 'delete',
				'direction'   => 'incoming',
				'user_email'  => $email,
				'source_site' => $data['source_site'] ?? '',
				'target_site' => $data['target_site'] ?? '',
				'status'      => $deleted ? 'success' : 'error',
				'message'     => $deleted ? 'User deleted from remote request.' : 'Delete failed.',
				'payload'     => $data,
			)
		);

		return new WP_REST_Response(
			array(
				'message'    => $deleted ? 'User deleted.' : 'Delete failed.',
				'code'       => $deleted ? 'user_deleted' : 'delete_failed',
				'user_email' => $email,
				'status'     => $deleted ? 'success' : 'error',
			),
			$deleted ? 200 : 500
		);
	}
}
