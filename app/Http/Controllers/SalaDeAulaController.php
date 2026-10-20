<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalaDeAulaController extends Controller
{
    public function show(Request $request, SigaaGateway $sigaa, Acompanhamento $acomp, string $turmaId, string $topicoId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $topicos = $sigaa->topicos($turmaId);
        $topico = collect($topicos)->firstWhere('id', $topicoId) ?? abort(404);

        $matricula = $this->usuario()['matricula'];
        $atividades = collect($acomp->atividadesComSituacao($turmaId, $matricula))->keyBy('id');

        // Itens do roteiro com a atividade do SIGAA já resolvida.
        $itens = array_map(function ($item) use ($atividades) {
            if ($item['tipo'] === 'atividade') {
                $item['atividade'] = $atividades[$item['atividade_id']] ?? null;
                $item['titulo'] = $item['atividade']['titulo'] ?? 'Atividade';
            }

            return $item;
        }, $topico['itens']);

        $conteudos = array_values(array_filter($itens, fn ($i) => $i['tipo'] !== 'atividade'));
        $atual = collect($conteudos)->firstWhere('id', $request->query('item'))
            ?? collect($conteudos)->firstWhere('tipo', 'video')
            ?? ($conteudos[0] ?? null);

        $posicao = array_search($topicoId, array_column($topicos, 'id'), true);

        return Inertia::render('SalaDeAula/Show', [
            'turma' => $turma,
            'topico' => array_diff_key($topico, ['itens' => 1]) + $acomp->statusTopico($topico, $atividades->values()->all()),
            'itens' => $itens,
            'atual' => $atual,
            'anterior' => $topicos[$posicao - 1]['id'] ?? null,
            'proximo' => $topicos[$posicao + 1]['id'] ?? null,
            'total_topicos' => count($topicos),
            'forum' => array_map(
                fn ($p) => ['papel_rotulo' => $p['papel_rotulo'] ?? $turma['oferta']['rotulos'][$p['papel']] ?? null] + $p,
                $sigaa->forum($turmaId, $topicoId),
            ),
            'papel' => $this->papelNaTurma($turma),
        ]);
    }
}
