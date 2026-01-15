<?php
/**
 * Quora API Integration
 *
 * NOTE: Quora does not provide a public API for posting content.
 * This class provides a manual integration approach where posts are
 * prepared and can be manually posted or queued for future API access.
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_Quora_API extends WP_CrossPost_API_Base {

    /**
     * Platform name
     */
    protected $platform_name = 'quora';

    /**
     * Get authorization URL
     *
     * Quora doesn't have OAuth, so we'll use manual configuration
     */
    public function get_authorization_url($redirect_uri) {
        // Quora doesn't have public API
        throw new Exception('Quora does not provide a public API for authentication');
    }

    /**
     * Handle OAuth callback
     *
     * Not applicable for Quora
     */
    public function handle_oauth_callback($code, $redirect_uri) {
        throw new Exception('Quora does not support OAuth authentication');
    }

    /**
     * Manual connection setup
     *
     * Since Quora doesn't have a public API, users need to manually configure
     * their Quora credentials or use alternative methods
     */
    public function manual_connect($email = '', $space_url = '') {
        try {
            $save_data = array(
                'access_token' => 'manual', // Placeholder
                'refresh_token' => '',
                'token_expires' => null,
                'user_id' => '',
                'user_email' => $email,
                'additional_data' => array(
                    'space_url' => $space_url,
                    'connection_type' => 'manual',
                    'note' => 'Quora does not have a public API. Posts will be prepared for manual publishing.'
                )
            );

            $this->db->save_credentials($this->platform_name, $save_data);
            $this->load_credentials();

            $this->logger->info('Quora manually configured', array(
                'platform' => $this->platform_name
            ));

            return array(
                'success' => true,
                'message' => 'Quora has been configured for manual posting'
            );

        } catch (Exception $e) {
            return $this->handle_error($e, null, 'manual_connect');
        }
    }

    /**
     * Check if manually connected
     */
    public function is_connected() {
        return !empty($this->credentials) && $this->credentials['access_token'] === 'manual';
    }

    /**
     * Refresh token if needed
     *
     * Not applicable for manual connection
     */
    public function refresh_token_if_needed() {
        return $this->is_connected();
    }

    /**
     * Publish post to Quora
     *
     * Since Quora doesn't have a public API, this method will:
     * 1. Prepare the content in Quora-friendly format
     * 2. Save it for manual posting
     * 3. Optionally send an email notification to the user
     * 4. Store the prepared content in the database
     */
    public function publish_post($post_data) {
        try {
            if (!$this->is_connected()) {
                throw new Exception('Quora is not configured');
            }

            $post_id = $post_data['post_id'];
            $title = $post_data['title'];
            $content = $post_data['content'];
            $canonical_url = $this->get_canonical_url($post_id);

            // Prepare Quora-friendly content
            $quora_content = $this->prepare_quora_content($title, $content, $canonical_url);

            // Save prepared content
            $prepared_content = array(
                'title' => $title,
                'content' => $quora_content,
                'canonical_url' => $canonical_url,
                'prepared_at' => current_time('mysql'),
                'instructions' => $this->get_manual_posting_instructions()
            );

            // Store in post meta for easy access
            update_post_meta($post_id, '_quora_prepared_content', $prepared_content);

            // Save mapping with "pending_manual" status
            $this->db->save_post_mapping(
                $post_id,
                $this->platform_name,
                'pending_' . $post_id,
                '',
                'pending_manual',
                'Content prepared and ready for manual posting to Quora'
            );

            // Optionally send email notification
            $this->maybe_send_notification($post_id, $title, $quora_content);

            $this->logger->info('Quora content prepared for manual posting', array(
                'platform' => $this->platform_name,
                'post_id' => $post_id
            ));

            return array(
                'success' => true,
                'platform_post_id' => 'pending_' . $post_id,
                'message' => 'Content prepared for manual posting to Quora',
                'prepared_content' => $prepared_content,
                'status' => 'pending_manual'
            );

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
     * Prepare content in Quora-friendly format
     */
    private function prepare_quora_content($title, $content, $canonical_url) {
        // Clean and format content
        $clean_content = $this->sanitize_content($content);

        // Quora prefers well-structured answers
        $quora_content = $clean_content;

        // Add canonical link at the end
        $quora_content .= "\n\n---\n";
        $quora_content .= "This answer was originally published at: " . $canonical_url;

        return $quora_content;
    }

    /**
     * Get manual posting instructions
     */
    private function get_manual_posting_instructions() {
        return "To post this content to Quora:\n\n" .
               "1. Log in to your Quora account at https://www.quora.com\n" .
               "2. Find a relevant question or create a new one\n" .
               "3. Click 'Answer' to start writing\n" .
               "4. Copy and paste the prepared content below\n" .
               "5. Format as needed using Quora's editor\n" .
               "6. Click 'Post' to publish your answer\n" .
               "7. After posting, update the status in WordPress by marking it as published\n\n" .
               "Note: The content includes a canonical link back to your original article for SEO benefits.";
    }

    /**
     * Send email notification about pending Quora post
     */
    private function maybe_send_notification($post_id, $title, $content) {
        $settings = get_option('wp_crosspost_quora_settings', array());
        $send_email = isset($settings['send_email_notification']) ? $settings['send_email_notification'] : false;

        if (!$send_email) {
            return;
        }

        $admin_email = get_option('admin_email');
        $subject = sprintf('[WordPress] New content ready for Quora: %s', $title);

        $message = "A new post is ready to be manually published to Quora.\n\n";
        $message .= "Post Title: " . $title . "\n";
        $message .= "Post ID: " . $post_id . "\n\n";
        $message .= "Edit Post: " . admin_url('post.php?post=' . $post_id . '&action=edit') . "\n\n";
        $message .= "Prepared Content:\n";
        $message .= "-------------------\n\n";
        $message .= $content . "\n\n";
        $message .= "-------------------\n\n";
        $message .= $this->get_manual_posting_instructions();

        wp_mail($admin_email, $subject, $message);
    }

    /**
     * Mark manual post as published
     *
     * Call this method after manually posting to Quora
     */
    public function mark_as_published($post_id, $quora_url) {
        try {
            // Update the mapping
            global $wpdb;
            $db = WP_CrossPost_Database::get_instance();

            $table = $wpdb->prefix . 'crosspost_mappings';

            $updated = $wpdb->update(
                $table,
                array(
                    'platform_url' => $quora_url,
                    'status' => 'published',
                    'error_message' => ''
                ),
                array(
                    'wp_post_id' => $post_id,
                    'platform' => $this->platform_name
                ),
                array('%s', '%s', '%s'),
                array('%d', '%s')
            );

            if ($updated !== false) {
                $this->logger->info('Quora post marked as published', array(
                    'platform' => $this->platform_name,
                    'post_id' => $post_id,
                    'url' => $quora_url
                ));

                return array(
                    'success' => true,
                    'message' => 'Post marked as published on Quora'
                );
            } else {
                throw new Exception('Failed to update post mapping');
            }

        } catch (Exception $e) {
            return $this->handle_error($e, $post_id, 'mark_published');
        }
    }

    /**
     * Get prepared content for a post
     */
    public function get_prepared_content($post_id) {
        return get_post_meta($post_id, '_quora_prepared_content', true);
    }

    /**
     * Revoke token
     */
    protected function revoke_token() {
        // Not applicable for manual connection
    }
}
