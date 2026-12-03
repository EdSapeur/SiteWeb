<?php

/**
 * Common bootstrap for the scripts in this directory — include it first,
 * then the full Laravel app (Eloquent, Mail, config, .env) is available.
 *
 * Not web-accessible: this directory lives outside public/, so it can only
 * be reached by something invoking the PHP file directly (a cron job via
 * PHP CLI), never by a browser.
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
