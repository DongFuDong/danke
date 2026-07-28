<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scene extends Model
{
    protected $table = 'scenes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scene_code',
        'scene_name',
        'scene_type',
        'scope_type',
        'subject_type',
        'status',
        'description',
        'config_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'config_json' => 'array',
        ];
    }
}
