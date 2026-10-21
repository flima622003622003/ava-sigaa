<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CursoConfig extends Model
{
    protected $table = 'cursos_config';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rotulos' => 'array', 'polos' => 'boolean', 'grupos_atividade' => 'boolean'];
    }
}
