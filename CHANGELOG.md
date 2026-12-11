# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-12-11

### Added

- Settings page under Settings → Admin Utilities, using the WordPress
  Settings API with a sanitization callback that validates every field.
  All settings live in one option (`niss_admin_utilities_settings`) and
  are removed on uninstall.
- Eight features, every one off by default:
  - Disable comments site-wide (comments and pingbacks closed,
    Comments menu and admin-bar link hidden; nothing deleted).
  - Hide the admin bar for users without `manage_options`.
  - Duplicate post/page row action (nonce- and capability-checked;
    copy saved as a draft with terms and meta).
  - Login redirects by role, with unsafe URLs rejected on save.
  - Disable XML-RPC.
  - Limit post revisions to a chosen number (0–100).
  - Custom admin footer text (plain text only).
  - Heartbeat control: WordPress default, slowed interval
    (15–300 seconds), or disabled.
- Decision logic separated from WordPress wiring and unit tested
  without a WordPress install; PHPUnit tests and GitHub Actions CI
  for PHP 8.2 and 8.3.
- README, CONTRIBUTING, and SECURITY documents.
