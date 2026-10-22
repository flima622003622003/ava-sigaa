<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalaDeAulaController extends Controller
{
    /** Quem responde dúvidas no fórum da aula (o mesmo critério da tela da turma). */
    private const RESPONDE = ['regente', 'mediador', 'monitoria', 'interprete'];

    public function show(Request $request, SigaaGateway $sigaa, Acompanhamento $acomp, string $turmaId, string $topicoId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $topicos = $sigaa->topicos($turmaId);
        $topico = collect($topicos)->firstWhere('id', $topicoId) ?? abort(404);

        $matricula = $this->usuario()['matricula'];
        // Regras de liberação valem para o aluno; a equipe vê tudo.
        $bloqueios = $matricula ? app(\App\Services\Liberacao::class)->doAluno($turmaId, $matricula) : [];
        $atividades = collect($acomp->atividadesComSituacao($turmaId, $matricula))
            ->map(fn ($a) => $a + ['bloqueio' => $bloqueios['atividade:'.$a['id']]['motivo'] ?? null])
            // A equipe vê a regra de conclusão em vigor (o aluno já recebe a dele, com o progresso).
            ->map(fn ($a) => $a + ['conclusao' => 'Para concluir: '.app(\App\Services\Conclusao::class)->texto(app(\App\Services\Conclusao::class)->regra($turmaId, $a))])
            ->keyBy('id');

        // Itens do roteiro com a atividade do SIGAA já resolvida.
        $itens = array_map(function ($item) use ($atividades) {
            if ($item['tipo'] === 'atividade') {
                $item['atividade'] = $atividades[$item['atividade_id']] ?? null;
                $item['titulo'] = $item['atividade']['titulo'] ?? 'Atividade';
            }

            return $item;
        }, $topico['itens']);

        // Item aberto: qualquer item da unidade (conteúdo ou atividade); sem escolha, o primeiro vídeo.
        $itens = array_values(array_filter($itens, fn ($i) => $i['tipo'] !== 'atividade' || $i['atividade']));
        $atual = collect($itens)->firstWhere('id', $request->query('item'))
            ?? collect($itens)->firstWhere('tipo', 'video')
            ?? ($itens[0] ?? null);

        $posicao = array_search($topicoId, array_column($topicos, 'id'), true);

        // Anterior/próximo item a item, na ordem cadastrada no SIGAA. Atividade bloqueada não vira link (o motivo aparece).
        $vizinho = function (int $passo) use ($itens, $atual) {
            $i = $atual ? array_search($atual['id'], array_column($itens, 'id'), true) : false;
            $item = $i === false ? null : ($itens[$i + $passo] ?? null);

            return $item ? [
                'id' => $item['id'],
                'titulo' => $item['titulo'],
                'tipo' => $item['tipo'] === 'atividade' ? $item['atividade']['tipo'] : $item['tipo'],
                'bloqueio' => $item['tipo'] === 'atividade' ? $item['atividade']['bloqueio'] : null,
            ] : null;
        };

        $papel = $this->papelNaTurma($turma);
        $equipe = $papel !== 'discente';
        $polo = $equipe ? ($this->vinculo($turma)['polo'] ?? null) : ($this->usuario()['polo'] ?? null);

        // Polos separados (como os grupos da UAB): perguntas de alunos fora do escopo não aparecem, nem as respostas a elas.
        // Equipe: polo ou subgrupo (Escopo). Aluno: os colegas do mesmo grupo (subgrupo ou polo).
        $posts = collect($sigaa->forum($turmaId, $topicoId));
        $doPolo = $equipe
            ? app(\App\Services\Escopo::class)->alunosDaEquipe($turma, $this->vinculo($turma))
            : app(\App\Services\Escopo::class)->colegasDoAluno($turmaId, $matricula, $polo);
        if ($doPolo !== null) {
            $foraDoPolo = $posts->where('papel', 'discente')->reject(fn ($p) => in_array($p['matricula'] ?? null, $doPolo, true))->pluck('id')->all();
            $posts = $posts->reject(fn ($p) => in_array($p['id'], $foraDoPolo, true) || in_array($p['resposta_a'], $foraDoPolo, true));
        }

        return Inertia::render('SalaDeAula/Show', [
            'turma' => $turma,
            'topico' => array_diff_key($topico, ['itens' => 1]) + $acomp->statusTopico($topico, $atividades->values()->all()) + ['bloqueio' => $bloqueios['topico:'.$topicoId]['motivo'] ?? null],
            'itens' => $itens,
            'atual' => $atual,
            'anterior' => $topicos[$posicao - 1]['id'] ?? null,
            'proximo' => $topicos[$posicao + 1]['id'] ?? null,
            'item_anterior' => $vizinho(-1),
            'item_proximo' => $vizinho(1),
            // No fim da unidade, o próximo passo é a unidade seguinte.
            'proxima_unidade' => isset($topicos[$posicao + 1]) ? ['id' => $topicos[$posicao + 1]['id'], 'titulo' => $topicos[$posicao + 1]['titulo']] : null,
            'total_topicos' => count($topicos),
            'forum' => $posts->map(
                fn ($p) => ['papel_rotulo' => $p['papel_rotulo'] ?? $turma['oferta']['rotulos'][$p['papel']] ?? null] + $p,
            )->values()->all(),
            'papel' => $papel,
            // Modo equipe: sem progresso nem botões de entrega; o fórum vira a fila de dúvidas.
            'equipe' => $equipe,
            'responde' => in_array($papel, self::RESPONDE, true),
            'polo' => $polo,
        ]);
    }
}
