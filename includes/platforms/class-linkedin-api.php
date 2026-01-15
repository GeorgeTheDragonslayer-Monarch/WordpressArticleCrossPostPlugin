<?php
/**
 * LinkedIn API Integration
 *
 * Handles authentication and posting to LinkedIn
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_LinkedIn_API extends WP_CrossPost_API_Base {

    /**
     * Platform name
     */
    protected $platform_name = 'linkedin';

    /**
     * API endpoints
     */
    private $auth_url = 'https://www.linkedin.com/oauth/v2/authorization';
    private $token_url = 'https://www.linkedin.com/oauth/v2/accessToken';
    private $api_base = 'https://api.linkedin.com/v2';

    /**
     * Required scopes
     */
    private $scopes = array('w_member_social', 'r_liteprofile', 'r_emailaddress');

    /**
     * Get client credentials from settings
     */
    private function get_client_credentials() {
        $settings = get_option('wp_crosspost_linkedin_settings', array());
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
            throw new Exception('LinkedIn Client ID is not configured');
        }

        $params = array(
            'response_type' => 'code',
            'client_id' => $credentials['client_id'],
            'redirect_uri' => $redirect_uri,
            'scope' => implode(' ', $this->scopes),
            'state' => wp_create_nonce('linkedin_oauth')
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
                throw new Exception('LinkedIn API credentials are not configured');
            }

            // Exchange code for access token
            $response = $this->make_request($this->token_url, 'POST', array(
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirect_uri,
                'client_id' => $credentials['client_id'],
                'client_secret' => $credentials['client_secret']
            ), array(
                'Content-Type' => 'application/x-www-form-urlencoded'
            ));

            $token_data = json_decode($response['body'], true);

            if (!isset($token_data['access_token'])) {
                throw new Exception('Failed to obtain access token from LinkedIn');
            }

            // Get user profile information
            $profile = $this->get_user_profile($token_data['access_token']);

            // Calculate token expiration
            $expires_in = isset($token_data['expires_in']) ? $token_data['expires_in'] : 5184000; // Default 60 days
            $token_expires = date('Y-m-d H:i:s', time() + $expires_in);

            // Save credentials
            $save_data = array(
                'access_token' => $token_data['access_token'],
                'token_expires' => $token_expires,
                'user_id' => isset($profile['id']) ? $profile['id'] : '',
                'user_email' => isset($profile['email']) ? $profile['email'] : '',
                'additional_data' => array(
                    'profile' => $profile
                )
            );

            $this->db->save_credentials($this->platform_name, $save_data);
            $this->load_credentials();

            $this->logger->info('LinkedIn connected successfully', array(
                'platform' => $this->platform_name,
                'user_id' => $save_data['user_id']
            ));

            return array(
                'success' => true,
                'message' => 'LinkedIn connected successfully'
            );

        } catch (Exception $e) {
            return $this->handle_error($e, null, 'oauth_callback');
        }
    }

    /**
     * Get user profile information
     */
    private function get_user_profile($access_token) {
        $response = $this->make_request(
            $this->api_base . '/me',
            'GET',
            null,
            array(
                'Authorization' => 'Bearer ' . $access_token
            )
        );

        $profile = json_decode($response['body'], true);

        // Get email address
        $email_response = $this->make_request(
            $this->api_base . '/emailAddress?q=members&projection=(elements*(handle~))',
            'GET',
            null,
            array(
                'Authorization' => 'Bearer ' . $access_token
            )
        );

        $email_data = json_decode($email_response['body'], true);
        if (isset($email_data['elements'][0]['handle~']['emailAddress'])) {
            $profile['email'] = $email_data['elements'][0]['handle~']['emailAddress'];
        }

        return $profile;
    }

    /**
     * Refresh token if needed
     */
    public function refresh_token_if_needed() {
        // LinkedIn doesn't support refresh tokens in the same way
        // Tokens last 60 days, user needs to re-authenticate after expiration
        if (!$this->is_connected()) {
            return false;
        }

        if (isset($this->credentials['token_expires'])) {
            $expires = strtotime($this->credentials['token_expires']);
            if (time() >= $expires) {
                $this->logger->warning('LinkedIn token has expired, re-authentication required', array(
                    'platform' => $this->platform_name
                ));
                return false;
            }
        }

        return true;
    }

    /**
     * Publish post to LinkedIn
     */
    public function publish_post($post_data) {
        try {
            if (!$this->is_connected()) {
                throw new Exception('LinkedIn is not connected');
            }

            if (!$this->refresh_token_if_needed()) {
                throw new Exception('LinkedIn token has expired, please reconnect');
            }

            $post_id = $post_data['post_id'];
            $title = $post_data['title'];
            $content = $post_data['content'];
            $excerpt = $post_data['excerpt'];
            $canonical_url = $this->get_canonical_url($post_id);

            // LinkedIn requires a person URN
            $person_urn = 'urn:li:person:' . $this->credentials['user_id'];

            // Build the share content
            $share_content = array(
                'author' => $person_urn,
                'lifecycleState' => 'PUBLISHED',
                'specificContent' => array(
                    'com.linkedin.ugc.ShareContent' => array(
                        'shareCommentary' => array(
                            'text' => $this->build_linkedin_text($title, $excerpt, $canonical_url)
                        ),
                        'shareMediaCategory' => 'ARTICLE',
                        'media' => array(
                            array(
                                'status' => 'READY',
                                'originalUrl' => $canonical_url,
                                'title' => array(
                                    'text' => $title
                                ),
                                'description' => array(
                                    'text' => $excerpt
                                )
                            )
                        )
                    )
                ),
                'visibility' => array(
                    'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC'
                )
            );

            // Make API request
            $response = $this->make_request(
                $this->api_base . '/ugcPosts',
                'POST',
                json_encode($share_content),
                array(
                    'Authorization' => 'Bearer ' . $this->credentials['access_token'],
                    'Content-Type' => 'application/json',
                    'X-Restli-Protocol-Version' => '2.0.0'
                )
            );

            $result = json_decode($response['body'], true);

            if (isset($result['id'])) {
                // Save mapping
                $this->db->save_post_mapping(
                    $post_id,
                    $this->platform_name,
                    $result['id'],
                    '', // LinkedIn doesn't provide direct URL in response
                    'published'
                );

                $this->logger->log_crosspost($post_id, $this->platform_name, true, 'Post published successfully');

                return array(
                    'success' => true,
                    'platform_post_id' => $result['id'],
                    'message' => 'Successfully posted to LinkedIn'
                );
            } else {
                throw new Exception('LinkedIn API did not return a post ID');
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
     * Build LinkedIn text with title, excerpt and canonical link
     */
    private function build_linkedin_text($title, $excerpt, $canonical_url) {
        $text = $title . "\n\n";

        if (!empty($excerpt)) {
            $text .= $excerpt . "\n\n";
        }

        $text .= "Read the full article: " . $canonical_url;

        // LinkedIn has a 3000 character limit
        if (strlen($text) > 3000) {
            $text = substr($text, 0, 2997) . '...';
        }

        return $text;
    }

    /**
     * Revoke token
     */
    protected function revoke_token() {
        // LinkedIn doesn't have a standard token revocation endpoint
        // Tokens automatically expire after 60 days
    }
}
