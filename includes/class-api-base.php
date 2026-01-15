<?php
/**
 * Base API Class
 *
 * Base class for all platform API integrations
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

abstract class WP_CrossPost_API_Base {

    /**
     * Platform name
     */
    protected $platform_name;

    /**
     * Database instance
     */
    protected $db;

    /**
     * Logger instance
     */
    protected $logger;

    /**
     * Platform credentials
     */
    protected $credentials;

    /**
     * Constructor
     */
    public function __construct() {
        $this->db = WP_CrossPost_Database::get_instance();
        $this->logger = WP_CrossPost_Logger::get_instance();
        $this->load_credentials();
    }

    /**
     * Load credentials from database
     */
    protected function load_credentials() {
        $this->credentials = $this->db->get_credentials($this->platform_name);
    }

    /**
     * Check if platform is connected (has valid credentials)
     */
    public function is_connected() {
        return !empty($this->credentials) && !empty($this->credentials['access_token']);
    }

    /**
     * Get authorization URL for OAuth
     */
    abstract public function get_authorization_url($redirect_uri);

    /**
     * Handle OAuth callback and exchange code for token
     */
    abstract public function handle_oauth_callback($code, $redirect_uri);

    /**
     * Refresh access token if needed
     */
    abstract public function refresh_token_if_needed();

    /**
     * Publish post to platform
     */
    abstract public function publish_post($post_data);

    /**
     * Disconnect (revoke token and delete credentials)
     */
    public function disconnect() {
        try {
            // Attempt to revoke token on the platform if supported
            $this->revoke_token();
        } catch (Exception $e) {
            // Log but don't fail if revocation fails
            $this->logger->warning('Failed to revoke token on ' . $this->platform_name, array(
                'platform' => $this->platform_name,
                'error' => $e->getMessage()
            ));
        }

        // Delete credentials from database
        $this->db->delete_credentials($this->platform_name);
        $this->credentials = null;

        return true;
    }

    /**
     * Revoke token on platform (override in child classes if supported)
     */
    protected function revoke_token() {
        // Default implementation does nothing
        // Override in child classes if platform supports token revocation
    }

    /**
     * Make HTTP request with error handling
     */
    protected function make_request($url, $method = 'GET', $body = null, $headers = array()) {
        $args = array(
            'method' => $method,
            'headers' => $headers,
            'timeout' => 30,
            'sslverify' => true
        );

        if ($body !== null) {
            if (isset($headers['Content-Type']) && $headers['Content-Type'] === 'application/json') {
                $args['body'] = is_string($body) ? $body : json_encode($body);
            } else {
                $args['body'] = $body;
            }
        }

        $response = wp_remote_request($url, $args);

        // Check for WordPress HTTP API errors
        if (is_wp_error($response)) {
            throw new Exception('HTTP request failed: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        // Log the API request
        $this->logger->log_api_request($this->platform_name, $url, $method, $response_code);

        // Handle error responses
        if ($response_code < 200 || $response_code >= 300) {
            $error_message = $this->parse_error_response($response_body, $response_code);
            throw new Exception($error_message);
        }

        return array(
            'code' => $response_code,
            'body' => $response_body,
            'headers' => wp_remote_retrieve_headers($response)
        );
    }

    /**
     * Parse error response from API
     */
    protected function parse_error_response($response_body, $response_code) {
        $decoded = json_decode($response_body, true);

        if ($decoded && isset($decoded['error'])) {
            if (is_array($decoded['error'])) {
                return isset($decoded['error']['message']) ? $decoded['error']['message'] : 'API Error';
            }
            return $decoded['error'];
        }

        if ($decoded && isset($decoded['message'])) {
            return $decoded['message'];
        }

        return sprintf('API request failed with status code %d', $response_code);
    }

    /**
     * Sanitize post content for platform
     */
    protected function sanitize_content($content) {
        // Remove WordPress shortcodes
        $content = strip_shortcodes($content);

        // Convert HTML to plain text while preserving structure
        $content = wp_strip_all_tags($content, true);

        // Decode HTML entities
        $content = html_entity_decode($content, ENT_QUOTES, 'UTF-8');

        return trim($content);
    }

    /**
     * Get canonical URL for post
     */
    protected function get_canonical_url($post_id) {
        return get_permalink($post_id);
    }

    /**
     * Build post content with canonical link
     */
    protected function build_content_with_canonical($content, $post_id, $include_canonical = true) {
        if ($include_canonical) {
            $canonical_url = $this->get_canonical_url($post_id);
            $canonical_text = "\n\n---\nOriginally published at: " . $canonical_url;
            return $content . $canonical_text;
        }

        return $content;
    }

    /**
     * Handle API errors and log them
     */
    protected function handle_error($exception, $post_id = null, $action = 'unknown') {
        $error_message = $exception->getMessage();
        $error_details = array(
            'message' => $error_message,
            'trace' => $exception->getTraceAsString()
        );

        $context = array(
            'platform' => $this->platform_name,
            'action' => $action,
            'error_details' => json_encode($error_details)
        );

        if ($post_id) {
            $context['post_id'] = $post_id;
        }

        $this->logger->error($error_message, $context);

        return array(
            'success' => false,
            'error' => $error_message,
            'details' => $error_details
        );
    }

    /**
     * Get platform display name
     */
    public function get_platform_name() {
        return $this->platform_name;
    }

    /**
     * Get platform credentials
     */
    public function get_credentials() {
        return $this->credentials;
    }
}
