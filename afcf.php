<?php
/**
 * Plugin Name:       File Change Finder
 * Plugin URI:        https://github.com/sanjuacodez/aco-file-change-finder
 * Description:       Scans WordPress root folder for file changes, new files/folders, and code line changes. Sends email notifications when changes are detected.
 * Version:           1.0.0
 * Author:            Sanjay Shankar
 * Author URI:        https://github.com/sanjuacodez
 * Donate link:       https://buymeacoffee.com/sanjayshankar
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aco-file-change-finder
 * Domain Path:       /languages
 * Requires at least: 5.0
 * Tested up to:      6.3
 * Requires PHP:      7.4
 *
 * @package AcoFileChangeFinder
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Currently plugin version.
 */
define( 'AFCF_VERSION', '1.0.0' );

/**
 * Plugin directory path.
 */
define( 'AFCF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'AFCF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'AFCF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-afcf-activator.php
 */
function afcf_activate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-afcf-activator.php';
	Afcf_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-afcf-deactivator.php
 */
function afcf_deactivate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-afcf-deactivator.php';
	Afcf_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'afcf_activate' );
register_deactivation_hook( __FILE__, 'afcf_deactivate' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-afcf.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function afcf_run() {
	$plugin = new Afcf();
	$plugin->run();
}
afcf_run();