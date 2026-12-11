<?php

// Never print PHP notices/deprecations into HTTP output before Laravel sends session/CSRF cookies.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', '0');

// Ensure /tmp/views exists for compiled Blade views on Vercel's read-only filesystem.
if (! is_dir('/tmp/views')) {
    mkdir('/tmp/views', 0755, true);
}

// Forward Vercel serverless requests to Laravel's standard entry point.
require __DIR__.'/../public/index.php';
