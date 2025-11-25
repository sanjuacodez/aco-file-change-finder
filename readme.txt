=== File Change Finder ===
Contributors: sanjuacodez
Tags: security, file monitoring, malware detection, file changes, notifications
Requires at least: 5.0
Tested up to: 6.8
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://buymeacoffee.com/sanjayshankar

Monitor WordPress for file and DB changes. Get instant email alerts on unauthorized modifications.

== Description ==

File Change Finder is a comprehensive security plugin that monitors your WordPress installation for file changes, additions, and deletions. It helps detect unauthorized modifications, malware infections, and other security issues by continuously scanning your WordPress root directory.

**Key Features:**

* **Automatic File Scanning** - Regularly scans your WordPress root directory for changes
* **Database Monitoring** - Tracks new/deleted users and new/modified posts with granular control
* **Scan History** - Keeps a detailed history of the last 10 scans with an accordion view
* **Email Notifications** - Sends detailed email alerts when changes are detected (with truncation for large reports)
* **Configurable Settings** - Customize scan frequency, exclusions, and notification preferences
* **Manual Scanning** - Trigger scans manually from the admin interface
* **Recent Changes Display** - View recent file changes directly in the WordPress admin
* **Security Best Practices** - Built with WordPress security standards in mind
* **Performance Optimized** - Configurable scan depth and file size limits to prevent resource issues

**What Gets Monitored:**

* New files added to your WordPress installation
* Modified files (content changes detected via MD5 hashing)
* Deleted files that were previously present
* New and deleted users
* New and modified posts
* Changes across all directories with configurable exclusions

**Perfect For:**

* Website security monitoring
* Malware detection
* Unauthorized access detection
* Development change tracking
* Compliance and audit requirements

**WordPress.org Profile:** [sanjuacodez](https://profiles.wordpress.org/sanjuacodez/)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/aco-file-change-finder` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Use the **Tools > File Change Finder** screen to configure the plugin settings.
4. Configure your email recipients and scan frequency.
5. The plugin will automatically start monitoring your files after activation.

== Frequently Asked Questions ==

= How does the plugin detect file changes? =

The plugin creates MD5 hashes of all files in your WordPress installation and compares them during each scan to detect modifications. New and deleted files are tracked by comparing the current file list with the previous scan results.

= Will this plugin slow down my website? =

No, the plugin is designed for performance. File scanning happens in the background via WordPress cron jobs and includes optimizations like file size limits, directory exclusions, and configurable scan depth to minimize resource usage.

= What types of files are excluded by default? =

The plugin automatically excludes common cache files, temporary files, log files, and directories like `wp-content/cache`, `.git`, `node_modules`, and files with extensions like `.log`, `.tmp`, `.cache`.

= Can I customize what gets scanned? =

Yes! You can configure:
- File extensions to exclude
- Directories to skip
- Maximum file size to scan
- Maximum directory depth
- Scan frequency (hourly, twice daily, daily)

= How do I know if the plugin is working? =

After activation, you can:
- Use the "Run Manual Scan" button to test immediately
- Send a test email to verify notifications work
- Check the "Recent Changes" section in the admin interface
- Monitor the last scan time displayed in the admin panel

= What happens if I get too many false positives? =

You can fine-tune the plugin by:
- Adding problematic files/folders to the exclusion lists
- Increasing the file size limit if large files are being flagged
- Adjusting the scan frequency
- Checking that automatic updates aren't causing legitimate file changes to be flagged

== Screenshots ==

1. Main admin interface showing scan status and recent changes
2. Settings panel with email and scanning configuration
3. Recent file changes display with detailed information
4. Manual scan and test email functionality

== Changelog ==

= 1.2.0 =
* New: Granular Database Scanning settings (Users, Specific Post Types)
* Improved: Email notifications now include Database Changes
* Improved: Email reports are truncated if too long with a "View More" link
* Improved: DB Scanner respects selected post types

= 1.1.0 =
* New: Database monitoring (Users and Posts)
* New: Scan History with accordion view
* New: Separate tables for New, Modified, and Deleted files
* New: Lines of Code (LOC) column in scan results
* Improved: Email notifications with detailed file info
* Improved: UI/UX with tabbed interface and better layout

= 1.0.0 =
* Initial release
* File scanning and change detection engine
* Email notification system with detailed reports
* Admin interface with real-time status updates
* Configurable scan settings and exclusions
* Manual scan and test email functionality
* Security best practices implementation
* Performance optimization features
* Comprehensive documentation and help text

== Upgrade Notice ==

= 1.0.0 =
Initial release of File Change Finder. Provides comprehensive file monitoring and email notifications for WordPress security.

== Technical Details ==

**System Requirements:**
* WordPress 5.0 or higher
* PHP 7.4 or higher
* Sufficient PHP memory for file scanning operations
* Working WordPress cron system
* Proper file system read permissions

**Security Features:**
* WordPress nonce verification for all admin actions
* Capability checks (only administrators can access)
* Data sanitization and validation
* Secure file operations using WordPress and PHP safe functions
* Protection against concurrent scans

**Performance Features:**
* Transient caching to prevent resource conflicts
* Configurable file size limits (default 10MB)
* Adjustable directory traversal depth (default 5 levels)
* Smart exclusion system for common cache and temporary files
* Efficient MD5 hashing for change detection

== Support ==

For support, feature requests, or bug reports:

* Visit the [GitHub repository](https://github.com/sanjuacodez/aco-file-change-finder)
* Check the [WordPress.org profile](https://profiles.wordpress.org/sanjuacodez/) for other plugins
* Contact: me@sanjayshankar.me

== Privacy ==

This plugin:
* Does not collect or store personal user data
* Only monitors file system changes on your server
* Sends email notifications only to addresses you configure
* Does not transmit any data to external servers
* Uses WordPress transients for temporary data storage only