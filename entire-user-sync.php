<?php
/**
 * Plugin Name:       Entire User Sync
 * Plugin URI:        https://github.com/BirendraMaharjan/entire-user-sync
 * Description:       Synchronise WordPress users between sites you control.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Birendra Maharjan
 * Author URI:        https://www.linkedin.com/in/birendramaharjan/
 * Text Domain:       entire-user-sync
 * Domain Path:       /languages
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @version 1.0.1
 * @since   1.0.0
 *
 * @package EntireUserSync
 */

defined( 'ABSPATH' ) || exit;

/**
 * Absolute path to the main plugin file.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @var string
 */
const ENTIREUS_FILE = __FILE__;

/**
 * Absolute path to the plugin directory.
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @var string
 */
define( 'ENTIREUS_PATH', plugin_dir_path( ENTIREUS_FILE ) );

require_once ENTIREUS_PATH . 'src/autoload.php';

// Activation / Deactivation.
register_activation_hook(
	ENTIREUS_FILE,
	array( 'EntireUserSync\Config\Setup', 'activation' )
);
register_deactivation_hook(
	ENTIREUS_FILE,
	array( 'EntireUserSync\Config\Setup', 'deactivation' )
);

add_action(
	'plugins_loaded',
	static function () {
		new EntireUserSync\Init();
	}
);
