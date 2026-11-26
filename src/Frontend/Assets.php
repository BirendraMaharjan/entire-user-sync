<?php
/**
 * Frontend assets.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Frontend;

use EntireUserSync\Common\Abstracts\Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Assets
 *
 * Enqueues public-facing (theme) styles and scripts.
 *
 * @version 1.0.0
 * @since   1.0.0
 */
class Assets extends Base {

	/**
	 * Register frontend hooks.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue public stylesheet and script.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		/**
		 * Whether to load the public front-end bundle.
		 *
		 * The plugin has no public UI by default, so its assets (and the
		 * AJAX nonce they expose) are not printed on every front-end page.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $enqueue Whether to enqueue the front-end assets.
		 */
		if ( ! apply_filters( 'entireus_enqueue_frontend_assets', false ) ) {
			return;
		}

		$asset_manifest = $this->plugin->plugin_path() . '/assets/build/frontend.asset.php';

		$asset = file_exists( $asset_manifest ) ?
			require $asset_manifest : array(
				'dependencies' => array( 'jquery', 'wp-i18n' ),
				'version'      => $this->plugin->version(),
			);

		wp_enqueue_style(
			$this->plugin->slug() . '-frontend',
			$this->plugin->url() . '/assets/build/frontend.css',
			array(),
			$this->plugin->version()
		);

		$dependencies = array_values(
			array_unique(
				array_merge(
					(array) $asset['dependencies'],
					array( 'jquery', 'wp-i18n' )
				)
			)
		);

		wp_enqueue_script(
			$this->plugin->slug() . '-frontend',
			$this->plugin->url() . '/assets/build/frontend.js',
			$dependencies,
			$this->plugin->version(),
			true
		);

		// Localize script for AJAX.
		wp_localize_script(
			$this->plugin->slug() . '-frontend',
			'entireUsAjax',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'entire_nonce' ),
			)
		);
	}
}
