<?php

namespace App\Http\Controllers;

use App\Services\Participantes;
use Inertia\Inertia;
use Inertia\Response;

/** Página própria de participantes (endereço direto); na disciplina ela aparece como aba. */
class ParticipantesController extends Controller
{
    public function show(Participantes $participantes, string $turmaId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $discente = $this->usuario()['perfil'] === 'discente';

        return Inertia::render('Participantes/Index', [
            'turma' => ['id' => $turma['id'], 'codigo' => $turma['codigo'], 'nome' => $turma['nome'], 'turma' => $turma['turma']],
            'participantes' => $participantes->daTurma($turma, $this->usuario()),
            'voltar' => $discente ? "/disciplinas/{$turmaId}" : "/turmas/{$turmaId}",
        ]);
    }
}
