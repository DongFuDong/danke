<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$service = $app->make(App\Modules\Booking\Application\Services\BookingLockService::class);
$result = $service->release([
    'lock_no' => 'BL-9AC2R55FDSCC',
    'force_release' => true,
    'release_reason' => 'admin_override',
    'released_at' => date('Y-m-d H:i:s'),
]);
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
