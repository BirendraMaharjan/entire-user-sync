=== Entire User Sync ===
Contributors: aegkr
Tags: user sync, user import, single sign-on, user management, multisite
Requires at least: 6.0
Requires PHP: 8.0
Tested up to: 7.1
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Synchronise users, roles and selected profile fields between WordPress sites you control.

== Description ==

Entire User Sync keeps user accounts consistent across a group of WordPress sites that you own. It signs every request with a shared secret, exposes a small REST API for the sites in the group, and records sync activity in the admin.

**Features**

* Push user profiles, roles and selected user meta to the sites you configure.
* Optional password synchronisation and optional cross-site sign-on.
* HMAC-SHA256 signed REST endpoints with replay protection.
* Activity log with filtering, search, trash and restore.
* No third-party service, telemetry or external API calls.

**Security model**

* Sync is disabled until you save a shared secret of at least 32 characters. The plugin never ships or falls back to a built-in key.
* HTTP target sites support profile and role sync only. Password sync, sign-on and remote user deletion require HTTPS.
* HTTP profile data is not encrypted in transit. Use HTTP only on a trusted network; HTTPS is strongly recommended.
* The HTTP method and route are part of the signature, and each signed request can only be used once.
* Remote requests can never grant administrator access, demote an administrator or delete an administrator unless a developer explicitly opts in with the `entireus_allow_administrator_sync` filter.
* The configured Sync Roles list controls which roles may be synced and assigned locally. Sign-On-created accounts only receive the site default role and never copy remote roles. Administrator access remains blocked by default.
* Credential checks are rate limited.

== Installation ==

1. Upload the `entire-user-sync` folder to the `/wp-content/plugins/` directory, or install the ZIP through **Plugins → Add New → Upload Plugin**.
2. Activate the plugin.
3. Open **Entire User Sync → Integrations**. Click **Generate Key**, copy the value to every other site in the group, then click **Save Changes**. The key must be identical everywhere and at least 32 characters long.
4. Open **Entire User Sync → Setup**, add the URL of every site in the group and mark it Active.
5. Open **Entire User Sync → Configuration** and choose the roles and meta keys to sync.

Every site in a group must use the same secret key. Generate it once with a password manager and paste it into each site.

== Frequently Asked Questions ==

= How do I connect two sites? =

On each site:

1. Save the same **Secret Key** on the Integrations tab.
2. Add the other site's URL on the Setup tab and mark it **Active**. HTTPS is recommended. HTTP supports profile and role sync only.
3. Enable **Sign-On** only for HTTPS sites you want to use for cross-site login. SSO-created accounts are disabled by default; if you opt in to **Sign-On Account Creation** on the Configuration tab, new accounts receive only the site's default role, never remote roles.

= Which REST endpoints does the plugin expose? =

All routes live under `wp-json/entireus/v1/`:

* `get-user` (POST) – validate credentials and return a user profile.
* `sync-user` (POST) – create or update a user.
* `sync-password` (POST) – update a user's password.
* `delete-user` (DELETE) – delete a user.

Every request must carry `X-EntireUS-Signature`, `X-EntireUS-Site` and `X-EntireUS-Timestamp` headers and must come from a site listed on the Setup tab.

= Is WooCommerce required? =

No. The plugin works on any WordPress site. If WooCommerce is active, its user roles and common billing/shipping meta keys are offered in the settings.

= Does the plugin send data anywhere else? =

No. Requests only go to the HTTP or HTTPS URLs that an administrator has entered on the Setup tab. HTTP traffic is unencrypted and must not be used for passwords, sign-on or user deletion. There is no telemetry, licence check or external service.

= What happens if I remove the secret key? =

Sync stops. All endpoints reject requests and outbound sync is skipped until a valid 32+ character secret is saved again.

= Source Code =

The complete source code and build tools for this plugin are available at:

[https://github.com/BirendraMaharjan/entire-user-sync](https://github.com/BirendraMaharjan/entire-user-sync)

The source files used to generate the compiled assets are located in:

* JavaScript source files: `assets/src/js/`
* CSS source files: `assets/src/scss/`

= Build & Development =

The JavaScript and CSS files in the `assets/build/` directory are generated from the source files in `assets/src/js/` and `assets/src/scss/` using WordPress Scripts and Webpack.

**Build Tools:**

* Node.js and npm
* @wordpress/scripts
* Webpack

**Building the plugin from source:**

1. Install dependencies:

`npm install`

2. Build production assets:

`npm run build`

3. Watch for development changes:

`npm start`

= Third-Party Libraries =

[Select2](https://github.com/select2/select2)
Copyright (c) 2012-2017 Kevin Brown, Igor Vaynberg, and Select2 contributors
Licensed under the MIT License (MIT).

== Privacy ==

Entire User Sync only talks to the sites an administrator adds on the Setup tab.

**Data sent to those sites**

* User login, email address, display name, first name, last name, website URL, biography and roles.
* The user meta keys an administrator selects on the Configuration tab.
* User profile and role data is sent to configured sites. If a target uses HTTP, this data is unencrypted in transit.
* Password changes and sign-on credentials are sent only to configured HTTPS sites. HTTP-created accounts receive a locally generated WordPress password; password sync and sign-on are unavailable for those sites. Passwords are never written to the log.

**Data stored locally**

* Plugin settings, including the shared secret.
* Sync log entries: event type, direction, user email, source/target site, status, message and a redacted request payload.

Logging can be turned off on the Configuration tab. Uninstalling the plugin removes its options, user meta, log table and scheduled events.

== Screenshots ==

1. Setup tab with target sites.
2. Configuration tab with roles and meta keys.
3. Integrations tab with Secret Key setup.
4. Sync log.

== Changelog ==

= 1.0.2 - 2026-12-30 =
* Security: Sign-On account creation is now disabled by default and only assigns the site's local default role, never remote roles.
* Security: The `none` role now respects the administrator protection check before demoting a user.
* Added a Sign-On Account Creation setting on the Configuration tab.

= 1.0.1 - 2026-11-30 =
* Improve secure user synchronization and support HTTP profile/role sync while keeping password sync, sign-on and remote deletion HTTPS-only.
* Apply all locally enabled Sync Roles during synchronization.

= 1.0.0 - 2026-11-26 =
* Initial release.
* Requests are signed with HMAC-SHA256, bound to the HTTP method and route, and protected against replay.
* Sync requires an administrator-generated secret; there is no built-in fallback key.
* Remote requests cannot grant, demote or delete administrator accounts by default.
* Password sync, sign-on and user deletion require HTTPS. HTTP is supported for profile and role sync only.

== Upgrade Notice ==

= 1.0.2 =
Sign-On account creation is disabled by default and no longer copies remote roles. Review the new Sign-On Account Creation option before enabling it. Also hardens administrator role protection against the `none` role.

= 1.0.1 =
HTTP supports profile and role sync only. Use HTTPS for password sync, sign-on and remote user deletion.
