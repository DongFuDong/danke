<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneTriggerMapping extends Model
{
    protected $table = 'scene_trigger_mappings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trigger_event_code',
        'trigger_source',
        'scene_code',
        'condition_expression',
        'dedupe_key_template',
        'enabled_flag',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled_flag' => 'boolean',
        ];
    }
}
