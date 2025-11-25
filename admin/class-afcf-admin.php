<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/admin
 */
class Afcf_Admin {

    /**
     * The ID of this plugin.
     *
     * @since  1.0.0
     * @access private
     * @var    string $plugin_name The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since  1.0.0
     * @access private
     * @var    string $version The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since 1.0.0
     * @param string $plugin_name The name of this plugin.
     * @param string $version     The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since 1.0.0
     * @param string $hook The current admin page hook.
     */
    public function enqueue_styles( $hook ) {
        if ( strpos( $hook, 'file-change-finder' ) === false ) {
            return;
        }

        wp_enqueue_style(
            $this->plugin_name,
            AFCF_PLUGIN_URL . 'assets/css/afcf-admin.css',
            array(),
            $this->version,
            'all'
        );
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since 1.0.0
     * @param string $hook The current admin page hook.
     */
    public function enqueue_scripts( $hook ) {
        if ( strpos( $hook, 'file-change-finder' ) === false ) {
            return;
        }

        wp_enqueue_script(
            $this->plugin_name,
            AFCF_PLUGIN_URL . 'assets/js/afcf-admin.js',
            array( 'jquery' ),
            $this->version,
            false
        );

        // Localize script for AJAX.
        wp_localize_script(
            $this->plugin_name,
            'afcf_ajax_object',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'afcf_admin_nonce' ),
                'strings'  => array(
                    'scanning'       => __( 'Scanning...', 'aco-file-change-finder' ),
                    'scan_complete'  => __( 'Scan Complete', 'aco-file-change-finder' ),
                    'scan_failed'    => __( 'Scan Failed', 'aco-file-change-finder' ),
                    'sending_email'  => __( 'Sending test email...', 'aco-file-change-finder' ),
                    'email_sent'     => __( 'Test email sent!', 'aco-file-change-finder' ),
                    'email_failed'   => __( 'Failed to send test email', 'aco-file-change-finder' ),
                ),
            )
        );
    }

    /**
     * Add plugin admin menu.
     *
     * @since 1.0.0
     */
    public function add_plugin_admin_menu() {
        add_management_page(
            __( 'File Change Finder', 'aco-file-change-finder' ),
            __( 'File Change Finder', 'aco-file-change-finder' ),
            'manage_options',
            'file-change-finder',
            array( $this, 'display_plugin_admin_page' )
        );
    }

    /**
     * Display the plugin admin page.
     *
     * @since 1.0.0
     */
    public function display_plugin_admin_page() {
        include_once AFCF_PLUGIN_DIR . 'admin/partials/afcf-admin-display.php';
    }

    /**
     * Register plugin settings.
     *
     * @since 1.0.0
     */
    public function register_settings() {
        register_setting(
            'afcf_settings_group',
            'afcf_settings',
            array( $this, 'validate_settings' )
        );

        add_settings_section(
            'afcf_general_section',
            __( 'General Settings', 'aco-file-change-finder' ),
            array( $this, 'general_section_callback' ),
            'afcf_settings'
        );

        add_settings_field(
            'email_recipients',
            __( 'Email Recipients', 'aco-file-change-finder' ),
            array( $this, 'email_recipients_callback' ),
            'afcf_settings',
            'afcf_general_section'
        );

        add_settings_field(
            'email_notifications',
            __( 'Enable Email Notifications', 'aco-file-change-finder' ),
            array( $this, 'email_notifications_callback' ),
            'afcf_settings',
            'afcf_general_section'
        );

        add_settings_section(
            'afcf_db_scan_section',
            __( 'Database Scanning Settings', 'aco-file-change-finder' ),
            array( $this, 'db_scan_section_callback' ),
            'afcf_settings'
        );

        add_settings_field(
            'db_scan_users',
            __( 'Monitor User Changes', 'aco-file-change-finder' ),
            array( $this, 'db_scan_users_callback' ),
            'afcf_settings',
            'afcf_db_scan_section'
        );

        add_settings_field(
            'db_scan_post_types',
            __( 'Monitor Post Types', 'aco-file-change-finder' ),
            array( $this, 'db_scan_post_types_callback' ),
            'afcf_settings',
            'afcf_db_scan_section'
        );

        add_settings_field(
            'scan_frequency',
            __( 'Scan Frequency', 'aco-file-change-finder' ),
            array( $this, 'scan_frequency_callback' ),
            'afcf_settings',
            'afcf_general_section'
        );

        add_settings_section(
            'afcf_advanced_section',
            __( 'Advanced Settings', 'aco-file-change-finder' ),
            array( $this, 'advanced_section_callback' ),
            'afcf_settings'
        );

        add_settings_field(
            'exclude_extensions',
            __( 'Exclude File Extensions', 'aco-file-change-finder' ),
            array( $this, 'exclude_extensions_callback' ),
            'afcf_settings',
            'afcf_advanced_section'
        );

        add_settings_field(
            'exclude_directories',
            __( 'Exclude Directories', 'aco-file-change-finder' ),
            array( $this, 'exclude_directories_callback' ),
            'afcf_settings',
            'afcf_advanced_section'
        );

        add_settings_field(
            'scan_depth',
            __( 'Maximum Scan Depth', 'aco-file-change-finder' ),
            array( $this, 'scan_depth_callback' ),
            'afcf_settings',
            'afcf_advanced_section'
        );

        add_settings_field(
            'file_size_limit',
            __( 'File Size Limit (MB)', 'aco-file-change-finder' ),
            array( $this, 'file_size_limit_callback' ),
            'afcf_settings',
            'afcf_advanced_section'
        );

        add_settings_section(
            'afcf_system_info_section',
            __( 'System Information', 'aco-file-change-finder' ),
            array( $this, 'system_info_section_callback' ),
            'afcf_settings'
        );

        add_settings_field(
            'system_diagnostics',
            __( 'System Diagnostics', 'aco-file-change-finder' ),
            array( $this, 'system_diagnostics_callback' ),
            'afcf_settings',
            'afcf_system_info_section'
        );
    }

    /**
     * Validate and sanitize settings.
     *
     * @since  1.0.0
     * @param  array $input Raw input data.
     * @return array        Validated and sanitized data.
     */
    public function validate_settings( $input ) {
        $validated = array();

        // Validate email recipients.
        if ( isset( $input['email_recipients'] ) ) {
            $emails = explode( ',', $input['email_recipients'] );
            $valid_emails = array();
            
            foreach ( $emails as $email ) {
                $email = trim( sanitize_email( $email ) );
                if ( is_email( $email ) ) {
                    $valid_emails[] = $email;
                }
            }
            
            $validated['email_recipients'] = implode( ', ', $valid_emails );
        }

        // Validate boolean settings.
        $validated['email_notifications'] = isset( $input['email_notifications'] ) ? true : false;
        $validated['db_scan_users'] = isset( $input['db_scan_users'] ) ? true : false;
        
        // Validate post types
        $validated['db_scan_post_types'] = array();
        if ( isset( $input['db_scan_post_types'] ) && is_array( $input['db_scan_post_types'] ) ) {
            $public_post_types = get_post_types( array( 'public' => true ) );
            foreach ( $input['db_scan_post_types'] as $pt ) {
                if ( array_key_exists( $pt, $public_post_types ) ) {
                    $validated['db_scan_post_types'][] = $pt;
                }
            }
        }

        // Validate scan frequency.
        $valid_frequencies = array( 'hourly', 'twicedaily', 'daily' );
        $validated['scan_frequency'] = isset( $input['scan_frequency'] ) && in_array( $input['scan_frequency'], $valid_frequencies, true )
            ? $input['scan_frequency']
            : 'hourly';

        // Validate exclude extensions.
        $validated['exclude_extensions'] = isset( $input['exclude_extensions'] )
            ? sanitize_text_field( $input['exclude_extensions'] )
            : '';

        // Validate exclude directories.
        $validated['exclude_directories'] = isset( $input['exclude_directories'] )
            ? sanitize_text_field( $input['exclude_directories'] )
            : '';

        // Validate scan depth.
        $validated['scan_depth'] = isset( $input['scan_depth'] )
            ? max( 1, min( 10, absint( $input['scan_depth'] ) ) )
            : 5;

        // Validate file size limit.
        $validated['file_size_limit'] = isset( $input['file_size_limit'] )
            ? max( 1, absint( $input['file_size_limit'] ) ) * 1048576 // Convert MB to bytes
            : 10485760; // 10MB default

        // Update cron schedule if frequency changed.
        $current_settings = get_option( 'afcf_settings', array() );
        if ( ! isset( $current_settings['scan_frequency'] ) || $current_settings['scan_frequency'] !== $validated['scan_frequency'] ) {
            wp_clear_scheduled_hook( 'afcf_scheduled_scan' );
            wp_schedule_event( time(), $validated['scan_frequency'], 'afcf_scheduled_scan' );
        }

        return $validated;
    }

    /**
     * General settings section callback.
     *
     * @since 1.0.0
     */
    public function general_section_callback() {
        echo '<p>' . esc_html__( 'Configure basic file monitoring settings.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * Advanced settings section callback.
     *
     * @since 1.0.0
     */
    public function advanced_section_callback() {
        echo '<p>' . esc_html__( 'Advanced configuration options for file scanning.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * Email recipients field callback.
     *
     * @since 1.0.0
     */
    public function email_recipients_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['email_recipients'] ) ? $settings['email_recipients'] : get_option( 'admin_email' );
        
        printf(
            '<input type="email" id="email_recipients" name="afcf_settings[email_recipients]" value="%s" class="regular-text" multiple />',
            esc_attr( $value )
        );
        echo '<p class="description">' . esc_html__( 'Comma-separated email addresses to receive notifications.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * Email notifications field callback.
     *
     * @since 1.0.0
     */
    public function email_notifications_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['email_notifications'] ) ? $settings['email_notifications'] : true;
        
        printf(
            '<input type="checkbox" id="email_notifications" name="afcf_settings[email_notifications]" value="1" %s />',
            checked( $value, true, false )
        );
        echo '<label for="email_notifications">' . esc_html__( 'Send email notifications when changes are detected', 'aco-file-change-finder' ) . '</label>';
    }

    /**
     * DB Scan section callback.
     *
     * @since 1.1.0
     */
    public function db_scan_section_callback() {
        echo '<p>' . esc_html__( 'Configure which database tables and post types to monitor.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * DB Scan Users field callback.
     *
     * @since 1.1.0
     */
    public function db_scan_users_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['db_scan_users'] ) ? $settings['db_scan_users'] : false;
        
        printf(
            '<input type="checkbox" id="db_scan_users" name="afcf_settings[db_scan_users]" value="1" %s />',
            checked( $value, true, false )
        );
        echo '<label for="db_scan_users">' . esc_html__( 'Monitor for new and deleted users', 'aco-file-change-finder' ) . '</label>';
    }

    /**
     * DB Scan Post Types field callback.
     *
     * @since 1.1.0
     */
    public function db_scan_post_types_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $selected = isset( $settings['db_scan_post_types'] ) ? $settings['db_scan_post_types'] : array();
        
        $post_types = get_post_types( array( 'public' => true ), 'objects' );
        
        echo '<fieldset>';
        foreach ( $post_types as $pt ) {
            printf(
                '<label style="display:block; margin-bottom: 5px;"><input type="checkbox" name="afcf_settings[db_scan_post_types][]" value="%s" %s /> %s (%s)</label>',
                esc_attr( $pt->name ),
                in_array( $pt->name, $selected ) ? 'checked="checked"' : '',
                esc_html( $pt->label ),
                esc_html( $pt->name )
            );
        }
        echo '</fieldset>';
        echo '<p class="description">' . esc_html__( 'Select which post types to monitor for new and modified posts.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * Scan frequency field callback.
     *
     * @since 1.0.0
     */
    public function scan_frequency_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['scan_frequency'] ) ? $settings['scan_frequency'] : 'hourly';
        
        $frequencies = array(
            'hourly'     => __( 'Hourly', 'aco-file-change-finder' ),
            'twicedaily' => __( 'Twice Daily', 'aco-file-change-finder' ),
            'daily'      => __( 'Daily', 'aco-file-change-finder' ),
        );
        
        echo '<select id="scan_frequency" name="afcf_settings[scan_frequency]">';
        foreach ( $frequencies as $key => $label ) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr( $key ),
                selected( $value, $key, false ),
                esc_html( $label )
            );
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__( 'How often to automatically scan for file changes.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * Exclude extensions field callback.
     *
     * @since 1.0.0
     */
    public function exclude_extensions_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['exclude_extensions'] ) ? $settings['exclude_extensions'] : 'log,tmp,cache,lock';
        
        printf(
            '<input type="text" id="exclude_extensions" name="afcf_settings[exclude_extensions]" value="%s" class="regular-text" />',
            esc_attr( $value )
        );
        echo '<p class="description">' . esc_html__( 'Comma-separated file extensions to exclude from scanning.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * Exclude directories field callback.
     *
     * @since 1.0.0
     */
    public function exclude_directories_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['exclude_directories'] ) ? $settings['exclude_directories'] : 'wp-content/cache,wp-content/uploads/cache,node_modules,.git';
        
        printf(
            '<textarea id="exclude_directories" name="afcf_settings[exclude_directories]" rows="3" class="regular-text">%s</textarea>',
            esc_textarea( $value )
        );
        echo '<p class="description">' . esc_html__( 'Comma-separated directory paths to exclude from scanning.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * Scan depth field callback.
     *
     * @since 1.0.0
     */
    public function scan_depth_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['scan_depth'] ) ? $settings['scan_depth'] : 5;
        
        printf(
            '<input type="number" id="scan_depth" name="afcf_settings[scan_depth]" value="%d" min="1" max="10" />',
            esc_attr( $value )
        );
        echo '<p class="description">' . esc_html__( 'Maximum directory depth to scan (1-10).', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * File size limit field callback.
     *
     * @since 1.0.0
     */
    public function file_size_limit_callback() {
        $settings = get_option( 'afcf_settings', array() );
        $value = isset( $settings['file_size_limit'] ) ? round( $settings['file_size_limit'] / 1048576 ) : 10;
        
        printf(
            '<input type="number" id="file_size_limit" name="afcf_settings[file_size_limit]" value="%d" min="1" />',
            esc_attr( $value )
        );
        echo '<p class="description">' . esc_html__( 'Skip files larger than this size (in MB) to prevent memory issues.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * System info section callback.
     *
     * @since 1.0.0
     */
    public function system_info_section_callback() {
        echo '<p>' . esc_html__( 'System information and diagnostic details.', 'aco-file-change-finder' ) . '</p>';
    }

    /**
     * System diagnostics field callback.
     *
     * @since 1.0.0
     */
    public function system_diagnostics_callback() {
        $memory_limit = ini_get( 'memory_limit' );
        $max_execution_time = ini_get( 'max_execution_time' );
        $post_max_size = ini_get( 'post_max_size' );
        $upload_max_filesize = ini_get( 'upload_max_filesize' );
        $current_memory = size_format( memory_get_usage( true ) );
        $peak_memory = size_format( memory_get_peak_usage( true ) );
        
        // Check if WordPress root is readable
        $wp_readable = is_readable( ABSPATH ) ? 'Yes' : 'No';
        
        // Check DirectoryIterator class availability
        $directory_iterator = class_exists( 'DirectoryIterator' ) ? 'Available' : 'Not Available';
        
        // Check if wp-cron is working
        $cron_check = wp_next_scheduled( 'afcf_scheduled_scan' ) ? 'Scheduled' : 'Not Scheduled';
        
        echo '<div class="afcf-system-info" style="background: #f9f9f9; border: 1px solid #ddd; padding: 15px; border-radius: 4px;">';
        echo '<table class="widefat" style="background: white;">';
        echo '<thead><tr><th>' . esc_html__( 'Setting', 'aco-file-change-finder' ) . '</th><th>' . esc_html__( 'Value', 'aco-file-change-finder' ) . '</th><th>' . esc_html__( 'Status', 'aco-file-change-finder' ) . '</th></tr></thead>';
        echo '<tbody>';
        
        // Memory limit
        $memory_status = ( intval( $memory_limit ) >= 128 ) ? 'good' : 'warning';
        printf(
            '<tr><td>PHP Memory Limit</td><td>%s</td><td><span class="status-%s">%s</span></td></tr>',
            esc_html( $memory_limit ),
            esc_attr( $memory_status ),
            $memory_status === 'good' ? '✓ Good' : '⚠ Consider increasing to 128M+'
        );
        
        // Execution time
        $exec_status = ( intval( $max_execution_time ) >= 60 || $max_execution_time == 0 ) ? 'good' : 'warning';
        printf(
            '<tr><td>Max Execution Time</td><td>%s seconds</td><td><span class="status-%s">%s</span></td></tr>',
            esc_html( $max_execution_time ),
            esc_attr( $exec_status ),
            $exec_status === 'good' ? '✓ Good' : '⚠ May timeout on large scans'
        );
        
        printf( '<tr><td>Current Memory Usage</td><td>%s</td><td>-</td></tr>', esc_html( $current_memory ) );
        printf( '<tr><td>Peak Memory Usage</td><td>%s</td><td>-</td></tr>', esc_html( $peak_memory ) );
        
        // WordPress root readable
        $readable_status = $wp_readable === 'Yes' ? 'good' : 'error';
        printf(
            '<tr><td>WordPress Root Readable</td><td>%s</td><td><span class="status-%s">%s</span></td></tr>',
            esc_html( $wp_readable ),
            esc_attr( $readable_status ),
            $readable_status === 'good' ? '✓ Good' : '❌ Cannot scan files'
        );
        
        // DirectoryIterator
        $iterator_status = $directory_iterator === 'Available' ? 'good' : 'error';
        printf(
            '<tr><td>DirectoryIterator Class</td><td>%s</td><td><span class="status-%s">%s</span></td></tr>',
            esc_html( $directory_iterator ),
            esc_attr( $iterator_status ),
            $iterator_status === 'good' ? '✓ Good' : '❌ Required for scanning'
        );
        
        // Cron status
        $cron_status = $cron_check === 'Scheduled' ? 'good' : 'warning';
        printf(
            '<tr><td>Scheduled Scan</td><td>%s</td><td><span class="status-%s">%s</span></td></tr>',
            esc_html( $cron_check ),
            esc_attr( $cron_status ),
            $cron_status === 'good' ? '✓ Good' : '⚠ Check WP-Cron'
        );
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    /**
     * Handle manual scan AJAX request.
     *
     * @since 1.0.0
     */
    public function handle_manual_scan() {
        // Verify nonce.
        // Verify nonce.
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'afcf_admin_nonce' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'aco-file-change-finder' ) );
        }

        // Check capabilities.
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'aco-file-change-finder' ) );
        }

        try {
            // Include required classes.
            require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-scanner.php';
            require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-notifier.php';

            $scanner = new Afcf_Scanner();
            $result = $scanner->perform_manual_scan();

            wp_send_json( $result );
        } catch ( Exception $e ) {
            // error_log( 'AFCF Admin: Exception in manual scan handler - ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine() );
            wp_send_json( array(
                'success' => false,
                'message' => sprintf( 
                    /* translators: %s: error message */
                    __( 'AJAX Error: %s', 'aco-file-change-finder' ), 
                    $e->getMessage() 
                ),
                'debug_info' => array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ),
            ) );
        } catch ( Error $e ) {
            // error_log( 'AFCF Admin: Fatal error in manual scan handler - ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine() );
            wp_send_json( array(
                'success' => false,
                'message' => sprintf( 
                    /* translators: %s: error message */
                    __( 'Fatal Error: %s', 'aco-file-change-finder' ), 
                    $e->getMessage() 
                ),
                'debug_info' => array(
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ),
            ) );
        }
    }

    /**
     * Handle test email AJAX request.
     *
     * @since 1.0.0
     */
    public function handle_test_email() {
        // Verify nonce.
        // Verify nonce.
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'afcf_admin_nonce' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'aco-file-change-finder' ) );
        }

        // Check capabilities.
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'aco-file-change-finder' ) );
        }

        // Include required classes.
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-notifier.php';

        $notifier = new Afcf_Notifier();
        $result = $notifier->send_test_email();

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Test email sent successfully!', 'aco-file-change-finder' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to send test email. Please check your email settings.', 'aco-file-change-finder' ) ) );
        }
    }
    /**
     * Handle dismiss change AJAX request.
     *
     * @since 1.0.0
     */
    public function handle_dismiss_change() {
        // Verify nonce.
        // Verify nonce.
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'afcf_admin_nonce' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'aco-file-change-finder' ) );
        }

        // Check capabilities.
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'aco-file-change-finder' ) );
        }

        $file = isset( $_POST['file'] ) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';

        if ( empty( $file ) ) {
            wp_send_json_error( array( 'message' => __( 'No file specified.', 'aco-file-change-finder' ) ) );
        }

        // Get current changes.
        $changes = get_transient( 'afcf_recent_changes' );

        if ( ! $changes ) {
            wp_send_json_error( array( 'message' => __( 'No changes found.', 'aco-file-change-finder' ) ) );
        }

        $found = false;

        // Remove from new files.
        if ( ( $key = array_search( $file, $changes['new_files'] ) ) !== false ) {
            unset( $changes['new_files'][ $key ] );
            $changes['new_files'] = array_values( $changes['new_files'] );
            $found = true;
        }

        // Remove from modified files.
        if ( ( $key = array_search( $file, $changes['modified_files'] ) ) !== false ) {
            unset( $changes['modified_files'][ $key ] );
            $changes['modified_files'] = array_values( $changes['modified_files'] );
            $found = true;
        }

        // Remove from deleted files.
        if ( ( $key = array_search( $file, $changes['deleted_files'] ) ) !== false ) {
            unset( $changes['deleted_files'][ $key ] );
            $changes['deleted_files'] = array_values( $changes['deleted_files'] );
            $found = true;
        }

        if ( $found ) {
            set_transient( 'afcf_recent_changes', $changes, DAY_IN_SECONDS );
            
            // Also update the stored hash to prevent re-detection in next scan if it's a new/modified file
            // Actually, for "dismiss", we might just want to hide it from current view. 
            // But if we don't update the baseline, it will show up again next scan.
            // So "dismiss" usually means "I accept this change".
            // If it's a new file or modified file, we should update the stored hash for this file.
            // If it's a deleted file, we should remove it from stored hashes.
            
            $stored_hashes = get_option( 'afcf_file_hashes', array() );
            $file_path = ABSPATH . $file;
            
            if ( file_exists( $file_path ) ) {
                // New or Modified
                $stored_hashes[ $file ] = md5_file( $file_path );
            } else {
                // Deleted
                if ( isset( $stored_hashes[ $file ] ) ) {
                    unset( $stored_hashes[ $file ] );
                }
            }
            update_option( 'afcf_file_hashes', $stored_hashes );
            
            wp_send_json_success( array( 'message' => __( 'Change dismissed.', 'aco-file-change-finder' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'File not found in recent changes.', 'aco-file-change-finder' ) ) );
        }
    }

    /**
     * Handle exclude file AJAX request.
     *
     * @since 1.0.0
     */
    public function handle_exclude_file() {
        // Verify nonce.
        // Verify nonce.
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'afcf_admin_nonce' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'aco-file-change-finder' ) );
        }

        // Check capabilities.
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'aco-file-change-finder' ) );
        }

        $file = isset( $_POST['file'] ) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';

        if ( empty( $file ) ) {
            wp_send_json_error( array( 'message' => __( 'No file specified.', 'aco-file-change-finder' ) ) );
        }

        // Add to exclusion list.
        $settings = get_option( 'afcf_settings', array() );
        $exclude_dirs = isset( $settings['exclude_directories'] ) ? $settings['exclude_directories'] : '';
        
        // Check if already excluded
        if ( strpos( $exclude_dirs, $file ) !== false ) {
             wp_send_json_success( array( 'message' => __( 'File already excluded.', 'aco-file-change-finder' ) ) );
             return;
        }
        
        if ( ! empty( $exclude_dirs ) ) {
            $exclude_dirs .= ', ';
        }
        $exclude_dirs .= $file;
        
        $settings['exclude_directories'] = $exclude_dirs;
        update_option( 'afcf_settings', $settings );

        // Also dismiss from current changes
        $this->handle_dismiss_change();
    }
}