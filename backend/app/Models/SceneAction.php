<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneAction extends Model
{
    protected $table = 'scene_actions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scene_version_id',
        'sequence_no',
        'action_code',
        'action_type',
        'target_selector_code',
        'command_type',
        'business_payload_json',
        'success_condition',
        'delay_seconds',
        'timeout_seconds',
        'continue_on_failure',
        'critical_flag',
        'rollback_action_ref',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scene_version_id' => 'integer',
            'sequence_no' => 'integer',
            'business_payload_json' => 'array',
            'delay_seconds' => 'integer',
            'timeout_seconds' => 'integer',
            'continue_on_failure' => 'boolean',
            'critical_flag' => 'boolean',
        ];
    }
}
