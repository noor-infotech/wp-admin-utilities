<?php

declare(strict_types=1);

namespace NoorInfotech\AdminUtilities\Tests;

use NoorInfotech\AdminUtilities\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    public function testDefaultsHaveEveryToggleOff(): void
    {
        $defaults = Settings::defaults();

        foreach (Settings::TOGGLES as $toggle) {
            self::assertFalse($defaults[$toggle], "Toggle {$toggle} must default to off");
        }
    }

    public function testDefaultsHeartbeatIsWordPressDefault(): void
    {
        self::assertSame('default', Settings::defaults()['heartbeat_mode']);
    }

    public function testDefaultsHaveNoLoginRedirects(): void
    {
        foreach (Settings::defaults()['login_redirects'] as $role => $url) {
            self::assertSame('', $url, "Role {$role} must have no redirect by default");
        }
    }

    public function testDefaultsFooterTextIsEmpty(): void
    {
        self::assertSame('', Settings::defaults()['admin_footer_text']);
    }

    public function testSanitizeNonArrayReturnsDefaults(): void
    {
        self::assertSame(Settings::defaults(), Settings::sanitize('nonsense'));
        self::assertSame(Settings::defaults(), Settings::sanitize(null));
    }

    public function testSanitizeEmptyArrayReturnsDefaults(): void
    {
        self::assertSame(Settings::defaults(), Settings::sanitize([]));
    }

    public function testSanitizeDropsUnknownKeys(): void
    {
        $clean = Settings::sanitize(['evil_key' => 'x', 'disable_comments' => '1']);

        self::assertArrayNotHasKey('evil_key', $clean);
        self::assertTrue($clean['disable_comments']);
    }

    public function testCheckboxOnValues(): void
    {
        foreach (['1', 'on', 'yes', 'true', 'ON', 1, true] as $value) {
            $clean = Settings::sanitize(['disable_xmlrpc' => $value]);
            self::assertTrue($clean['disable_xmlrpc'], var_export($value, true) . ' should be on');
        }
    }

    public function testCheckboxOffValues(): void
    {
        foreach (['0', '', 'off', 'no', 0, false, null, [], 2] as $value) {
            $clean = Settings::sanitize(['disable_xmlrpc' => $value]);
            self::assertFalse($clean['disable_xmlrpc'], var_export($value, true) . ' should be off');
        }
    }

    public function testRevisionLimitClampedToMaximum(): void
    {
        self::assertSame(100, Settings::sanitize(['revision_limit' => 500])['revision_limit']);
    }

    public function testRevisionLimitClampedToMinimum(): void
    {
        self::assertSame(0, Settings::sanitize(['revision_limit' => -3])['revision_limit']);
    }

    public function testRevisionLimitZeroIsKept(): void
    {
        self::assertSame(0, Settings::sanitize(['revision_limit' => '0'])['revision_limit']);
    }

    public function testRevisionLimitNonNumericFallsBackToDefault(): void
    {
        self::assertSame(5, Settings::sanitize(['revision_limit' => 'many'])['revision_limit']);
    }

    public function testHeartbeatModeWhitelist(): void
    {
        self::assertSame('disable', Settings::sanitize(['heartbeat_mode' => 'disable'])['heartbeat_mode']);
        self::assertSame('slow', Settings::sanitize(['heartbeat_mode' => 'slow'])['heartbeat_mode']);
        self::assertSame('default', Settings::sanitize(['heartbeat_mode' => 'explode'])['heartbeat_mode']);
        self::assertSame('default', Settings::sanitize(['heartbeat_mode' => 42])['heartbeat_mode']);
    }

    public function testHeartbeatIntervalClamped(): void
    {
        self::assertSame(15, Settings::sanitize(['heartbeat_interval' => 1])['heartbeat_interval']);
        self::assertSame(300, Settings::sanitize(['heartbeat_interval' => 9999])['heartbeat_interval']);
        self::assertSame(60, Settings::sanitize(['heartbeat_interval' => 'fast'])['heartbeat_interval']);
    }

    public function testFooterTextStripsTags(): void
    {
        $clean = Settings::sanitize(['admin_footer_text' => 'Built by <b>Agency</b> <script>alert(1)</script>']);

        self::assertSame('Built by Agency alert(1)', $clean['admin_footer_text']);
    }

    public function testFooterTextCollapsesWhitespace(): void
    {
        $clean = Settings::sanitize(['admin_footer_text' => "  Hello\n\n   world  "]);

        self::assertSame('Hello world', $clean['admin_footer_text']);
    }

    public function testFooterTextLengthCapped(): void
    {
        $clean = Settings::sanitize(['admin_footer_text' => str_repeat('a', 500)]);

        self::assertSame(200, strlen($clean['admin_footer_text']));
    }

    public function testFooterTextNonStringBecomesEmpty(): void
    {
        self::assertSame('', Settings::sanitize(['admin_footer_text' => ['x']])['admin_footer_text']);
    }

    public function testRedirectRelativePathKept(): void
    {
        $clean = Settings::sanitize(['login_redirects' => ['subscriber' => '/my-account/']]);

        self::assertSame('/my-account/', $clean['login_redirects']['subscriber']);
    }

    public function testRedirectAbsoluteHttpsKept(): void
    {
        $clean = Settings::sanitize(['login_redirects' => ['editor' => 'https://example.com/dashboard']]);

        self::assertSame('https://example.com/dashboard', $clean['login_redirects']['editor']);
    }

    public function testRedirectJavascriptUrlRejected(): void
    {
        $clean = Settings::sanitize(['login_redirects' => ['subscriber' => 'javascript:alert(1)']]);

        self::assertSame('', $clean['login_redirects']['subscriber']);
    }

    public function testRedirectProtocolRelativeRejected(): void
    {
        $clean = Settings::sanitize(['login_redirects' => ['subscriber' => '//evil.example/phish']]);

        self::assertSame('', $clean['login_redirects']['subscriber']);
    }

    public function testRedirectWithWhitespaceOrBackslashRejected(): void
    {
        $clean = Settings::sanitize(['login_redirects' => [
            'editor' => '/my account/',
            'author' => '\\evil',
        ]]);

        self::assertSame('', $clean['login_redirects']['editor']);
        self::assertSame('', $clean['login_redirects']['author']);
    }

    public function testRedirectInvalidRoleSlugDropped(): void
    {
        $clean = Settings::sanitize(['login_redirects' => ['Bad Role!' => '/x/']]);

        self::assertArrayNotHasKey('Bad Role!', $clean['login_redirects']);
    }

    public function testRedirectCustomRoleKept(): void
    {
        $clean = Settings::sanitize(['login_redirects' => ['shop_manager' => '/shop/']]);

        self::assertSame('/shop/', $clean['login_redirects']['shop_manager']);
    }

    public function testRedirectsAlwaysContainCoreRoles(): void
    {
        $clean = Settings::sanitize(['login_redirects' => 'not-an-array']);

        foreach (Settings::REDIRECT_ROLES as $role) {
            self::assertSame('', $clean['login_redirects'][$role]);
        }
    }

    public function testWithDefaultsMergesStoredValues(): void
    {
        $settings = Settings::withDefaults(['disable_comments' => true]);

        self::assertTrue($settings['disable_comments']);
        self::assertFalse($settings['disable_xmlrpc']);
        self::assertSame('default', $settings['heartbeat_mode']);
    }

    public function testWithDefaultsNonArrayReturnsDefaults(): void
    {
        self::assertSame(Settings::defaults(), Settings::withDefaults(false));
    }

    public function testWithDefaultsSanitizesStoredValues(): void
    {
        $settings = Settings::withDefaults(['revision_limit' => 10000, 'heartbeat_mode' => 'bogus']);

        self::assertSame(100, $settings['revision_limit']);
        self::assertSame('default', $settings['heartbeat_mode']);
    }
}
