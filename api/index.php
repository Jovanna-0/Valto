<?php

// hide deprecation notices so session cookies work
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', '0');

// create /tmp/views for compiled blade templates on vercel
if (! is_dir('/tmp/views')) {
    mkdir('/tmp/views', 0755, true);
}

// pass request to laravel
require __DIR__.'/../public/index.php';
