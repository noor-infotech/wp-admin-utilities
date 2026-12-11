<?php

declare(strict_types=1);

namespace NoorInfotech\AdminUtilities\Tests;

use NoorInfotech\AdminUtilities\Decisions;
use NoorInfotech\AdminUtilities\Settings;
use PHPUnit\Framework\TestCase;

final class DecisionsTest extends TestCase
{
    /** @param array<string, mixed> $overrides */
    private function settings(array $overrides = []): array
    {
        return Settings::sanitize(array_merge(Settings::defaults(), $overrides));
    }

    public function testLoginRedirectUsesConfiguredRoleUrl(): void
    {
        $settings = $this->settings(['login_redirects' => ['subscriber' => '/my-account/']]);

        self::assertSame(
            '/my-account/',
            Decisions::loginRedirectTarget(['subscriber'], $settings, '/wp-admin/')
        );
    }

    public function testLoginRedirectFallsBackToDefaultWhenNotConfigured(): void
    {
        self::assertSame(
            '/wp-admin/',
            Decisions::loginRedirectTarget(['subscriber'], $this->settings(), '/wp-admin/')
        );
    }

    public function testLoginRedirectFallsBackWhenUserHasNoRoles(): void
    {
        $settings = $this->settings(['login_redirects' => ['subscriber' => '/my-account/']]);

        self::assertSame('/wp-admin/', Decisions::loginRedirectTarget([], $settings, '/wp-admin/'));
    }

    public function testLoginRedirectMostPrivilegedRoleWins(): void
    {
        $settings = $this->settings(['login_redirects' => [
            'administrator' => '/admin-home/',
            'subscriber' => '/my-account/',
        ]]);

        self::assertSame(
            '/admin-home/',
            Decisions::loginRedirectTarget(['subscriber', 'administrator'], $settings, '/wp-admin/')
        );
    }

    public function testLoginRedirectSkipsUnconfiguredHigherRole(): void
    {
        $settings = $this->settings(['login_redirects' => ['subscriber' => '/my-account/']]);

        self::assertSame(
            '/my-account/',
            Decisions::loginRedirectTarget(['editor', 'subscriber'], $settings, '/wp-admin/')
        );
    }

    public function testLoginRedirectCustomRole(): void
    {
        $settings = $this->settings(['login_redirects' => ['shop_manager' => '/shop/']]);

        self::assertSame(
            '/shop/',
            Decisions::loginRedirectTarget(['shop_manager'], $settings, '/wp-admin/')
        );
    }

    public function testRevisionLimitOffReturnsNull(): void
    {
        self::assertNull(Decisions::revisionLimit($this->settings()));
        self::assertNull(Decisions::revisionLimit($this->settings(['revision_limit' => 3])));
    }

    public function testRevisionLimitOnReturnsChosenNumber(): void
    {
        $settings = $this->settings(['limit_revisions' => true, 'revision_limit' => 3]);

        self::assertSame(3, Decisions::revisionLimit($settings));
    }

    public function testRevisionLimitZeroMeansKeepNone(): void
    {
        $settings = $this->settings(['limit_revisions' => true, 'revision_limit' => 0]);

        self::assertSame(0, Decisions::revisionLimit($settings));
    }

    public function testHeartbeatDefaultLeavesWordPressAlone(): void
    {
        self::assertSame(
            ['enabled' => true, 'interval' => null],
            Decisions::heartbeat($this->settings())
        );
    }

    public function testHeartbeatDisable(): void
    {
        $settings = $this->settings(['heartbeat_mode' => 'disable']);

        self::assertSame(['enabled' => false, 'interval' => null], Decisions::heartbeat($settings));
    }

    public function testHeartbeatSlowUsesChosenInterval(): void
    {
        $settings = $this->settings(['heartbeat_mode' => 'slow', 'heartbeat_interval' => 120]);

        self::assertSame(['enabled' => true, 'interval' => 120], Decisions::heartbeat($settings));
    }

    public function testHeartbeatSlowIntervalClamped(): void
    {
        $settings = $this->settings(['heartbeat_mode' => 'slow', 'heartbeat_interval' => 5]);

        self::assertSame(['enabled' => true, 'interval' => 15], Decisions::heartbeat($settings));
    }

    public function testFooterTextOffReturnsDefault(): void
    {
        $settings = $this->settings(['admin_footer_text' => 'Built by Agency']);

        self::assertSame('Thank you', Decisions::adminFooterText($settings, 'Thank you'));
    }

    public function testFooterTextOnReturnsCustomText(): void
    {
        $settings = $this->settings([
            'custom_admin_footer' => true,
            'admin_footer_text' => 'Built by Agency',
        ]);

        self::assertSame('Built by Agency', Decisions::adminFooterText($settings, 'Thank you'));
    }

    public function testFooterTextOnButEmptyReturnsDefault(): void
    {
        $settings = $this->settings(['custom_admin_footer' => true, 'admin_footer_text' => '']);

        self::assertSame('Thank you', Decisions::adminFooterText($settings, 'Thank you'));
    }

    public function testAdminBarHiddenForNonAdminWhenEnabled(): void
    {
        $settings = $this->settings(['hide_admin_bar_non_admins' => true]);

        self::assertTrue(Decisions::shouldHideAdminBar(false, $settings));
    }

    public function testAdminBarNeverHiddenForAdmins(): void
    {
        $settings = $this->settings(['hide_admin_bar_non_admins' => true]);

        self::assertFalse(Decisions::shouldHideAdminBar(true, $settings));
    }

    public function testAdminBarShownWhenFeatureOff(): void
    {
        self::assertFalse(Decisions::shouldHideAdminBar(false, $this->settings()));
    }

    public function testIsEnabled(): void
    {
        $settings = $this->settings(['disable_comments' => true]);

        self::assertTrue(Decisions::isEnabled('disable_comments', $settings));
        self::assertFalse(Decisions::isEnabled('disable_xmlrpc', $settings));
        self::assertFalse(Decisions::isEnabled('not_a_toggle', $settings));
    }
}
