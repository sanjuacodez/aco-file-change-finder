<?php
/**
 * The email notification functionality of the plugin.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */

/**
 * The email notification functionality of the plugin.
 *
 * Handles sending email notifications when file changes are detected.
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */
class Afcf_Notifier {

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
     * Send email notification about detected changes.
     *
     * @since 1.0.0
     * @param array $changes Array of detected changes.
     * @return bool True on success, false on failure.
     */
    public function send_change_notification( $changes ) {
        if ( empty( $this->settings['email_recipients'] ) ) {
            return false;
        }

        $recipients = $this->parse_email_recipients( $this->settings['email_recipients'] );
        if ( empty( $recipients ) ) {
            return false;
        }

        $subject = $this->get_email_subject( $changes );
        $message = $this->get_email_message( $changes );
        $headers = $this->get_email_headers();

        $sent = false;
        foreach ( $recipients as $recipient ) {
            if ( wp_mail( $recipient, $subject, $message, $headers ) ) {
                $sent = true;
            }
        }

        return $sent;
    }

    /**
     * Send test email to verify configuration.
     *
     * @since  1.0.0
     * @return bool True on success, false on failure.
     */
    public function send_test_email() {
        if ( empty( $this->settings['email_recipients'] ) ) {
            return false;
        }

        $recipients = $this->parse_email_recipients( $this->settings['email_recipients'] );
        if ( empty( $recipients ) ) {
            return false;
        }

        $site_name = get_bloginfo( 'name' );
        $subject = sprintf(
            /* translators: %s: site name */
            __( '[%s] File Change Finder - Test Email', 'aco-file-change-finder' ),
            $site_name
        );

        $message = $this->get_test_email_message();
        $headers = $this->get_email_headers();

        $sent = false;
        foreach ( $recipients as $recipient ) {
            if ( wp_mail( $recipient, $subject, $message, $headers ) ) {
                $sent = true;
            }
        }

        return $sent;
    }

    /**
     * Parse email recipients from settings.
     *
     * @since  1.0.0
     * @param  string $recipients_string Comma-separated email addresses.
     * @return array                     Array of valid email addresses.
     */
    private function parse_email_recipients( $recipients_string ) {
        $recipients = array();
        $emails = explode( ',', $recipients_string );

        foreach ( $emails as $email ) {
            $email = trim( $email );
            if ( is_email( $email ) ) {
                $recipients[] = $email;
            }
        }

        return $recipients;
    }

    /**
     * Get email subject for change notification.
     *
     * @since  1.0.0
     * @param  array $changes Array of detected changes.
     * @return string         Email subject.
     */
    private function get_email_subject( $changes ) {
        $site_name = get_bloginfo( 'name' );
        $total_changes = count( $changes['new_files'] ) + count( $changes['modified_files'] ) + count( $changes['deleted_files'] );

        return sprintf(
            /* translators: %1$s: site name, %2$d: number of changes */
            __( '[%1$s] File Change Alert - %2$d Changes Detected', 'aco-file-change-finder' ),
            $site_name,
            $total_changes
        );
    }

    /**
     * Get email message body for change notification.
     *
     * @since  1.0.0
     * @param  array $changes Array of detected changes.
     * @return string         Email message body.
     */
    /**
     * Get email message body for change notification.
     *
     * @since  1.0.0
     * @param  array $changes Array of detected changes.
     * @return string         Email message body.
     */
    private function get_email_message( $changes ) {
        $site_name = get_bloginfo( 'name' );
        $site_url = get_site_url();
        $admin_url = admin_url( 'tools.php?page=file-change-finder#scan-results' );
        
        $message = sprintf(
            /* translators: %1$s: site name, %2$s: site URL */
            __( 'File and Database changes have been detected on your WordPress site: %1$s (%2$s)', 'aco-file-change-finder' ) . "\n\n",
            $site_name,
            $site_url
        );

        $message .= sprintf(
            /* translators: %s: formatted date and time */
            __( 'Scan Time: %s', 'aco-file-change-finder' ) . "\n\n",
            date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $changes['scan_time'] )
        );

        // Helper to get file details
        $get_file_details = function( $file ) {
            $path = ABSPATH . $file;
            if ( file_exists( $path ) ) {
                $size = size_format( filesize( $path ) );
                $date = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), filemtime( $path ) );
                return " - Size: $size, Modified: $date";
            }
            return "";
        };

        // Truncation limit
        $limit = 50;
        $total_items_shown = 0;
        $truncated = false;

        // --- DATABASE CHANGES ---
        if ( isset( $changes['db_changes'] ) ) {
            $db = $changes['db_changes'];
            $db_has_changes = false;
            
            // Check if any DB changes exist
            if ( ! empty( $db['users']['new'] ) || ! empty( $db['users']['deleted'] ) || 
                 ! empty( $db['posts']['new'] ) || ! empty( $db['posts']['modified'] ) ) {
                $db_has_changes = true;
            }

            if ( $db_has_changes ) {
                $message .= __( '=== DATABASE CHANGES ===', 'aco-file-change-finder' ) . "\n\n";

                // Users
                if ( ! empty( $db['users']['new'] ) ) {
                    $message .= __( 'NEW USERS:', 'aco-file-change-finder' ) . "\n";
                    foreach ( $db['users']['new'] as $user ) {
                        if ( $total_items_shown >= $limit ) { $truncated = true; break; }
                        $message .= sprintf( "[+] ID: %d, Login: %s, Email: %s\n", $user['id'], $user['login'], $user['email'] );
                        $total_items_shown++;
                    }
                    $message .= "\n";
                }
                if ( ! empty( $db['users']['deleted'] ) && ! $truncated ) {
                    $message .= __( 'DELETED USERS:', 'aco-file-change-finder' ) . "\n";
                    foreach ( $db['users']['deleted'] as $user ) {
                        if ( $total_items_shown >= $limit ) { $truncated = true; break; }
                        $message .= sprintf( "[-] ID: %d\n", $user['id'] );
                        $total_items_shown++;
                    }
                    $message .= "\n";
                }

                // Posts
                if ( ! empty( $db['posts']['new'] ) && ! $truncated ) {
                    $message .= __( 'NEW POSTS:', 'aco-file-change-finder' ) . "\n";
                    foreach ( $db['posts']['new'] as $post ) {
                        if ( $total_items_shown >= $limit ) { $truncated = true; break; }
                        $message .= sprintf( "[+] ID: %d, Type: %s, Title: %s\n", $post['id'], $post['type'], $post['title'] );
                        $total_items_shown++;
                    }
                    $message .= "\n";
                }
                if ( ! empty( $db['posts']['modified'] ) && ! $truncated ) {
                    $message .= __( 'MODIFIED POSTS:', 'aco-file-change-finder' ) . "\n";
                    foreach ( $db['posts']['modified'] as $post ) {
                        if ( $total_items_shown >= $limit ) { $truncated = true; break; }
                        $message .= sprintf( "[M] ID: %d, Type: %s, Title: %s\n", $post['id'], $post['type'], $post['title'] );
                        $total_items_shown++;
                    }
                    $message .= "\n";
                }
            }
        }

        // --- FILE CHANGES ---
        if ( ! $truncated ) {
            $message .= __( '=== FILE CHANGES ===', 'aco-file-change-finder' ) . "\n\n";

            // New files section.
            if ( ! empty( $changes['new_files'] ) ) {
                $message .= sprintf(
                    /* translators: %d: number of new files */
                    __( 'NEW FILES (%d):', 'aco-file-change-finder' ) . "\n",
                    count( $changes['new_files'] )
                );
                $message .= str_repeat( '-', 30 ) . "\n";
                
                foreach ( $changes['new_files'] as $file ) {
                    if ( $total_items_shown >= $limit ) { $truncated = true; break; }
                    $message .= "[+] {$file}" . $get_file_details( $file ) . "\n";
                    $total_items_shown++;
                }
                $message .= "\n";
            }
        }

        // Modified files section.
        if ( ! empty( $changes['modified_files'] ) && ! $truncated ) {
            $message .= sprintf(
                /* translators: %d: number of modified files */
                __( 'MODIFIED FILES (%d):', 'aco-file-change-finder' ) . "\n",
                count( $changes['modified_files'] )
            );
            $message .= str_repeat( '-', 30 ) . "\n";
            
            foreach ( $changes['modified_files'] as $file ) {
                if ( $total_items_shown >= $limit ) { $truncated = true; break; }
                $message .= "[M] {$file}" . $get_file_details( $file ) . "\n";
                $total_items_shown++;
            }
            $message .= "\n";
        }

        // Deleted files section.
        if ( ! empty( $changes['deleted_files'] ) && ! $truncated ) {
            $message .= sprintf(
                /* translators: %d: number of deleted files */
                __( 'DELETED FILES (%d):', 'aco-file-change-finder' ) . "\n",
                count( $changes['deleted_files'] )
            );
            $message .= str_repeat( '-', 30 ) . "\n";
            
            foreach ( $changes['deleted_files'] as $file ) {
                if ( $total_items_shown >= $limit ) { $truncated = true; break; }
                $message .= "[-] {$file}\n";
                $total_items_shown++;
            }
            $message .= "\n";
        }

        if ( $truncated ) {
            $message .= "\n" . str_repeat( '=', 30 ) . "\n";
            $message .= __( '... Report truncated due to length.', 'aco-file-change-finder' ) . "\n";
            $message .= sprintf(
                /* translators: %s: admin URL */
                __( 'View full report in Dashboard: %s', 'aco-file-change-finder' ),
                $admin_url
            ) . "\n";
            $message .= str_repeat( '=', 30 ) . "\n\n";
        }

        $message .= __( 'SECURITY RECOMMENDATIONS:', 'aco-file-change-finder' ) . "\n";
        $message .= __( '- Review the changes to ensure they are legitimate', 'aco-file-change-finder' ) . "\n";
        $message .= __( '- Update your WordPress core, themes, and plugins if needed', 'aco-file-change-finder' ) . "\n";
        $message .= __( '- Scan for malware if you suspect unauthorized changes', 'aco-file-change-finder' ) . "\n";
        $message .= __( '- Check your website access logs for suspicious activity', 'aco-file-change-finder' ) . "\n\n";

        $message .= sprintf(
            /* translators: %s: admin URL */
            __( 'You can view detailed information in your WordPress admin: %s', 'aco-file-change-finder' ) . "\n\n",
            $admin_url
        );

        $message .= __( 'This email was sent by the File Change Finder plugin.', 'aco-file-change-finder' );

        return $message;
    }

    /**
     * Get test email message body.
     *
     * @since  1.0.0
     * @return string Email message body for test email.
     */
    private function get_test_email_message() {
        $site_name = get_bloginfo( 'name' );
        $site_url = get_site_url();
        $admin_url = admin_url( 'admin.php?page=file-change-finder' );

        $message = sprintf(
            /* translators: %1$s: site name, %2$s: site URL */
            __( 'This is a test email from the File Change Finder plugin on %1$s (%2$s).', 'aco-file-change-finder' ) . "\n\n",
            $site_name,
            $site_url
        );

        $message .= __( 'If you receive this email, your notification settings are working correctly.', 'aco-file-change-finder' ) . "\n\n";

        $message .= sprintf(
            /* translators: %s: formatted current date and time */
            __( 'Test sent at: %s', 'aco-file-change-finder' ) . "\n\n",
            date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) )
        );

        $message .= sprintf(
            /* translators: %s: admin URL */
            __( 'Manage settings: %s', 'aco-file-change-finder' ) . "\n\n",
            $admin_url
        );

        $message .= __( 'Thank you for using File Change Finder!', 'aco-file-change-finder' );

        return $message;
    }

    /**
     * Get email headers.
     *
     * @since  1.0.0
     * @return array Email headers.
     */
    private function get_email_headers() {
        $site_name = get_bloginfo( 'name' );
        $admin_email = get_option( 'admin_email' );

        return array(
            'Content-Type: text/plain; charset=UTF-8',
            sprintf( 'From: %s <%s>', $site_name, $admin_email ),
        );
    }
}