<?php

declare(strict_types=1);

namespace App\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = ['nome', 'email', 'documento'];

    public function propostas()
    {
        return $this->hasMany(Proposta::class, 'cliente_id');
    }
}
