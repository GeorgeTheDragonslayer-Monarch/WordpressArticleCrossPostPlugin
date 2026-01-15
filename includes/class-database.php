<?php
/**
 * Database Handler Class
 *
 * Manages database tables for storing platform credentials and post mappings
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_Database {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Table names
     */
    private $credentials_table;
    private $post_mappings_table;
    private $logs_table;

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
        global $wpdb;
        $this->credentials_table = $wpdb->prefix . 'crosspost_credentials';
        $this->post_mappings_table = $wpdb->prefix . 'crosspost_mappings';
        $this->logs_table = $wpdb->prefix . 'crosspost_logs';
    }

    /**
     * Create database tables
     */
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $instance = self::get_instance();

        // Credentials table
        $sql_credentials = "CREATE TABLE IF NOT EXISTS {$instance->credentials_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            platform varchar(50) NOT NULL,
            access_token text NOT NULL,
            refresh_token text,
            token_expires datetime,
            user_id varchar(255),
            user_email varchar(255),
            additional_data longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY platform (platform)
        ) $charset_collate;";

        // Post mappings table
        $sql_mappings = "CREATE TABLE IF NOT EXISTS {$instance->post_mappings_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            wp_post_id bigint(20) UNSIGNED NOT NULL,
            platform varchar(50) NOT NULL,
            platform_post_id varchar(255) NOT NULL,
            platform_url text,
            status varchar(50) DEFAULT 'published',
            error_message text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY wp_post_id (wp_post_id),
            KEY platform (platform)
        ) $charset_collate;";

        // Logs table
        $sql_logs = "CREATE TABLE IF NOT EXISTS {$instance->logs_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            wp_post_id bigint(20) UNSIGNED,
            platform varchar(50) NOT NULL,
            action varchar(100) NOT NULL,
            status varchar(50) NOT NULL,
            message text,
            error_details longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY wp_post_id (wp_post_id),
            KEY platform (platform),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_credentials);
        dbDelta($sql_mappings);
        dbDelta($sql_logs);
    }

    /**
     * Get credentials for a platform
     */
    public function get_credentials($platform) {
        global $wpdb;

        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->credentials_table} WHERE platform = %s",
            $platform
        ), ARRAY_A);

        if ($result && !empty($result['additional_data'])) {
            $result['additional_data'] = maybe_unserialize($result['additional_data']);
        }

        return $result;
    }

    /**
     * Save or update credentials for a platform
     */
    public function save_credentials($platform, $data) {
        global $wpdb;

        // Serialize additional data if present
        if (isset($data['additional_data']) && is_array($data['additional_data'])) {
            $data['additional_data'] = maybe_serialize($data['additional_data']);
        }

        $existing = $this->get_credentials($platform);

        if ($existing) {
            // Update existing credentials
            $result = $wpdb->update(
                $this->credentials_table,
                $data,
                array('platform' => $platform),
                array('%s', '%s', '%s', '%s', '%s', '%s'),
                array('%s')
            );
        } else {
            // Insert new credentials
            $data['platform'] = $platform;
            $result = $wpdb->insert(
                $this->credentials_table,
                $data,
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );
        }

        return $result !== false;
    }

    /**
     * Delete credentials for a platform
     */
    public function delete_credentials($platform) {
        global $wpdb;

        return $wpdb->delete(
            $this->credentials_table,
            array('platform' => $platform),
            array('%s')
        );
    }

    /**
     * Save post mapping
     */
    public function save_post_mapping($wp_post_id, $platform, $platform_post_id, $platform_url = '', $status = 'published', $error_message = '') {
        global $wpdb;

        $data = array(
            'wp_post_id' => $wp_post_id,
            'platform' => $platform,
            'platform_post_id' => $platform_post_id,
            'platform_url' => $platform_url,
            'status' => $status,
            'error_message' => $error_message
        );

        return $wpdb->insert(
            $this->post_mappings_table,
            $data,
            array('%d', '%s', '%s', '%s', '%s', '%s')
        );
    }

    /**
     * Get post mappings for a WordPress post
     */
    public function get_post_mappings($wp_post_id) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->post_mappings_table} WHERE wp_post_id = %d ORDER BY created_at DESC",
            $wp_post_id
        ), ARRAY_A);
    }

    /**
     * Check if post has been cross-posted to a platform
     */
    public function is_post_crossposted($wp_post_id, $platform) {
        global $wpdb;

        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->post_mappings_table} WHERE wp_post_id = %d AND platform = %s AND status = 'published'",
            $wp_post_id,
            $platform
        ));

        return $result > 0;
    }

    /**
     * Log an action
     */
    public function log($wp_post_id, $platform, $action, $status, $message = '', $error_details = '') {
        global $wpdb;

        return $wpdb->insert(
            $this->logs_table,
            array(
                'wp_post_id' => $wp_post_id,
                'platform' => $platform,
                'action' => $action,
                'status' => $status,
                'message' => $message,
                'error_details' => $error_details
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s')
        );
    }

    /**
     * Get logs for a post
     */
    public function get_logs($wp_post_id = null, $platform = null, $limit = 100) {
        global $wpdb;

        $where_clauses = array();
        $where_values = array();

        if ($wp_post_id) {
            $where_clauses[] = 'wp_post_id = %d';
            $where_values[] = $wp_post_id;
        }

        if ($platform) {
            $where_clauses[] = 'platform = %s';
            $where_values[] = $platform;
        }

        $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

        $query = "SELECT * FROM {$this->logs_table} {$where_sql} ORDER BY created_at DESC LIMIT %d";
        $where_values[] = $limit;

        return $wpdb->get_results($wpdb->prepare($query, $where_values), ARRAY_A);
    }

    /**
     * Clean old logs (keep last 30 days)
     */
    public function clean_old_logs($days = 30) {
        global $wpdb;

        return $wpdb->query($wpdb->prepare(
            "DELETE FROM {$this->logs_table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
    }
}
