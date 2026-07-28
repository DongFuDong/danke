<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo 'APP_ENV=' . config('app.env') . PHP_EOL;
echo 'DB_CONNECTION=' . config('database.default') . PHP_EOL;
echo 'DB_DATABASE=' . config('database.connections.' . config('database.default') . '.database') . PHP_EOL;
echo 'ORDERS_TABLE=' . (Illuminate\Support\Facades\Schema::hasTable('orders') ? '1' : '0') . PHP_EOL;
