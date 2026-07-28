<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneCompensationTask extends Model
{
    protected $table = 'scene_compensation_tasks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'execution_id',
        'task_type',
        'status',
        'owner_type',
        'owner_id',
        'reason_code',
        'resolution_note',
        'action_code',
        'command_no',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'execution_id' => 'integer',
            'owner_id' => 'integer',
        ];
    }
}
