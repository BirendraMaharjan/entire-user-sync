<?php
/**
 * Uninstall handler.
 *
 * Runs automatically when the plugin is deleted from the WordPress admin.
 * Removes all plugin options, user meta, custom tables, transients and
 * scheduled events for the current site and, on multisite, every site.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

// Block direct access and ensure this is a legitimate uninstallation call.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'src/autoload.php';

/**
 * Remove all plugin data for the current site.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @param string[] $options Option names to delete.
 *
 * @return void
 */
function entireus_uninstall_site( array $options ): void {
	foreach ( $options as $option ) {
		delete_option( $option );
	}

	foreach ( array( 'entireus_sync_status', 'entireus_sync_log' ) as $transient ) {
		delete_transient( $transient );
	}

	$cron_hooks = array( 'entireus_scheduled_sync' );

	foreach ( $cron_hooks as $hook ) {
		$timestamp = wp_next_scheduled( $hook );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, $hook );
		}
	}

	// Remove plugin user meta for every user on this site.
	delete_metadata( 'user', 0, '_entireus_imported_from', '', true );
	delete_metadata( 'user', 0, 'entireus_logs_per_page', '', true );

	// Remove the custom log table.
	\EntireUserSync\Logger\Logger::drop_table();
}

entireus_uninstall_site(
	array(
		'entireus_setup',
		'entireus_configuration',
		'entireus_integrations',
		'entireus_db_version',
	)
);

if ( is_multisite() ) {
	$entireus_site_ids = get_sites( array( 'fields' => 'ids' ) );

	foreach ( $entireus_site_ids as $entireus_site_id ) {
		switch_to_blog( (int) $entireus_site_id );

		entireus_uninstall_site(
			array(
				'entireus_setup',
				'entireus_configuration',
				'entireus_integrations',
				'entireus_db_version',
			)
		);

		restore_current_blog();
	}
}
