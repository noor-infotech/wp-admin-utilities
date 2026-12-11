<?php

declare(strict_types=1);

namespace NoorInfotech\AdminUtilities;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Decision logic for each feature.
 *
 * Pure functions of (settings + facts about the request) with no
 * WordPress calls, so every decision can be unit tested without a
 * WordPress install. The WordPress layer (Plugin) gathers the facts
 * (current user, roles, default values) and applies the decision
 * through hooks.
 */
final class Decisions
{
    /**
     * Role priority for login redirects when a user has several
     * roles: the most privileged configured role wins.
     */
    private const ROLE_PRIORITY = [
        'administrator',
        'editor',
        'author',
        'contributor',
        'subscriber',
    ];

    /**
     * Where should this user land after login?
     *
     * Returns the configured redirect for the user's
     * highest-priority role that has one, or the WordPress default
     * when no redirect is configured for any of their roles.
     *
     * @param string[]             $roles    The user's role slugs.
     * @param array<string, mixed> $settings Sanitized settings.
     */
    public static function loginRedirectTarget(array $roles, array $settings, string $default): string
    {
        $redirects = $settings['login_redirects'] ?? [];

        if (!is_array($redirects) || $roles === []) {
            return $default;
        }

        // Core roles in priority order first, then any custom roles
        // in the order the user holds them.
        $ordered = array_merge(
            array_intersect(self::ROLE_PRIORITY, $roles),
            array_diff($roles, self::ROLE_PRIORITY)
        );

        foreach ($ordered as $role) {
            $url = $redirects[$role] ?? '';

            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        return $default;
    }

    /**
     * How many revisions to keep, or null to leave WordPress
     * behaviour untouched (feature off).
     *
     * @param array<string, mixed> $settings Sanitized settings.
     */
    public static function revisionLimit(array $settings): ?int
    {
        if (($settings['limit_revisions'] ?? false) !== true) {
            return null;
        }

        return Settings::clampInt(
            $settings['revision_limit'] ?? null,
            Settings::REVISION_LIMIT_MIN,
            Settings::REVISION_LIMIT_MAX,
            Settings::REVISION_LIMIT_DEFAULT
        );
    }

    /**
     * Heartbeat decision.
     *
     * @param array<string, mixed> $settings Sanitized settings.
     * @return array{enabled: bool, interval: ?int} interval is null
     *         when WordPress should keep its own interval.
     */
    public static function heartbeat(array $settings): array
    {
        $mode = $settings['heartbeat_mode'] ?? 'default';

        if ($mode === 'disable') {
            return ['enabled' => false, 'interval' => null];
        }

        if ($mode === 'slow') {
            return [
                'enabled' => true,
                'interval' => Settings::clampInt(
                    $settings['heartbeat_interval'] ?? null,
                    Settings::HEARTBEAT_INTERVAL_MIN,
                    Settings::HEARTBEAT_INTERVAL_MAX,
                    Settings::HEARTBEAT_INTERVAL_DEFAULT
                ),
            ];
        }

        return ['enabled' => true, 'interval' => null];
    }

    /**
     * Admin footer text to show. Returns the custom text only when
     * the feature is on and the text is non-empty; otherwise the
     * WordPress default.
     *
     * @param array<string, mixed> $settings Sanitized settings.
     */
    public static function adminFooterText(array $settings, string $default): string
    {
        if (($settings['custom_admin_footer'] ?? false) !== true) {
            return $default;
        }

        $text = $settings['admin_footer_text'] ?? '';

        return is_string($text) && $text !== '' ? $text : $default;
    }

    /**
     * Should the admin bar be hidden for this user? Only when the
     * feature is on and the user is not an administrator (the
     * WordPress layer passes "can manage options" as $isAdmin).
     *
     * @param array<string, mixed> $settings Sanitized settings.
     */
    public static function shouldHideAdminBar(bool $isAdmin, array $settings): bool
    {
        return ($settings['hide_admin_bar_non_admins'] ?? false) === true && !$isAdmin;
    }

    /**
     * Is a boolean toggle feature switched on?
     *
     * @param array<string, mixed> $settings Sanitized settings.
     */
    public static function isEnabled(string $toggle, array $settings): bool
    {
        return in_array($toggle, Settings::TOGGLES, true)
            && ($settings[$toggle] ?? false) === true;
    }
}
