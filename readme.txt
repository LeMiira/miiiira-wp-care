=== Miiiira WP Care ===
Contributors: miiira
Donate link: https://buymeacoffee.com/miiiira
Tags: diagnostics, security, maintenance, monitoring, performance
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight diagnostics, performance auditing, security monitoring, and secure connection to the Miiiira Web Care platform.

== Description ==

Miiiira WP Care is an essential diagnostic companion for self-managed or fully managed WordPress sites, checking your hosting setup, server specifications, caching rules, plugins, and SMTP setups instantly. Connect with your secure Miiiira API key to monitor site health indicators remotely, securely managed via fine-grained local permission scopes. 

The plugin is fully functional, free-to-use, and doesn't require cloud signups for local checks. Enjoy high fidelity reports right inside your native WP admin screen, styled beautifully in the classic Miiiira design language.

== Features ==

* **Environment Audit**: Real-time PHP limits, DB version, extension flags, memory levels, and warning thresholds.
* **Security Audit**: Identifies default passwords, debug options, SSL issues, registration access, and custom user vulnerabilities.
* **Plugin Diagnostics**: Deep view of update requirements, inactive baggage, and version warnings.
* **SMTP & Cache Detect**: Instantly detect LiteSpeed, WP Rocket, SMTP configuration, or fallback status.
* **Granular Rest Scopes**: Control exactly what Miiiira API queries can access. Limit data collection anytime.
* **Slick UI Dashboard**: Minimal visual noise, dark mode compatible, state indicators built right into your administration tree.

== Installation ==

1. Upload the `miiiira-wp-care` directory to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Access the reports via the new 'Miiiira' -> 'WP Care' section in your sidebar.

== Frequently Asked Questions ==

= Does this require an account? =
No. Local diagnostics, security auditing, performance metrics, and plugin list inspection are 100% free and run entirely on your own server.

= What are the permission/access scopes? =
Under settings, you can check/uncheck different access scopes (e.g. Plugin details, Caching info, Security configuration). If disabled, remote API audits cannot load that specific subset.

= How do I authenticate the REST endpoint? =
Remote queries should pass the `X-Miiiira-API-Key` request header or inclusion of the token query parameter `?token=` matching your configured Miiiira API Key.

== Screenshots ==

1. The main Miiiira WP Care administration dashboard showcasing clear, responsive site diagnostic cards.
2. Settings tab providing granular toggle options for Miiiira remote access.

== Changelog ==

= 1.0.0 =
* Initial publication. Robust object-oriented codebase.
* Complete local system audits, SMTP detection, dynamic caching state checks, secure remote API integration, and WordPress.org code validation.

== Upgrade Notice ==

= 1.0.0 =
This is the inaugural, stable production release of Miiiira WP Care. Upgrade recommended.
