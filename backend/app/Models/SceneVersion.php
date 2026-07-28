<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneVersion extends Model
{
    protected $table = 'scene_versions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scene_id',
        'version_no',
        'version_status',
        'effective_from',
        'effective_to',
        'timeout_seconds',
        'rollback_policy_code',
        'concurrency_policy_code',
        'config_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scene_id' => 'integer',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
            'timeout_seconds' => 'integer',
            'config_json' => 'array',
        ];
    }
}
