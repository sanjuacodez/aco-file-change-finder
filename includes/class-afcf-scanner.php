<?php
/**
 * The scanner functionality of the plugin.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */

/**
 * The scanner functionality of the plugin.
 *
 * Handles file scanning, change detection, and hash comparison.
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */
class Afcf_Scanner {

    /**
     * The current plugin settings.
     *
     * @since  1.0.0
     * @access private
     * @var    array $settings The plugin settings.
     */
    private $settings;

    /**
     * Initialize the class and set its properties.
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->settings = get_option( 'afcf_settings', array() );
    }

    /**
     * Perform initial baseline scan to establish file hashes.
     *
     * @since  1.0.0
     * @return bool True on success, false on failure.
     */
    public function perform_initial_baseline_scan() {
        $scan_path = ABSPATH;
        $file_hashes = array();
        
        try {
            $file_hashes = $this->scan_directory_recursive( $scan_path );
            update_option( 'afcf_file_hashes', $file_hashes );
            update_option( 'afcf_last_scan', time() );
            
            return true;
        } catch ( Exception $e ) {
            // error_log( 'AFCF: Error during initial scan - ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Perform scheduled scan and detect changes.
     *
     * @since 1.0.0
     */
    public function perform_scheduled_scan() {
        // Prevent multiple scans running simultaneously.
        if ( get_transient( 'afcf_scanning_in_progress' ) ) {
            return;
        }
        
        set_transient( 'afcf_scanning_in_progress', true, HOUR_IN_SECONDS );
        
        try {
            $changes = $this->detect_file_changes();
            
            if ( ! empty( $changes ) ) {
                $this->process_detected_changes( $changes );
            }
            
            update_option( 'afcf_last_scan', time() );
            
        } catch ( Exception $e ) {
            // error_log( 'AFCF: Error during scheduled scan - ' . $e->getMessage() );
        } finally {
            delete_transient( 'afcf_scanning_in_progress' );
        }
    }

    /**
     * Detect file changes by comparing current state with stored hashes.
     *
     * @since  1.0.0
     * @return array Array of detected changes.
     */
    public function detect_file_changes() {
        $scan_path = ABSPATH;
        $stored_hashes = get_option( 'afcf_file_hashes', array() );
        $current_hashes = $this->scan_directory_recursive( $scan_path );
        
        $changes = array(
            'new_files'      => array(),
            'modified_files' => array(),
            'deleted_files'  => array(),
            'scan_time'      => time(),
        );

        // Find new and modified files.
        foreach ( $current_hashes as $file_path => $current_hash ) {
            if ( ! isset( $stored_hashes[ $file_path ] ) ) {
                $changes['new_files'][] = $file_path;
            } elseif ( $stored_hashes[ $file_path ] !== $current_hash ) {
                $changes['modified_files'][] = $file_path;
            }
        }

        // Find deleted files.
        foreach ( $stored_hashes as $file_path => $stored_hash ) {
            if ( ! isset( $current_hashes[ $file_path ] ) ) {
                $changes['deleted_files'][] = $file_path;
            }
        }

        // Update stored hashes.
        update_option( 'afcf_file_hashes', $current_hashes );

        return $changes;
    }

    /**
     * Recursively scan directory and return file hashes.
     *
     * @since  1.0.0
     * @param  string $directory The directory to scan.
     * @param  int    $depth     Current recursion depth.
     * @return array             Array of file paths and their hashes.
     * @throws Exception         If scan fails.
     */
    private function scan_directory_recursive( $directory, $depth = 0 ) {
        $file_hashes = array();
        $max_depth = isset( $this->settings['scan_depth'] ) ? (int) $this->settings['scan_depth'] : 5;
        
        // Prevent infinite recursion.
        if ( $depth > $max_depth ) {
            return $file_hashes;
        }

        if ( ! is_readable( $directory ) ) {
            // error_log( 'AFCF: Directory not readable: ' . $directory );
            return $file_hashes;
        }

        try {
            $iterator = new DirectoryIterator( $directory );

            foreach ( $iterator as $file_info ) {
                if ( $file_info->isDot() ) {
                    continue;
                }

                $file_path = $file_info->getPathname();
                $relative_path = str_replace( ABSPATH, '', $file_path );

                // Skip excluded directories and files.
                if ( $this->should_exclude_path( $relative_path ) ) {
                    continue;
                }

                if ( $file_info->isFile() ) {
                    try {
                        // Skip large files to prevent memory issues.
                        $file_size_limit = isset( $this->settings['file_size_limit'] ) ? $this->settings['file_size_limit'] : 10485760; // 10MB default
                        if ( $file_info->getSize() > $file_size_limit ) {
                            continue;
                        }

                        $file_hash = $this->get_file_hash( $file_path );
                        if ( $file_hash !== '' ) {
                            $file_hashes[ $relative_path ] = $file_hash;
                        }
                    } catch ( Exception $e ) {
                        // error_log( 'AFCF: Error processing file ' . $file_path . ': ' . $e->getMessage() );
                        // Continue with other files.
                        continue;
                    }
                } elseif ( $file_info->isDir() ) {
                    try {
                        $subdirectory_hashes = $this->scan_directory_recursive( $file_path, $depth + 1 );
                        $file_hashes = array_merge( $file_hashes, $subdirectory_hashes );
                    } catch ( Exception $e ) {
                        // error_log( 'AFCF: Error scanning subdirectory ' . $file_path . ': ' . $e->getMessage() );
                        // Continue with other directories.
                        continue;
                    }
                }
            }
        } catch ( Exception $e ) {
            // error_log( 'AFCF: Error creating DirectoryIterator for ' . $directory . ': ' . $e->getMessage() );
            throw new Exception( 'Failed to scan directory: ' . esc_html( $directory ) . ' - ' . esc_html( $e->getMessage() ) );
        }

        return $file_hashes;
    }

    /**
     * Get hash of a file.
     *
     * @since  1.0.0
     * @param  string $file_path Path to the file.
     * @return string            MD5 hash of the file.
     */
    private function get_file_hash( $file_path ) {
        if ( ! is_readable( $file_path ) ) {
            return '';
        }
        
        try {
            // Check if file still exists (could have been deleted during scan).
            if ( ! file_exists( $file_path ) ) {
                return '';
            }
            
            // Use a safer approach for large files.
            $hash = md5_file( $file_path );
            
            if ( $hash === false ) {
                // error_log( 'AFCF: Failed to generate hash for file: ' . $file_path );
                return '';
            }
            
            return $hash;
        } catch ( Exception $e ) {
            // error_log( 'AFCF: Exception while hashing file ' . $file_path . ': ' . $e->getMessage() );
            return '';
        }
    }

    /**
     * Check if a path should be excluded from scanning.
     *
     * @since  1.0.0
     * @param  string $path The path to check.
     * @return bool         True if path should be excluded, false otherwise.
     */
    private function should_exclude_path( $path ) {
        // Default exclusions.
        $default_exclude_dirs = array(
            'wp-content/cache',
            'wp-content/uploads/cache',
            'node_modules',
            '.git',
            '.svn',
            '.hg',
            'wp-content/debug.log',
        );

        $default_exclude_extensions = array( 'log', 'tmp', 'cache', 'lock' );

        // Get user-defined exclusions.
        $exclude_directories = isset( $this->settings['exclude_directories'] ) 
            ? explode( ',', $this->settings['exclude_directories'] ) 
            : array();
        $exclude_extensions = isset( $this->settings['exclude_extensions'] ) 
            ? explode( ',', $this->settings['exclude_extensions'] ) 
            : array();

        // Merge with defaults.
        $all_exclude_dirs = array_merge( $default_exclude_dirs, array_map( 'trim', $exclude_directories ) );
        $all_exclude_exts = array_merge( $default_exclude_extensions, array_map( 'trim', $exclude_extensions ) );

        // Check directory exclusions.
        foreach ( $all_exclude_dirs as $exclude_dir ) {
            if ( strpos( $path, $exclude_dir ) === 0 ) {
                return true;
            }
        }

        // Check file extension exclusions.
        $path_info = pathinfo( $path );
        if ( isset( $path_info['extension'] ) && in_array( strtolower( $path_info['extension'] ), $all_exclude_exts, true ) ) {
            return true;
        }

        return false;
    }

    /**
     * Process detected changes and trigger notifications.
     *
     * @since 1.0.0
     * @param array $changes Array of detected changes.
     */
    private function process_detected_changes( $changes ) {
        // Perform DB Scan if enabled
        $db_changes = array(
            'users' => array( 'new' => array(), 'deleted' => array() ),
            'posts' => array( 'new' => array(), 'modified' => array() ),
        );

        if ( isset( $this->settings['db_scan_users'] ) || ! empty( $this->settings['db_scan_post_types'] ) ) {
            if ( ! class_exists( 'Afcf_DB_Scanner' ) ) {
                require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-afcf-db-scanner.php';
            }
            
            $scan_users = isset( $this->settings['db_scan_users'] ) ? $this->settings['db_scan_users'] : false;
            $monitored_post_types = isset( $this->settings['db_scan_post_types'] ) ? $this->settings['db_scan_post_types'] : array();
            
            $db_scanner = new Afcf_DB_Scanner();
            $db_changes = $db_scanner->scan_database( $scan_users, $monitored_post_types );
        }
        
        $changes['db_changes'] = $db_changes;

        // Store changes in transient for admin display.
        set_transient( 'afcf_recent_changes', $changes, DAY_IN_SECONDS );

        // Update scan history.
        $history = get_option( 'afcf_scan_history', array() );
        
        // Prepare detailed history item
        // We limit the number of items stored to avoid DB bloat
        $limit_items = function( $items ) {
            return array_slice( $items, 0, 50 );
        };

        $history_item = array(
            'time'  => $changes['scan_time'],
            'stats' => array(
                'new'      => count( $changes['new_files'] ),
                'modified' => count( $changes['modified_files'] ),
                'deleted'  => count( $changes['deleted_files'] ),
                'db_users' => count( $db_changes['users']['new'] ) + count( $db_changes['users']['deleted'] ),
                'db_posts' => count( $db_changes['posts']['new'] ) + count( $db_changes['posts']['modified'] ),
            ),
            'details' => array(
                'new_files'      => $limit_items( $changes['new_files'] ),
                'modified_files' => $limit_items( $changes['modified_files'] ),
                'deleted_files'  => $limit_items( $changes['deleted_files'] ),
                'db_changes'     => $db_changes,
            )
        );
        
        // Add new scan to history.
        $history[] = $history_item;
        
        // Keep only last 10 scans.
        if ( count( $history ) > 10 ) {
            $history = array_slice( $history, -10 );
        }
        
        update_option( 'afcf_scan_history', $history );

        // Send email notification if enabled.
        if ( isset( $this->settings['email_notifications'] ) && $this->settings['email_notifications'] ) {
            $notifier = new Afcf_Notifier();
            $notifier->send_change_notification( $changes );
        }

        // Hook for future extensibility.
        do_action( 'afcf_changes_detected', $changes );
    }

    /**
     * Manual scan triggered from admin interface.
     *
     * @since  1.0.0
     * @return array Result of the scan.
     */
    public function perform_manual_scan() {
        // Check if scan is already in progress.
        if ( get_transient( 'afcf_scanning_in_progress' ) ) {
            return array(
                'success' => false,
                'message' => __( 'Scan already in progress. Please wait.', 'aco-file-change-finder' ),
            );
        }

        // Set scanning in progress flag.
        set_transient( 'afcf_scanning_in_progress', true, HOUR_IN_SECONDS );

        try {
            // Log scan start.
            // Log scan start.
            
            // Check memory limit.
            $memory_limit = ini_get( 'memory_limit' );
            $current_memory = memory_get_usage( true );
            
            // Perform the scan with error handling.
            $changes = $this->detect_file_changes();
            
            // Log completion.
            // Log completion.
            
            if ( empty( $changes['new_files'] ) && empty( $changes['modified_files'] ) && empty( $changes['deleted_files'] ) ) {
                delete_transient( 'afcf_scanning_in_progress' );
                return array(
                    'success' => true,
                    'message' => __( 'No changes detected.', 'aco-file-change-finder' ),
                    'changes' => $changes,
                );
            }

            $this->process_detected_changes( $changes );
            
            delete_transient( 'afcf_scanning_in_progress' );
            return array(
                'success' => true,
                'message' => sprintf(
                    /* translators: %1$d: new files, %2$d: modified files, %3$d: deleted files */
                    __( 'Scan completed. Found %1$d new files, %2$d modified files, and %3$d deleted files.', 'aco-file-change-finder' ),
                    count( $changes['new_files'] ),
                    count( $changes['modified_files'] ),
                    count( $changes['deleted_files'] )
                ),
                'changes' => $changes,
            );

        } catch ( Exception $e ) {
            delete_transient( 'afcf_scanning_in_progress' );
            // error_log( 'AFCF: Error during manual scan - ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine() );
            return array(
                'success' => false,
                'message' => sprintf(
                    /* translators: %s: error message */
                    __( 'Scan failed: %s', 'aco-file-change-finder' ),
                    $e->getMessage()
                ),
                'debug_info' => array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'memory_usage' => size_format( memory_get_usage( true ) ),
                    'memory_peak' => size_format( memory_get_peak_usage( true ) ),
                ),
            );
        } catch ( Error $e ) {
            delete_transient( 'afcf_scanning_in_progress' );
            // error_log( 'AFCF: Fatal error during manual scan - ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine() );
            return array(
                'success' => false,
                'message' => sprintf(
                    /* translators: %s: error message */
                    __( 'Scan failed with fatal error: %s', 'aco-file-change-finder' ),
                    $e->getMessage()
                ),
                'debug_info' => array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'memory_usage' => size_format( memory_get_usage( true ) ),
                    'memory_peak' => size_format( memory_get_peak_usage( true ) ),
                ),
            );
        }
    }
}