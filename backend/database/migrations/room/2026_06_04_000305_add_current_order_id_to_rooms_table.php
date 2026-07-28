<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Intentionally left empty.
        // D1-01 room master data must not mix current order/runtime occupancy into rooms table.
    }

    public function down(): void
    {
        // Intentionally left empty.
    }
};
