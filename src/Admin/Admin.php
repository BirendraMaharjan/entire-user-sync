<?php
/**
 * Admin module.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Admin;

use EntireUserSync\Admin\Settings\Settings;
use EntireUserSync\Common\Abstracts\Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin
 *
 * @version 1.0.0
 * @since   1.0.0
 */
class Admin extends Base {

	/**
	 * Boot admin submodules.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	public function init(): void {
		$menu = new Menus();
		$menu->init();

		$assets = new Assets();
		$assets->init();

		new Settings();

		add_action( 'admin_notices', array( $this, 'maybe_show_secret_notice' ) );
		add_action( 'entireus_admin_page_notice_area', array( $this, 'maybe_show_secret_notice' ) );
	}

	/**
	 * Warn administrators when sync has no shared secret configured.
	 *
	 * Without a secret of at least 32 characters all sync endpoints reject
	 * requests by design, so this notice explains why sync appears inactive.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	public function maybe_show_secret_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = new Settings();
		$secret   = $settings->get( 'integrations', 'secret_key' );

		if ( '' !== trim( $secret ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'Entire User Sync:', 'entire-user-sync' ),
			esc_html__( 'Sync stays disabled until a shared secret is saved.', 'entire-user-sync' ),
			esc_url(
				add_query_arg(
					array(
						'page' => $this->plugin->slug(),
						'tab'  => 'integrations',
					),
					admin_url( 'admin.php' )
				)
			),
			esc_html__( 'Open Integrations and click Generate Key.', 'entire-user-sync' )
		);


	}
}
