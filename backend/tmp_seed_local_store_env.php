<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$now = now();

Illuminate\Support\Facades\DB::table('franchisees')->updateOrInsert(
    ['id' => 100],
    [
        'legacy_com_id' => 100,
        'name' => 'Local Franchisee 100',
        'status' => 'active',
        'contact_name' => 'Local Owner 100',
        'contact_mobile' => '13631756618',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ],
);

Illuminate\Support\Facades\DB::table('franchisees')->updateOrInsert(
    ['id' => 200],
    [
        'legacy_com_id' => 200,
        'name' => 'Local Franchisee 200',
        'status' => 'active',
        'contact_name' => 'Local Owner 200',
        'contact_mobile' => '13631756619',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ],
);

Illuminate\Support\Facades\DB::table('store_profiles')->updateOrInsert(
    ['store_id' => 1],
    [
        'display_name' => 'Store One',
        'short_name' => 'Store One',
        'service_phone' => '13631756618',
        'province' => '广东省',
        'city' => '深圳市',
        'district' => '南山区',
        'address_line' => '本地联调门店 1',
        'description' => '本地联调测试门店 Store One',
        'notice' => '本地联调环境使用',
        'meta' => json_encode(['source' => 'local-e2e-seed'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ],
);

Illuminate\Support\Facades\DB::table('store_profiles')->updateOrInsert(
    ['store_id' => 2],
    [
        'display_name' => 'Store Two',
        'short_name' => 'Store Two',
        'service_phone' => '13631756619',
        'province' => '广东省',
        'city' => '东莞市',
        'district' => '黄江镇',
        'address_line' => '本地联调门店 2',
        'description' => '本地联调测试门店 Store Two',
        'notice' => '本地联调环境使用',
        'meta' => json_encode(['source' => 'local-e2e-seed'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ],
);

echo "seeded\n";
