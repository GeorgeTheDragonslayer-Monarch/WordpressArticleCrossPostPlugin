# WordPress Cross-Post Plugin - Setup Guide

This guide will walk you through setting up the WordPress Cross-Post Plugin to automatically publish your articles to LinkedIn, Medium, and Quora.

## Table of Contents

1. [Installation](#installation)
2. [LinkedIn Setup](#linkedin-setup)
3. [Medium Setup](#medium-setup)
4. [Quora Setup](#quora-setup)
5. [Plugin Configuration](#plugin-configuration)
6. [Testing](#testing)
7. [Troubleshooting](#troubleshooting)

## Installation

### Step 1: Install the Plugin

1. Download or clone the plugin to your WordPress plugins directory:
   ```bash
   cd /path/to/wordpress/wp-content/plugins/
   git clone https://github.com/GeorgeTheDragonslayer-Monarch/WordpressArticleCrossPostPlugin.git
   ```

2. Or upload the plugin folder via WordPress admin:
   - Go to Plugins > Add New > Upload Plugin
   - Upload the plugin ZIP file
   - Click "Install Now"

### Step 2: Activate the Plugin

1. Go to WordPress Admin > Plugins
2. Find "WordPress Article Cross-Post Plugin"
3. Click "Activate"

### Step 3: Verify Installation

1. You should see a new "Cross-Post" menu item in your WordPress admin sidebar
2. The plugin will create necessary database tables automatically
3. Navigate to Cross-Post > Settings to begin configuration

## LinkedIn Setup

### Create a LinkedIn Application

1. Go to [LinkedIn Developer Portal](https://www.linkedin.com/developers/)
2. Click "Create App"
3. Fill in the required information:
   - **App name**: Your site name (e.g., "My Blog Auto-Poster")
   - **LinkedIn Page**: Select or create a LinkedIn page for your brand
   - **App logo**: Upload your logo (must be at least 100x100px)
   - **Legal agreement**: Accept the terms

4. Once created, navigate to the "Auth" tab

### Configure OAuth Settings

1. In the "OAuth 2.0 settings" section:
   - **Redirect URLs**: Add your callback URL:
     ```
     https://yoursite.com/wp-admin/admin.php?page=wp-crosspost-settings&oauth_callback=linkedin
     ```
     Replace `yoursite.com` with your actual domain

2. In the "Products" tab:
   - Request access to "Share on LinkedIn"
   - Wait for approval (usually instant for basic access)

3. Copy your credentials:
   - **Client ID**: Found in the "Auth" tab
   - **Client Secret**: Click "Show" to reveal

### Connect to WordPress

1. Go to WordPress Admin > Cross-Post > Settings
2. Scroll to the "LinkedIn" section
3. Paste your Client ID and Client Secret
4. Click "Save Credentials"
5. Click "Connect to LinkedIn"
6. Authorize the application
7. You'll be redirected back to WordPress
8. Verify the connection shows as "Connected"

## Medium Setup

### Create a Medium Application

1. Go to [Medium Applications](https://medium.com/me/applications)
2. Log in to your Medium account
3. Click "New Application"
4. Fill in the required information:
   - **Name**: Your application name
   - **Description**: Brief description of your integration
   - **Callback URL**:
     ```
     https://yoursite.com/wp-admin/admin.php?page=wp-crosspost-settings&oauth_callback=medium
     ```
     Replace `yoursite.com` with your actual domain

5. Click "Create"
6. Copy your credentials:
   - **Client ID**
   - **Client Secret**

### Connect to WordPress

1. Go to WordPress Admin > Cross-Post > Settings
2. Scroll to the "Medium" section
3. Paste your Client ID and Client Secret
4. Click "Save Credentials"
5. Click "Connect to Medium"
6. Authorize the application
7. You'll be redirected back to WordPress
8. Verify the connection shows as "Connected"

## Quora Setup

**Important Note**: Quora does not provide a public API for posting content. The plugin prepares content for manual posting.

### Configure Quora Integration

1. Go to WordPress Admin > Cross-Post > Settings
2. Scroll to the "Quora" section
3. (Optional) Enter your email for notifications
4. (Optional) Enter your Quora Space URL if you have one
5. Enable email notifications if desired
6. Click "Configure Quora"

### Manual Posting Workflow

When a post is published:

1. The plugin prepares Quora-friendly content
2. If email notifications are enabled, you'll receive an email with:
   - The prepared content
   - Instructions for posting
   - A link to edit the post in WordPress

3. To post to Quora:
   - Open the WordPress post editor
   - Go to the "Cross-Post Status" meta box
   - Click "View Content" next to Quora
   - Copy the prepared content
   - Log in to Quora
   - Find a relevant question or create a new one
   - Paste and publish your answer

4. After posting on Quora:
   - Copy the Quora post URL
   - Return to WordPress post editor
   - Use the "Mark as Published" option (if available)
   - Paste the Quora URL

## Plugin Configuration

### General Settings

1. Go to Cross-Post > Settings
2. Configure the following options:

   **Auto Cross-Post**
   - ☑ Enable to automatically cross-post when publishing
   - ☐ Disable to manually control cross-posting per post

   **Include Canonical Link**
   - ☑ Recommended: Adds a link back to your original post
   - Helps with SEO and drives traffic back to your site

   **Enabled Post Types**
   - Select which post types should support cross-posting
   - Default: Posts
   - You can enable for Pages, Custom Post Types, etc.

### Platform Selection

Enable the platforms you want to use:

1. Check "Auto Cross-Post" if desired
2. In each post editor, you can select specific platforms
3. The plugin will only cross-post to connected platforms

## Testing

### Test Your First Cross-Post

1. Create a new test post:
   - Title: "Test Cross-Post"
   - Content: A few paragraphs of test content
   - Add a featured image (recommended)

2. In the "Cross-Post Settings" meta box:
   - ☑ Enable cross-posting for this post
   - Select platforms to test (start with one)

3. Click "Publish"

4. Check the results:
   - View the "Cross-Post Status" meta box
   - Check for success/error messages
   - Visit the platform to verify the post appeared

5. Check the Activity Log:
   - Go to Cross-Post > Activity Log
   - Review the log entries for your test post
   - Check for any errors or warnings

### Verify Canonical Links

1. Visit your cross-posted content on each platform
2. Verify the canonical link appears correctly
3. Click the link to ensure it points to your WordPress post

## Troubleshooting

### LinkedIn Connection Issues

**Problem**: "Failed to obtain access token"
- **Solution**: Verify your Client ID and Client Secret are correct
- Ensure redirect URL exactly matches what's in LinkedIn app settings
- Check that "Share on LinkedIn" product is approved

**Problem**: "Token has expired"
- **Solution**: LinkedIn tokens expire after 60 days
- Click "Disconnect" then "Connect to LinkedIn" again
- Re-authorize the application

**Problem**: "Failed to post"
- **Solution**: Check Activity Log for specific error
- Verify you have posting permissions on LinkedIn
- Ensure your LinkedIn profile is complete

### Medium Connection Issues

**Problem**: "OAuth Error: Invalid credentials"
- **Solution**: Double-check Client ID and Client Secret
- Ensure callback URL is correct in Medium app settings
- Try creating a new Medium application

**Problem**: "Failed to retrieve user information"
- **Solution**: Disconnect and reconnect
- Clear browser cache and try again
- Check Medium API status

### Quora Issues

**Problem**: "Content not being prepared"
- **Solution**: Verify Quora is configured in settings
- Check that post has content and title
- Review Activity Log for errors

**Problem**: "Not receiving email notifications"
- **Solution**: Verify email address is correct
- Check spam folder
- Ensure WordPress mail is configured correctly
- Try using an SMTP plugin for reliable email delivery

### General Issues

**Problem**: Cross-posting not happening automatically
- **Solution**:
  - Verify "Auto Cross-Post" is enabled in settings
  - Check that post type is enabled for cross-posting
  - Ensure platforms are connected
  - Check per-post settings

**Problem**: Database errors
- **Solution**:
  - Deactivate and reactivate the plugin
  - Check database table creation in phpMyAdmin
  - Ensure WordPress user has database permissions

**Problem**: API rate limiting
- **Solution**:
  - LinkedIn: Max 100 posts per day
  - Medium: No official limit, but be reasonable
  - Wait before retrying failed posts

### Enable Debug Logging

To see detailed logs:

1. Edit `wp-config.php`
2. Add or enable:
   ```php
   define('WP_DEBUG', true);
   define('WP_DEBUG_LOG', true);
   ```
3. Check `wp-content/debug.log` for detailed errors

### Getting Help

If you encounter issues not covered here:

1. Check the Activity Log in the plugin for specific error messages
2. Enable WP_DEBUG and check debug.log
3. Visit the GitHub repository and open an issue
4. Include:
   - WordPress version
   - PHP version
   - Plugin version
   - Error messages from Activity Log
   - Steps to reproduce the issue

## Best Practices

1. **Test First**: Always test with a single platform before enabling all
2. **Use Canonical Links**: Keep this enabled for SEO benefits
3. **Monitor Activity Log**: Regularly check for errors
4. **Quality Content**: Ensure your content is valuable for each platform's audience
5. **Platform-Specific Optimization**:
   - LinkedIn: Professional, business-focused content
   - Medium: Long-form, in-depth articles
   - Quora: Answer-style content that provides value

## Next Steps

After successful setup:

1. Publish your first real article and monitor results
2. Check analytics on each platform
3. Adjust your content strategy based on platform engagement
4. Set up a regular content publishing schedule
5. Monitor the Activity Log for any issues

---

**Need Help?**

- GitHub: [Report an Issue](https://github.com/GeorgeTheDragonslayer-Monarch/WordpressArticleCrossPostPlugin/issues)
- Documentation: See README.md for detailed feature documentation
