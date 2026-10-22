<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Services\Liberacao;
use App\Services\Participantes;
use App\Sigaa\Contracts\SigaaGateway;
use Inertia\Inertia;
use Inertia\Response;

class DisciplinaController extends Controller
{
    public function show(SigaaGateway $sigaa, Acompanhamento $acomp, Participantes $participantes, Liberacao $liberacao, string $turmaId): Response|\Illuminate\Http\RedirectResponse
    {
        $turma = $this->turmaDoUsuario($turmaId);

        if ($this->usuario()['perfil'] !== 'discente') {
            return redirect()->route('docente.turma', $turmaId);
        }

        $matricula = $this->usuario()['matricula'];
        // Regras de liberação do AVA (o SIGAA não tem): unidade ou atividade travada até cumprir a condição.
        $bloqueios = $liberacao->doAluno($turmaId, $matricula);
        $atividades = array_map(fn ($a) => $a + ['bloqueio' => ($bloqueios['atividade:'.$a['id']]['motivo'] ?? null)], $acomp->atividadesComSituacao($turmaId, $matricula));

        return Inertia::render('Disciplina/Show', [
            'turma' => $turma,
            'resumo' => $acomp->resumoAluno($turma, $matricula),
            'topicos' => array_map(
                fn ($t) => $t + $acomp->statusTopico($t, $atividades) + ['bloqueio' => $bloqueios['topico:'.$t['id']]['motivo'] ?? null],
                $sigaa->topicos($turmaId),
            ),
            'atividades' => $atividades,
            'avaliacoes' => $sigaa->avaliacoes($turmaId, $matricula),
            'frequencia' => $sigaa->frequencia($turmaId, $matricula),
            'participantes' => $participantes->daTurma($turma, $this->usuario()),
            'avisos' => $sigaa->avisos([$turmaId]),
            'frequencia_ead' => $turma['oferta']['tipo_oferta'] === 'ead' ? app(\App\Services\Frequencia::class)->doAluno($turmaId, $matricula) : null,
        ]);
    }
}
