<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Regra de conclusão de uma atividade, quando o professor troca o padrão do tipo. */
class RegraConclusao extends Model
{
    protected $table = 'regras_conclusao';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['nota_minima' => 'float', 'minimo_postagens' => 'integer', 'minimo_respostas' => 'integer'];
    }
}
