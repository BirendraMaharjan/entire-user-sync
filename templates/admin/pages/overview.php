<?php
/**
 * Admin overview page template.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

defined( 'ABSPATH' ) || exit;

$entireus_sync_enabled = '1' === (string) $setting->get( 'setup', 'sync_enable' );
$entireus_logging      = '1' === (string) $setting->get( 'configuration', 'enable_log' );
$entireus_sites        = $setting->get( 'setup', 'sites' );
$entireus_sites        = is_array( $entireus_sites ) ? $entireus_sites : array();
$entireus_active       = 0;

foreach ( $entireus_sites as $entireus_site ) {
	if ( ! empty( $entireus_site['active'] ) && ! empty( $entireus_site['url'] ) ) {
		++$entireus_active;
	}
}

$entireus_secret    = $setting->get( 'integrations', 'secret_key' );
$entireus_secret_ok = '' !==  trim( $entireus_secret );
?>
<div class="entireus-stats">
	<article class="entireus-stat <?php echo esc_attr( $entireus_sync_enabled ? 'entireus-stat--ok' : 'entireus-stat--off' ); ?>">
		<span class="entireus-stat__label">
			<span class="entireus-dot"></span>
			<?php esc_html_e( 'Sync', 'entire-user-sync' ); ?>
		</span>
		<strong class="entireus-stat__value">
			<?php echo $entireus_sync_enabled ? esc_html__( 'Enabled', 'entire-user-sync' ) : esc_html__( 'Disabled', 'entire-user-sync' ); ?>
		</strong>
		<span class="entireus-stat__hint"><?php esc_html_e( 'Outbound user updates', 'entire-user-sync' ); ?></span>
	</article>

	<article class="entireus-stat <?php echo esc_attr( $entireus_secret_ok ? 'entireus-stat--ok' : 'entireus-stat--warn' ); ?>">
		<span class="entireus-stat__label">
			<span class="entireus-dot"></span>
			<?php esc_html_e( 'Shared secret', 'entire-user-sync' ); ?>
		</span>
		<strong class="entireus-stat__value">
			<?php echo $entireus_secret_ok ? esc_html__( 'Set', 'entire-user-sync' ) : esc_html__( 'Missing', 'entire-user-sync' ); ?>
		</strong>
		<span class="entireus-stat__hint"><?php esc_html_e( 'Signs every request', 'entire-user-sync' ); ?></span>
	</article>

	<article class="entireus-stat <?php echo esc_attr( $entireus_active ? 'entireus-stat--ok' : 'entireus-stat--off' ); ?>">
		<span class="entireus-stat__label">
			<span class="entireus-dot"></span>
			<?php esc_html_e( 'Target sites', 'entire-user-sync' ); ?>
		</span>
		<strong class="entireus-stat__value">
			<?php
			echo (int) $entireus_active . ' / ' . (int) count( $entireus_sites );
			?>
		</strong>
		<span class="entireus-stat__hint"><?php esc_html_e( 'Active / configured', 'entire-user-sync' ); ?></span>
	</article>

	<article class="entireus-stat <?php echo esc_attr( $entireus_logging ? 'entireus-stat--ok' : 'entireus-stat--off' ); ?>">
		<span class="entireus-stat__label">
			<span class="entireus-dot"></span>
			<?php esc_html_e( 'Activity log', 'entire-user-sync' ); ?>
		</span>
		<strong class="entireus-stat__value">
			<?php echo $entireus_logging ? esc_html__( 'On', 'entire-user-sync' ) : esc_html__( 'Off', 'entire-user-sync' ); ?>
		</strong>
		<span class="entireus-stat__hint"><?php esc_html_e( 'Stored on this site', 'entire-user-sync' ); ?></span>
	</article>
</div>

<div class="entireus-actions">
	<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $plugin->slug() ) ); ?>">
		<?php esc_html_e( 'Open settings', 'entire-user-sync' ); ?>
	</a>

	<?php if ( $entireus_logging ) : ?>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $plugin->slug() . '-logs' ) ); ?>">
			<?php esc_html_e( 'View activity log', 'entire-user-sync' ); ?>
		</a>
	<?php endif; ?>
</div>
