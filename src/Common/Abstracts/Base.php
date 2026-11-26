<?php
/**
 * Base abstract class for plugin modules.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

namespace EntireUserSync\Common\Abstracts;

use EntireUserSync\Config\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Base
 *
 * Injects the Plugin config instance into every module that extends it.
 * All plugin classes should extend this to gain access to plugin metadata
 * and configuration via $this->plugin.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @package EntireUserSync
 */
abstract class Base {

	/**
	 * Plugin configuration and metadata instance.
	 *
	 * Provides access to plugin slug, version, paths, URLs, and other
	 * compile-time constants defined in the Config\Plugin class.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @var Plugin
	 */
	protected Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * Resolves and stores the Plugin singleton so every extending class
	 * has immediate access to plugin config without needing to call
	 * Plugin::get_instance() themselves.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	public function __construct() {
		$this->plugin = Plugin::get_instance();
	}
}
