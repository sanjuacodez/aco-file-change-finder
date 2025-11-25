<?php
/**
 * The file that defines the core plugin class.
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://github.com/sanjuacodez/aco-file-change-finder
 * @since      1.0.0
 *
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * @since      1.0.0
 * @package    AcoFileChangeFinder
 * @subpackage AcoFileChangeFinder/includes
 */
class Afcf {

    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     *
     * @since  1.0.0
     * @access protected
     * @var    Afcf_Loader $loader Maintains and registers all hooks for the plugin.
     */
    protected $loader;

    /**
     * The unique identifier of this plugin.
     *
     * @since  1.0.0
     * @access protected
     * @var    string $plugin_name The string used to uniquely identify this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     *
     * @since  1.0.0
     * @access protected
     * @var    string $version The current version of the plugin.
     */
    protected $version;

    /**
     * Define the core functionality of the plugin.
     *
     * Set the plugin name and the plugin version that can be used throughout the plugin.
     * Load the dependencies, define the locale, and set the hooks for the admin area and
     * the public-facing side of the site.
     *
     * @since 1.0.0
     */
    public function __construct() {
        if ( defined( 'AFCF_VERSION' ) ) {
            $this->version = AFCF_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'aco-file-change-finder';

        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_cron_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * Include the following files that make up the plugin:
     *
     * - Afcf_Loader. Orchestrates the hooks of the plugin.
     * - Afcf_I18n. Defines internationalization functionality.
     * - Afcf_Admin. Defines all hooks for the admin area.
     * - Afcf_Public. Defines all hooks for the public side of the site.
     * - Afcf_Scanner. Handles file scanning functionality.
     * - Afcf_Notifier. Handles email notifications.
     *
     * Create an instance of the loader which will be used to register the hooks
     * with WordPress.
     *
     * @since  1.0.0
     * @access private
     */
    private function load_dependencies() {
        /**
         * The class responsible for orchestrating the actions and filters of the
         * core plugin.
         */
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-loader.php';

        /**
         * The class responsible for defining internationalization functionality
         * of the plugin.
         */
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-i18n.php';

        /**
         * The class responsible for defining all actions that occur in the admin area.
         */
        require_once AFCF_PLUGIN_DIR . 'admin/class-afcf-admin.php';

        /**
         * The class responsible for defining all actions that occur in the public-facing
         * side of the site.
         */
        require_once AFCF_PLUGIN_DIR . 'public/class-afcf-public.php';

        /**
         * The class responsible for file scanning functionality.
         */
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-scanner.php';

        /**
         * The class responsible for email notification functionality.
         */
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-notifier.php';

        $this->loader = new Afcf_Loader();
    }

    /**
     * Define the locale for this plugin for internationalization.
     *
     * Uses the Afcf_I18n class in order to set the domain and to register the hook
     * with WordPress.
     *
     * @since  1.0.0
     * @access private
     */
    private function set_locale() {
        $plugin_i18n = new Afcf_I18n();

        // $this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     *
     * @since  1.0.0
     * @access private
     */
    private function define_admin_hooks() {
        $plugin_admin = new Afcf_Admin( $this->get_plugin_name(), $this->get_version() );

        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
        $this->loader->add_action( 'admin_menu', $plugin_admin, 'add_plugin_admin_menu' );
        $this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings' );
        $this->loader->add_action( 'wp_ajax_afcf_manual_scan', $plugin_admin, 'handle_manual_scan' );
        $this->loader->add_action( 'wp_ajax_afcf_test_email', $plugin_admin, 'handle_test_email' );
        $this->loader->add_action( 'wp_ajax_afcf_dismiss_change', $plugin_admin, 'handle_dismiss_change' );
        $this->loader->add_action( 'wp_ajax_afcf_exclude_file', $plugin_admin, 'handle_exclude_file' );
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     *
     * @since  1.0.0
     * @access private
     */
    private function define_public_hooks() {
        $plugin_public = new Afcf_Public( $this->get_plugin_name(), $this->get_version() );

        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
    }

    /**
     * Register all of the hooks related to cron functionality
     * of the plugin.
     *
     * @since  1.0.0
     * @access private
     */
    private function define_cron_hooks() {
        // Add action for scheduled scan - the scanner class will be loaded when needed.
        $this->loader->add_action( 'afcf_scheduled_scan', $this, 'handle_scheduled_scan' );
        
        // Schedule the cron job if not already scheduled.
        if ( ! wp_next_scheduled( 'afcf_scheduled_scan' ) ) {
            wp_schedule_event( time(), 'hourly', 'afcf_scheduled_scan' );
        }
    }

    /**
     * Handle scheduled scan cron job.
     *
     * @since 1.0.0
     */
    public function handle_scheduled_scan() {
        // Include required classes.
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-scanner.php';
        require_once AFCF_PLUGIN_DIR . 'includes/class-afcf-notifier.php';
        
        $scanner = new Afcf_Scanner();
        $scanner->perform_scheduled_scan();
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since 1.0.0
     */
    public function run() {
        $this->loader->run();
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     *
     * @since  1.0.0
     * @return string The name of the plugin.
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks with the plugin.
     *
     * @since  1.0.0
     * @return Afcf_Loader Orchestrates the hooks of the plugin.
     */
    public function get_loader() {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     *
     * @since  1.0.0
     * @return string The version number of the plugin.
     */
    public function get_version() {
        return $this->version;
    }
}