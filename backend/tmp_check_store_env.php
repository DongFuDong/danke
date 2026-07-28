<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$tables = ['stores','franchisees','store_profiles','devices'];
foreach ($tables as $table) {
    echo $table . ' exists=' . (Schema::hasTable($table) ? '1' : '0');
    if (Schema::hasTable($table)) {
        echo ' count=' . DB::table($table)->count();
    }
    echo PHP_EOL;
}

echo 'stores rows:' . PHP_EOL;
foreach (DB::table('stores')->select('id','name','franchisee_id','status','open_status')->orderBy('id')->get() as $row) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

if (Schema::hasTable('franchisees')) {
    echo 'franchisees rows:' . PHP_EOL;
    foreach (DB::table('franchisees')->select('*')->orderBy('id')->limit(10)->get() as $row) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
}

if (Schema::hasTable('store_profiles')) {
    echo 'store_profiles rows:' . PHP_EOL;
    foreach (DB::table('store_profiles')->select('store_id','display_name','city')->orderBy('store_id')->limit(10)->get() as $row) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
}
