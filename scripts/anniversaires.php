<?php

require __DIR__.'/_bootstrap.php';

use Illuminate\Support\Facades\Artisan;

Artisan::call('birthdays:send');

echo Artisan::output();
