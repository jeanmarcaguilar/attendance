<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

foreach (['views', 'cache', 'sessions', 'logs'] as $d) {
    @mkdir('/tmp/storage/framework/'.$d, 0777, true);
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

$app->handleRequest(Request::capture());
