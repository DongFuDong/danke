<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Application\Services;

class MerchantMenuService
{
    /**
     * @param list<array<string, mixed>>|null $menus
     */
    public function __construct(
        private readonly ?array $menus = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function tree(array $filters = []): array
    {
        $menus = $this->menus ?? config('merchant_menus', []);

        return [
            'module' => 'MerchantPermission',
            'status' => 'placeholder',
            'filters' => $filters,
            'menu_and_action_are_separate' => true,
            'menus' => $menus,
            'message' => 'Merchant menu skeleton is ready.',
        ];
    }
}
