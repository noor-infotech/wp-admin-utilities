<?php
/**
 * Plugin Name:       NISS Admin Utilities
 * Plugin URI:        https://github.com/noor-infotech/wp-admin-utilities
 * Description:       Small WordPress admin tweaks — disable comments, hide the admin bar for non-admins, duplicate posts, login redirects by role, disable XML-RPC, limit revisions, custom admin footer, heartbeat control. Every toggle is off by default. No tracking, no external calls, no upsells.
 * Version:           0.1.0
 * Author:            Noor Infotech & Software Solutions
 * Author URI:        https://noorinfotech.co.in
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       niss-admin-utilities
 * Requires at least: 6.0
 * Requires PHP:      8.0
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// Load classes directly — the plugin must run on a WordPress site
// without Composer. Composer is only used for development and CI.
require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Decisions.php';
require_once __DIR__ . '/includes/Plugin.php';

add_action('plugins_loaded', static function (): void {
    (new NoorInfotech\AdminUtilities\Plugin())->register();
});
