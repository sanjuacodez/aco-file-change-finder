<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @link       https://github.com/your-username/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Clean up plugin data on uninstall.
 */
function afcf_uninstall_cleanup() {
    // Delete all plugin options.
    delete_option( 'afcf_settings' );
    delete_option( 'afcf_file_hashes' );
    delete_option( 'afcf_last_scan' );
    
    // Delete all transients.
    delete_transient( 'afcf_recent_changes' );
    delete_transient( 'afcf_scanning_in_progress' );
    
    // Clear scheduled cron events.
    wp_clear_scheduled_hook( 'afcf_scheduled_scan' );
    
    // Delete any custom tables if created in future versions.
    // global $wpdb;
    // $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}afcf_file_changes" );
}

afcf_uninstall_cleanup();