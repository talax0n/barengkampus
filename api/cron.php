<?php

use Illuminate\Contracts\Console\Kernel;

// Vercel Cron hits /api/cron.php daily; it runs the same command as `schedule:run` would.
if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer '.getenv('CRON_SECRET') || ! getenv('CRON_SECRET')) {
    http_response_code(401);
    exit('Unauthorized');
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$status = $app->make(Kernel::class)->call('rides:generate');
echo $app->make(Kernel::class)->output();
$app->terminate(); // flushes the live-version token so open pages see new rides
http_response_code($status === 0 ? 200 : 500);
