<?php
/**
 * Frontend module.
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
 * Class Frontend
 *
 * Registers all public-facing (theme) hooks for the plugin.
 *
 * @version 1.0.0
 * @since   1.0.0
 */
class Frontend extends Base {

	/**
	 * Register frontend hooks.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @return void
	 */
	public function init(): void {
		// Instantiate Assets helper and initialize hooks.
		$assets = new Assets();
		$assets->init();
	}
}
