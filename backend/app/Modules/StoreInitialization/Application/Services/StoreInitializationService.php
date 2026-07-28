<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Application\Services;

use App\Modules\StoreInitialization\Domain\Entities\InitializationJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreInitializationService
{
    public function __construct(
        private readonly StoreTemplateService $storeTemplateService,
        private readonly InitializationPreviewService $initializationPreviewService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createJob(array $payload): array
    {
        $template = $this->storeTemplateService->legacyDefaultTemplate();
        $preview = $this->initializationPreviewService->buildPreview($template, $payload);
        $now = now();
        $failureReason = $this->validatePayload($payload);
        $status = $failureReason === null ? 'completed' : 'failed';
        $currentStep = $failureReason === null ? 'preview_confirmed' : 'payload_validation_failed';
        $snapshot = $this->storeTemplateService->snapshot($template);
        $resultSummary = [
            'store_count' => count($preview->stores),
            'room_type_count' => count($template->roomTemplates),
            'room_count' => count($preview->rooms),
            'device_template_count' => count($template->deviceTemplates),
            'device_count' => count($preview->devices),
            'price_rule_count' => count($preview->prices),
        ];
        $jobNo = 'INIT-' . $now->format('YmdHis') . '-' . random_int(1000, 9999);

        $jobId = DB::transaction(function () use (
            $template,
            $payload,
            $snapshot,
            $resultSummary,
            $failureReason,
            $status,
            $currentStep,
            $jobNo,
            $now,
        ): int {
            $jobId = (int) DB::table('store_initialization_jobs')->insertGetId([
                'store_template_id' => $template->id,
                'job_no' => $jobNo,
                'status' => $status,
                'attempt_count' => 1,
                'current_step' => $currentStep,
                'request_payload' => $this->encodeJson($payload),
                'template_snapshot' => $this->encodeJson($snapshot),
                'result_summary' => $this->encodeJson($resultSummary),
                'failure_reason' => $failureReason,
                'started_at' => $now,
                'finished_at' => $now,
                'meta' => $this->encodeJson([
                    'retry_supported' => true,
                    'first_version_mode' => 'template_preview_only',
                    'template_changes_do_not_backfill_existing_stores' => true,
                ]),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);

            $this->insertLog($jobId, 1, 'template_snapshot_created', 'success', '已生成初始化模板快照。', [
                'template_id' => $template->id,
            ], $now);
            $this->insertLog(
                $jobId,
                1,
                'payload_validation',
                $failureReason === null ? 'success' : 'failed',
                $failureReason ?? '初始化参数校验通过。',
                ['required_fields' => ['store_name', 'franchisee_id']],
                $now,
            );
            $this->insertLog(
                $jobId,
                1,
                'initialization_plan_created',
                $failureReason === null ? 'success' : 'skipped',
                $failureReason === null ? '已生成房型、房间、价格和设备初始化计划。' : '参数校验失败，未生成可执行初始化计划。',
                $resultSummary,
                $now,
            );

            return $jobId;
        });

        $job = new InitializationJob(
            id: $jobId,
            storeTemplateId: $template->id,
            jobNo: $jobNo,
            status: $status,
            attemptCount: 1,
            currentStep: $currentStep,
            requestPayload: $payload,
            templateSnapshot: $snapshot,
            resultSummary: $resultSummary,
            failureReason: $failureReason,
            startedAt: $now->toDateTimeImmutable(),
            finishedAt: $now->toDateTimeImmutable(),
            meta: [
                'retry_supported' => true,
                'first_version_mode' => 'template_preview_only',
                'template_changes_do_not_backfill_existing_stores' => true,
            ],
        );

        return [
            'module' => 'StoreInitialization',
            'status' => $status,
            'job' => $this->serializeJob($job),
            'logs' => $this->logs($jobId)['items'],
            'message' => $failureReason === null ? '门店初始化任务已生成。' : '门店初始化任务参数校验失败。',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function retryJob(int $jobId): array
    {
        $record = $this->findJob($jobId);
        $payload = $this->decodeJson($record['request_payload']) ?? [];
        $payload = is_array($payload) ? $payload : [];
        $attemptNumber = ((int) $record['attempt_count']) + 1;
        $failureReason = $this->validatePayload($payload);
        $status = $failureReason === null ? 'completed' : 'failed';
        $currentStep = $failureReason === null ? 'preview_confirmed' : 'payload_validation_failed';
        $now = now();

        DB::transaction(function () use ($jobId, $attemptNumber, $failureReason, $status, $currentStep, $record, $now): void {
            DB::table('store_initialization_jobs')
                ->where('id', $jobId)
                ->whereNull('deleted_at')
                ->update([
                    'status' => $status,
                    'attempt_count' => $attemptNumber,
                    'current_step' => $currentStep,
                    'failure_reason' => $failureReason,
                    'started_at' => $now,
                    'finished_at' => $now,
                    'updated_at' => $now,
                ]);

            $this->insertLog($jobId, $attemptNumber, 'retry_requested', 'success', '已触发门店初始化任务重试。', [
                'previous_status' => $record['status'] ?? null,
            ], $now);
            $this->insertLog(
                $jobId,
                $attemptNumber,
                'payload_validation',
                $failureReason === null ? 'success' : 'failed',
                $failureReason ?? '重试参数校验通过。',
                null,
                $now,
            );
        });

        return [
            'module' => 'StoreInitialization',
            'status' => $status,
            'job' => $this->serializeJobRecord($this->findJob($jobId)),
            'action' => 'retry',
            'logs' => $this->logs($jobId)['items'],
            'message' => $failureReason === null ? '门店初始化任务重试完成。' : '门店初始化任务重试仍未通过校验。',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function logs(int $jobId): array
    {
        $this->findJob($jobId);

        $items = DB::table('store_initialization_job_logs')
            ->where('store_initialization_job_id', $jobId)
            ->orderBy('id')
            ->get()
            ->map(fn ($record): array => [
                'id' => (int) $record->id,
                'job_id' => (int) $record->store_initialization_job_id,
                'attempt_number' => (int) $record->attempt_number,
                'step' => (string) $record->step,
                'status' => (string) $record->status,
                'message' => $record->message,
                'context' => $this->decodeJson($record->context),
                'occurred_at' => $record->occurred_at,
            ])
            ->values()
            ->all();

        return [
            'module' => 'StoreInitialization',
            'status' => 'ready',
            'job_id' => $jobId,
            'items' => $items,
            'message' => '门店初始化任务日志已读取。',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function findJob(int $jobId): array
    {
        $record = DB::table('store_initialization_jobs')
            ->where('id', $jobId)
            ->whereNull('deleted_at')
            ->first();

        if ($record === null) {
            abort(404, '门店初始化任务不存在。');
        }

        return (array) $record;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeJobRecord(array $record): array
    {
        return [
            'id' => (int) $record['id'],
            'store_template_id' => $record['store_template_id'] !== null ? (int) $record['store_template_id'] : null,
            'job_no' => (string) $record['job_no'],
            'status' => (string) $record['status'],
            'attempt_count' => (int) $record['attempt_count'],
            'current_step' => (string) $record['current_step'],
            'request_payload' => $this->decodeJson($record['request_payload']),
            'template_snapshot' => $this->decodeJson($record['template_snapshot']),
            'result_summary' => $this->decodeJson($record['result_summary']),
            'failure_reason' => $record['failure_reason'],
            'started_at' => $record['started_at'],
            'finished_at' => $record['finished_at'],
            'meta' => $this->decodeJson($record['meta']),
        ];
    }

    /**
     * @param array<string, mixed>|null $context
     */
    private function insertLog(
        int $jobId,
        int $attemptNumber,
        string $step,
        string $status,
        string $message,
        ?array $context,
        mixed $occurredAt,
    ): void {
        DB::table('store_initialization_job_logs')->insert([
            'store_initialization_job_id' => $jobId,
            'attempt_number' => $attemptNumber,
            'step' => $step,
            'status' => $status,
            'message' => $message,
            'context' => $this->encodeJson($context),
            'occurred_at' => $occurredAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function validatePayload(array $payload): ?string
    {
        if (! Schema::hasTable('store_initialization_jobs') || ! Schema::hasTable('store_initialization_job_logs')) {
            return '门店初始化任务表尚未迁移。';
        }

        if (trim((string) ($payload['store_name'] ?? '')) === '') {
            return '缺少门店名称，无法生成初始化任务。';
        }

        if (! isset($payload['franchisee_id']) || (int) $payload['franchisee_id'] <= 0) {
            return '缺少加盟商 ID，无法绑定初始化门店主体。';
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeJob(InitializationJob $job): array
    {
        return [
            'id' => $job->id,
            'store_template_id' => $job->storeTemplateId,
            'job_no' => $job->jobNo,
            'status' => $job->status,
            'attempt_count' => $job->attemptCount,
            'current_step' => $job->currentStep,
            'request_payload' => $job->requestPayload,
            'template_snapshot' => $job->templateSnapshot,
            'result_summary' => $job->resultSummary,
            'failure_reason' => $job->failureReason,
            'started_at' => $job->startedAt?->format(DATE_ATOM),
            'finished_at' => $job->finishedAt?->format(DATE_ATOM),
            'meta' => $job->meta,
        ];
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }
}
