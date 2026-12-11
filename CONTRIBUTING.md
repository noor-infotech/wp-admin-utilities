# Contributing

Thanks for your interest in NISS Admin Utilities.

## Ground rules

This plugin exists to be the small, honest alternative to bloated
all-in-one admin plugins. Contributions must keep it that way:

- **Every feature defaults to off.** Activating the plugin must never
  change a site until an admin opts in.
- **No tracking, no external calls, no upsells.** No analytics, no
  phone-home, no banners, no "pro" version.
- **Decision logic stays testable.** Put what a setting *means* in
  `includes/Settings.php` or `includes/Decisions.php` (no WordPress
  calls there) and keep `includes/Plugin.php` as thin hook wiring.
- **Every change to logic needs a test** with hand-computed expected
  values in `tests/`.
- **Escape all output, check capabilities and nonces** on anything
  that acts. Settings are sanitized in `Settings::sanitize()`; do not
  bypass it.
- **Clean uninstall stays clean.** If you add stored data, remove it
  in `uninstall.php`.

## Development setup

```bash
composer install
vendor/bin/phpunit
```

The tests cover the decision logic and run without a WordPress
install. Changes to hook wiring or the settings page should also be
checked manually on a real WordPress install before release — say in
your pull request what you checked.

## Pull requests

- Keep pull requests small and focused on one feature or fix.
- Follow the existing code style: `declare(strict_types=1)`,
  `NoorInfotech\AdminUtilities` namespace, docblocks that explain why.
- Update `CHANGELOG.md` under an "Unreleased" heading.
- New toggles need a README entry explaining what they do, what they
  do not do, and any side effects (for example, disabling Heartbeat
  also disables autosave).

## Reporting bugs

Open a GitHub issue with your WordPress and PHP versions, which
toggles were on, what you expected, and what happened. For security
issues, follow [SECURITY.md](SECURITY.md) instead.
