<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$tables = ['migrations','stores','franchisees','store_profiles','devices'];
foreach ($tables as $table) {
    echo $table . ': ' . (Schema::hasTable($table) ? 'exists' : 'missing') . PHP_EOL;
}
if (Schema::hasTable('migrations')) {
    foreach (DB::table('migrations')->where('migration', 'like', '%franchisee%')->orWhere('migration', 'like', '%store_profiles%')->orderBy('id')->get(['id','migration','batch']) as $row) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
}
