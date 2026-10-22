<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Aviso para uma pessoa (sininho): dúvida respondida, nova dúvida, nota lançada, prazo chegando. */
class AvisoAva extends Model
{
    protected $table = 'avisos_ava';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['lido_em' => 'datetime'];
    }

    /** Chaves do usuário logado: o aluno recebe pela matrícula; a equipe, pelo login. */
    public static function chavesDe(array $usuario): array
    {
        return array_values(array_filter([
            isset($usuario['matricula']) ? 'm:'.$usuario['matricula'] : null,
            isset($usuario['login']) ? 'l:'.$usuario['login'] : null,
        ]));
    }
}
