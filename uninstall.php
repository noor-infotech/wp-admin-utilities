<?php

declare(strict_types=1);

// Only run when WordPress itself uninstalls the plugin.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Clean uninstall: remove the one settings option and nothing else.
// The plugin creates no tables, files, or other options.
delete_option('niss_admin_utilities_settings');
