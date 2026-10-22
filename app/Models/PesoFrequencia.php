<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tipo e peso (%) de uma atividade na frequência da EaD (Nota Técnica 6/2025). */
class PesoFrequencia extends Model
{
    protected $table = 'pesos_frequencia';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['peso' => 'float'];
    }
}
