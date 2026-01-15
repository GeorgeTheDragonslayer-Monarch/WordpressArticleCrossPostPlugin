<?php
/**
 * Post Meta Box Class
 *
 * Adds meta box to post editor for controlling cross-posting
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WP_CrossPost_Post_Meta_Box {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Database instance
     */
    private $db;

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
        $this->init_hooks();
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        add_action('save_post', array($this, 'save_meta_box'), 10, 2);
        add_action('post_submitbox_misc_actions', array($this, 'add_publish_box_options'));
    }

    /**
     * Add meta box to post editor
     */
    public function add_meta_box() {
        $settings = get_option('wp_crosspost_settings', array());
        $post_types = isset($settings['post_types']) ? $settings['post_types'] : array('post');

        foreach ($post_types as $post_type) {
            add_meta_box(
                'wp_crosspost_meta_box',
                __('Cross-Post Settings', 'wp-crosspost'),
                array($this, 'render_meta_box'),
                $post_type,
                'side',
                'default'
            );

            // Add status meta box
            add_meta_box(
                'wp_crosspost_status_meta_box',
                __('Cross-Post Status', 'wp-crosspost'),
                array($this, 'render_status_meta_box'),
                $post_type,
                'normal',
                'default'
            );
        }
    }

    /**
     * Render meta box content
     */
    public function render_meta_box($post) {
        wp_nonce_field('wp_crosspost_meta_box', 'wp_crosspost_meta_box_nonce');

        $crosspost_enabled = get_post_meta($post->ID, '_crosspost_enabled', true);
        $crosspost_platforms = get_post_meta($post->ID, '_crosspost_platforms', true);

        // Default to enabled if not set
        if ($crosspost_enabled === '') {
            $crosspost_enabled = '1';
        }

        if (!is_array($crosspost_platforms)) {
            $crosspost_platforms = array();
        }

        // Get connected platforms
        $post_handler = WP_CrossPost_Post_Handler::get_instance();
        $platforms = array(
            'linkedin' => array(
                'name' => 'LinkedIn',
                'api' => $post_handler->get_platform_api('linkedin')
            ),
            'medium' => array(
                'name' => 'Medium',
                'api' => $post_handler->get_platform_api('medium')
            ),
            'quora' => array(
                'name' => 'Quora',
                'api' => $post_handler->get_platform_api('quora')
            )
        );
        ?>
        <div class="wp-crosspost-meta-box">
            <p>
                <label>
                    <input type="checkbox" name="crosspost_enabled" value="1" <?php checked($crosspost_enabled, '1'); ?> />
                    <?php _e('Enable cross-posting for this post', 'wp-crosspost'); ?>
                </label>
            </p>

            <div id="crosspost-platforms" style="<?php echo $crosspost_enabled !== '1' ? 'display:none;' : ''; ?>">
                <p><strong><?php _e('Select platforms:', 'wp-crosspost'); ?></strong></p>
                <?php foreach ($platforms as $platform_key => $platform_data): ?>
                    <?php
                    $is_connected = $platform_data['api']->is_connected();
                    $is_checked = in_array($platform_key, $crosspost_platforms) || (empty($crosspost_platforms) && $is_connected);
                    ?>
                    <p>
                        <label>
                            <input type="checkbox"
                                   name="crosspost_platforms[]"
                                   value="<?php echo esc_attr($platform_key); ?>"
                                   <?php checked($is_checked); ?>
                                   <?php disabled(!$is_connected); ?> />
                            <?php echo esc_html($platform_data['name']); ?>
                            <?php if (!$is_connected): ?>
                                <span style="color: #999;">(<?php _e('Not connected', 'wp-crosspost'); ?>)</span>
                            <?php endif; ?>
                        </label>
                    </p>
                <?php endforeach; ?>

                <p>
                    <a href="<?php echo admin_url('admin.php?page=wp-crosspost-settings'); ?>" target="_blank">
                        <?php _e('Manage Connections', 'wp-crosspost'); ?>
                    </a>
                </p>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('input[name="crosspost_enabled"]').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#crosspost-platforms').slideDown();
                } else {
                    $('#crosspost-platforms').slideUp();
                }
            });
        });
        </script>

        <style>
        .wp-crosspost-meta-box p {
            margin: 8px 0;
        }
        </style>
        <?php
    }

    /**
     * Render status meta box
     */
    public function render_status_meta_box($post) {
        $mappings = $this->db->get_post_mappings($post->ID);

        if (empty($mappings)) {
            echo '<p>' . __('This post has not been cross-posted yet.', 'wp-crosspost') . '</p>';
            return;
        }

        echo '<table class="widefat">';
        echo '<thead><tr>';
        echo '<th>' . __('Platform', 'wp-crosspost') . '</th>';
        echo '<th>' . __('Status', 'wp-crosspost') . '</th>';
        echo '<th>' . __('URL', 'wp-crosspost') . '</th>';
        echo '<th>' . __('Date', 'wp-crosspost') . '</th>';
        echo '<th>' . __('Actions', 'wp-crosspost') . '</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ($mappings as $mapping) {
            $status_class = $mapping['status'] === 'published' ? 'success' : ($mapping['status'] === 'failed' ? 'error' : 'warning');
            $status_label = ucfirst(str_replace('_', ' ', $mapping['status']));

            echo '<tr>';
            echo '<td>' . esc_html(ucfirst($mapping['platform'])) . '</td>';
            echo '<td><span class="status-' . esc_attr($status_class) . '">' . esc_html($status_label) . '</span></td>';
            echo '<td>';
            if (!empty($mapping['platform_url'])) {
                echo '<a href="' . esc_url($mapping['platform_url']) . '" target="_blank">' . __('View', 'wp-crosspost') . '</a>';
            } elseif ($mapping['platform'] === 'quora' && $mapping['status'] === 'pending_manual') {
                echo '<button type="button" class="button button-small view-quora-content" data-post-id="' . esc_attr($post->ID) . '">' . __('View Content', 'wp-crosspost') . '</button>';
            } else {
                echo '-';
            }
            echo '</td>';
            echo '<td>' . esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $mapping['created_at'])) . '</td>';
            echo '<td>';
            if ($mapping['status'] === 'failed') {
                echo '<button type="button" class="button button-small retry-crosspost" data-post-id="' . esc_attr($post->ID) . '" data-platform="' . esc_attr($mapping['platform']) . '">' . __('Retry', 'wp-crosspost') . '</button> ';
                if (!empty($mapping['error_message'])) {
                    echo '<span class="error-message" title="' . esc_attr($mapping['error_message']) . '">ℹ️</span>';
                }
            }
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        ?>
        <script>
        jQuery(document).ready(function($) {
            $('.retry-crosspost').on('click', function() {
                var $btn = $(this);
                var postId = $btn.data('post-id');
                var platform = $btn.data('platform');

                $btn.prop('disabled', true).text('<?php _e('Retrying...', 'wp-crosspost'); ?>');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'retry_crosspost',
                        post_id: postId,
                        platform: platform,
                        nonce: '<?php echo wp_create_nonce('wp_crosspost_retry'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('<?php _e('Cross-post retry initiated. Refresh the page to see the results.', 'wp-crosspost'); ?>');
                            location.reload();
                        } else {
                            alert('<?php _e('Error:', 'wp-crosspost'); ?> ' + response.data.message);
                            $btn.prop('disabled', false).text('<?php _e('Retry', 'wp-crosspost'); ?>');
                        }
                    }
                });
            });

            $('.view-quora-content').on('click', function() {
                var postId = $(this).data('post-id');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'get_quora_content',
                        post_id: postId,
                        nonce: '<?php echo wp_create_nonce('wp_crosspost_quora'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            var content = response.data.content;
                            var modalContent = '<div style="padding: 20px;">';
                            modalContent += '<h3>' + content.title + '</h3>';
                            modalContent += '<p><strong>Instructions:</strong></p>';
                            modalContent += '<pre style="background: #f5f5f5; padding: 10px; white-space: pre-wrap;">' + content.instructions + '</pre>';
                            modalContent += '<p><strong>Content to post:</strong></p>';
                            modalContent += '<textarea readonly style="width: 100%; height: 300px; font-family: monospace;">' + content.content + '</textarea>';
                            modalContent += '<p><a href="' + content.canonical_url + '" target="_blank">Original Post</a></p>';
                            modalContent += '</div>';

                            // Simple modal
                            var modal = $('<div class="quora-content-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; overflow: auto;"></div>');
                            var modalInner = $('<div style="background: white; margin: 50px auto; max-width: 800px; border-radius: 5px;"></div>');
                            modalInner.html(modalContent);
                            modalInner.append('<button class="button" style="margin: 0 20px 20px;">Close</button>');
                            modal.append(modalInner);
                            $('body').append(modal);

                            modal.find('button').on('click', function() {
                                modal.remove();
                            });
                        }
                    }
                });
            });
        });
        </script>

        <style>
        .status-success { color: #46b450; font-weight: bold; }
        .status-error { color: #dc3232; font-weight: bold; }
        .status-warning { color: #ffb900; font-weight: bold; }
        .error-message { cursor: help; }
        </style>
        <?php
    }

    /**
     * Save meta box data
     */
    public function save_meta_box($post_id, $post) {
        // Check nonce
        if (!isset($_POST['wp_crosspost_meta_box_nonce']) || !wp_verify_nonce($_POST['wp_crosspost_meta_box_nonce'], 'wp_crosspost_meta_box')) {
            return;
        }

        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save crosspost enabled setting
        $crosspost_enabled = isset($_POST['crosspost_enabled']) ? '1' : '0';
        update_post_meta($post_id, '_crosspost_enabled', $crosspost_enabled);

        // Save selected platforms
        $crosspost_platforms = isset($_POST['crosspost_platforms']) ? array_map('sanitize_text_field', $_POST['crosspost_platforms']) : array();
        update_post_meta($post_id, '_crosspost_platforms', $crosspost_platforms);
    }

    /**
     * Add options to publish box
     */
    public function add_publish_box_options() {
        global $post;

        if (!$post) {
            return;
        }

        $crosspost_enabled = get_post_meta($post->ID, '_crosspost_enabled', true);

        // Default to enabled if not set
        if ($crosspost_enabled === '') {
            $crosspost_enabled = '1';
        }

        $icon = $crosspost_enabled === '1' ? '✓' : '✗';
        $status = $crosspost_enabled === '1' ? __('Enabled', 'wp-crosspost') : __('Disabled', 'wp-crosspost');

        echo '<div class="misc-pub-section">';
        echo '<span class="dashicons dashicons-share"></span> ';
        echo __('Cross-posting:', 'wp-crosspost') . ' <strong>' . $icon . ' ' . esc_html($status) . '</strong>';
        echo '</div>';
    }
}

// Add AJAX handlers
add_action('wp_ajax_retry_crosspost', 'wp_crosspost_ajax_retry');
add_action('wp_ajax_get_quora_content', 'wp_crosspost_ajax_get_quora_content');

function wp_crosspost_ajax_retry() {
    check_ajax_referer('wp_crosspost_retry', 'nonce');

    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $platform = isset($_POST['platform']) ? sanitize_text_field($_POST['platform']) : '';

    if (!$post_id || !$platform) {
        wp_send_json_error(array('message' => 'Invalid parameters'));
    }

    $post_handler = WP_CrossPost_Post_Handler::get_instance();
    $result = $post_handler->retry_crosspost($post_id, $platform);

    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result);
    }
}

function wp_crosspost_ajax_get_quora_content() {
    check_ajax_referer('wp_crosspost_quora', 'nonce');

    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$post_id) {
        wp_send_json_error(array('message' => 'Invalid post ID'));
    }

    $post_handler = WP_CrossPost_Post_Handler::get_instance();
    $quora_api = $post_handler->get_platform_api('quora');

    $content = $quora_api->get_prepared_content($post_id);

    if ($content) {
        wp_send_json_success(array('content' => $content));
    } else {
        wp_send_json_error(array('message' => 'Content not found'));
    }
}
