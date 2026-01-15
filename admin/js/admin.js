/**
 * Admin JavaScript for WordPress Cross-Post Plugin
 */

(function($) {
    'use strict';

    /**
     * Initialize the plugin
     */
    $(document).ready(function() {
        WPCrossPost.init();
    });

    /**
     * Main plugin object
     */
    var WPCrossPost = {

        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.initTooltips();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Test connection button
            $('.test-connection').on('click', this.testConnection);

            // Disconnect platform button
            $('.disconnect-platform').on('click', this.disconnectPlatform);

            // Manual retry button
            $('.retry-crosspost').on('click', this.retryCrosspost);

            // Clear notices button
            $('.clear-notices').on('click', this.clearNotices);

            // Toggle crosspost platforms visibility
            $('input[name="crosspost_enabled"]').on('change', this.togglePlatforms);

            // Confirm disconnect
            $('.confirm-disconnect').on('click', this.confirmDisconnect);
        },

        /**
         * Initialize tooltips
         */
        initTooltips: function() {
            if (typeof $.fn.tooltip !== 'undefined') {
                $('[data-tooltip]').tooltip();
            }
        },

        /**
         * Test platform connection
         */
        testConnection: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var platform = $btn.data('platform');

            $btn.prop('disabled', true).text('Testing...');

            $.ajax({
                url: wpCrosspost.ajax_url,
                type: 'POST',
                data: {
                    action: 'test_connection',
                    platform: platform,
                    nonce: wpCrosspost.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert('✓ ' + response.data.message);
                    } else {
                        alert('✗ ' + response.data.message);
                    }
                },
                error: function() {
                    alert('Error: Failed to test connection');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Test Connection');
                }
            });
        },

        /**
         * Disconnect platform
         */
        disconnectPlatform: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var platform = $btn.data('platform');

            if (!confirm('Are you sure you want to disconnect ' + platform + '? You will need to reconnect to continue cross-posting to this platform.')) {
                return;
            }

            $btn.prop('disabled', true).text('Disconnecting...');

            $.ajax({
                url: wpCrosspost.ajax_url,
                type: 'POST',
                data: {
                    action: 'disconnect_platform',
                    platform: platform,
                    nonce: wpCrosspost.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert('✓ ' + response.data.message);
                        location.reload();
                    } else {
                        alert('✗ ' + response.data.message);
                        $btn.prop('disabled', false).text('Disconnect');
                    }
                },
                error: function() {
                    alert('Error: Failed to disconnect');
                    $btn.prop('disabled', false).text('Disconnect');
                }
            });
        },

        /**
         * Retry cross-post
         */
        retryCrosspost: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var postId = $btn.data('post-id');
            var platform = $btn.data('platform');

            if (!confirm('Retry cross-posting to ' + platform + '?')) {
                return;
            }

            $btn.prop('disabled', true).text('Retrying...');

            $.ajax({
                url: wpCrosspost.ajax_url,
                type: 'POST',
                data: {
                    action: 'retry_crosspost',
                    post_id: postId,
                    platform: platform,
                    nonce: wpCrosspost.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert('✓ Cross-post retry initiated. Please refresh the page to see the results.');
                        location.reload();
                    } else {
                        alert('✗ Error: ' + (response.data ? response.data.message : 'Unknown error'));
                        $btn.prop('disabled', false).text('Retry');
                    }
                },
                error: function() {
                    alert('Error: Failed to retry cross-post');
                    $btn.prop('disabled', false).text('Retry');
                }
            });
        },

        /**
         * Clear admin notices
         */
        clearNotices: function(e) {
            e.preventDefault();

            $.ajax({
                url: wpCrosspost.ajax_url,
                type: 'POST',
                data: {
                    action: 'clear_notices',
                    nonce: wpCrosspost.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('.notice').fadeOut();
                    }
                }
            });
        },

        /**
         * Toggle platform checkboxes
         */
        togglePlatforms: function() {
            var isChecked = $(this).is(':checked');
            var $platformsDiv = $('#crosspost-platforms');

            if (isChecked) {
                $platformsDiv.slideDown();
            } else {
                $platformsDiv.slideUp();
            }
        },

        /**
         * Confirm disconnect with more details
         */
        confirmDisconnect: function(e) {
            var platform = $(this).data('platform');
            var message = 'Disconnecting ' + platform + ' will:\n\n' +
                         '• Remove stored credentials\n' +
                         '• Stop automatic cross-posting to this platform\n' +
                         '• Require re-authentication to use again\n\n' +
                         'Previous posts will remain on ' + platform + '.\n\n' +
                         'Continue?';

            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }

            return true;
        }
    };

    // Make WPCrossPost globally available
    window.WPCrossPost = WPCrossPost;

})(jQuery);
