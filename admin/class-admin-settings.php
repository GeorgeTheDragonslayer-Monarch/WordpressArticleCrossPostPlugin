<?php
/**
 * Admin Settings Class
 *
 * Handles admin interface and settings pages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_Admin_Settings {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Database instance
     */
    private $db;

    /**
     * Logger instance
     */
    private $logger;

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
        $this->db = WP_CrossPost_Database::get_instance();
        $this->logger = WP_CrossPost_Logger::get_instance();
        $this->init_hooks();
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_oauth_callback'));
        add_action('admin_notices', array($this, 'display_admin_notices'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));

        // AJAX actions
        add_action('wp_ajax_disconnect_platform', array($this, 'ajax_disconnect_platform'));
        add_action('wp_ajax_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_clear_notices', array($this, 'ajax_clear_notices'));
    }

    /**
     * Add admin menu pages
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Cross-Post Settings', 'wp-crosspost'),
            __('Cross-Post', 'wp-crosspost'),
            'manage_options',
            'wp-crosspost-settings',
            array($this, 'render_settings_page'),
            'dashicons-share',
            30
        );

        add_submenu_page(
            'wp-crosspost-settings',
            __('Connections', 'wp-crosspost'),
            __('Connections', 'wp-crosspost'),
            'manage_options',
            'wp-crosspost-settings',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'wp-crosspost-settings',
            __('Activity Log', 'wp-crosspost'),
            __('Activity Log', 'wp-crosspost'),
            'manage_options',
            'wp-crosspost-logs',
            array($this, 'render_logs_page')
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        // Main settings
        register_setting('wp_crosspost_settings', 'wp_crosspost_settings');

        // Platform-specific settings
        register_setting('wp_crosspost_linkedin_settings', 'wp_crosspost_linkedin_settings');
        register_setting('wp_crosspost_medium_settings', 'wp_crosspost_medium_settings');
        register_setting('wp_crosspost_quora_settings', 'wp_crosspost_quora_settings');
    }

    /**
     * Handle OAuth callback
     */
    public function handle_oauth_callback() {
        if (!isset($_GET['page']) || $_GET['page'] !== 'wp-crosspost-settings') {
            return;
        }

        if (!isset($_GET['oauth_callback'])) {
            return;
        }

        $platform = sanitize_text_field($_GET['oauth_callback']);
        $code = isset($_GET['code']) ? sanitize_text_field($_GET['code']) : '';
        $state = isset($_GET['state']) ? sanitize_text_field($_GET['state']) : '';

        if (empty($code)) {
            $error = isset($_GET['error_description']) ? sanitize_text_field($_GET['error_description']) : 'Authorization failed';
            $this->show_notice('error', sprintf(__('OAuth Error: %s', 'wp-crosspost'), $error));
            return;
        }

        // Verify state nonce
        if (!wp_verify_nonce($state, $platform . '_oauth')) {
            $this->show_notice('error', __('Invalid OAuth state', 'wp-crosspost'));
            return;
        }

        // Get redirect URI
        $redirect_uri = admin_url('admin.php?page=wp-crosspost-settings&oauth_callback=' . $platform);

        // Handle callback for specific platform
        $post_handler = WP_CrossPost_Post_Handler::get_instance();
        $api = $post_handler->get_platform_api($platform);

        if (!$api) {
            $this->show_notice('error', __('Invalid platform', 'wp-crosspost'));
            return;
        }

        $result = $api->handle_oauth_callback($code, $redirect_uri);

        if (isset($result['success']) && $result['success']) {
            $this->show_notice('success', $result['message']);
        } else {
            $error = isset($result['error']) ? $result['error'] : 'Unknown error';
            $this->show_notice('error', sprintf(__('Connection failed: %s', 'wp-crosspost'), $error));
        }

        // Redirect to clean URL
        wp_redirect(admin_url('admin.php?page=wp-crosspost-settings'));
        exit;
    }

    /**
     * Render main settings page
     */
    public function render_settings_page() {
        $post_handler = WP_CrossPost_Post_Handler::get_instance();
        $settings = get_option('wp_crosspost_settings', array());

        // Get platform APIs
        $linkedin_api = $post_handler->get_platform_api('linkedin');
        $medium_api = $post_handler->get_platform_api('medium');
        $quora_api = $post_handler->get_platform_api('quora');

        include WP_CROSSPOST_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    /**
     * Render logs page
     */
    public function render_logs_page() {
        $logs = $this->db->get_logs(null, null, 100);
        include WP_CROSSPOST_PLUGIN_DIR . 'admin/views/logs-page.php';
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'wp-crosspost') === false) {
            return;
        }

        wp_enqueue_style('wp-crosspost-admin', WP_CROSSPOST_PLUGIN_URL . 'admin/css/admin.css', array(), WP_CROSSPOST_VERSION);
        wp_enqueue_script('wp-crosspost-admin', WP_CROSSPOST_PLUGIN_URL . 'admin/js/admin.js', array('jquery'), WP_CROSSPOST_VERSION, true);

        wp_localize_script('wp-crosspost-admin', 'wpCrosspost', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wp_crosspost_admin')
        ));
    }

    /**
     * Display admin notices
     */
    public function display_admin_notices() {
        $notices = $this->logger->get_admin_notices();

        if (empty($notices)) {
            return;
        }

        foreach ($notices as $notice) {
            $class = ($notice['level'] === 'error' || $notice['level'] === 'critical') ? 'error' : 'warning';
            printf(
                '<div class="notice notice-%s is-dismissible"><p><strong>%s:</strong> %s</p></div>',
                esc_attr($class),
                esc_html(ucfirst($notice['level'])),
                esc_html($notice['message'])
            );
        }
    }

    /**
     * AJAX: Disconnect platform
     */
    public function ajax_disconnect_platform() {
        check_ajax_referer('wp_crosspost_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $platform = isset($_POST['platform']) ? sanitize_text_field($_POST['platform']) : '';

        if (empty($platform)) {
            wp_send_json_error(array('message' => 'Platform not specified'));
        }

        $post_handler = WP_CrossPost_Post_Handler::get_instance();
        $api = $post_handler->get_platform_api($platform);

        if (!$api) {
            wp_send_json_error(array('message' => 'Invalid platform'));
        }

        $result = $api->disconnect();

        if ($result) {
            wp_send_json_success(array('message' => ucfirst($platform) . ' disconnected successfully'));
        } else {
            wp_send_json_error(array('message' => 'Failed to disconnect'));
        }
    }

    /**
     * AJAX: Test connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('wp_crosspost_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $platform = isset($_POST['platform']) ? sanitize_text_field($_POST['platform']) : '';

        if (empty($platform)) {
            wp_send_json_error(array('message' => 'Platform not specified'));
        }

        $post_handler = WP_CrossPost_Post_Handler::get_instance();
        $api = $post_handler->get_platform_api($platform);

        if (!$api) {
            wp_send_json_error(array('message' => 'Invalid platform'));
        }

        if ($api->is_connected()) {
            wp_send_json_success(array('message' => ucfirst($platform) . ' is connected'));
        } else {
            wp_send_json_error(array('message' => ucfirst($platform) . ' is not connected'));
        }
    }

    /**
     * AJAX: Clear notices
     */
    public function ajax_clear_notices() {
        check_ajax_referer('wp_crosspost_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $this->logger->clear_admin_notices();
        wp_send_json_success(array('message' => 'Notices cleared'));
    }

    /**
     * Show admin notice
     */
    private function show_notice($type, $message) {
        set_transient('wp_crosspost_admin_notice', array(
            'type' => $type,
            'message' => $message
        ), 30);
    }

    /**
     * Get authorization URL for a platform
     */
    public function get_auth_url($platform) {
        $redirect_uri = admin_url('admin.php?page=wp-crosspost-settings&oauth_callback=' . $platform);

        $post_handler = WP_CrossPost_Post_Handler::get_instance();
        $api = $post_handler->get_platform_api($platform);

        if (!$api) {
            return '';
        }

        try {
            return $api->get_authorization_url($redirect_uri);
        } catch (Exception $e) {
            return '';
        }
    }
}
