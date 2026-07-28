<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Application\Services;

class PasswordUpgradeService
{
    /**
     * @return array{required: bool, legacy_scheme: string|null, message: string}
     */
    public function planUpgrade(?string $legacyHash): array
    {
        $scheme = $this->detectLegacyScheme($legacyHash);

        return [
            'required' => $scheme !== null && $scheme !== 'bcrypt',
            'legacy_scheme' => $scheme,
            'message' => $scheme === null
                ? 'No password hash was provided for upgrade planning.'
                : sprintf('Password hash is currently recognized as "%s".', $scheme),
        ];
    }

    public function requiresUpgrade(?string $legacyHash): bool
    {
        return $this->planUpgrade($legacyHash)['required'];
    }

    public function detectLegacyScheme(?string $legacyHash): ?string
    {
        if ($legacyHash === null || trim($legacyHash) === '') {
            return null;
        }

        if (preg_match('/^[a-f0-9]{32}$/i', $legacyHash) === 1) {
            return 'legacy_md5';
        }

        if (preg_match('/^\$2y\$/', $legacyHash) === 1) {
            return 'bcrypt';
        }

        if (preg_match('/^\$argon2/', $legacyHash) === 1) {
            return 'argon2';
        }

        return 'unknown';
    }
}
