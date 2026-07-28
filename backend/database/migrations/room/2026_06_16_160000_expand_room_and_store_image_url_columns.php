<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE room_images MODIFY image_url TEXT NOT NULL');
        DB::statement('ALTER TABLE store_images MODIFY image_url TEXT NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE room_images MODIFY image_url VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE store_images MODIFY image_url VARCHAR(255) NOT NULL');
    }
};
