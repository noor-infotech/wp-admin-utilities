# Security Policy

## Reporting a vulnerability

If you find a security issue in NISS Admin Utilities, please report
it privately by email to **info@noorinfotech.co.in** instead of
opening a public issue. Include the plugin version, your WordPress
and PHP versions, which toggles were enabled, and steps to reproduce.

We will acknowledge your report, investigate, and release a fix
before any public disclosure. Please give us a reasonable window to
ship the fix first.

## Supported versions

Only the latest release is supported with security fixes. Please
update to the newest version before reporting an issue.

## Design notes

- The plugin makes no external calls and collects no data.
- Settings can only be changed by users with the `manage_options`
  capability, through the WordPress Settings API (nonce-checked),
  and every field is sanitized on save.
- The duplicate-post action checks a nonce and the `edit_post`
  capability for the specific post before copying anything.
- Login redirect URLs are validated on save; `javascript:` and
  protocol-relative URLs are rejected.
