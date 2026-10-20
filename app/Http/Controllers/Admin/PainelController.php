<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcaoMelhoria;
use App\Models\CicloAvaliacao;
use App\Models\EquipeVinculo;
use App\Models\MensagemEquipe;
use App\Services\Avaliacoes;
use App\Services\Ofertas;
use App\Sigaa\Contracts\SigaaGateway;
use Inertia\Inertia;
use Inertia\Response;

class PainelController extends Controller
{
    public function __invoke(SigaaGateway $sigaa, Ofertas $ofertas, Avaliacoes $avaliacoes): Response
    {
        $cursos = array_map(function ($curso) use ($sigaa, $ofertas) {
            $turmas = $sigaa->turmasDoCurso($curso['codigo']);
            $chTotal = array_sum(array_column($turmas, 'ch_total'));

            return $ofertas->doCurso($curso) + [
                'modalidade_sigaa' => $curso['modalidade'],
                'turmas' => count($turmas),
                'alunos' => collect($turmas)->sum(fn ($t) => count($sigaa->participantes($t['id']))),
                // Carga a distância das turmas do período, para comparar com o limite do PPC.
                'carga_ead' => $chTotal ? (int) round(100 * array_sum(array_column($turmas, 'ch_distancia')) / $chTotal) : 0,
                'vinculos' => EquipeVinculo::where('curso_codigo', $curso['codigo'])->count(),
                // Registro da interação da equipe nas turmas do curso (IACG 2.15).
                'mensagens_equipe' => MensagemEquipe::whereIn('turma_id', array_column($turmas, 'id'))->count(),
            ];
        }, $sigaa->cursos());

        $abertos = CicloAvaliacao::abertos()->withCount('respostas')->get()->map(fn ($c) => [
            'id' => $c->id,
            'titulo' => $c->titulo,
            'fecha_em' => $c->fecha_em->toDateString(),
            'respostas' => $c->respostas_count,
            'elegiveis' => $avaliacoes->elegiveis($c),
        ]);

        return Inertia::render('Admin/Inicio', [
            'cursos' => $cursos,
            'ciclos_abertos' => $abertos,
            'ciclos_total' => CicloAvaliacao::count(),
            'acoes' => AcaoMelhoria::where('status', '!=', 'concluida')->orderByRaw('prazo is null, prazo')->take(5)
                ->get(['id', 'ciclo_id', 'indicador', 'acao', 'responsavel', 'prazo', 'status']),
            'acoes_concluidas' => AcaoMelhoria::where('status', 'concluida')->count(),
        ]);
    }
}
