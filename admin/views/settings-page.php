<?php
/**
 * Admin Settings Page Template
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Cross-Post Settings', 'wp-crosspost'); ?></h1>

    <?php
    // Display admin notice if exists
    $notice = get_transient('wp_crosspost_admin_notice');
    if ($notice) {
        delete_transient('wp_crosspost_admin_notice');
        printf(
            '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
            esc_attr($notice['type']),
            esc_html($notice['message'])
        );
    }
    ?>

    <form method="post" action="options.php">
        <?php settings_fields('wp_crosspost_settings'); ?>

        <h2><?php _e('General Settings', 'wp-crosspost'); ?></h2>

        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('Auto Cross-Post', 'wp-crosspost'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="wp_crosspost_settings[auto_crosspost]" value="1" <?php checked(isset($settings['auto_crosspost']) && $settings['auto_crosspost'], true); ?> />
                        <?php _e('Automatically cross-post when publishing new posts', 'wp-crosspost'); ?>
                    </label>
                    <p class="description"><?php _e('When enabled, posts will be automatically cross-posted to enabled platforms upon publishing.', 'wp-crosspost'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row"><?php _e('Include Canonical Link', 'wp-crosspost'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="wp_crosspost_settings[include_canonical]" value="1" <?php checked(isset($settings['include_canonical']) && $settings['include_canonical'], true); ?> />
                        <?php _e('Include canonical link in cross-posted content', 'wp-crosspost'); ?>
                    </label>
                    <p class="description"><?php _e('Recommended for SEO: Adds a link back to the original post.', 'wp-crosspost'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row"><?php _e('Enabled Post Types', 'wp-crosspost'); ?></th>
                <td>
                    <?php
                    $enabled_post_types = isset($settings['post_types']) ? $settings['post_types'] : array('post');
                    $post_types = get_post_types(array('public' => true), 'objects');
                    foreach ($post_types as $post_type) {
                        if ($post_type->name === 'attachment') {
                            continue;
                        }
                        ?>
                        <label style="display: block; margin-bottom: 5px;">
                            <input type="checkbox" name="wp_crosspost_settings[post_types][]" value="<?php echo esc_attr($post_type->name); ?>" <?php checked(in_array($post_type->name, $enabled_post_types)); ?> />
                            <?php echo esc_html($post_type->labels->name); ?>
                        </label>
                        <?php
                    }
                    ?>
                    <p class="description"><?php _e('Select which post types should support cross-posting.', 'wp-crosspost'); ?></p>
                </td>
            </tr>
        </table>

        <?php submit_button(); ?>
    </form>

    <hr />

    <h2><?php _e('Platform Connections', 'wp-crosspost'); ?></h2>

    <!-- LinkedIn -->
    <div class="card">
        <h3>LinkedIn</h3>
        <?php if ($linkedin_api->is_connected()): ?>
            <?php $creds = $linkedin_api->get_credentials(); ?>
            <p><span class="dashicons dashicons-yes" style="color: green;"></span> <strong><?php _e('Connected', 'wp-crosspost'); ?></strong></p>
            <?php if (!empty($creds['user_email'])): ?>
                <p><?php _e('Account:', 'wp-crosspost'); ?> <?php echo esc_html($creds['user_email']); ?></p>
            <?php endif; ?>
            <?php if (!empty($creds['token_expires'])): ?>
                <p><?php _e('Token expires:', 'wp-crosspost'); ?> <?php echo esc_html(mysql2date(get_option('date_format'), $creds['token_expires'])); ?></p>
            <?php endif; ?>
            <button type="button" class="button disconnect-platform" data-platform="linkedin"><?php _e('Disconnect', 'wp-crosspost'); ?></button>
        <?php else: ?>
            <p><span class="dashicons dashicons-no" style="color: red;"></span> <?php _e('Not connected', 'wp-crosspost'); ?></p>

            <form method="post" action="options.php">
                <?php settings_fields('wp_crosspost_linkedin_settings'); ?>
                <?php $linkedin_settings = get_option('wp_crosspost_linkedin_settings', array()); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Client ID', 'wp-crosspost'); ?></th>
                        <td>
                            <input type="text" name="wp_crosspost_linkedin_settings[client_id]" value="<?php echo esc_attr(isset($linkedin_settings['client_id']) ? $linkedin_settings['client_id'] : ''); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Client Secret', 'wp-crosspost'); ?></th>
                        <td>
                            <input type="password" name="wp_crosspost_linkedin_settings[client_secret]" value="<?php echo esc_attr(isset($linkedin_settings['client_secret']) ? $linkedin_settings['client_secret'] : ''); ?>" class="regular-text" />
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Save Credentials', 'wp-crosspost')); ?>
            </form>

            <?php
            $linkedin_settings = get_option('wp_crosspost_linkedin_settings', array());
            if (!empty($linkedin_settings['client_id']) && !empty($linkedin_settings['client_secret'])):
                $auth_url = $this->get_auth_url('linkedin');
                if ($auth_url):
            ?>
                <a href="<?php echo esc_url($auth_url); ?>" class="button button-primary"><?php _e('Connect to LinkedIn', 'wp-crosspost'); ?></a>
            <?php
                endif;
            endif;
            ?>
        <?php endif; ?>
    </div>

    <!-- Medium -->
    <div class="card">
        <h3>Medium</h3>
        <?php if ($medium_api->is_connected()): ?>
            <?php $creds = $medium_api->get_credentials(); ?>
            <p><span class="dashicons dashicons-yes" style="color: green;"></span> <strong><?php _e('Connected', 'wp-crosspost'); ?></strong></p>
            <?php
            $additional_data = isset($creds['additional_data']) ? $creds['additional_data'] : array();
            if (!empty($additional_data['username'])):
            ?>
                <p><?php _e('Username:', 'wp-crosspost'); ?> <?php echo esc_html($additional_data['username']); ?></p>
            <?php endif; ?>
            <button type="button" class="button disconnect-platform" data-platform="medium"><?php _e('Disconnect', 'wp-crosspost'); ?></button>
        <?php else: ?>
            <p><span class="dashicons dashicons-no" style="color: red;"></span> <?php _e('Not connected', 'wp-crosspost'); ?></p>

            <form method="post" action="options.php">
                <?php settings_fields('wp_crosspost_medium_settings'); ?>
                <?php $medium_settings = get_option('wp_crosspost_medium_settings', array()); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Client ID', 'wp-crosspost'); ?></th>
                        <td>
                            <input type="text" name="wp_crosspost_medium_settings[client_id]" value="<?php echo esc_attr(isset($medium_settings['client_id']) ? $medium_settings['client_id'] : ''); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Client Secret', 'wp-crosspost'); ?></th>
                        <td>
                            <input type="password" name="wp_crosspost_medium_settings[client_secret]" value="<?php echo esc_attr(isset($medium_settings['client_secret']) ? $medium_settings['client_secret'] : ''); ?>" class="regular-text" />
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Save Credentials', 'wp-crosspost')); ?>
            </form>

            <?php
            $medium_settings = get_option('wp_crosspost_medium_settings', array());
            if (!empty($medium_settings['client_id']) && !empty($medium_settings['client_secret'])):
                $auth_url = $this->get_auth_url('medium');
                if ($auth_url):
            ?>
                <a href="<?php echo esc_url($auth_url); ?>" class="button button-primary"><?php _e('Connect to Medium', 'wp-crosspost'); ?></a>
            <?php
                endif;
            endif;
            ?>
        <?php endif; ?>
    </div>

    <!-- Quora -->
    <div class="card">
        <h3>Quora</h3>
        <p class="description" style="background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;">
            <strong><?php _e('Note:', 'wp-crosspost'); ?></strong> <?php _e('Quora does not provide a public API. Posts will be prepared for manual publishing.', 'wp-crosspost'); ?>
        </p>

        <?php if ($quora_api->is_connected()): ?>
            <?php $creds = $quora_api->get_credentials(); ?>
            <p><span class="dashicons dashicons-yes" style="color: green;"></span> <strong><?php _e('Configured for manual posting', 'wp-crosspost'); ?></strong></p>
            <?php if (!empty($creds['user_email'])): ?>
                <p><?php _e('Email:', 'wp-crosspost'); ?> <?php echo esc_html($creds['user_email']); ?></p>
            <?php endif; ?>
            <button type="button" class="button disconnect-platform" data-platform="quora"><?php _e('Remove Configuration', 'wp-crosspost'); ?></button>
        <?php else: ?>
            <p><span class="dashicons dashicons-no" style="color: red;"></span> <?php _e('Not configured', 'wp-crosspost'); ?></p>

            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="wp_crosspost_quora_manual_connect" />
                <?php wp_nonce_field('wp_crosspost_quora_manual_connect', 'wp_crosspost_quora_nonce'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Your Email (optional)', 'wp-crosspost'); ?></th>
                        <td>
                            <input type="email" name="quora_email" value="" class="regular-text" />
                            <p class="description"><?php _e('Used for sending notifications about posts ready for manual publishing.', 'wp-crosspost'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Quora Space URL (optional)', 'wp-crosspost'); ?></th>
                        <td>
                            <input type="url" name="quora_space_url" value="" class="regular-text" placeholder="https://www.quora.com/q/yourspace" />
                            <p class="description"><?php _e('If you have a Quora Space where you post articles.', 'wp-crosspost'); ?></p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Configure Quora', 'wp-crosspost')); ?>
            </form>
        <?php endif; ?>

        <form method="post" action="options.php" style="margin-top: 20px;">
            <?php settings_fields('wp_crosspost_quora_settings'); ?>
            <?php $quora_settings = get_option('wp_crosspost_quora_settings', array()); ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('Email Notifications', 'wp-crosspost'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="wp_crosspost_quora_settings[send_email_notification]" value="1" <?php checked(isset($quora_settings['send_email_notification']) && $quora_settings['send_email_notification'], true); ?> />
                            <?php _e('Send email when content is ready for manual posting', 'wp-crosspost'); ?>
                        </label>
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Save Settings', 'wp-crosspost')); ?>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('.disconnect-platform').on('click', function() {
        var platform = $(this).data('platform');

        if (!confirm('<?php _e('Are you sure you want to disconnect this platform?', 'wp-crosspost'); ?>')) {
            return;
        }

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'disconnect_platform',
                platform: platform,
                nonce: wpCrosspost.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                    location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                }
            }
        });
    });
});
</script>

<style>
.card {
    background: white;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.card h3 {
    margin-top: 0;
}
</style>

<?php
// Handle Quora manual connect
add_action('admin_post_wp_crosspost_quora_manual_connect', 'wp_crosspost_handle_quora_manual_connect');

function wp_crosspost_handle_quora_manual_connect() {
    check_admin_referer('wp_crosspost_quora_manual_connect', 'wp_crosspost_quora_nonce');

    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    $email = isset($_POST['quora_email']) ? sanitize_email($_POST['quora_email']) : '';
    $space_url = isset($_POST['quora_space_url']) ? esc_url_raw($_POST['quora_space_url']) : '';

    $post_handler = WP_CrossPost_Post_Handler::get_instance();
    $quora_api = $post_handler->get_platform_api('quora');

    $result = $quora_api->manual_connect($email, $space_url);

    if (isset($result['success']) && $result['success']) {
        set_transient('wp_crosspost_admin_notice', array(
            'type' => 'success',
            'message' => $result['message']
        ), 30);
    } else {
        set_transient('wp_crosspost_admin_notice', array(
            'type' => 'error',
            'message' => isset($result['error']) ? $result['error'] : 'Failed to configure Quora'
        ), 30);
    }

    wp_redirect(admin_url('admin.php?page=wp-crosspost-settings'));
    exit;
}
