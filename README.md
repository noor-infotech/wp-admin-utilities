# NISS Admin Utilities

A small WordPress plugin with the admin tweaks site owners keep installing five tiny plugins — or pasting random snippets — for. One settings page, eight switches, and a promise:

- **Every toggle is off by default.** Installing and activating the plugin changes nothing until you switch something on.
- **No tracking.** The plugin collects nothing and sends nothing anywhere.
- **No external calls.** It only ever talks to the site it is installed on.
- **No upsell banners, no "pro" version.** What you see is the whole plugin.
- **Clean uninstall.** Deleting the plugin removes its one settings option and leaves nothing behind.

<!-- Screenshots: add a screenshot of the Settings > Admin Utilities page here once the plugin has been checked on a real WordPress install. No screenshot files are included in this repository yet. -->

## Features

Each feature is a switch on **Settings → Admin Utilities**. All default to off.

1. **Disable comments** — closes comments and pingbacks site-wide, hides the Comments menu and the admin-bar comments link. Existing comments are not deleted; turn the switch off and they come back.
2. **Hide admin bar for non-admins** — users without the `manage_options` capability don't see the admin bar on the front end. Administrators always keep it.
3. **Duplicate post/page** — adds a "Duplicate" action to the posts and pages list. The copy is saved as a draft titled "… (copy)", with taxonomy terms and post meta copied (edit locks excluded). The action is nonce- and capability-checked.
4. **Login redirects by role** — choose where each role (administrator, editor, author, contributor, subscriber) lands after login: a path on your site such as `/my-account/`, or a full `http`/`https` URL. Leave a role empty for the WordPress default. Users with several roles follow the most privileged role that has a redirect. Unsafe values (`javascript:` URLs, protocol-relative `//host` URLs) are rejected when settings are saved.
5. **Disable XML-RPC** — turns off the XML-RPC endpoint, a common brute-force target. Note: some mobile apps and Jetpack features need XML-RPC; leave this off if you use them.
6. **Limit post revisions** — keep at most N revisions per post (0 keeps none, maximum 100). A `WP_POST_REVISIONS` constant in `wp-config.php` overrides this setting, as it does for any plugin.
7. **Custom admin footer** — replace "Thank you for creating with WordPress" with your own plain text, e.g. your agency name. Plain text only; tags are stripped when saved.
8. **Heartbeat control** — leave WordPress Heartbeat at its default, slow it down (15–300 second interval), or disable it to cut background `admin-ajax` load. Note: disabling Heartbeat also disables editor autosave and post-locking notices.

## Requirements

- WordPress 6.0 or newer
- PHP 8.0 or newer

The plugin has no dependencies and does not need Composer to run on a WordPress site. Composer is only used for development and CI.

## Installation

**From a release zip:** download the zip from the [releases page](https://github.com/noor-infotech/wp-admin-utilities/releases), then in WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip, install, and activate.

**Manually:** copy the `wp-admin-utilities` folder into `wp-content/plugins/`, then activate **NISS Admin Utilities** under **Plugins**.

Then go to **Settings → Admin Utilities** and switch on only what you need.

## What this plugin does not do

- No SVG uploads. It sounds harmless but is a real security hole if sanitisation is done badly; it needs its own careful pass and may come in a later version.
- No SEO, caching, or page-builder features — those are other plugins' jobs.
- No settings export/import, no multisite network settings page (activate per site).
- It never deletes your content. Disabling comments hides them; it does not remove them.

## Roadmap

- **v0.1.0** — this release: the eight toggles above.
- **Later, if there is demand** — SVG uploads with proper sanitisation, more toggles that fit the same "off by default, no bloat" rule, and possibly a WordPress.org plugin directory submission.
- **v1.0.0** — once the plugin has been used on real sites and any rough edges are fixed.

## Development

The decision logic (settings sanitization, login-redirect/revision/heartbeat/footer/admin-bar decisions) lives in `includes/Settings.php` and `includes/Decisions.php` and makes no WordPress calls, so it is unit tested without a WordPress install. `includes/Plugin.php` is the thin WordPress wiring layer.

```bash
composer install
vendor/bin/phpunit
```

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request. In particular: every new feature must default to off, add no tracking or external calls, and come with tests for its decision logic.

## Security

If you find a security issue, please read [SECURITY.md](SECURITY.md) and report it privately instead of opening a public issue.

## Licence

GPL-2.0-or-later — see [LICENSE](LICENSE). WordPress plugins must be GPL-compatible, so unlike our MIT-licensed PHP libraries, this one is GPL.

## Support

- Email: info@noorinfotech.co.in
- Website: https://noorinfotech.co.in
