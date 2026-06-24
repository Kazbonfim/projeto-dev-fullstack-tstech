<?php

declare(strict_types=1);

namespace App\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class PropostaAuditoria extends Model
{
    public $timestamps = false;

    protected $table = 'proposta_auditorias';

    protected $fillable = ['proposta_id', 'actor', 'evento', 'payload', 'created_at'];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];
}
