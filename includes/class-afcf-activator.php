<?php
/**
 * Fired during plugin activation.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */
class Afcf_Activator {

    /**
     * Short Description. (use period)
     *
     * Long Description.
     *
     * @since 1.0.0
     */
    public static function activate() {
        // Set default options.
        $default_options = array(
            'email_recipients'     => get_option( 'admin_email' ),
            'scan_frequency'       => 'hourly',
            'exclude_extensions'   => 'log,tmp,cache,lock',
            'exclude_directories'  => 'wp-content/cache,wp-content/uploads/cache,node_modules,.git',
            'email_notifications'  => true,
            'scan_depth'          => 5,
            'file_size_limit'     => 10485760, // 10MB in bytes
        );
        
        add_option( 'afcf_settings', $default_options );
        add_option( 'afcf_file_hashes', array() );
        add_option( 'afcf_last_scan', 0 );
        
        // Schedule the cron job.
        if ( ! wp_next_scheduled( 'afcf_scheduled_scan' ) ) {
            wp_schedule_event( time(), 'hourly', 'afcf_scheduled_scan' );
        }
        
        // Perform initial scan.
        self::perform_initial_scan();
    }
    
    /**
     * Perform initial scan to establish baseline.
     *
     * @since 1.0.0
     */
    private static function perform_initial_scan() {
        // Include required classes if not already loaded.
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-scanner.php';
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-notifier.php';
        
        $scanner = new Afcf_Scanner();
        $scanner->perform_initial_baseline_scan();
    }
}