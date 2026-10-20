<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cargo que o SIGAA não registra, vinculado no painel do AVA. */
class EquipeVinculo extends Model
{
    protected $table = 'equipe_vinculos';

    protected $guarded = ['id'];

    public function definicao(): array
    {
        return config("ava.cargos.{$this->cargo}");
    }
}
