<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

foreach (DB::select('SHOW COLUMNS FROM stores') as $row) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo "--- store_profiles ---" . PHP_EOL;
foreach (DB::select('SHOW COLUMNS FROM store_profiles') as $row) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo "--- devices ---" . PHP_EOL;
foreach (DB::select('SHOW COLUMNS FROM devices') as $row) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
