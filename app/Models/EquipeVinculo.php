<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Papel que o SIGAA não registra (mediação, coordenações, apoio), vinculado no painel do AVA. cargo = chave do papel. */
class EquipeVinculo extends Model
{
    protected $table = 'equipe_vinculos';

    protected $guarded = ['id'];

    public function papel(): ?Papel
    {
        return Papel::porChave()[$this->cargo] ?? null;
    }
}
