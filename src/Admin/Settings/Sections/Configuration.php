<?php
/**
 * Configuration section definitions.
 *
 * @version 1.0.2
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Admin\Settings\Sections;

/**
 * Class Configuration
 *
 * @version 1.0.0
 * @since   1.0.0
 */
class Configuration {

	/**
	 * Return the configuration section definition.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return array Section array.
	 */
	public function get_section(): array {
		return array(
			'configuration' => array(
				'title'       => __( 'Configuration', 'entire-user-sync' ),
				'icon'        => 'dashicons dashicons-admin-settings',
				'description' => __( 'Decide which roles and profile fields are synchronised, and whether to keep an activity log.', 'entire-user-sync' ),
				'fields'      => $this->fields(),
			),
		);
	}

	/**
	 * Define configuration fields.
	 *
	 * @version 1.0.2
	 * @since   1.0.0
	 *
	 * @return array Field definitions.
	 */
	private function fields(): array {
		return array(
			'roles'                => array(
				'label'       => __( 'Sync Roles', 'entire-user-sync' ),
				'type'        => 'multiselect',
				'default'     => array(),
				'placeholder' => __( 'Select roles to sync…', 'entire-user-sync' ),
				'desc'        => __( 'Only users with at least one of these roles are synchronised. These selected roles also control which roles remote sync may assign locally. Sign-On-created accounts only receive the site default role and never remote roles. Select at least one role. Administrator access is only granted, demoted, deleted or password-reset by remote requests when a developer enables the entireus_allow_administrator_sync filter.', 'entire-user-sync' ),
				'options'     => $this->get_role_options(),
			),
			'sso_account_creation' => array(
				'label'          => __( 'Sign-On Account Creation', 'entire-user-sync' ),
				'type'           => 'checkbox',
				'default'        => '0',
				'checkbox_label' => __( 'Allow Sign-On to create new local accounts', 'entire-user-sync' ),
				'desc'           => __( 'When enabled, a successful Sign-On login creates a missing local account with the site default role. Remote roles are never copied. Leave disabled and create accounts through user sync so provisioning stays under administrator control.', 'entire-user-sync' ),
			),
			'sync_meta_keys'       => array(
				'label'       => __( 'Sync Meta Keys', 'entire-user-sync' ),
				'type'        => 'multiselect_grouped',
				'default'     => array(),
				'placeholder' => __( 'Select meta keys to sync…', 'entire-user-sync' ),
				'desc'        => __( 'Choose which user meta fields to include in the sync payload.', 'entire-user-sync' ),
				'options'     => $this->get_meta_key_options(),
			),
			'enable_log'           => array(
				'label'          => __( 'Enable Logging', 'entire-user-sync' ),
				'type'           => 'checkbox',
				'default'        => '1',
				'checkbox_label' => __( 'Write sync activity to the error log', 'entire-user-sync' ),
			),
		);
	}

	/**
	 * Build options array from all registered WP roles.
	 *
	 * Returns: [ 'administrator' => 'Administrator', 'editor' => 'Editor', … ]
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return array Role options keyed by role slug.
	 */
	private function get_role_options(): array {
		$roles   = wp_roles()->roles;
		$options = array();

		$options['none'] = esc_html__( '&mdash; No role for this site &mdash;', 'entire-user-sync' );
		foreach ( $roles as $slug => $role ) {
			$options[ $slug ] = translate_user_role( $role['name'] );
		}

		return $options;
	}

	/**
	 * Build options array from every distinct meta_key in wp_usermeta.
	 *
	 * Skips internal WP keys that start with wp_ or session_tokens to keep
	 * the list clean — adjust $skip_patterns to taste.
	 *
	 * Returns: [ 'Category Label' => [ 'first_name' => 'first_name', … ], … ]
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return array Meta key options grouped by label.
	 */
	private function get_meta_key_options(): array {
		global $wpdb;

		$skip_patterns = array(
			'wp_%',
			'session_tokens',
			'%capabilities',
			'%user_level',
			'%user-settings%',
			'closedpostboxes_%',
			'metaboxhidden_%',
			'edit_%',
			'screen_layout_%',
			'dismissed_wp_pointers',
			'show_welcome_panel',
			'community-events-location',
		);

		$placeholders = implode( ' AND ', array_fill( 0, count( $skip_patterns ), 'meta_key NOT LIKE %s' ) );

		$sql = $wpdb->prepare(
			'SELECT DISTINCT meta_key FROM ' . $wpdb->usermeta . ' WHERE ' . $placeholders . ' ORDER BY meta_key ASC', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			...$skip_patterns
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query is required to retrieve distinct user meta keys; the query runs only in the admin configuration.
		$keys = $wpdb->get_col( $sql );

		if ( empty( $keys ) ) {
			return array();
		}

		// -------------------------------------------------------------------------
		// Category bucket definitions
		// key   = category label shown in <optgroup>
		// value = array of exact meta_key matches OR prefix patterns (prefix:)
		// -------------------------------------------------------------------------
		$categories = array(

			'Core WordPress'         => array(
				'exact'  => array(
					'first_name',
					'last_name',
					'nickname',
					'description',
					'user_url',
					'user_registered',
					'rich_editing',
					'syntax_highlighting',
					'comment_shortcuts',
					'admin_color',
					'use_ssl',
					'show_admin_bar_front',
					'locale',
				),
				'prefix' => array(),
			),

			'WooCommerce — Billing'  => array(
				'exact'  => array(),
				'prefix' => array( 'billing_' ),
			),

			'WooCommerce — Shipping' => array(
				'exact'  => array(),
				'prefix' => array( 'shipping_' ),
			),

			'WooCommerce — Account'  => array(
				'exact'  => array(
					'paying_customer',
					'woocommerce_cart_hash',
					'wc_last_active',
					'last_update',
				),
				'prefix' => array(
					'woocommerce_',
					'_woocommerce_',
				),
			),

			'ACF / Custom Fields'    => array(
				'exact'  => array(),
				'prefix' => array( 'acf_', 'field_' ),
			),

			'BuddyPress / BuddyBoss' => array(
				'exact'  => array(),
				'prefix' => array( 'bp_', 'buddypress_' ),
			),

			'Ultimate Member'        => array(
				'exact'  => array(),
				'prefix' => array( 'um_', '_um_' ),
			),

			'Profile Builder'        => array(
				'exact'  => array(),
				'prefix' => array( 'pb_', 'profile_builder_' ),
			),

			'Social / OAuth'         => array(
				'exact'  => array(),
				'prefix' => array(
					'facebook_',
					'google_',
					'twitter_',
					'linkedin_',
					'oauth_',
				),
			),

		);

		// -------------------------------------------------------------------------
		// Bucket each key into its category
		// -------------------------------------------------------------------------
		$grouped          = array_fill_keys( array_keys( $categories ), array() );
		$grouped['Other'] = array();

		foreach ( $keys as $key ) {
			$matched = false;

			foreach ( $categories as $cat_label => $rules ) {

				// Exact match.
				if ( in_array( $key, $rules['exact'], true ) ) {
					$grouped[ $cat_label ][ $key ] = $key;
					$matched                       = true;
					break;
				}

				// Prefix match.
				foreach ( $rules['prefix'] as $prefix ) {
					if ( str_starts_with( $key, $prefix ) ) {
						$grouped[ $cat_label ][ $key ] = $key;
						$matched                       = true;
						break 2;
					}
				}
			}

			if ( ! $matched ) {
				$grouped['Other'][ $key ] = $key;
			}
		}

		// Remove empty categories so no blank <optgroup> appears.
		return array_filter( $grouped );
	}
}
