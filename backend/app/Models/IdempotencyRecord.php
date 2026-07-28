<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyRecord extends Model
{
    protected $table = 'idempotency_records';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'idempotency_key',
        'scope',
        'actor_type',
        'actor_id',
        'business_type',
        'business_id',
        'request_hash',
        'status',
        'response_code',
        'response_body',
        'locked_until',
        'finished_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'business_id' => 'integer',
            'response_code' => 'integer',
            'response_body' => 'array',
            'locked_until' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
