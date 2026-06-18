# Miiiira WP Care

[![WordPress Version Support](https://img.shields.io/badge/WordPress-6.0%20to%206.5+-blue.svg?style=flat-square&logo=wordpress)](https://wordpress.org)
[![PHP Version Support](https://img.shields.io/badge/PHP-8.0%20%7C%208.1%20%7C%208.2-777BB4.svg?style=flat-square&logo=php)](https://php.net)
[![License](https://img.shields.io/badge/License-GPLv2%20or%20later-brightgreen.svg?style=flat-square)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Compliance](https://img.shields.io/badge/WordPress.org-100%25%20Compliant-success.svg?style=flat-square)](https://wordpress.org/plugins/developer/guidelines/)

> 📥 **Quick Download**: [Download the latest version as a ZIP file](https://github.com/LeMiira/miiiira-wp-care/archive/refs/heads/main.zip)

A lightweight, high-performance diagnostics, security auditing, and server performance monitoring companion for WordPress sites. **Miiiira WP Care** operates autonomously as a local dashboard or links securely with the central Miiiira Web Care hub.

Designed with strict compliance to the official WordPress.org Plugin Directory Developer Guidelines, the plugin prioritizes security (strict SAVEE protocols, CSRF shields, capability locks) and granularity (local toggleable remote data scopes).

---

## 🚀 Key Features

*   **🖥️ Server & Environment Audit**: Real-time evaluation of PHP version compliance, DB engine types, memory thresholds, max execution parameters, and required PHP module statuses (mysqli, imagick, curl, openssl, mbstring).
*   **🔒 Hardening & Security Audit**: Scans site health vulnerabilities including active display errors, open registrations, HTTPS connection status, default superuser handles (checking for "admin" username), and XML-RPC security overrides.
*   **🔌 Plugin & Theme Analytics**: Deep-dives into active, inactive, and pending updates, providing a clean overview of your software assets.
*   **⚡ Performance & Caching Detection**: Automatically detects caching plugins (LiteSpeed Cache, WP Rocket, W3 Total Cache, etc.) and mail routing platforms (SMTP vs PHP native fallback).
*   **🛡️ Granular REST Access Scopes**: Toggle environment, plugins, security, and performance tracking options locally. Restrict what remote pings can read at any time.
*   **✨ Slick Admin Interface**: Modern, dark-mode-compatible user interface built directly into your WordPress administration panel.

---

## 🛠️ Installation & Setup

1.  **Download**: [Download the plugin ZIP file](https://github.com/LeMiira/miiiira-wp-care/archive/refs/heads/main.zip) directly, or clone the repository via git. Unzip the contents (ensuring the folder name is `miiiira-wp-care`) and place it in your `/wp-content/plugins/` directory.
2.  **Activate**: Navigate to your WordPress admin screen under **Plugins** and click **Activate** next to **Miiiira WP Care**.
3.  **Explore**: Go to the **Miiiira** -> **WP Care** link in your WordPress sidebar to run your initial diagnostics.

---

## 🔒 Security Architecture

Miiiira WP Care is audited for WordPress.org compliance:

*   **Strict Namespace & Prefixing**: All classes, hooks, methods, variables, constants, stylesheet handles, and settings are fully isolated under the `miiiira_wp_care` / `MIIIIRA_WP_CARE` namespaces.
*   **SAVEE Core (Sanitization, Validation, & Escaping)**:
    *   No input enters the database or REST parameters without strict sanitization via `sanitize_text_field` or `sanitize_key`.
    *   All outputs are contextualized and escaped at the exact moment of render using `esc_html`, `esc_attr`, `esc_url`, or `esc_textarea`.
*   **CSRF & Permission Guards**:
    *   Every settings alteration checks for nonces (`wp_verify_nonce`).
    *   All admin actions are locked behind explicit capabilities check: `current_user_can( 'manage_options' )`.
    *   The remote sync REST API checks signature verification via constant-time string comparison (`hash_equals`).
*   **No Raw DB/Filesystem Interferences**:
    *   Exclusively communicates with the WordPress Database using core Option APIs (`get_option`, `update_option`, `delete_option`).
    *   Zero raw SQL queries (`$wpdb->query`) or direct disk file writes.

---

## 📡 Remote REST API Synchronisation

The plugin exposes a secure JSON endpoint for remote health checks.

### Endpoint Details
*   **Route**: `/wp-json/miiiira-wp-care/v1/audit`
*   **Method**: `GET`
*   **Authentication**: Authenticated via API key, passed through header or query string.

#### Option A: HTTP Header Authentication
```bash
curl -X GET https://example.com/wp-json/miiiira-wp-care/v1/audit \
  -H "X-Miiiira-API-Key: miiiira_your_secret_api_key"
```

#### Option B: Query Fallback Token Authentication
```bash
curl -X GET "https://example.com/wp-json/miiiira-wp-care/v1/audit?token=miiiira_your_secret_api_key"
```

### Response Example
```json
{
  "status": "success",
  "wordpress_version": "6.5.2",
  "php_version": "8.2.18",
  "mysql_version": "8.0.35",
  "server_software": "Apache/2.4.52",
  "php_limits": {
    "memory_limit": "512M",
    "max_execution_time": "300",
    "upload_max_filesize": "128M"
  },
  "cache_enabled": true,
  "cache_provider": "WP Rocket",
  "smtp_configured": true,
  "smtp_provider": "WP Mail SMTP",
  "security_checks": {
    "debug_mode_disabled": true,
    "admin_user_deleted": true,
    "registration_closed": true,
    "ssl_active": true
  },
  "plugins": [
    {
      "name": "Miiiira WP Care",
      "version": "1.0.0",
      "active": true,
      "update_available": false
    }
  ]
}
```

---

## 📄 License

This plugin is licensed under the GPL v2 or later. See `LICENSE` or the header comments inside `miiiira-wp-care.php` for details.
