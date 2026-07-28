<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneBinding extends Model
{
    protected $table = 'scene_bindings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scene_code',
        'scene_version_id',
        'binding_scope_type',
        'binding_scope_id',
        'room_type_code',
        'priority',
        'enabled_flag',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scene_version_id' => 'integer',
            'binding_scope_id' => 'integer',
            'priority' => 'integer',
            'enabled_flag' => 'boolean',
        ];
    }
}
