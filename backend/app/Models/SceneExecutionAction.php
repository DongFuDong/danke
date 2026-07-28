<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneExecutionAction extends Model
{
    protected $table = 'scene_execution_actions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'execution_id',
        'scene_action_id',
        'target_device_id',
        'target_binding_id',
        'command_no',
        'status',
        'result_code',
        'result_message',
        'snapshot_before_json',
        'snapshot_after_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'execution_id' => 'integer',
            'scene_action_id' => 'integer',
            'target_device_id' => 'integer',
            'target_binding_id' => 'integer',
            'snapshot_before_json' => 'array',
            'snapshot_after_json' => 'array',
        ];
    }
}
