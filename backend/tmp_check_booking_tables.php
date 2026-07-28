<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
foreach (['booking_locks','reservations','reservation_slots'] as $table) {
    echo $table . '=' . (Illuminate\Support\Facades\Schema::hasTable($table) ? '1' : '0') . PHP_EOL;
}
