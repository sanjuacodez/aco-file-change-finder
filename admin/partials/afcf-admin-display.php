<?php
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/admin/partials
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

// Get recent changes from transient.
$recent_changes = get_transient( 'afcf_recent_changes' );
$last_scan = get_option( 'afcf_last_scan', 0 );
$settings = get_option( 'afcf_settings', array() );
$scanning_in_progress = get_transient( 'afcf_scanning_in_progress' );
$scan_history = get_option( 'afcf_scan_history', array() );
?>

<div class="wrap afcf-wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <?php settings_errors(); ?>

    <div class="nav-tab-wrapper afcf-nav-tab-wrapper">
        <a href="#dashboard" class="nav-tab nav-tab-active" data-tab="dashboard"><?php esc_html_e( 'Dashboard', 'aco-file-change-finder' ); ?></a>
        <a href="#scan-results" class="nav-tab" data-tab="scan-results"><?php esc_html_e( 'Scan Results', 'aco-file-change-finder' ); ?></a>
        <a href="#history" class="nav-tab" data-tab="history"><?php esc_html_e( 'History', 'aco-file-change-finder' ); ?></a>
        <a href="#settings" class="nav-tab" data-tab="settings"><?php esc_html_e( 'Settings', 'aco-file-change-finder' ); ?></a>
    </div>

    <div class="afcf-admin-container">
        
        <!-- Dashboard Tab -->
        <div id="dashboard" class="afcf-tab-content active">
            <div class="afcf-status-panel postbox">
                <div class="inside">
                    <h2 class="hndle"><span><?php esc_html_e( 'Scan Status', 'aco-file-change-finder' ); ?></span></h2>
                    <div class="afcf-status-grid">
                        <div class="afcf-status-item">
                            <strong><?php esc_html_e( 'Last Scan:', 'aco-file-change-finder' ); ?></strong>
                            <span class="afcf-last-scan">
                                <?php 
                                if ( $last_scan ) {
                                    echo esc_html( human_time_diff( $last_scan ) . ' ' . __( 'ago', 'aco-file-change-finder' ) );
                                } else {
                                    echo esc_html__( 'Never', 'aco-file-change-finder' );
                                }
                                ?>
                            </span>
                        </div>
                        
                        <div class="afcf-status-item">
                            <strong><?php esc_html_e( 'Scan Frequency:', 'aco-file-change-finder' ); ?></strong>
                            <span><?php echo esc_html( isset( $settings['scan_frequency'] ) ? ucfirst( $settings['scan_frequency'] ) : 'Hourly' ); ?></span>
                        </div>
                        
                        <div class="afcf-status-item">
                            <strong><?php esc_html_e( 'Email Notifications:', 'aco-file-change-finder' ); ?></strong>
                            <span class="<?php echo isset( $settings['email_notifications'] ) && $settings['email_notifications'] ? 'afcf-status-enabled' : 'afcf-status-disabled'; ?>">
                                <?php echo isset( $settings['email_notifications'] ) && $settings['email_notifications'] ? esc_html__( 'Enabled', 'aco-file-change-finder' ) : esc_html__( 'Disabled', 'aco-file-change-finder' ); ?>
                            </span>
                        </div>
                        
                        <div class="afcf-status-item">
                            <strong><?php esc_html_e( 'Next Scheduled Scan:', 'aco-file-change-finder' ); ?></strong>
                            <span>
                                <?php 
                                $next_scan = wp_next_scheduled( 'afcf_scheduled_scan' );
                                if ( $next_scan ) {
                                    echo esc_html( human_time_diff( $next_scan ) . ' ' . __( 'from now', 'aco-file-change-finder' ) );
                                } else {
                                    echo esc_html__( 'Not scheduled', 'aco-file-change-finder' );
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="afcf-action-buttons">
                        <button type="button" id="afcf-manual-scan" class="button button-primary" <?php echo $scanning_in_progress ? 'disabled' : ''; ?>>
                            <span class="dashicons dashicons-search"></span>
                            <?php esc_html_e( 'Run Manual Scan', 'aco-file-change-finder' ); ?>
                        </button>
                        
                        <button type="button" id="afcf-test-email" class="button button-secondary">
                            <span class="dashicons dashicons-email"></span>
                            <?php esc_html_e( 'Send Test Email', 'aco-file-change-finder' ); ?>
                        </button>
                    </div>
                    
                    <div id="afcf-scan-result" class="afcf-scan-result" style="display:none;">
                        <div class="afcf-result-content"></div>
                    </div>
                </div>
            </div>

            <!-- Recent Changes Summary -->
            <div class="afcf-changes-panel postbox">
                <div class="inside">
                    <h2 class="hndle"><span><?php esc_html_e( 'Latest Scan Summary', 'aco-file-change-finder' ); ?></span></h2>
                    <?php if ( $recent_changes && ( ! empty( $recent_changes['new_files'] ) || ! empty( $recent_changes['modified_files'] ) || ! empty( $recent_changes['deleted_files'] ) ) ) : ?>
                        <div class="afcf-summary-stats">
                            <div class="afcf-stat-box new">
                                <span class="dashicons dashicons-plus-alt"></span>
                                <span class="count"><?php echo count( $recent_changes['new_files'] ); ?></span>
                                <span class="label"><?php esc_html_e( 'New Files', 'aco-file-change-finder' ); ?></span>
                            </div>
                            <div class="afcf-stat-box modified">
                                <span class="dashicons dashicons-edit"></span>
                                <span class="count"><?php echo count( $recent_changes['modified_files'] ); ?></span>
                                <span class="label"><?php esc_html_e( 'Modified Files', 'aco-file-change-finder' ); ?></span>
                            </div>
                            <div class="afcf-stat-box deleted">
                                <span class="dashicons dashicons-trash"></span>
                                <span class="count"><?php echo count( $recent_changes['deleted_files'] ); ?></span>
                                <span class="label"><?php esc_html_e( 'Deleted Files', 'aco-file-change-finder' ); ?></span>
                            </div>
                            
                            <?php 
                            if ( isset( $recent_changes['db_changes'] ) ) {
                                $db_users_count = count( $recent_changes['db_changes']['users']['new'] ) + count( $recent_changes['db_changes']['users']['deleted'] );
                                $db_posts_count = count( $recent_changes['db_changes']['posts']['new'] ) + count( $recent_changes['db_changes']['posts']['modified'] );
                                
                                if ( $db_users_count > 0 ) {
                                    ?>
                                    <div class="afcf-stat-box db-users" style="border-color: #826eb4;">
                                        <span class="dashicons dashicons-admin-users" style="color: #826eb4;"></span>
                                        <span class="count" style="color: #826eb4;"><?php echo esc_html( $db_users_count ); ?></span>
                                        <span class="label"><?php esc_html_e( 'User Changes', 'aco-file-change-finder' ); ?></span>
                                    </div>
                                    <?php
                                }
                                
                                if ( $db_posts_count > 0 ) {
                                    ?>
                                    <div class="afcf-stat-box db-posts" style="border-color: #0073aa;">
                                        <span class="dashicons dashicons-admin-post" style="color: #0073aa;"></span>
                                        <span class="count" style="color: #0073aa;"><?php echo esc_html( $db_posts_count ); ?></span>
                                        <span class="label"><?php esc_html_e( 'Post Changes', 'aco-file-change-finder' ); ?></span>
                                    </div>
                                    <?php
                                }
                            }
                            ?>
                        </div>
                        <p class="text-center">
                            <a href="#scan-results" class="button button-secondary afcf-view-details" data-tab="scan-results"><?php esc_html_e( 'View Detailed Results', 'aco-file-change-finder' ); ?></a>
                        </p>
                    <?php else : ?>
                        <div class="afcf-no-changes">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <p><?php esc_html_e( 'No recent file changes detected. Your site appears to be stable.', 'aco-file-change-finder' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Information Panel -->
            <div class="afcf-info-panel postbox">
                <div class="inside">
                    <h2 class="hndle"><span><?php esc_html_e( 'Information & Tips', 'aco-file-change-finder' ); ?></span></h2>
                    <div class="afcf-info-grid">
                        <div class="afcf-info-item">
                            <h4><?php esc_html_e( 'What This Plugin Does', 'aco-file-change-finder' ); ?></h4>
                            <p><?php esc_html_e( 'File Change Finder monitors your WordPress installation for file changes, additions, and deletions. It helps detect unauthorized modifications, malware infections, and other security issues.', 'aco-file-change-finder' ); ?></p>
                        </div>
                        
                        <div class="afcf-info-item">
                            <h4><?php esc_html_e( 'Security Best Practices', 'aco-file-change-finder' ); ?></h4>
                            <ul>
                                <li><?php esc_html_e( 'Review all file changes carefully', 'aco-file-change-finder' ); ?></li>
                                <li><?php esc_html_e( 'Keep WordPress core, themes, and plugins updated', 'aco-file-change-finder' ); ?></li>
                                <li><?php esc_html_e( 'Use strong passwords and two-factor authentication', 'aco-file-change-finder' ); ?></li>
                                <li><?php esc_html_e( 'Regularly backup your website', 'aco-file-change-finder' ); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scan Results Tab -->
        <div id="scan-results" class="afcf-tab-content">
            <div class="postbox">
                <div class="inside">
                    <h2 class="hndle">
                        <span><?php esc_html_e( 'Detailed Scan Results', 'aco-file-change-finder' ); ?></span>
                        <?php if ( $recent_changes ) : ?>
                        <span class="afcf-changes-timestamp">
                            <?php 
                            /* translators: %s: time difference */
                            echo esc_html( sprintf( __( '(Detected %s ago)', 'aco-file-change-finder' ), human_time_diff( $recent_changes['scan_time'] ) ) ); 
                            ?>
                        </span>
                        <?php endif; ?>
                    </h2>
                    <?php 
                    $has_file_changes = $recent_changes && ( ! empty( $recent_changes['new_files'] ) || ! empty( $recent_changes['modified_files'] ) || ! empty( $recent_changes['deleted_files'] ) );
                    $has_db_changes = $recent_changes && isset( $recent_changes['db_changes'] ) && ( 
                        ! empty( $recent_changes['db_changes']['users']['new'] ) || 
                        ! empty( $recent_changes['db_changes']['users']['deleted'] ) || 
                        ! empty( $recent_changes['db_changes']['posts']['new'] ) || 
                        ! empty( $recent_changes['db_changes']['posts']['modified'] ) 
                    );
                    
                    if ( $has_file_changes || $has_db_changes ) : 
                    ?>
                        
                        <?php 
                        // Helper function to count lines of code
                        if ( ! function_exists( 'afcf_count_lines' ) ) {
                            function afcf_count_lines( $file_path ) {
                                if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
                                    return '-';
                                }
                                $line_count = 0;
                                $handle = fopen( $file_path, "r" );
                                if ( $handle ) {
                                    while ( ! feof( $handle ) ) {
                                        $line = fgets( $handle );
                                        $line_count++;
                                    }
                                    fclose( $handle );
                                }
                                return $line_count;
                            }
                        }

                        // Helper function to render rows
                        if ( ! function_exists( 'afcf_render_file_row' ) ) {
                            function afcf_render_file_row( $file, $type ) {
                                $file_path = ABSPATH . $file;
                                $exists = file_exists( $file_path );
                                $size = $exists ? size_format( filesize( $file_path ) ) : '-';
                                $date = $exists ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), filemtime( $file_path ) ) : '-';
                                $loc = $exists ? afcf_count_lines( $file_path ) : '-';
                                
                                ?>
                                <tr>
                                    <td><code><?php echo esc_html( $file ); ?></code></td>
                                    <td><?php echo esc_html( $date ); ?></td>
                                    <td><?php echo esc_html( $size ); ?></td>
                                    <td><?php echo esc_html( $loc ); ?></td>
                                    <td>
                                        <button type="button" class="button button-small afcf-dismiss-btn" data-file="<?php echo esc_attr( $file ); ?>" title="<?php esc_attr_e( 'Dismiss this change', 'aco-file-change-finder' ); ?>"><?php esc_html_e( 'Dismiss', 'aco-file-change-finder' ); ?></button>
                                        <button type="button" class="button button-small afcf-exclude-btn" data-file="<?php echo esc_attr( $file ); ?>" title="<?php esc_attr_e( 'Add to exclusion list', 'aco-file-change-finder' ); ?>"><?php esc_html_e( 'Exclude', 'aco-file-change-finder' ); ?></button>
                                    </td>
                                </tr>
                                <?php
                            }
                        }
                        ?>

                        <!-- DB Changes Section -->
                        <?php if ( $has_db_changes ) : ?>
                            <div class="afcf-db-changes-section">
                                <h3><?php esc_html_e( 'Database Changes', 'aco-file-change-finder' ); ?></h3>
                                
                                <!-- Users -->
                                <?php if ( ! empty( $recent_changes['db_changes']['users']['new'] ) ) : ?>
                                    <h4><?php esc_html_e( 'New Users', 'aco-file-change-finder' ); ?></h4>
                                    <ul class="afcf-db-list">
                                        <?php foreach ( $recent_changes['db_changes']['users']['new'] as $user ) : ?>
                                            <li><span class="dashicons dashicons-admin-users"></span> <strong><?php echo esc_html( $user['login'] ); ?></strong> (<?php echo esc_html( $user['email'] ); ?>) - Registered: <?php echo esc_html( $user['registered'] ); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                
                                <?php if ( ! empty( $recent_changes['db_changes']['users']['deleted'] ) ) : ?>
                                    <h4><?php esc_html_e( 'Deleted Users', 'aco-file-change-finder' ); ?></h4>
                                    <ul class="afcf-db-list">
                                        <?php foreach ( $recent_changes['db_changes']['users']['deleted'] as $user ) : ?>
                                            <li><span class="dashicons dashicons-admin-users"></span> <strong><?php echo esc_html( $user['login'] ); ?></strong> (<?php echo esc_html( $user['email'] ); ?>)</li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <!-- Posts -->
                                <?php if ( ! empty( $recent_changes['db_changes']['posts']['new'] ) ) : ?>
                                    <h4><?php esc_html_e( 'New Posts', 'aco-file-change-finder' ); ?></h4>
                                    <ul class="afcf-db-list">
                                        <?php foreach ( $recent_changes['db_changes']['posts']['new'] as $post ) : ?>
                                            <li><span class="dashicons dashicons-admin-post"></span> <strong><?php echo esc_html( $post['title'] ); ?></strong> (<?php echo esc_html( $post['type'] ); ?>) - <?php echo esc_html( $post['status'] ); ?> by <?php echo esc_html( $post['author'] ); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <?php if ( ! empty( $recent_changes['db_changes']['posts']['modified'] ) ) : ?>
                                    <h4><?php esc_html_e( 'Modified Posts', 'aco-file-change-finder' ); ?></h4>
                                    <ul class="afcf-db-list">
                                        <?php foreach ( $recent_changes['db_changes']['posts']['modified'] as $post ) : ?>
                                            <li><span class="dashicons dashicons-admin-post"></span> <strong><?php echo esc_html( $post['title'] ); ?></strong> (<?php echo esc_html( $post['type'] ); ?>) - <?php echo esc_html( $post['status'] ); ?> by <?php echo esc_html( $post['author'] ); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                            <hr>
                        <?php endif; ?>

                        <!-- New Files Table -->
                        <?php if ( ! empty( $recent_changes['new_files'] ) ) : ?>
                            <h3 class="afcf-table-heading afcf-new-files">
                                <span class="dashicons dashicons-plus-alt"></span> 
                                <?php esc_html_e( 'New Files', 'aco-file-change-finder' ); ?> 
                                <span class="count">(<?php echo count( $recent_changes['new_files'] ); ?>)</span>
                            </h3>
                            <table class="widefat striped afcf-results-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'File Path', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Date Created', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Size', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'LOC', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Actions', 'aco-file-change-finder' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $recent_changes['new_files'] as $file ) { afcf_render_file_row( $file, 'new' ); } ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                        <!-- Modified Files Table -->
                        <?php if ( ! empty( $recent_changes['modified_files'] ) ) : ?>
                            <h3 class="afcf-table-heading afcf-modified-files">
                                <span class="dashicons dashicons-edit"></span> 
                                <?php esc_html_e( 'Modified Files', 'aco-file-change-finder' ); ?>
                                <span class="count">(<?php echo count( $recent_changes['modified_files'] ); ?>)</span>
                            </h3>
                            <table class="widefat striped afcf-results-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'File Path', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Date Modified', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Size', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'LOC', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Actions', 'aco-file-change-finder' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $recent_changes['modified_files'] as $file ) { afcf_render_file_row( $file, 'modified' ); } ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                        <!-- Deleted Files Table -->
                        <?php if ( ! empty( $recent_changes['deleted_files'] ) ) : ?>
                            <h3 class="afcf-table-heading afcf-deleted-files">
                                <span class="dashicons dashicons-trash"></span> 
                                <?php esc_html_e( 'Deleted Files', 'aco-file-change-finder' ); ?>
                                <span class="count">(<?php echo count( $recent_changes['deleted_files'] ); ?>)</span>
                            </h3>
                            <table class="widefat striped afcf-results-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'File Path', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Date Deleted', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Size', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'LOC', 'aco-file-change-finder' ); ?></th>
                                        <th><?php esc_html_e( 'Actions', 'aco-file-change-finder' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $recent_changes['deleted_files'] as $file ) { afcf_render_file_row( $file, 'deleted' ); } ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                    <?php else : ?>
                        <div class="afcf-no-changes">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <p><?php esc_html_e( 'No changes to display.', 'aco-file-change-finder' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- History Tab -->
        <div id="history" class="afcf-tab-content">
            <div class="postbox">
                <div class="inside">
                    <h2 class="hndle"><span><?php esc_html_e( 'Scan History', 'aco-file-change-finder' ); ?></span></h2>
                    <?php if ( ! empty( $scan_history ) ) : ?>
                        <div class="afcf-history-accordion">
                            <?php foreach ( array_reverse( $scan_history ) as $index => $scan ) : ?>
                                <div class="afcf-history-item">
                                    <div class="afcf-history-header">
                                        <div class="afcf-history-date">
                                            <span class="dashicons dashicons-calendar-alt"></span>
                                            <?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $scan['time'] ) ); ?>
                                        </div>
                                        <div class="afcf-history-summary">
                                            <?php 
                                            $total_files = $scan['stats']['new'] + $scan['stats']['modified'] + $scan['stats']['deleted'];
                                            $total_db = ( isset($scan['stats']['db_users']) ? $scan['stats']['db_users'] : 0 ) + ( isset($scan['stats']['db_posts']) ? $scan['stats']['db_posts'] : 0 );
                                            
                                            if ( $total_files > 0 || $total_db > 0 ) {
                                                echo sprintf( 
                                                    '<span class="afcf-history-stats">%s Files Changed, %s DB Changes</span>',
                                                    esc_html( $total_files ),
                                                    esc_html( $total_db )
                                                );
                                            } else {
                                                echo esc_html__( 'No changes', 'aco-file-change-finder' );
                                            }
                                            ?>
                                        </div>
                                        <div class="afcf-history-toggle">
                                            <span class="dashicons dashicons-arrow-down-alt2"></span>
                                        </div>
                                    </div>
                                    <div class="afcf-history-content" style="display: none;">
                                        <?php if ( isset( $scan['details'] ) ) : ?>
                                            <!-- DB Changes -->
                                            <?php if ( isset( $scan['details']['db_changes'] ) ) : ?>
                                                <?php 
                                                $db_changes = $scan['details']['db_changes'];
                                                $has_db = ! empty( $db_changes['users']['new'] ) || ! empty( $db_changes['users']['deleted'] ) || ! empty( $db_changes['posts']['new'] ) || ! empty( $db_changes['posts']['modified'] );
                                                ?>
                                                <?php if ( $has_db ) : ?>
                                                    <div class="afcf-history-section">
                                                        <h4><?php esc_html_e( 'Database Changes', 'aco-file-change-finder' ); ?></h4>
                                                        <!-- Users -->
                                                        <?php if ( ! empty( $db_changes['users']['new'] ) ) : ?>
                                                            <p><strong>New Users:</strong></p>
                                                            <ul><?php foreach( $db_changes['users']['new'] as $u ) echo "<li>" . esc_html( $u['login'] ) . "</li>"; ?></ul>
                                                        <?php endif; ?>
                                                        <!-- Posts -->
                                                        <?php if ( ! empty( $db_changes['posts']['new'] ) ) : ?>
                                                            <p><strong>New Posts:</strong></p>
                                                            <ul><?php foreach( $db_changes['posts']['new'] as $p ) echo "<li>" . esc_html( $p['title'] ) . "</li>"; ?></ul>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <!-- File Changes -->
                                            <?php if ( ! empty( $scan['details']['new_files'] ) ) : ?>
                                                <div class="afcf-history-section">
                                                    <h4><?php esc_html_e( 'New Files', 'aco-file-change-finder' ); ?></h4>
                                                    <ul><?php foreach( $scan['details']['new_files'] as $f ) echo "<li><code>" . esc_html( $f ) . "</code></li>"; ?></ul>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ( ! empty( $scan['details']['modified_files'] ) ) : ?>
                                                <div class="afcf-history-section">
                                                    <h4><?php esc_html_e( 'Modified Files', 'aco-file-change-finder' ); ?></h4>
                                                    <ul><?php foreach( $scan['details']['modified_files'] as $f ) echo "<li><code>" . esc_html( $f ) . "</code></li>"; ?></ul>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ( ! empty( $scan['details']['deleted_files'] ) ) : ?>
                                                <div class="afcf-history-section">
                                                    <h4><?php esc_html_e( 'Deleted Files', 'aco-file-change-finder' ); ?></h4>
                                                    <ul><?php foreach( $scan['details']['deleted_files'] as $f ) echo "<li><code>" . esc_html( $f ) . "</code></li>"; ?></ul>
                                                </div>
                                            <?php endif; ?>
                                        <?php else : ?>
                                            <p><em><?php esc_html_e( 'Detailed history not available for this scan.', 'aco-file-change-finder' ); ?></em></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <p><?php esc_html_e( 'No scan history available yet.', 'aco-file-change-finder' ); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Settings Tab -->
        <div id="settings" class="afcf-tab-content">
            <div class="afcf-settings-panel postbox">
                <div class="inside">
                    <h2 class="hndle"><span><?php esc_html_e( 'Plugin Settings', 'aco-file-change-finder' ); ?></span></h2>
                    <form method="post" action="options.php">
                        <?php
                        settings_fields( 'afcf_settings_group' );
                        do_settings_sections( 'afcf_settings' );
                        submit_button();
                        ?>
                    </form>
                </div>
            </div>
            
            <div class="afcf-system-info-panel postbox">
                 <div class="inside">
                     <h2 class="hndle"><span><?php esc_html_e( 'System Diagnostics', 'aco-file-change-finder' ); ?></span></h2>
                    <?php 
                    // We can reuse the callback logic here or just call the callback if it was public, 
                    // but since it's in the admin class, we might need to duplicate or refactor.
                    // For now, let's assume the settings section handles it, but we moved it to a tab.
                    // Actually, the do_settings_sections above will render the system info if it's part of 'afcf_settings'.
                    // Let's check if we need to move the system info out of the form or keep it.
                    // The original code had it as a settings section.
                    ?>
                 </div>
            </div>
        </div>

    </div>
</div>