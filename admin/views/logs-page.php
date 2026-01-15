<?php
/**
 * Activity Logs Page Template
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Cross-Post Activity Log', 'wp-crosspost'); ?></h1>

    <p class="description">
        <?php _e('This page shows the activity log for all cross-posting operations. Logs older than 30 days are automatically deleted.', 'wp-crosspost'); ?>
    </p>

    <?php if (empty($logs)): ?>
        <div class="notice notice-info">
            <p><?php _e('No activity logs found.', 'wp-crosspost'); ?></p>
        </div>
    <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 150px;"><?php _e('Date/Time', 'wp-crosspost'); ?></th>
                    <th style="width: 80px;"><?php _e('Post ID', 'wp-crosspost'); ?></th>
                    <th style="width: 100px;"><?php _e('Platform', 'wp-crosspost'); ?></th>
                    <th style="width: 120px;"><?php _e('Action', 'wp-crosspost'); ?></th>
                    <th style="width: 80px;"><?php _e('Status', 'wp-crosspost'); ?></th>
                    <th><?php _e('Message', 'wp-crosspost'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr class="<?php echo $log['status'] === 'error' ? 'error-row' : ''; ?>">
                        <td>
                            <?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $log['created_at'])); ?>
                        </td>
                        <td>
                            <?php if ($log['wp_post_id']): ?>
                                <a href="<?php echo get_edit_post_link($log['wp_post_id']); ?>">
                                    #<?php echo esc_html($log['wp_post_id']); ?>
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="platform-badge platform-<?php echo esc_attr($log['platform']); ?>">
                                <?php echo esc_html(ucfirst($log['platform'])); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html($log['action']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo esc_attr($log['status']); ?>">
                                <?php echo esc_html(ucfirst($log['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo esc_html($log['message']); ?>
                            <?php if (!empty($log['error_details'])): ?>
                                <br />
                                <details style="margin-top: 5px;">
                                    <summary style="cursor: pointer; color: #0073aa;"><?php _e('Error Details', 'wp-crosspost'); ?></summary>
                                    <pre style="background: #f5f5f5; padding: 10px; margin-top: 5px; overflow-x: auto; font-size: 11px;"><?php echo esc_html($log['error_details']); ?></pre>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="margin-top: 20px;">
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="wp_crosspost_clean_logs" />
                <?php wp_nonce_field('wp_crosspost_clean_logs', 'wp_crosspost_clean_nonce'); ?>
                <button type="submit" class="button" onclick="return confirm('<?php _e('Are you sure you want to delete old logs? This will remove all logs older than 30 days.', 'wp-crosspost'); ?>');">
                    <?php _e('Clean Old Logs', 'wp-crosspost'); ?>
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<style>
.platform-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: bold;
    color: white;
}

.platform-linkedin {
    background: #0077b5;
}

.platform-medium {
    background: #00ab6c;
}

.platform-quora {
    background: #b92b27;
}

.status-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: bold;
}

.status-success {
    background: #46b450;
    color: white;
}

.status-error {
    background: #dc3232;
    color: white;
}

.status-pending {
    background: #ffb900;
    color: #333;
}

.error-row {
    background-color: #fff5f5;
}
</style>

<?php
// Handle clean logs action
add_action('admin_post_wp_crosspost_clean_logs', 'wp_crosspost_handle_clean_logs');

function wp_crosspost_handle_clean_logs() {
    check_admin_referer('wp_crosspost_clean_logs', 'wp_crosspost_clean_nonce');

    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    $db = WP_CrossPost_Database::get_instance();
    $deleted = $db->clean_old_logs(30);

    set_transient('wp_crosspost_admin_notice', array(
        'type' => 'success',
        'message' => sprintf(__('Cleaned %d old log entries.', 'wp-crosspost'), $deleted)
    ), 30);

    wp_redirect(admin_url('admin.php?page=wp-crosspost-logs'));
    exit;
}
