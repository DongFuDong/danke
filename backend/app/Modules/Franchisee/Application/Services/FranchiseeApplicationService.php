<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Application\Services;

use App\Modules\Franchisee\Domain\Contracts\FranchiseeRepositoryInterface;
use App\Modules\Franchisee\Domain\Entities\Franchisee;
use App\Modules\Franchisee\Domain\Entities\FranchiseeStatusLog;
use App\Modules\Franchisee\Domain\Enums\FranchiseeStatus;
use App\Modules\Franchisee\Domain\Exceptions\FranchiseeException;
use App\Modules\Franchisee\Infrastructure\Repositories\EloquentFranchiseeRepository;
use App\Modules\Settlement\Application\Services\FranchiseeRevenueSharingService;
use App\Shared\Support\LegacyAdminPreviewRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FranchiseeApplicationService
{
    private readonly FranchiseeRepositoryInterface $franchiseeRepository;

    private readonly FranchiseeRevenueSharingService $revenueSharingService;

    private readonly LegacyAdminPreviewRepository $legacyAdminPreviewRepository;

    public function __construct(
        ?FranchiseeRepositoryInterface $franchiseeRepository = null,
        ?FranchiseeRevenueSharingService $revenueSharingService = null,
        ?LegacyAdminPreviewRepository $legacyAdminPreviewRepository = null
    ) {
        $this->franchiseeRepository = $franchiseeRepository ?? new EloquentFranchiseeRepository();
        $this->revenueSharingService = $revenueSharingService ?? new FranchiseeRevenueSharingService();
        $this->legacyAdminPreviewRepository = $legacyAdminPreviewRepository ?? app(LegacyAdminPreviewRepository::class);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyAdminPreviewRepository->listFranchisees($filters);
        }

        $result = $this->franchiseeRepository->paginate($filters);

        return [
            'items' => array_map(fn (array $item): array => $this->transformListItem($item), $result['items']),
            'meta' => $result['meta'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function show(int $franchiseeId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $detail = $this->legacyAdminPreviewRepository->getFranchiseeDetail($franchiseeId);
            if ($detail === []) {
                throw FranchiseeException::notFound($franchiseeId);
            }

            return $detail;
        }

        $detail = $this->requireDetail($franchiseeId);
        $stores = $this->franchiseeRepository->listStores($franchiseeId, 200);
        $financeSummary = $this->franchiseeRepository->financeSummary($franchiseeId);
        $revenueSharing = $this->revenueSharingService->getConfig(
            $franchiseeId,
            (string) $detail['name'],
            $detail['legacy_com_id'] !== null ? (int) $detail['legacy_com_id'] : null
        );

        return [
            'id' => $detail['id'],
            'name' => $detail['name'],
            'status' => $detail['status'],
            'status_text' => $this->statusText((string) $detail['status']),
            'basic_info' => [
                'id' => $detail['id'],
                'legacy_com_id' => $detail['legacy_com_id'],
                'name' => $detail['name'],
                'status' => $detail['status'],
                'status_text' => $this->statusText((string) $detail['status']),
                'parent_franchisee_id' => $detail['parent_franchisee_id'],
                'parent_name' => $detail['parent_name'],
                'contact_name' => $detail['contact_name'],
                'contact_mobile' => $detail['contact_mobile'],
                'settlement_subject_name' => $detail['settlement_subject_name'],
                'remarks' => $detail['remarks'],
                'created_at' => $detail['created_at'],
                'updated_at' => $detail['updated_at'],
            ],
            'metrics' => [
                'store_count' => (int) $detail['store_count'],
                'cumulative_revenue' => $detail['cumulative_revenue'],
                'withdrawable_amount' => $detail['withdrawable_amount'],
            ],
            'stores' => $stores,
            'finance_summary' => $financeSummary,
            'revenue_sharing' => $revenueSharing,
            'current_contract' => $detail['latest_contract'],
            'status_logs' => array_map(
                fn (array $log): array => $this->transformStatusLog($log),
                $this->franchiseeRepository->listStatusLogs($franchiseeId, 20)
            ),
            'operation_logs' => $this->operationLogs($franchiseeId),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function stores(int $franchiseeId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $detail = $this->legacyAdminPreviewRepository->getFranchiseeDetail($franchiseeId);
            if ($detail === []) {
                throw FranchiseeException::notFound($franchiseeId);
            }

            return is_array($detail['stores'] ?? null) ? $detail['stores'] : [];
        }

        $this->requireDetail($franchiseeId);

        return $this->franchiseeRepository->listStores($franchiseeId, 200);
    }

    /**
     * @return array<string, mixed>
     */
    public function financeSummary(int $franchiseeId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $detail = $this->legacyAdminPreviewRepository->getFranchiseeDetail($franchiseeId);
            if ($detail === []) {
                throw FranchiseeException::notFound($franchiseeId);
            }

            return is_array($detail['finance_summary'] ?? null) ? $detail['finance_summary'] : [];
        }

        $this->requireDetail($franchiseeId);

        return $this->franchiseeRepository->financeSummary($franchiseeId);
    }

    /**
     * @return array<string, mixed>
     */
    public function revenueSharing(int $franchiseeId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $detail = $this->legacyAdminPreviewRepository->getFranchiseeDetail($franchiseeId);
            if ($detail === []) {
                throw FranchiseeException::notFound($franchiseeId);
            }

            $config = is_array($detail['revenue_sharing'] ?? null) ? $detail['revenue_sharing'] : [];

            return [
                'config' => $config,
                'history' => is_array($config['history'] ?? null) ? $config['history'] : [],
            ];
        }

        $detail = $this->requireDetail($franchiseeId);
        $config = $this->revenueSharingService->getConfig(
            $franchiseeId,
            (string) $detail['name'],
            $detail['legacy_com_id'] !== null ? (int) $detail['legacy_com_id'] : null
        );

        return [
            'config' => $config,
            'history' => $config['history'] ?? [],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateRevenueSharing(int $franchiseeId, array $payload): array
    {
        $detail = $this->requireDetail($franchiseeId);
        $normalizedPayload = $this->normalizeRevenueSharingPayload($payload);
        $config = $this->revenueSharingService->updateConfig(
            $franchiseeId,
            (string) $detail['name'],
            $detail['legacy_com_id'] !== null ? (int) $detail['legacy_com_id'] : null,
            $detail['parent_franchisee_id'] !== null ? (int) $detail['parent_franchisee_id'] : null,
            $normalizedPayload
        );

        return [
            'config' => $config,
            'history' => $config['history'] ?? [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function operationLogs(int $franchiseeId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $detail = $this->legacyAdminPreviewRepository->getFranchiseeDetail($franchiseeId);
            if ($detail === []) {
                throw FranchiseeException::notFound($franchiseeId);
            }

            return is_array($detail['operation_logs'] ?? null) ? $detail['operation_logs'] : [];
        }

        $this->requireDetail($franchiseeId);

        $statusLogs = array_map(
            fn (array $log): array => [
                'id' => 'status-' . $log['id'],
                'source' => 'status_log',
                'action' => 'status_changed',
                'operator_id' => $log['operator_id'],
                'operator_user_id' => $log['operator_id'],
                'before_snapshot' => [
                    'status' => $log['from_status'],
                    'status_text' => $this->statusText((string) $log['from_status']),
                ],
                'after_snapshot' => [
                    'status' => $log['to_status'],
                    'status_text' => $this->statusText((string) $log['to_status']),
                ],
                'remark' => $log['reason'],
                'occurred_at' => $log['occurred_at'],
            ],
            $this->franchiseeRepository->listStatusLogs($franchiseeId, 50)
        );

        $revenueLogs = array_map(
            fn (array $log): array => [
                'id' => 'revenue-' . $log['id'],
                'source' => 'revenue_sharing',
                'action' => $log['action'],
                'operator_id' => $log['operator_user_id'],
                'operator_user_id' => $log['operator_user_id'],
                'before_snapshot' => $log['before_snapshot'],
                'after_snapshot' => $log['after_snapshot'],
                'remark' => $log['remark'],
                'occurred_at' => $log['occurred_at'],
            ],
            $this->revenueSharingService->listHistory($franchiseeId, 50)
        );

        $logs = array_merge($statusLogs, $revenueLogs);

        usort($logs, function (array $left, array $right): int {
            $leftTime = strtotime((string) ($left['occurred_at'] ?? ''));
            $rightTime = strtotime((string) ($right['occurred_at'] ?? ''));

            if ($leftTime === $rightTime) {
                return strcmp((string) $right['id'], (string) $left['id']);
            }

            return $rightTime <=> $leftTime;
        });

        return $logs;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function store(array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($this->franchiseeRepository->existsByName($name)) {
            throw FranchiseeException::duplicatedName($name);
        }

        $parentFranchiseeId = $this->nullableInt($payload['parent_franchisee_id'] ?? null);
        $this->assertParentIsValid($parentFranchiseeId, null);

        $status = $this->resolveEditableStatus((string) ($payload['status'] ?? FranchiseeStatus::ACTIVE->value));

        $franchisee = DB::transaction(function () use ($payload, $name, $parentFranchiseeId, $status): Franchisee {
            return $this->franchiseeRepository->save(new Franchisee(
                id: null,
                name: $name,
                status: $status,
                legacyComId: $this->nullableInt($payload['legacy_com_id'] ?? null),
                parentFranchiseeId: $parentFranchiseeId,
                contactName: $this->nullableString($payload['contact_name'] ?? null),
                contactMobile: $this->nullableString($payload['contact_mobile'] ?? null),
                settlementSubjectName: $this->nullableString($payload['settlement_subject_name'] ?? null),
                remarks: $this->nullableString($payload['remarks'] ?? null),
            ));
        });

        return $this->show((int) $franchisee->id);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function update(int $franchiseeId, array $payload): array
    {
        $existing = $this->franchiseeRepository->findById($franchiseeId);
        if ($existing === null) {
            throw FranchiseeException::notFound($franchiseeId);
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($this->franchiseeRepository->existsByName($name, $franchiseeId)) {
            throw FranchiseeException::duplicatedName($name);
        }

        $parentFranchiseeId = $this->nullableInt($payload['parent_franchisee_id'] ?? null);
        $this->assertParentIsValid($parentFranchiseeId, $franchiseeId);

        $status = isset($payload['status'])
            ? $this->resolveEditableStatus((string) $payload['status'])
            : $existing->status;

        DB::transaction(function () use ($existing, $name, $payload, $parentFranchiseeId, $status): void {
            $this->franchiseeRepository->save(new Franchisee(
                id: $existing->id,
                name: $name,
                status: $status,
                legacyComId: $this->nullableInt($payload['legacy_com_id'] ?? $existing->legacyComId),
                parentFranchiseeId: $parentFranchiseeId,
                contactName: $this->nullableString($payload['contact_name'] ?? $existing->contactName),
                contactMobile: $this->nullableString($payload['contact_mobile'] ?? $existing->contactMobile),
                settlementSubjectName: $this->nullableString($payload['settlement_subject_name'] ?? $existing->settlementSubjectName),
                remarks: $this->nullableString($payload['remarks'] ?? $existing->remarks),
            ));
        });

        return $this->show($franchiseeId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function changeStatus(int $franchiseeId, array $payload): array
    {
        $existing = $this->franchiseeRepository->findById($franchiseeId);
        if ($existing === null) {
            throw FranchiseeException::notFound($franchiseeId);
        }

        $targetStatus = $this->resolveToggleStatus((string) ($payload['status'] ?? ''));
        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') {
            $reason = $targetStatus === FranchiseeStatus::ACTIVE ? 'manual enable' : 'manual disable';
        }

        $operatorId = $this->nullableInt($payload['operator_id'] ?? null);
        $statusLog = null;

        DB::transaction(function () use ($existing, $targetStatus, $reason, $operatorId, &$statusLog): void {
            if ($existing->status !== $targetStatus) {
                $this->franchiseeRepository->save(new Franchisee(
                    id: $existing->id,
                    name: $existing->name,
                    status: $targetStatus,
                    legacyComId: $existing->legacyComId,
                    parentFranchiseeId: $existing->parentFranchiseeId,
                    contactName: $existing->contactName,
                    contactMobile: $existing->contactMobile,
                    settlementSubjectName: $existing->settlementSubjectName,
                    remarks: $existing->remarks,
                ));

                $statusLog = $this->franchiseeRepository->createStatusLog(new FranchiseeStatusLog(
                    id: null,
                    franchiseeId: (int) $existing->id,
                    fromStatus: $existing->status,
                    toStatus: $targetStatus,
                    reason: $reason,
                    operatorId: $operatorId,
                    occurredAt: now()->toDateTimeString(),
                ));
            }
        });

        return [
            'franchisee' => $this->show($franchiseeId),
            'status_log' => $statusLog instanceof FranchiseeStatusLog
                ? $this->transformStatusLog([
                    'id' => $statusLog->id,
                    'franchisee_id' => $statusLog->franchiseeId,
                    'from_status' => $statusLog->fromStatus->value,
                    'to_status' => $statusLog->toStatus->value,
                    'reason' => $statusLog->reason,
                    'operator_id' => $statusLog->operatorId,
                    'occurred_at' => $statusLog->occurredAt,
                ])
                : null,
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function transformListItem(array $item): array
    {
        $item['status_text'] = $this->statusText((string) $item['status']);

        return $item;
    }

    /**
     * @param array<string, mixed> $log
     * @return array<string, mixed>
     */
    private function transformStatusLog(array $log): array
    {
        return [
            'id' => $log['id'],
            'franchisee_id' => $log['franchisee_id'],
            'from_status' => $log['from_status'],
            'from_status_text' => $this->statusText((string) $log['from_status']),
            'to_status' => $log['to_status'],
            'to_status_text' => $this->statusText((string) $log['to_status']),
            'reason' => $log['reason'],
            'operator_id' => $log['operator_id'],
            'occurred_at' => $log['occurred_at'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function requireDetail(int $franchiseeId): array
    {
        $detail = $this->franchiseeRepository->findDetail($franchiseeId);

        if ($detail === null) {
            throw FranchiseeException::notFound($franchiseeId);
        }

        return $detail;
    }

    private function resolveEditableStatus(string $status): FranchiseeStatus
    {
        return match ($status) {
            'draft' => FranchiseeStatus::DRAFT,
            'active' => FranchiseeStatus::ACTIVE,
            'frozen' => FranchiseeStatus::FROZEN,
            'expired' => FranchiseeStatus::EXPIRED,
            'terminated' => FranchiseeStatus::TERMINATED,
            default => throw FranchiseeException::invalidStatus($status),
        };
    }

    private function resolveToggleStatus(string $status): FranchiseeStatus
    {
        return match ($status) {
            'active' => FranchiseeStatus::ACTIVE,
            'frozen' => FranchiseeStatus::FROZEN,
            default => throw FranchiseeException::invalidStatus($status),
        };
    }

    private function assertParentIsValid(?int $parentFranchiseeId, ?int $selfId): void
    {
        if ($parentFranchiseeId === null) {
            return;
        }

        if ($selfId !== null && $parentFranchiseeId === $selfId) {
            throw FranchiseeException::invalidParent($parentFranchiseeId);
        }

        if ($this->franchiseeRepository->findById($parentFranchiseeId) === null) {
            throw FranchiseeException::invalidParent($parentFranchiseeId);
        }
    }

    private function statusText(string $status): string
    {
        return match ($status) {
            'draft' => '草稿',
            'active' => '已启用',
            'frozen' => '已停用',
            'expired' => '已过期',
            'terminated' => '已终止',
            default => $status,
        };
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalizeRevenueSharingPayload(array $payload): array
    {
        $result = [
            'rule_name' => $this->nullableString($payload['rule_name'] ?? null),
            'description' => $this->nullableString($payload['description'] ?? null),
            'settlement_base_mode' => $this->nullableString($payload['settlement_base_mode'] ?? null) ?? 'channel_paid_only',
            'include_principal_balance_flag' => (bool) ($payload['include_principal_balance_flag'] ?? false),
            'include_gift_balance_flag' => (bool) ($payload['include_gift_balance_flag'] ?? false),
            'include_third_party_subsidy_flag' => (bool) ($payload['include_third_party_subsidy_flag'] ?? false),
            'operator_user_id' => $this->nullableInt($payload['operator_user_id'] ?? null),
            'remark' => $this->nullableString($payload['remark'] ?? null),
        ];

        foreach ([
            'platform_rate',
            'franchisee_rate',
            'agent_rate',
            'withdraw_fee_ratio',
            'agent_withdraw_fee_ratio',
        ] as $field) {
            $result[$field] = $this->normalizeRate($field, $payload[$field] ?? null);
        }

        return $result;
    }

    private function normalizeRate(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return number_format(0, 4, '.', '');
        }

        if (! is_numeric($value)) {
            throw FranchiseeException::invalidRate($field, $value);
        }

        $numeric = (float) $value;
        if ($numeric < 0 || $numeric > 1) {
            throw FranchiseeException::invalidRate($field, $value);
        }

        return number_format($numeric, 4, '.', '');
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function shouldUseLegacyPreview(): bool
    {
        return $this->legacyAdminPreviewRepository->hasLegacyFranchiseeData()
            && (! Schema::hasTable('franchisees') || DB::table('franchisees')->count() === 0);
    }
}
