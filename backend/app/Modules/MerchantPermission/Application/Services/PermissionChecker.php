<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Application\Services;

use App\Modules\MerchantPermission\Domain\Enums\PermissionCode;
use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class PermissionChecker
{
    public const ERROR_CODE_PERMISSION_DENIED = 140301;

    /**
     * @param list<string> $grantedPermissions
     * @param list<string> $requiredPermissions
     */
    public function canAny(array $grantedPermissions, array $requiredPermissions): bool
    {
        foreach ($requiredPermissions as $permission) {
            if (in_array($permission, $grantedPermissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $grantedPermissions
     * @param list<string> $requiredPermissions
     */
    public function canAll(array $grantedPermissions, array $requiredPermissions): bool
    {
        foreach ($requiredPermissions as $permission) {
            if (! in_array($permission, $grantedPermissions, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<string> $grantedPermissions
     * @param list<string> $requiredPermissions
     */
    public function authorizeAny(
        array $grantedPermissions,
        array $requiredPermissions,
        ?string $message = null
    ): void {
        if ($this->canAny($grantedPermissions, $requiredPermissions)) {
            return;
        }

        throw $this->permissionDeniedException($requiredPermissions, $message);
    }

    /**
     * @param list<string> $grantedPermissions
     * @param list<string> $requiredPermissions
     */
    public function authorizeAll(
        array $grantedPermissions,
        array $requiredPermissions,
        ?string $message = null
    ): void {
        if ($this->canAll($grantedPermissions, $requiredPermissions)) {
            return;
        }

        throw $this->permissionDeniedException($requiredPermissions, $message);
    }

    /**
     * @param list<string> $requiredPermissions
     * @return array<string, mixed>
     */
    public function buildDecisionSummary(array $requiredPermissions): array
    {
        $menuPermissions = [];
        $actionPermissions = [];

        foreach ($requiredPermissions as $permission) {
            if (str_starts_with($permission, 'merchant.menu.')) {
                $menuPermissions[] = $permission;
                continue;
            }

            $actionPermissions[] = $permission;
        }

        return [
            'required_permissions' => $requiredPermissions,
            'menu_permissions' => $menuPermissions,
            'action_permissions' => $actionPermissions,
            'menu_and_action_are_separate' => true,
        ];
    }

    /**
     * @param list<string> $requiredPermissions
     */
    private function permissionDeniedException(array $requiredPermissions, ?string $message = null): ApiException
    {
        return new ApiException(
            message: $message ?? 'Merchant permission denied.',
            status: Response::HTTP_FORBIDDEN,
            errorCode: self::ERROR_CODE_PERMISSION_DENIED,
            errors: [
                'required_permissions' => $requiredPermissions,
                'recommended_examples' => [
                    PermissionCode::STORE_VIEW->value,
                    PermissionCode::STORE_UPDATE->value,
                    PermissionCode::ORDER_REFUND->value,
                ],
            ],
        );
    }
}
