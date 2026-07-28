<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

foreach (['franchisees','store_profiles'] as $table) {
    echo $table . ' count=' . DB::table($table)->count() . PHP_EOL;
    foreach (DB::table($table)->orderBy('id')->limit(10)->get() as $row) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
}
