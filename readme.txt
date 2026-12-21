=== Login by Referer ===
Contributors: web83info
Donate link: https://www.buymeacoffee.com/web83info
Tags: login, referer, auto login, authentication, access control
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically log visitors into WordPress as a designated user when they arrive from an allowed HTTP referer URL—without dashboard access.

== Description ==

**Login by Referer** lets visitors log in to your WordPress site automatically when they arrive from a trusted referring URL (`HTTP_REFERER`).

It is designed for lightweight, frictionless access from an external portal, intranet, or member-only page—allowing visitors to browse logged-in content on the front end while keeping the WordPress dashboard locked down.

= Key Features =

* **Referer-Based Auto Login**: Automatically authenticates logged-out visitors whose `HTTP_REFERER` strictly matches any configured allowed `http://` or `https://` URL (exact scheme, host, and port match, plus boundary-safe path prefix match).
* **Low-Privilege Designated User**: Choose a dedicated read-only WordPress user account (such as **Subscriber**) under **Settings → Login by Referer**. Elevated-privilege accounts and your own account are blocked both in the settings UI and at runtime.
* **Dashboard Access Blocked**: Users logged in via the designated account are automatically redirected away from `wp-admin` to the site home page.
* **Clean Logout-Only Admin Bar**: Hides default WordPress admin bar items for the auto-logged-in user and displays only a simple **Logout** button.
* **No Impact on Existing Sessions**: Visitors who are already logged in are never overwritten or logged out by the referer check.
* **Easy Reset & Clean Uninstall**: Reset all plugin options to defaults with one checkbox, or enable automatic cleanup of all saved options on uninstall (including WordPress Multisite sub-sites).

= Typical Use Cases =

* Linking from a password-protected member portal or intranet to a companion WordPress site without asking users to type a second password.
* Granting front-end access to private or logged-in-only WordPress pages when visitors click through from a specific trusted site.

= Security Note =

Because the HTTP `Referer` header can be omitted by browsers/privacy settings or spoofed by clients, this plugin is intended for convenience-level access control rather than high-security authentication. Always assign a low-privilege account (such as **Subscriber**) as the auto-login user.

= Source Code & Contributions =

Development takes place on [GitHub](https://github.com/web83info/login-by-referer). Bug reports and pull requests are welcome.

== Installation ==

1. Upload the `login-by-referer` folder to `/wp-content/plugins/`, or install the plugin directly from **Plugins → Add New** in WordPress.
2. Activate the plugin through the **Plugins** screen.
3. Create (or choose) a dedicated low-privilege WordPress user account (for example, with the **Subscriber** role) for automatic login.
4. Go to **Settings → Login by Referer**.
5. Under **Allowed referer**, enter the trusted referring URL(s), one per line (e.g., `https://trusted-site.example/`).
6. Under **User to login**, select the dedicated user account and click **Save Changes**.

== Frequently Asked Questions ==

= How does referer matching work? =

When a logged-out visitor accesses your site's front end, the plugin parses `$_SERVER['HTTP_REFERER']` and compares it against each configured `http://` or `https://` URL in **Allowed referer**. Matching requires an exact scheme, host, and port match, plus a boundary-safe path prefix match (for example, `https://trusted-site.example/portal/` matches `/portal` and `/portal/page`, but not `/portal-other` or query-embedded URLs on another domain).

= Why is my own administrator account not shown in "User to login"? =

For security, only low-privilege read-only user accounts (such as **Subscriber**) can be selected for automatic login, and the currently logged-in user is always excluded. Accounts with elevated capabilities (such as `edit_posts` or `manage_options`) are rejected both when saving settings and during auto login.

= Can auto-logged-in users access the WordPress admin dashboard? =

No. Whenever the designated auto-login user attempts to access `wp-admin`, they are automatically redirected to the site's home URL. In addition, their admin bar only shows a **Logout** button.

= Why didn't auto login trigger when clicking a link from my allowed site? =

Check the following:
1. You must be **logged out** of WordPress when testing (already logged-in sessions are not changed).
2. The linking site must send the `Referer` header—make sure the link does not have `rel="noreferrer"` and the source site's `Referrer-Policy` header is not set to `no-referrer`.
3. Confirm that a user is selected under **User to login** and the URL in **Allowed referer** matches the incoming referer.

= Is referer-based login suitable for highly sensitive or confidential data? =

No. HTTP `Referer` headers can be spoofed by advanced users. Use this plugin only for convenience-level access control and always assign a low-privilege user role.

= Does uninstalling the plugin clean up its database options? =

Yes, if you check **Delete the settings when uninstall** before deleting the plugin. On WordPress Multisite networks, it removes the plugin's options across all sub-sites as well.

== Changelog ==

= 1.0.9 - 2026-12-21 =
* Security: Replace substring `strpos()` referer matching with strict URL parsing (exact `http`/`https` scheme, host, and port match plus boundary-safe path prefix match).
* Security: Enforce a low-privilege ceiling (read-only accounts such as Subscriber) for auto-login users in the settings UI, option sanitization, and runtime `auto_login()`.
* Security: Skip `auto_login()` on `wp-admin`, AJAX, and REST API requests, and harden option sanitization.

= 1.0.8 - 2026-12-16 =
* Docs: Expand plugin description, installation guide, and FAQ in readme.txt.
* Tested up to: 7.2.

= 1.0.7 - 2026-12-02 =
* Tested up to: 7.1.

= 1.0.6 - 2025-05-08 =
* Fix: Delete textdomain.
* Tested up to: 6.8.

= 1.0.5 - 2024-11-20 =
* Tested up to: 6.7.

= 1.0.4 - 2024-05-17 =
* Tested up to: 6.5.3.

= 1.0.3 - 2024-01-29 =
* Add: Uninstall function

= 1.0.2 - 2024-01-23 =
* Add: Plugin original CSS.
* Tested up to: 6.4.2.

= 1.0.1 - 2024-01-15 =
* Fix: Clarify license.

= 1.0.0 - 2023-11-26 =
* First release

== Upgrade Notice ==

= 1.0.9 =
Security update: Referer URLs now require an explicit `http://` or `https://` scheme and are strictly matched by origin and path boundary. Auto-login is now restricted to low-privilege read-only users (such as Subscriber). Please review Settings → Login by Referer after updating.

== Screenshots ==

* No screenshot for now.

== Donation ==

If you like this plugin, your donations are greatly appreciated.

https://www.buymeacoffee.com/web83info
