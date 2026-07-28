<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneExecution extends Model
{
    protected $table = 'scene_executions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'execution_no',
        'scene_code',
        'scene_version_id',
        'trigger_event_code',
        'subject_type',
        'subject_id',
        'store_id',
        'room_id',
        'order_id',
        'booking_id',
        'actor_type',
        'actor_id',
        'status',
        'context_json',
        'failure_summary',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scene_version_id' => 'integer',
            'store_id' => 'integer',
            'room_id' => 'integer',
            'order_id' => 'integer',
            'booking_id' => 'integer',
            'actor_id' => 'integer',
            'context_json' => 'array',
        ];
    }
}
