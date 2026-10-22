<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Parte de um polo grande, com a sua mediação (SLZ1, SLZ2…). O SIGAA não tem; fica no AVA. */
class Subgrupo extends Model
{
    protected $guarded = ['id'];

    public function alunos(): HasMany
    {
        return $this->hasMany(SubgrupoAluno::class);
    }
}
