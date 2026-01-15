<?php
/**
 * Logger Class
 *
 * Handles logging and error tracking for the cross-post plugin
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_Logger {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Log levels
     */
    const LEVEL_DEBUG = 'debug';
    const LEVEL_INFO = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR = 'error';
    const LEVEL_CRITICAL = 'critical';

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
     * Log a message
     */
    public function log($level, $message, $context = array()) {
        // Log to WordPress debug.log if WP_DEBUG is enabled
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $formatted_message = $this->format_message($level, $message, $context);
            error_log('[WP CrossPost] ' . $formatted_message);
        }

        // Log to database if post_id is provided
        if (isset($context['post_id']) && isset($context['platform'])) {
            $db = WP_CrossPost_Database::get_instance();

            $status = ($level === self::LEVEL_ERROR || $level === self::LEVEL_CRITICAL) ? 'error' : 'success';
            $action = isset($context['action']) ? $context['action'] : 'unknown';
            $error_details = isset($context['error_details']) ? $context['error_details'] : '';

            $db->log(
                $context['post_id'],
                $context['platform'],
                $action,
                $status,
                $message,
                $error_details
            );
        }

        // Store in option for admin notices
        $this->store_admin_notice($level, $message);
    }

    /**
     * Format log message
     */
    private function format_message($level, $message, $context = array()) {
        $formatted = sprintf('[%s] %s', strtoupper($level), $message);

        if (!empty($context)) {
            $formatted .= ' | Context: ' . json_encode($context);
        }

        return $formatted;
    }

    /**
     * Store admin notice for display
     */
    private function store_admin_notice($level, $message) {
        $notices = get_option('wp_crosspost_admin_notices', array());

        // Only store errors and warnings for admin display
        if (in_array($level, array(self::LEVEL_ERROR, self::LEVEL_CRITICAL, self::LEVEL_WARNING))) {
            $notices[] = array(
                'level' => $level,
                'message' => $message,
                'time' => current_time('mysql')
            );

            // Keep only last 10 notices
            if (count($notices) > 10) {
                $notices = array_slice($notices, -10);
            }

            update_option('wp_crosspost_admin_notices', $notices);
        }
    }

    /**
     * Get admin notices
     */
    public function get_admin_notices() {
        $notices = get_option('wp_crosspost_admin_notices', array());
        return $notices;
    }

    /**
     * Clear admin notices
     */
    public function clear_admin_notices() {
        delete_option('wp_crosspost_admin_notices');
    }

    /**
     * Convenience methods for different log levels
     */
    public function debug($message, $context = array()) {
        $this->log(self::LEVEL_DEBUG, $message, $context);
    }

    public function info($message, $context = array()) {
        $this->log(self::LEVEL_INFO, $message, $context);
    }

    public function warning($message, $context = array()) {
        $this->log(self::LEVEL_WARNING, $message, $context);
    }

    public function error($message, $context = array()) {
        $this->log(self::LEVEL_ERROR, $message, $context);
    }

    public function critical($message, $context = array()) {
        $this->log(self::LEVEL_CRITICAL, $message, $context);
    }

    /**
     * Log API request
     */
    public function log_api_request($platform, $endpoint, $method, $response_code, $post_id = null) {
        $context = array(
            'platform' => $platform,
            'endpoint' => $endpoint,
            'method' => $method,
            'response_code' => $response_code,
            'action' => 'api_request'
        );

        if ($post_id) {
            $context['post_id'] = $post_id;
        }

        $message = sprintf(
            'API Request: %s %s %s - Response: %d',
            $platform,
            $method,
            $endpoint,
            $response_code
        );

        $level = ($response_code >= 200 && $response_code < 300) ? self::LEVEL_INFO : self::LEVEL_ERROR;
        $this->log($level, $message, $context);
    }

    /**
     * Log cross-post attempt
     */
    public function log_crosspost($post_id, $platform, $success, $message = '', $error_details = '') {
        $context = array(
            'post_id' => $post_id,
            'platform' => $platform,
            'action' => 'crosspost',
            'error_details' => $error_details
        );

        $level = $success ? self::LEVEL_INFO : self::LEVEL_ERROR;
        $formatted_message = sprintf(
            'Cross-post to %s %s for post #%d%s',
            $platform,
            $success ? 'succeeded' : 'failed',
            $post_id,
            $message ? ': ' . $message : ''
        );

        $this->log($level, $formatted_message, $context);
    }
}
