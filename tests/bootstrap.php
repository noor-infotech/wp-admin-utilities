<?php

declare(strict_types=1);

// The plugin classes guard against direct access with an ABSPATH
// check. In tests there is no WordPress, so define the constant the
// way WordPress would, then load the classes. The logic classes
// (Settings, Decisions) make no WordPress calls, so no WordPress
// function stubs are needed.
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

$autoload = dirname(__DIR__) . '/vendor/autoload.php';

if (file_exists($autoload)) {
    require_once $autoload;
} else {
    require_once dirname(__DIR__) . '/includes/Settings.php';
    require_once dirname(__DIR__) . '/includes/Decisions.php';
}
