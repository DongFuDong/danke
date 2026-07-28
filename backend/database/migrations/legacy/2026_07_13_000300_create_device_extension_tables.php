<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_store_monitors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('sn', 64);
            $table->boolean('is_online')->default(false);
            $table->string('username', 64)->nullable();
            $table->string('password', 64)->nullable();
            $table->decimal('memory_percent', 10, 2)->default(0);
            $table->boolean('log_enabled')->default(false);
            $table->decimal('memory_warning_percent', 10, 2)->default(85);
            $table->timestamp('last_keepalive_at')->nullable();
            $table->timestamp('last_reboot_at')->nullable();
            $table->unsignedBigInteger('legacy_monitor_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('sn', 'uk_device_store_monitors_sn');
            $table->unique('legacy_monitor_id', 'uk_device_store_monitors_legacy');
        });

        Schema::create('device_access_controllers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('name', 128)->nullable();
            $table->string('device_no', 64)->nullable();
            $table->string('external_device_id', 128)->nullable();
            $table->string('token', 128)->nullable();
            $table->string('status', 32)->default('offline');
            $table->boolean('open_status')->default(false);
            $table->string('product_type', 32)->default('unknown');
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('last_alive_at')->nullable();
            $table->unsignedBigInteger('legacy_control_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_control_id', 'uk_device_access_controllers_legacy');
            $table->index(['store_id', 'status'], 'idx_device_access_controllers_store_status');
        });

        Schema::create('device_access_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('access_controller_id')->nullable();
            $table->string('message_id', 128)->nullable();
            $table->string('message_type', 64)->nullable();
            $table->string('person_identifier', 64)->nullable();
            $table->text('content')->nullable();
            $table->string('recognition_photo', 2000)->nullable();
            $table->string('action_code', 64)->nullable();
            $table->string('open_state', 32)->default('unknown');
            $table->unsignedBigInteger('legacy_log_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique('legacy_log_id', 'uk_device_access_logs_legacy');
            $table->index(['store_id', 'occurred_at'], 'idx_device_access_logs_store_time');
        });

        Schema::create('device_cupboards', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('name', 128)->nullable();
            $table->string('device_id', 128)->nullable();
            $table->unsignedInteger('channels_num')->default(0);
            $table->string('status', 32)->default('unknown');
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_online_at')->nullable();
            $table->timestamp('last_offline_at')->nullable();
            $table->unsignedBigInteger('legacy_device_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_device_id', 'uk_device_cupboards_legacy');
        });

        Schema::create('device_cupboard_doors', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cupboard_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedInteger('channel_no')->default(0);
            $table->string('name', 128)->nullable();
            $table->string('status', 32)->default('active');
            $table->boolean('io_status')->default(true);
            $table->boolean('lock_status')->default(false);
            $table->timestamp('io_updated_at')->nullable();
            $table->timestamp('lock_updated_at')->nullable();
            $table->unsignedBigInteger('legacy_door_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_door_id', 'uk_device_cupboard_doors_legacy');
        });

        Schema::create('device_face_bindings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('access_controller_id')->nullable();
            $table->string('message_id', 128)->nullable();
            $table->string('person_identifier', 64)->nullable();
            $table->string('person_name', 128)->nullable();
            $table->string('priority_level', 32)->default('normal');
            $table->boolean('is_blacklist')->default(false);
            $table->boolean('is_visit_prompt')->default(false);
            $table->boolean('is_admin')->default(false);
            $table->string('recognition_photo', 2000)->nullable();
            $table->string('remark', 255)->nullable();
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->unsignedBigInteger('legacy_face_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_face_id', 'uk_device_face_bindings_legacy');
        });

        Schema::create('device_aircon_resend_jobs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('device_name', 128)->nullable();
            $table->string('lock_no', 64)->nullable();
            $table->boolean('is_open')->default(false);
            $table->unsignedInteger('send_count')->default(0);
            $table->boolean('is_received')->default(false);
            $table->string('status', 32)->default('active');
            $table->string('comment', 255)->nullable();
            $table->unsignedBigInteger('legacy_job_id')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_job_id', 'uk_device_aircon_resend_jobs_legacy');
        });

        Schema::create('carport_capture_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('capture_type', 32)->default('order_finish');
            $table->string('image_url', 2000)->nullable();
            $table->unsignedBigInteger('send_log_id')->nullable();
            $table->unsignedBigInteger('receive_log_id')->nullable();
            $table->unsignedInteger('send_count')->default(0);
            $table->string('baidu_result', 64)->nullable();
            $table->string('baidu_score', 64)->nullable();
            $table->unsignedBigInteger('legacy_capture_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique('legacy_capture_id', 'uk_carport_capture_records_legacy');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carport_capture_records');
        Schema::dropIfExists('device_aircon_resend_jobs');
        Schema::dropIfExists('device_face_bindings');
        Schema::dropIfExists('device_cupboard_doors');
        Schema::dropIfExists('device_cupboards');
        Schema::dropIfExists('device_access_logs');
        Schema::dropIfExists('device_access_controllers');
        Schema::dropIfExists('device_store_monitors');
    }
};
