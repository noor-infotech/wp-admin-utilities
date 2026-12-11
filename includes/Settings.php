<?php

declare(strict_types=1);

namespace NoorInfotech\AdminUtilities;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin settings: defaults and sanitization.
 *
 * Pure logic only — this class makes no WordPress calls, so it can be
 * unit tested without a WordPress install. The WordPress layer
 * (Plugin) registers these settings with the Settings API and passes
 * the raw submitted array through sanitize() as the sanitization
 * callback.
 *
 * Every feature is OFF by default: all toggles default to false, the
 * heartbeat mode defaults to "default" (WordPress behaviour), and all
 * login redirect URLs default to empty (no redirect). Installing and
 * activating the plugin changes nothing until an admin opts in.
 */
final class Settings
{
    public const OPTION_NAME = 'niss_admin_utilities_settings';

    /** Boolean toggles, all off by default. */
    public const TOGGLES = [
        'disable_comments',
        'hide_admin_bar_non_admins',
        'duplicate_post',
        'disable_xmlrpc',
        'limit_revisions',
        'custom_admin_footer',
    ];

    /** Roles shown on the settings page for login redirects. */
    public const REDIRECT_ROLES = [
        'administrator',
        'editor',
        'author',
        'contributor',
        'subscriber',
    ];

    public const HEARTBEAT_MODES = ['default', 'disable', 'slow'];

    public const REVISION_LIMIT_MIN = 0;
    public const REVISION_LIMIT_MAX = 100;
    public const REVISION_LIMIT_DEFAULT = 5;

    public const HEARTBEAT_INTERVAL_MIN = 15;
    public const HEARTBEAT_INTERVAL_MAX = 300;
    public const HEARTBEAT_INTERVAL_DEFAULT = 60;

    public const FOOTER_TEXT_MAX_LENGTH = 200;

    /**
     * Default settings. Every feature is off.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (self::TOGGLES as $toggle) {
            $defaults[$toggle] = false;
        }

        $defaults['revision_limit'] = self::REVISION_LIMIT_DEFAULT;
        $defaults['admin_footer_text'] = '';
        $defaults['heartbeat_mode'] = 'default';
        $defaults['heartbeat_interval'] = self::HEARTBEAT_INTERVAL_DEFAULT;
        $defaults['login_redirects'] = array_fill_keys(self::REDIRECT_ROLES, '');

        return $defaults;
    }

    /**
     * Merge stored settings over the defaults, so missing keys (for
     * example after an update adds a setting) fall back safely.
     *
     * @param mixed $stored Whatever get_option() returned.
     * @return array<string, mixed>
     */
    public static function withDefaults(mixed $stored): array
    {
        if (!is_array($stored)) {
            return self::defaults();
        }

        return self::sanitize(array_merge(self::defaults(), $stored));
    }

    /**
     * Sanitize raw input (typically the submitted settings form) into
     * a clean settings array containing only known keys.
     *
     * @param mixed $input Raw input; anything that is not an array
     *                     yields the defaults (everything off).
     * @return array<string, mixed>
     */
    public static function sanitize(mixed $input): array
    {
        $clean = self::defaults();

        if (!is_array($input)) {
            return $clean;
        }

        foreach (self::TOGGLES as $toggle) {
            $clean[$toggle] = self::toBool($input[$toggle] ?? false);
        }

        $clean['revision_limit'] = self::clampInt(
            $input['revision_limit'] ?? null,
            self::REVISION_LIMIT_MIN,
            self::REVISION_LIMIT_MAX,
            self::REVISION_LIMIT_DEFAULT
        );

        $clean['admin_footer_text'] = self::sanitizeFooterText($input['admin_footer_text'] ?? '');

        $mode = $input['heartbeat_mode'] ?? 'default';
        $clean['heartbeat_mode'] = is_string($mode) && in_array($mode, self::HEARTBEAT_MODES, true)
            ? $mode
            : 'default';

        $clean['heartbeat_interval'] = self::clampInt(
            $input['heartbeat_interval'] ?? null,
            self::HEARTBEAT_INTERVAL_MIN,
            self::HEARTBEAT_INTERVAL_MAX,
            self::HEARTBEAT_INTERVAL_DEFAULT
        );

        $clean['login_redirects'] = self::sanitizeRedirects($input['login_redirects'] ?? []);

        return $clean;
    }

    /**
     * Coerce a submitted checkbox value to a boolean. Only explicit
     * truthy values count; anything else is off.
     */
    public static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'on', 'yes', 'true'], true);
        }

        return false;
    }

    /**
     * Clamp a numeric value into a range. Non-numeric input falls
     * back to the supplied default.
     */
    public static function clampInt(mixed $value, int $min, int $max, int $default): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if (!is_numeric($value)) {
            return $default;
        }

        return max($min, min($max, (int) $value));
    }

    /**
     * Footer text is plain text only: tags stripped, whitespace
     * collapsed to single spaces, length capped.
     */
    public static function sanitizeFooterText(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $text = strip_tags($value);
        $text = preg_replace('/\s+/', ' ', $text) ?? '';
        $text = trim($text);

        if (function_exists('mb_substr')) {
            $text = mb_substr($text, 0, self::FOOTER_TEXT_MAX_LENGTH);
        } else {
            $text = substr($text, 0, self::FOOTER_TEXT_MAX_LENGTH);
        }

        return trim($text);
    }

    /**
     * Sanitize the role => redirect URL map. Only valid role slugs
     * and safe URLs survive; invalid entries become empty strings
     * (no redirect for that role). The five core roles are always
     * present in the result.
     *
     * @return array<string, string>
     */
    public static function sanitizeRedirects(mixed $input): array
    {
        $clean = array_fill_keys(self::REDIRECT_ROLES, '');

        if (!is_array($input)) {
            return $clean;
        }

        foreach ($input as $role => $url) {
            if (!is_string($role) || preg_match('/^[a-z0-9_-]+$/', $role) !== 1) {
                continue;
            }

            $clean[$role] = self::sanitizeRedirectUrl($url);
        }

        return $clean;
    }

    /**
     * A redirect URL is either empty (no redirect), a site-relative
     * path starting with a single slash, or an absolute http/https
     * URL. Anything else — javascript: URLs, protocol-relative
     * //host URLs, values with whitespace or backslashes — is
     * rejected and becomes empty.
     */
    public static function sanitizeRedirectUrl(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $url = trim($value);

        if ($url === '') {
            return '';
        }

        if (preg_match('/[\s\\\\\x00-\x1F\x7F]/', $url) === 1) {
            return '';
        }

        if (str_starts_with($url, '/')) {
            // Protocol-relative URLs (//example.com) are not allowed.
            return str_starts_with($url, '//') ? '' : $url;
        }

        $parts = parse_url($url);

        if (
            $parts === false
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || $parts['host'] === ''
        ) {
            return '';
        }

        return $url;
    }
}
