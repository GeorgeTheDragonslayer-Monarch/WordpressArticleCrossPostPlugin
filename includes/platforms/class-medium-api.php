<?php
/**
 * Medium API Integration
 *
 * Handles authentication and posting to Medium
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_Medium_API extends WP_CrossPost_API_Base {

    /**
     * Platform name
     */
    protected $platform_name = 'medium';

    /**
     * API endpoints
     */
    private $auth_url = 'https://medium.com/m/oauth/authorize';
    private $token_url = 'https://api.medium.com/v1/tokens';
    private $api_base = 'https://api.medium.com/v1';

    /**
     * Required scopes
     */
    private $scopes = array('basicProfile', 'publishPost');

    /**
     * Get client credentials from settings
     */
    private function get_client_credentials() {
        $settings = get_option('wp_crosspost_medium_settings', array());
        return array(
            'client_id' => isset($settings['client_id']) ? $settings['client_id'] : '',
            'client_secret' => isset($settings['client_secret']) ? $settings['client_secret'] : ''
        );
    }

    /**
     * Get authorization URL
     */
    public function get_authorization_url($redirect_uri) {
        $credentials = $this->get_client_credentials();

        if (empty($credentials['client_id'])) {
            throw new Exception('Medium Client ID is not configured');
        }

        $params = array(
            'client_id' => $credentials['client_id'],
            'scope' => implode(',', $this->scopes),
            'state' => wp_create_nonce('medium_oauth'),
            'response_type' => 'code',
            'redirect_uri' => $redirect_uri
        );

        return $this->auth_url . '?' . http_build_query($params);
    }

    /**
     * Handle OAuth callback
     */
    public function handle_oauth_callback($code, $redirect_uri) {
        try {
            $credentials = $this->get_client_credentials();

            if (empty($credentials['client_id']) || empty($credentials['client_secret'])) {
                throw new Exception('Medium API credentials are not configured');
            }

            // Exchange code for access token
            $response = $this->make_request($this->token_url, 'POST', array(
                'code' => $code,
                'client_id' => $credentials['client_id'],
                'client_secret' => $credentials['client_secret'],
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirect_uri
            ), array(
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'application/json'
            ));

            $token_data = json_decode($response['body'], true);

            if (!isset($token_data['access_token'])) {
                throw new Exception('Failed to obtain access token from Medium');
            }

            // Get user information
            $user_info = $this->get_user_info($token_data['access_token']);

            // Medium tokens don't expire (long-lived)
            $save_data = array(
                'access_token' => $token_data['access_token'],
                'refresh_token' => isset($token_data['refresh_token']) ? $token_data['refresh_token'] : '',
                'token_expires' => null,
                'user_id' => isset($user_info['id']) ? $user_info['id'] : '',
                'user_email' => isset($user_info['email']) ? $user_info['email'] : '',
                'additional_data' => array(
                    'username' => isset($user_info['username']) ? $user_info['username'] : '',
                    'name' => isset($user_info['name']) ? $user_info['name'] : '',
                    'url' => isset($user_info['url']) ? $user_info['url'] : ''
                )
            );

            $this->db->save_credentials($this->platform_name, $save_data);
            $this->load_credentials();

            $this->logger->info('Medium connected successfully', array(
                'platform' => $this->platform_name,
                'user_id' => $save_data['user_id']
            ));

            return array(
                'success' => true,
                'message' => 'Medium connected successfully'
            );

        } catch (Exception $e) {
            return $this->handle_error($e, null, 'oauth_callback');
        }
    }

    /**
     * Get user information
     */
    private function get_user_info($access_token) {
        $response = $this->make_request(
            $this->api_base . '/me',
            'GET',
            null,
            array(
                'Authorization' => 'Bearer ' . $access_token,
                'Accept' => 'application/json'
            )
        );

        $result = json_decode($response['body'], true);

        if (isset($result['data'])) {
            return $result['data'];
        }

        throw new Exception('Failed to retrieve user information from Medium');
    }

    /**
     * Refresh token if needed
     */
    public function refresh_token_if_needed() {
        // Medium access tokens are long-lived and don't expire
        return $this->is_connected();
    }

    /**
     * Publish post to Medium
     */
    public function publish_post($post_data) {
        try {
            if (!$this->is_connected()) {
                throw new Exception('Medium is not connected');
            }

            $post_id = $post_data['post_id'];
            $title = $post_data['title'];
            $content = $post_data['content'];
            $canonical_url = $this->get_canonical_url($post_id);
            $tags = isset($post_data['tags']) ? $post_data['tags'] : array();

            // Convert WordPress content to Medium-compatible HTML/Markdown
            $medium_content = $this->convert_content_to_medium($content);

            // Build post payload
            $post_payload = array(
                'title' => $title,
                'contentFormat' => 'html',
                'content' => $medium_content,
                'canonicalUrl' => $canonical_url,
                'publishStatus' => 'public'
            );

            // Add tags if available (Medium supports up to 3 tags)
            if (!empty($tags)) {
                $post_payload['tags'] = array_slice($tags, 0, 3);
            }

            // Get user ID
            $user_id = $this->credentials['user_id'];

            // Publish to Medium
            $response = $this->make_request(
                $this->api_base . '/users/' . $user_id . '/posts',
                'POST',
                json_encode($post_payload),
                array(
                    'Authorization' => 'Bearer ' . $this->credentials['access_token'],
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                )
            );

            $result = json_decode($response['body'], true);

            if (isset($result['data']['id'])) {
                $platform_url = isset($result['data']['url']) ? $result['data']['url'] : '';

                // Save mapping
                $this->db->save_post_mapping(
                    $post_id,
                    $this->platform_name,
                    $result['data']['id'],
                    $platform_url,
                    'published'
                );

                $this->logger->log_crosspost($post_id, $this->platform_name, true, 'Post published successfully');

                return array(
                    'success' => true,
                    'platform_post_id' => $result['data']['id'],
                    'platform_url' => $platform_url,
                    'message' => 'Successfully posted to Medium'
                );
            } else {
                throw new Exception('Medium API did not return a post ID');
            }

        } catch (Exception $e) {
            $error_result = $this->handle_error($e, isset($post_id) ? $post_id : null, 'publish_post');

            // Save failed mapping
            if (isset($post_id)) {
                $this->db->save_post_mapping(
                    $post_id,
                    $this->platform_name,
                    '',
                    '',
                    'failed',
                    $e->getMessage()
                );
            }

            return $error_result;
        }
    }

    /**
     * Convert WordPress content to Medium-compatible HTML
     */
    private function convert_content_to_medium($content) {
        // Apply WordPress content filters
        $content = apply_filters('the_content', $content);

        // Remove any scripts or styles that might break Medium
        $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);
        $content = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $content);

        // Ensure proper paragraph formatting
        $content = wpautop($content);

        return $content;
    }

    /**
     * Revoke token
     */
    protected function revoke_token() {
        // Medium doesn't have a standard token revocation endpoint
        // Just delete from our database
    }
}
