<?php
/**
 * Post Handler Class
 *
 * Handles WordPress post publishing hooks and triggers cross-posting
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_Post_Handler {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Platform API instances
     */
    private $linkedin_api;
    private $medium_api;
    private $quora_api;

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

        // Initialize platform APIs
        $this->linkedin_api = new WP_CrossPost_LinkedIn_API();
        $this->medium_api = new WP_CrossPost_Medium_API();
        $this->quora_api = new WP_CrossPost_Quora_API();

        $this->init_hooks();
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        // Hook into post publish
        add_action('publish_post', array($this, 'handle_post_publish'), 10, 2);
        add_action('publish_page', array($this, 'handle_post_publish'), 10, 2);

        // Hook into post transitions for custom post types
        add_action('transition_post_status', array($this, 'handle_post_transition'), 10, 3);

        // Add custom action for manual cross-posting
        add_action('wp_crosspost_manual_trigger', array($this, 'crosspost_to_platforms'), 10, 1);
    }

    /**
     * Handle post publish action
     */
    public function handle_post_publish($post_id, $post) {
        // Check if this is an autosave or revision
        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
            return;
        }

        // Get plugin settings
        $settings = get_option('wp_crosspost_settings', array());

        // Check if auto cross-posting is enabled
        $auto_crosspost = isset($settings['auto_crosspost']) ? $settings['auto_crosspost'] : false;

        if (!$auto_crosspost) {
            return;
        }

        // Check if this post type should be cross-posted
        $enabled_post_types = isset($settings['post_types']) ? $settings['post_types'] : array('post');

        if (!in_array($post->post_type, $enabled_post_types)) {
            return;
        }

        // Check post-specific settings
        $crosspost_enabled = get_post_meta($post_id, '_crosspost_enabled', true);

        // If not explicitly set, default to true (for auto mode)
        if ($crosspost_enabled === '' || $crosspost_enabled === '1' || $crosspost_enabled === true) {
            $this->crosspost_to_platforms($post_id);
        }
    }

    /**
     * Handle post status transitions
     */
    public function handle_post_transition($new_status, $old_status, $post) {
        // Only trigger on transition to published
        if ($new_status !== 'publish' || $old_status === 'publish') {
            return;
        }

        // Let handle_post_publish handle it
        // This is here as a fallback for custom post types
        $this->handle_post_publish($post->ID, $post);
    }

    /**
     * Cross-post to all enabled platforms
     */
    public function crosspost_to_platforms($post_id) {
        $post = get_post($post_id);

        if (!$post || $post->post_status !== 'publish') {
            return;
        }

        // Get plugin settings
        $settings = get_option('wp_crosspost_settings', array());
        $enabled_platforms = isset($settings['enabled_platforms']) ? $settings['enabled_platforms'] : array();

        // Get post-specific platform settings
        $post_platforms = get_post_meta($post_id, '_crosspost_platforms', true);

        if (is_array($post_platforms) && !empty($post_platforms)) {
            $enabled_platforms = $post_platforms;
        }

        // Check if platforms are enabled
        if (empty($enabled_platforms)) {
            return;
        }

        // Prepare post data
        $post_data = $this->prepare_post_data($post);

        // Cross-post to each enabled platform
        foreach ($enabled_platforms as $platform) {
            // Check if already cross-posted
            if ($this->db->is_post_crossposted($post_id, $platform)) {
                $this->logger->info("Post already cross-posted to {$platform}, skipping", array(
                    'post_id' => $post_id,
                    'platform' => $platform
                ));
                continue;
            }

            // Cross-post to platform
            $this->crosspost_to_platform($platform, $post_data);
        }
    }

    /**
     * Cross-post to a specific platform
     */
    public function crosspost_to_platform($platform, $post_data) {
        try {
            switch ($platform) {
                case 'linkedin':
                    $result = $this->linkedin_api->publish_post($post_data);
                    break;

                case 'medium':
                    $result = $this->medium_api->publish_post($post_data);
                    break;

                case 'quora':
                    $result = $this->quora_api->publish_post($post_data);
                    break;

                default:
                    throw new Exception("Unknown platform: {$platform}");
            }

            // Handle result
            if (isset($result['success']) && $result['success']) {
                $this->handle_success($platform, $post_data['post_id'], $result);
            } else {
                $error_message = isset($result['error']) ? $result['error'] : 'Unknown error';
                $this->handle_failure($platform, $post_data['post_id'], $error_message);
            }

        } catch (Exception $e) {
            $this->handle_failure($platform, $post_data['post_id'], $e->getMessage());
        }
    }

    /**
     * Prepare post data for cross-posting
     */
    private function prepare_post_data($post) {
        $post_id = $post->ID;

        // Get post content
        $content = $post->post_content;

        // Get excerpt (use manual excerpt or generate from content)
        $excerpt = !empty($post->post_excerpt)
            ? $post->post_excerpt
            : wp_trim_words($content, 55, '...');

        // Get tags
        $tags = array();
        $post_tags = get_the_tags($post_id);

        if ($post_tags) {
            foreach ($post_tags as $tag) {
                $tags[] = $tag->name;
            }
        }

        // Get categories
        $categories = array();
        $post_categories = get_the_category($post_id);

        if ($post_categories) {
            foreach ($post_categories as $category) {
                $categories[] = $category->name;
            }
        }

        // Get featured image
        $featured_image_url = get_the_post_thumbnail_url($post_id, 'full');

        return array(
            'post_id' => $post_id,
            'title' => $post->post_title,
            'content' => $content,
            'excerpt' => $excerpt,
            'tags' => $tags,
            'categories' => $categories,
            'featured_image' => $featured_image_url,
            'author_id' => $post->post_author,
            'published_date' => $post->post_date
        );
    }

    /**
     * Handle successful cross-post
     */
    private function handle_success($platform, $post_id, $result) {
        $message = isset($result['message']) ? $result['message'] : 'Successfully cross-posted';
        $platform_url = isset($result['platform_url']) ? $result['platform_url'] : '';

        // Store platform URL in post meta
        if ($platform_url) {
            update_post_meta($post_id, "_crosspost_{$platform}_url", $platform_url);
        }

        $this->logger->info("Successfully cross-posted to {$platform}", array(
            'post_id' => $post_id,
            'platform' => $platform,
            'url' => $platform_url
        ));

        // Trigger action hook for extensibility
        do_action('wp_crosspost_success', $post_id, $platform, $result);
    }

    /**
     * Handle failed cross-post
     */
    private function handle_failure($platform, $post_id, $error_message) {
        $this->logger->error("Failed to cross-post to {$platform}: {$error_message}", array(
            'post_id' => $post_id,
            'platform' => $platform
        ));

        // Store error in post meta
        update_post_meta($post_id, "_crosspost_{$platform}_error", $error_message);

        // Trigger action hook for extensibility
        do_action('wp_crosspost_failure', $post_id, $platform, $error_message);
    }

    /**
     * Get platform API instance
     */
    public function get_platform_api($platform) {
        switch ($platform) {
            case 'linkedin':
                return $this->linkedin_api;
            case 'medium':
                return $this->medium_api;
            case 'quora':
                return $this->quora_api;
            default:
                return null;
        }
    }

    /**
     * Manual retry for failed posts
     */
    public function retry_crosspost($post_id, $platform) {
        $post = get_post($post_id);

        if (!$post) {
            return array(
                'success' => false,
                'error' => 'Post not found'
            );
        }

        $post_data = $this->prepare_post_data($post);
        $this->crosspost_to_platform($platform, $post_data);

        return array(
            'success' => true,
            'message' => 'Retry initiated'
        );
    }
}
