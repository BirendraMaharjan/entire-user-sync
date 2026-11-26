<?php
/**
 * Admin page wrapper template.
 *
 * Renders the shared header, settings-saved notice, and the requested page partial.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

use EntireUserSync\Admin\Admin;

defined( 'ABSPATH' ) || exit;

$entireus_updated = isset( $_GET['settings-updated'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No form submission.
?>
<div class="entire-admin-wrap">
	<header class="entireus-header">
		<div class="entireus-header__main">
			<span class="entireus-logo" aria-hidden="true">
				<span class="dashicons dashicons-update"></span>
			</span>

			<div>
				<h1 class="entireus-title"><?php echo esc_html( $plugin->title() ); ?></h1>
				<p class="entireus-subtitle">
					<?php esc_html_e( 'Keep user accounts in sync across the sites you control.', 'entire-user-sync' ); ?>
				</p>
			</div>
		</div>

		<span class="entireus-version">v<?php echo esc_html( $plugin->version() ); ?></span>
	</header>

	<?php do_action( 'entireus_admin_page_notice_area'); ?>

	<?php if ( $entireus_updated ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><strong><?php esc_html_e( 'Settings saved.', 'entire-user-sync' ); ?></strong></p>
		</div>
	<?php endif; ?>

	<div class="entireus-body">
		<?php
		$entireus_dir  = realpath( $plugin->template_path() . '/admin/pages' );
		$entireus_file = realpath( $plugin->template_path() . '/admin/pages/' . $page . '.php' );

		if (
			false !== $entireus_dir &&
			false !== $entireus_file &&
			0 === strpos( $entireus_file, $entireus_dir . DIRECTORY_SEPARATOR ) &&
			is_readable( $entireus_file )
		) {
			require $entireus_file;
		} else {
			echo '<div class="notice notice-error">' . esc_html__( 'Page not found.', 'entire-user-sync' ) . '</div>';
		}
		?>
	</div><!-- .entireus-body -->
</div><!-- .entire-admin-wrap -->
