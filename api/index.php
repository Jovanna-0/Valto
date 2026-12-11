<?php

    // Ensure /tmp/views exists for compiled Blade views on Vercel's read-only filesystem.
    if (! is_dir('/tmp/views')) {
        mkdir('/tmp/views', 0755, true);
    }

    // Forward Vercel serverless requests to Laravel's standard entry point.
    require __DIR__.'/../public/index.php';

