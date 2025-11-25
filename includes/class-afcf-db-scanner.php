<?php
/**
 * The database scanner functionality of the plugin.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */

/**
 * The database scanner functionality of the plugin.
 *
 * Handles scanning database tables (users, posts) for changes.
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */
class Afcf_DB_Scanner {

    /**
     * Perform database scan and detect changes.
     *
     * @since 1.0.0
     * @return array Detected changes in database.
     */
    /**
     * Scan database for changes.
     *
     * @param bool  $scan_users Whether to scan users.
     * @param array $monitored_post_types Array of post types to scan.
     * @return array Detected changes.
     */
    public function scan_database( $scan_users = false, $monitored_post_types = array() ) {
        $changes = array(
            'users' => array( 'new' => array(), 'deleted' => array() ),
            'posts' => array( 'new' => array(), 'modified' => array() ),
        );

        // 1. Scan Users
        if ( $scan_users ) {
            $stored_users = get_option( 'afcf_db_users_snapshot', array() );
            $current_users = $this->get_current_users_snapshot();
            
            // If no stored users, treat as baseline (no changes reported, just store)
            if ( empty( $stored_users ) ) {
                update_option( 'afcf_db_users_snapshot', $current_users );
            } else {
                // Find new users
                foreach ( $current_users as $user_id => $user_data ) {
                    if ( ! isset( $stored_users[ $user_id ] ) ) {
                        $changes['users']['new'][] = $user_data;
                    }
                }
                
                // Find deleted users
                foreach ( $stored_users as $user_id => $user_data ) {
                    if ( ! isset( $current_users[ $user_id ] ) ) {
                        $changes['users']['deleted'][] = $user_data;
                    }
                }
                
                update_option( 'afcf_db_users_snapshot', $current_users );
            }
        }

        // 2. Scan Posts
        if ( ! empty( $monitored_post_types ) ) {
            $stored_posts = get_option( 'afcf_db_posts_snapshot', array() );
            $current_posts = $this->get_current_posts_snapshot( $monitored_post_types );
            $last_scan_time = get_option( 'afcf_last_scan', 0 );
            
            // If no stored posts, treat as baseline
            if ( empty( $stored_posts ) ) {
                update_option( 'afcf_db_posts_snapshot', $current_posts );
            } else {
                // Find new and modified posts
                foreach ( $current_posts as $post_id => $post_data ) {
                    if ( ! isset( $stored_posts[ $post_id ] ) ) {
                        // Check if it's truly new (created since last scan) or just an old post newly detected
                        $created_timestamp = strtotime( $post_data['created'] );
                        
                        if ( $created_timestamp > $last_scan_time ) {
                            $changes['posts']['new'][] = $post_data;
                        } else {
                            // Old post that wasn't in the previous snapshot (or fell out of it)
                            $changes['posts']['modified'][] = $post_data;
                        }
                    } elseif ( $stored_posts[ $post_id ]['modified'] !== $post_data['modified'] ) {
                        $changes['posts']['modified'][] = $post_data;
                    }
                }
                
                update_option( 'afcf_db_posts_snapshot', $current_posts );
            }
        }

        return $changes;
    }

    /**
     * Get current users snapshot.
     *
     * @since 1.0.0
     * @return array Users snapshot.
     */
    private function get_current_users_snapshot() {
        $users = get_users( array( 'fields' => array( 'ID', 'user_login', 'user_email', 'user_registered' ) ) );
        $snapshot = array();

        foreach ( $users as $user ) {
            $snapshot[ $user->ID ] = array(
                'login'      => $user->user_login,
                'email'      => $user->user_email,
                'registered' => $user->user_registered,
            );
        }

        return $snapshot;
    }

    /**
     * Get current posts snapshot.
     *
     * @since 1.0.0
     * @return array Posts snapshot.
     */
    /**
     * Get snapshot of current posts.
     *
     * @param array $post_types Post types to scan.
     * @return array Array of post_id => hash.
     */
    private function get_current_posts_snapshot( $post_types = array() ) {
        // Get last 100 posts to avoid performance issues on large sites
        // We focus on recently active content.
        if ( empty( $post_types ) ) {
            return array();
        }
        
        $args = array(
            'post_type'      => $post_types,
            'post_status'    => array( 'publish', 'draft', 'pending' ),
            'posts_per_page' => 100,
            'orderby'        => 'modified',
            'order'          => 'DESC',
        );

        $posts = get_posts( $args );
        $snapshot = array();

        foreach ( $posts as $post ) {
            $snapshot[ $post->ID ] = array(
                'title'    => $post->post_title,
                'type'     => $post->post_type,
                'status'   => $post->post_status,
                'created'  => $post->post_date,
                'modified' => $post->post_modified,
                'author'   => get_the_author_meta( 'display_name', $post->post_author ),
            );
        }

        return $snapshot;
    }
}
