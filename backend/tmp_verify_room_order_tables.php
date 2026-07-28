<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo 'rooms count=' . DB::table('rooms')->count() . PHP_EOL;
foreach (DB::table('rooms')->select('id','store_id','room_type_id','name','code','status','enabled_flag')->orderBy('store_id')->orderBy('id')->get() as $row) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo 'room_types count=' . DB::table('room_types')->count() . PHP_EOL;
foreach (DB::table('room_types')->select('id','store_id','name','business_type')->orderBy('store_id')->orderBy('id')->get() as $row) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo 'orders table exists=' . (Schema::hasTable('orders') ? '1' : '0') . PHP_EOL;
if (Schema::hasTable('orders')) {
    echo 'orders count=' . DB::table('orders')->count() . PHP_EOL;
}
