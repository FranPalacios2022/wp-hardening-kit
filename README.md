# WP Hardening Kit

[![CI](https://github.com/FranPalacios2022/wp-hardening-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/FranPalacios2022/wp-hardening-kit/actions/workflows/ci.yml)

A lightweight WordPress plugin that closes the gaps I check first when I clean up and harden a compromised site. Every protection can be turned on or off from **Settings → Hardening**, and all of them are on by default.

## What it does

| Protection | How |
| --- | --- |
| **Hide WordPress version** | Removes the generator meta tag and strips `?ver=` from asset URLs **only when it equals the core version**, so plugin and theme cache busting keeps working. |
| **Disable XML-RPC** | `xmlrpc_enabled` → false, removes the pingback methods, the `X-Pingback` header and the RSD link. |
| **Block user enumeration** | Redirects anonymous `?author=N` scans to the home page, returns 401 on `/wp/v2/users` for visitors (logged-in users keep access, so the block editor still works) and removes the users sitemap. |
| **Security headers** | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` and `Permissions-Policy`. Adjustable with the `wphk_security_headers` filter. |
| **Generic login errors** | The same message for a wrong username or a wrong password. |
| **Disable file editor** | Denies `edit_files`, `edit_plugins` and `edit_themes` through `map_meta_cap`, so the theme/plugin editors disappear for every user without touching `wp-config.php`. |
| **Site Health check** | Adds a test in **Tools → Site Health** that flags a user named `admin`. |

## Install

1. Download this repository as a ZIP (**Code → Download ZIP**).
2. In wp-admin go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate it and review **Settings → Hardening**.

Requires WordPress 6.0+ and PHP 7.4+.

## Customize the headers

```php
add_filter( 'wphk_security_headers', function ( $headers ) {
	// Allow the site to be embedded in an iframe from any origin.
	unset( $headers['X-Frame-Options'] );

	$headers['Strict-Transport-Security'] = 'max-age=31536000';

	return $headers;
} );
```

## Structure

```
wp-hardening-kit.php   Plugin header and bootstrap
src/Options.php        Feature flags, defaults and sanitization
src/Hardening.php      The hardening rules (only enabled features are hooked)
src/SettingsPage.php   Settings → Hardening screen (Settings API)
src/SiteHealth.php     Site Health test
uninstall.php          Deletes the option when the plugin is removed
tests/                 PHPUnit tests with lightweight WordPress stubs
```

## Development

```bash
composer install
composer lint   # php -l on every file
composer test   # PHPUnit
```

GitHub Actions runs the lint and the tests on PHP 7.4, 8.1 and 8.3.

## Scope

This plugin reduces common attack surface; it is not a firewall or a malware scanner. On a site that has already been compromised, clean it first (core and plugin files, unknown admins, PHP files in `uploads/`, changed salts and passwords), then harden it.

## License

GPL-2.0-or-later
