<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SceneControlPolicy extends Model
{
    protected $table = 'scene_control_policies';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'policy_code',
        'actor_role_code',
        'scene_code',
        'allowed_target_selectors_json',
        'allowed_command_types_json',
        'requires_share_control_token',
        'requires_store_scope',
        'requires_order_ownership',
        'approval_required_flag',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allowed_target_selectors_json' => 'array',
            'allowed_command_types_json' => 'array',
            'requires_share_control_token' => 'boolean',
            'requires_store_scope' => 'boolean',
            'requires_order_ownership' => 'boolean',
            'approval_required_flag' => 'boolean',
        ];
    }
}
