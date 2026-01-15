<?php
/**
 * Plugin Name: WordPress Article Cross-Post Plugin
 * Plugin URI: https://github.com/GeorgeTheDragonslayer-Monarch/WordpressArticleCrossPostPlugin
 * Description: Automatically cross-posts WordPress articles to LinkedIn, Medium, and Quora with canonical links for parasite SEO
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-crosspost
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WP_CROSSPOST_VERSION', '1.0.0');
define('WP_CROSSPOST_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_CROSSPOST_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_CROSSPOST_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class WP_CrossPost_Plugin {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        // Core classes
        require_once WP_CROSSPOST_PLUGIN_DIR . 'includes/class-database.php';
        require_once WP_CROSSPOST_PLUGIN_DIR . 'includes/class-logger.php';
        require_once WP_CROSSPOST_PLUGIN_DIR . 'includes/class-api-base.php';

        // Platform API classes
        require_once WP_CROSSPOST_PLUGIN_DIR . 'includes/platforms/class-linkedin-api.php';
        require_once WP_CROSSPOST_PLUGIN_DIR . 'includes/platforms/class-medium-api.php';
        require_once WP_CROSSPOST_PLUGIN_DIR . 'includes/platforms/class-quora-api.php';

        // Admin classes
        if (is_admin()) {
            require_once WP_CROSSPOST_PLUGIN_DIR . 'admin/class-admin-settings.php';
            require_once WP_CROSSPOST_PLUGIN_DIR . 'admin/class-post-meta-box.php';
        }

        // Post handler
        require_once WP_CROSSPOST_PLUGIN_DIR . 'includes/class-post-handler.php';
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Initialize components
        add_action('plugins_loaded', array($this, 'init'));

        // Add settings link on plugins page
        add_filter('plugin_action_links_' . WP_CROSSPOST_PLUGIN_BASENAME, array($this, 'add_settings_link'));
    }

    /**
     * Initialize plugin components
     */
    public function init() {
        // Initialize database
        WP_CrossPost_Database::get_instance();

        // Initialize admin interface
        if (is_admin()) {
            WP_CrossPost_Admin_Settings::get_instance();
            WP_CrossPost_Post_Meta_Box::get_instance();
        }

        // Initialize post handler
        WP_CrossPost_Post_Handler::get_instance();
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        WP_CrossPost_Database::create_tables();

        // Set default options
        if (!get_option('wp_crosspost_settings')) {
            update_option('wp_crosspost_settings', array(
                'auto_crosspost' => false,
                'enabled_platforms' => array(),
                'include_canonical' => true,
                'post_types' => array('post')
            ));
        }

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Add settings link to plugins page
     */
    public function add_settings_link($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=wp-crosspost-settings') . '">' . __('Settings', 'wp-crosspost') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
}

// Initialize the plugin
function wp_crosspost_init() {
    return WP_CrossPost_Plugin::get_instance();
}

// Start the plugin
wp_crosspost_init();
