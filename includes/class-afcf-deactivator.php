<?php
/**
 * Fired during plugin deactivation.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */
class Afcf_Deactivator {

    /**
     * Short Description. (use period)
     *
     * Long Description.
     *
     * @since 1.0.0
     */
    public static function deactivate() {
        // Clear scheduled cron events.
        wp_clear_scheduled_hook( 'afcf_scheduled_scan' );
        
        // Clear transients.
        delete_transient( 'afcf_recent_changes' );
        delete_transient( 'afcf_scanning_in_progress' );
        
        // Note: We don't delete options here as they should persist
        // for reactivation. Only delete on uninstall.
    }
}