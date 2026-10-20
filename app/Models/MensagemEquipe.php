<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Conversa da equipe de uma turma, fora da vista dos alunos. */
class MensagemEquipe extends Model
{
    protected $table = 'mensagens_equipe';

    protected $guarded = ['id'];
}
