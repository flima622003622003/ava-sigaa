<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Regra de liberação de uma unidade ou atividade: concluir outra atividade ou tirar nota mínima. */
class Restricao extends Model
{
    protected $table = 'restricoes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['nota_minima' => 'float'];
    }
}
