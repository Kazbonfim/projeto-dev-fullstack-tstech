<?php

declare(strict_types=1);

namespace App\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    public $timestamps = false;

    protected $table = 'idempotency_keys';

    protected $fillable = [
        'scope',
        'idempotency_key',
        'request_hash',
        'response_status',
        'response_body',
        'created_at',
    ];
}
