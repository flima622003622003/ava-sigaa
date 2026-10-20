<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Sigaa\Contracts\SigaaGateway;
use Inertia\Inertia;
use Inertia\Response;

class DisciplinaController extends Controller
{
    public function show(SigaaGateway $sigaa, Acompanhamento $acomp, string $turmaId): Response|\Illuminate\Http\RedirectResponse
    {
        $turma = $this->turmaDoUsuario($sigaa, $turmaId);

        if ($this->usuario()['perfil'] !== 'discente') {
            return redirect()->route('docente.turma', $turmaId);
        }

        $matricula = $this->usuario()['matricula'];
        $atividades = $acomp->atividadesComSituacao($turmaId, $matricula);

        return Inertia::render('Disciplina/Show', [
            'turma' => $turma,
            'resumo' => $acomp->resumoAluno($turma, $matricula),
            'topicos' => array_map(
                fn ($t) => $t + $acomp->statusTopico($t, $atividades),
                $sigaa->topicos($turmaId),
            ),
            'atividades' => $atividades,
            'avaliacoes' => $sigaa->avaliacoes($turmaId, $matricula),
            'frequencia' => $sigaa->frequencia($turmaId, $matricula),
            'participantes' => count($sigaa->participantes($turmaId)),
            'avisos' => $sigaa->avisos([$turmaId]),
        ]);
    }
}
