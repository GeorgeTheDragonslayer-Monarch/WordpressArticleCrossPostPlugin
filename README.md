# WordPress Article Cross-Post Plugin

A comprehensive WordPress plugin that automatically cross-posts articles to LinkedIn, Medium, and Quora with canonical links for parasite SEO optimization.

## Features

- **Automatic Cross-Posting**: Automatically publish posts to LinkedIn, Medium, and Quora when you publish on WordPress
- **OAuth Authentication**: Secure OAuth 2.0 integration for LinkedIn and Medium
- **Canonical Links**: Includes canonical links in cross-posted content for SEO benefits
- **Per-Post Control**: Enable/disable cross-posting for individual posts
- **Platform Selection**: Choose which platforms to cross-post to for each article
- **Error Handling**: Comprehensive error logging and retry mechanisms
- **Activity Logs**: Track all cross-posting activities with detailed logs
- **Manual Quora Integration**: Since Quora doesn't have a public API, posts are prepared for manual publishing

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to 'Cross-Post' in the WordPress admin menu
4. Configure your platform connections

## Platform Setup

### LinkedIn

1. Create a LinkedIn App at [LinkedIn Developer Portal](https://www.linkedin.com/developers/)
2. Set the redirect URL to: `https://yoursite.com/wp-admin/admin.php?page=wp-crosspost-settings&oauth_callback=linkedin`
3. Request the following scopes: `w_member_social`, `r_liteprofile`, `r_emailaddress`
4. Copy the Client ID and Client Secret to the plugin settings
5. Click "Connect to LinkedIn" and authorize the app

### Medium

1. Create a Medium App at [Medium Applications](https://medium.com/me/applications)
2. Set the redirect URL to: `https://yoursite.com/wp-admin/admin.php?page=wp-crosspost-settings&oauth_callback=medium`
3. Copy the Client ID and Client Secret to the plugin settings
4. Click "Connect to Medium" and authorize the app

### Quora

**Note**: Quora does not provide a public API for posting content.

The plugin prepares your content in Quora-friendly format for manual posting:

1. Configure Quora settings (optional email for notifications)
2. When a post is published, content will be prepared and saved
3. View the prepared content in the post editor's "Cross-Post Status" meta box
4. Manually post the content to Quora following the provided instructions

## Usage

### Automatic Cross-Posting

1. Enable "Auto Cross-Post" in the plugin settings
2. Select which post types should support cross-posting
3. Connect your platform accounts
4. Publish a new post - it will automatically cross-post to connected platforms

### Per-Post Control

Each post editor includes a "Cross-Post Settings" meta box where you can:

- Enable/disable cross-posting for the specific post
- Select which platforms to cross-post to
- View cross-posting status and results

### Manual Cross-Posting

Even with auto cross-posting disabled, you can manually trigger cross-posting:

1. Edit a post
2. Check the platforms you want to cross-post to
3. Publish or update the post

### Retry Failed Posts

If a cross-post fails:

1. Open the post editor
2. View the "Cross-Post Status" meta box
3. Click "Retry" next to the failed platform

## Error Handling

The plugin includes comprehensive error handling:

- **API Errors**: All API errors are logged with detailed information
- **Token Expiration**: Automatic detection of expired tokens with user notifications
- **Network Failures**: Graceful handling of network timeouts and failures
- **Rate Limiting**: Respects platform rate limits and provides appropriate feedback
- **Database Logging**: All errors are logged to the database for review

## Activity Logs

View all cross-posting activity in the "Activity Log" page:

- Date and time of each action
- Platform and post information
- Success/failure status
- Detailed error messages when failures occur
- Automatic cleanup of logs older than 30 days

## Database Tables

The plugin creates three database tables:

1. `wp_crosspost_credentials` - Stores OAuth tokens and platform credentials
2. `wp_crosspost_mappings` - Maps WordPress posts to platform posts
3. `wp_crosspost_logs` - Stores activity logs and error information

## Hooks and Filters

### Actions

- `wp_crosspost_success` - Fired when a post is successfully cross-posted
- `wp_crosspost_failure` - Fired when cross-posting fails
- `wp_crosspost_manual_trigger` - Manually trigger cross-posting for a post

### Filters

- `wp_crosspost_post_data` - Filter post data before cross-posting
- `wp_crosspost_content` - Filter content before sending to platforms

## Security

- OAuth 2.0 authentication for secure platform connections
- WordPress nonce verification on all AJAX requests
- Capability checks on all admin actions
- Prepared SQL statements to prevent SQL injection
- Sanitized user inputs

## Requirements

- WordPress 5.0 or higher
- PHP 7.2 or higher
- cURL extension enabled
- HTTPS recommended for OAuth callbacks

## Frequently Asked Questions

### Can I cross-post existing articles?

Yes! Edit any published post and use the Cross-Post Settings meta box to select platforms and save/update the post.

### What happens if cross-posting fails?

The error is logged and displayed in the post editor. You can retry manually from the "Cross-Post Status" meta box.

### Do I need to reconnect every time?

No. OAuth tokens are stored securely. LinkedIn tokens expire after 60 days, Medium tokens are long-lived.

### Can I customize the content for each platform?

Currently, the plugin uses the same content for all platforms with platform-specific formatting. Custom content per platform is planned for a future release.

### Does this work with custom post types?

Yes! You can enable cross-posting for any public post type in the plugin settings.

## Support

For issues, questions, or contributions, please visit:
- GitHub: [WordpressArticleCrossPostPlugin](https://github.com/GeorgeTheDragonslayer-Monarch/WordpressArticleCrossPostPlugin)

## License

This plugin is licensed under the GPL v2 or later.

## Changelog

### Version 1.0.0
- Initial release
- LinkedIn integration with OAuth 2.0
- Medium integration with OAuth 2.0
- Quora manual posting preparation
- Automatic cross-posting on publish
- Per-post cross-posting control
- Comprehensive error handling and logging
- Activity log viewer
- Retry mechanism for failed posts
