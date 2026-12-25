<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Sigaa\Contracts\SigaaGateway;
use App\Support\UltimaAula;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalaDeAulaController extends Controller
{
    /** "Sala de Aula" no topo: volta à última disciplina aberta; na primeira vez, à primeira do aluno. */
    public function entrar(): RedirectResponse
    {
        $turmas = $this->usuario()['perfil'] === 'discente' ? array_column($this->turmasDoUsuario(), 'id') : [];
        if (! $turmas) {
            return redirect('/');
        }
        $ultima = UltimaAula::turma($this->usuario()['matricula']);

        return redirect('/disciplinas/'.(in_array($ultima, $turmas, true) ? $ultima : $turmas[0]));
    }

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
        $resolver = fn (array $lista) => array_values(array_filter(array_map(function ($item) use ($atividades) {
            if ($item['tipo'] === 'atividade') {
                $item['atividade'] = $atividades[$item['atividade_id']] ?? null;
                $item['titulo'] = $item['atividade']['titulo'] ?? 'Atividade';
            }

            return $item;
        }, $lista), fn ($i) => $i['tipo'] !== 'atividade' || $i['atividade']));
        $itens = $resolver($topico['itens']);

        // Item aberto: qualquer item da unidade (conteúdo ou atividade); sem escolha, o primeiro vídeo.
        // Prazos e avisos chegam pela atividade (?atividade=), sem saber o item do roteiro.
        $atual = collect($itens)->firstWhere('id', $request->query('item'))
            ?? ($request->query('atividade') ? collect($itens)->firstWhere('atividade_id', $request->query('atividade')) : null)
            ?? collect($itens)->firstWhere('tipo', 'video')
            ?? ($itens[0] ?? null);

        if ($matricula) {
            UltimaAula::guardar($matricula, $turmaId, $topicoId, $atual['id'] ?? null);
        }

        $posicao = array_search($topicoId, array_column($topicos, 'id'), true);

        // Frequência da EaD (como o bloco do Moodle): abrir o item conta como "Visualizado"; o material que conta
        // na frequência tem "Marcar como feito".
        $contaFrequencia = [];
        $feitos = [];
        if ($matricula && $turma['oferta']['tipo_oferta'] === 'ead' && ! isset($this->usuario()['ver_como'])) {
            $freq = app(\App\Services\Frequencia::class);
            $contaFrequencia = array_column($freq->contados($turmaId), 'id');
            if ($atual && ! ($topico['bloqueio'] ?? false)) {
                \App\Models\ProgressoItem::visualizou($turmaId, $atual['tipo'] === 'atividade' ? $atual['atividade_id'] : $atual['id'], $matricula);
            }
            $feitos = \App\Models\ProgressoItem::where('turma_id', $turmaId)->where('matricula', $matricula)->whereNotNull('concluido_em')->pluck('item_id')->all();
        }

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
            // O roteiro mostra a disciplina inteira: cada unidade abre e fecha na própria lista.
            'unidades' => array_map(function ($t) use ($acomp, $atividades, $bloqueios, $resolver) {
                $motivo = $bloqueios['topico:'.$t['id']]['motivo'] ?? null;

                return array_diff_key($t, ['itens' => 1, 'descricao' => 1, 'objetivos' => 1])
                    + $acomp->statusTopico($t, $atividades->values()->all())
                    + ['bloqueio' => $motivo, 'itens' => $motivo ? [] : $resolver($t['itens'])];
            }, $topicos),
            'atual' => $atual,
            // A nota da atividade aberta, como está no SIGAA; só a do próprio aluno.
            'nota_atual' => $matricula && ($atual['tipo'] ?? null) === 'atividade' ? (app(\App\Services\Conclusao::class)->enviosDe($turmaId, $atual['atividade_id'])[$matricula]['nota'] ?? null) : null,
            'matricula' => $matricula,
            // Tarefa ou questionário aberto: o que o aluno já enviou e o que falta para enviar por aqui.
            'entrega' => $matricula && in_array($atual['atividade']['tipo'] ?? null, ['tarefa', 'questionario'], true) && ! $atual['atividade']['bloqueio'] && ! isset($bloqueios['topico:'.$topicoId]['motivo']) ? [
                'envio' => app(\App\Services\Conclusao::class)->enviosDe($turmaId, $atual['atividade_id'])[$matricula] ?? null,
                'questoes' => $atual['atividade']['tipo'] === 'questionario' && $atual['atividade']['situacao'] !== 'nao_aberta' ? $sigaa->questoes($turmaId, $atual['atividade_id']) : [],
                'limite_mb' => EntregaController::limiteMb(),
                'extensoes' => EntregaController::EXTENSOES,
            ] : null,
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
            'responde' => $equipe && $this->pode($turma, 'forum_responder'),
            'polo' => $polo,
            'conta_frequencia' => $contaFrequencia,
            'feitos' => $feitos,
        ]);
    }

    /** "Marcar como feito" de um material que conta na frequência da EaD (e desfazer, como no Moodle). */
    public function feito(\Illuminate\Http\Request $request, string $turmaId, string $itemId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $matricula = $this->usuario()['matricula'] ?? abort(403);
        abort_unless($turma['oferta']['tipo_oferta'] === 'ead', 404);
        $item = collect(app(\App\Services\Frequencia::class)->contados($turmaId))->firstWhere('id', $itemId);
        abort_unless($item && $item['material'], 404);

        $feito = $request->boolean('feito');
        \App\Models\ProgressoItem::updateOrCreate(
            ['turma_id' => $turmaId, 'item_id' => $itemId, 'matricula' => $matricula],
            ['concluido_em' => $feito ? now() : null] + (\App\Models\ProgressoItem::where(['turma_id' => $turmaId, 'item_id' => $itemId, 'matricula' => $matricula])->exists() ? [] : ['visualizado_em' => now()]),
        );

        return back()->with('sucesso', $feito ? 'Marcado como feito. Conta na sua frequência.' : 'Desmarcado.');
    }
}
