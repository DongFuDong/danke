<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE benefit_templates MODIFY valid_from DATETIME NULL');
        DB::statement('ALTER TABLE benefit_templates MODIFY valid_until DATETIME NULL');
        DB::statement('ALTER TABLE member_benefits MODIFY valid_from DATETIME NULL');
        DB::statement('ALTER TABLE member_benefits MODIFY valid_until DATETIME NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE benefit_templates MODIFY valid_from TIMESTAMP NULL DEFAULT NULL');
        DB::statement('ALTER TABLE benefit_templates MODIFY valid_until TIMESTAMP NULL DEFAULT NULL');
        DB::statement('ALTER TABLE member_benefits MODIFY valid_from TIMESTAMP NULL DEFAULT NULL');
        DB::statement('ALTER TABLE member_benefits MODIFY valid_until TIMESTAMP NULL DEFAULT NULL');
    }
};
