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
            ->keyBy('id');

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
