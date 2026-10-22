<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Models\MensagemEquipe;
use App\Models\PesoFrequencia;
use App\Models\RegraConclusao;
use App\Models\Restricao;
use App\Services\Acompanhamento;
use App\Services\Avisos;
use App\Services\Conclusao;
use App\Services\Escopo;
use App\Services\Frequencia;
use App\Services\Liberacao;
use App\Services\Ofertas;
use App\Services\Participantes;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Visão da equipe da turma: professor, mediação, acompanhamento, intérprete e monitoria. */
class TurmaController extends Controller
{
    /** Quem lança notas e registra presença: o professor e a mediação pedagógica (a do polo, só no seu polo). */
    private const LANCA_NOTAS = ['regente', 'mediador'];

    private const REGISTRA_PRESENCA = ['regente', 'mediador'];

    public function show(SigaaGateway $sigaa, Acompanhamento $acomp, Participantes $participantes, Escopo $escopo, Liberacao $liberacao, Frequencia $frequencia, string $turmaId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_if($this->usuario()['perfil'] === 'discente', 403);

        $vinculo = $this->vinculo($turma);
        $papel = $vinculo['papel'];
        $polo = $vinculo['polo'] ?? null;
        $atividades = $sigaa->atividades($turmaId);

        // Quem atua num polo, ou num subgrupo dele, só recebe os seus alunos (Escopo).
        // Grupos de atividade montados no SIGAA, mostrados junto de cada aluno.
        $grupos = app(Ofertas::class)->gruposDeAtividade($turma);
        $visiveis = $escopo->alunosDaEquipe($turma, $vinculo);
        $alunos = collect(Escopo::filtrar($acomp->painelTurma($turma), $visiveis))
            ->map(fn ($a) => $a + ['grupos' => array_values(array_map(fn ($g) => $g['nome'], array_filter($grupos, fn ($g) => in_array($a['matricula'], $g['membros'], true))))])
            ->values()
            ->all();
        $doPolo = array_column($alunos, 'matricula');
        // EaD: frequência pela conclusão das atividades (Nota Técnica 6/2025).
        $ead = $turma['oferta']['tipo_oferta'] === 'ead';

        return Inertia::render('Docente/Turma', [
            'turma' => $turma,
            'papel' => $papel,
            'papel_rotulo' => $vinculo['papel_rotulo'],
            'polo' => $polo,
            'subgrupo' => $escopo->nomesDosSubgrupos($turmaId, $vinculo['login']),
            'pode' => [
                'lancar_notas' => in_array($papel, self::LANCA_NOTAS, true),
                'registrar_presenca' => in_array($papel, self::REGISTRA_PRESENCA, true),
                // Liberação por regra: quem monta a disciplina decide.
                'liberar' => $papel === 'regente',
                'pesos_frequencia' => $papel === 'regente',
            ],
            'alunos' => $alunos,
            'duvidas' => $acomp->duvidasSemResposta($turmaId, $visiveis),
            'frequencia' => $ead ? [
                'tipos' => $frequencia->tipos(),
                'itens' => $frequencia->configuracao($turmaId),
                'resumo' => $frequencia->resumo($turmaId),
                'alunos' => $frequencia->daTurma($turmaId, $doPolo),
                'no_sigaa' => array_intersect_key($sigaa->frequenciaPercentual($turmaId), array_flip($doPolo)),
            ] : null,
            'liberacao' => [
                'regras' => $liberacao->regras($turmaId),
                'conclusao' => app(Conclusao::class)->configuracao($turmaId),
                'topicos' => array_map(fn ($t) => ['id' => $t['id'], 'titulo' => $t['titulo']], $sigaa->topicos($turmaId)),
                'atividades' => array_values(array_map(fn ($a) => ['id' => $a['id'], 'titulo' => $a['titulo'], 'tipo' => $a['tipo'], 'topico_id' => $a['topico_id']], $atividades)),
            ],
            'avaliacoes' => array_map(
                fn ($av) => ['notas' => array_intersect_key($av['notas'], array_flip($doPolo))] + $av,
                $sigaa->avaliacoes($turmaId),
            ),
            'topicos' => array_map(fn ($t) => ['id' => $t['id'], 'titulo' => $t['titulo'], 'inicio' => $t['inicio'], 'fim' => $t['fim']], $sigaa->topicos($turmaId)),
            'encontros' => array_values(array_map(
                fn ($a) => ['presencas' => array_intersect_key($a['presencas'] ?? [], array_flip($doPolo))] + $a,
                array_filter($atividades, fn ($a) => $a['tipo'] === 'encontro'),
            )),
            'mensagens' => MensagemEquipe::where('turma_id', $turmaId)->orderBy('created_at')->get(),
            'participantes' => $participantes->daTurma($turma, $this->usuario()),
        ]);
    }

    /** Envia ao SIGAA as notas digitadas na lista (uma avaliação, vários alunos). O AVA só faz a entrada; o resto é do SIGAA. */
    public function lancarNotas(Request $request, SigaaGateway $sigaa, Escopo $escopo, Avisos $avisos, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $vinculo = $this->vinculo($turma);
        abort_unless(in_array($vinculo['papel'], self::LANCA_NOTAS, true), 403, 'Seu papel nesta turma não lança notas.');

        $avaliacoes = collect($sigaa->avaliacoes($turmaId))->keyBy('id');
        // Quem atua num polo ou subgrupo lança só para os seus alunos.
        $alunos = $escopo->alunosDaEquipe($turma, $vinculo) ?? collect($sigaa->participantes($turmaId))->pluck('matricula')->all();

        $dados = $request->validate([
            'avaliacao_id' => ['required', Rule::in($avaliacoes->keys()->all())],
            'notas' => ['required', 'array', 'min:1', 'max:500'],
            'notas.*.matricula' => ['required', 'distinct', Rule::in($alunos)],
            'notas.*.nota' => ['required', 'numeric', 'min:0', 'max:10'],
        ], [
            'notas.required' => 'Digite ao menos uma nota antes de enviar.',
            'notas.*.nota.required' => 'Preencha a nota ou apague o campo.',
            'notas.*.nota.min' => 'A nota vai de 0 a 10.',
            'notas.*.nota.max' => 'A nota vai de 0 a 10.',
        ]);

        foreach ($dados['notas'] as $n) {
            $sigaa->lancarNota($turmaId, $dados['avaliacao_id'], $n['matricula'], (float) $n['nota'], null, $this->usuario());
        }

        $total = count($dados['notas']);

        // Aviso ao aluno: a nota está no SIGAA (a consolidação continua sendo do professor).
        $nomeAvaliacao = \App\Sigaa\Destaque::limpar($avaliacoes[$dados['avaliacao_id']]['nome']);
        foreach ($dados['notas'] as $n) {
            $avisos->enviar(['m:'.$n['matricula']], 'nota_lancada', "Nota da {$nomeAvaliacao} registrada", number_format((float) $n['nota'], 1, ',', '').' em '.\App\Sigaa\Destaque::limpar($turma['codigo']).'. A média e a situação final são consolidadas pelo professor, no SIGAA.', "/disciplinas/{$turmaId}?aba=notas", $turmaId);
        }

        return back()->with('sucesso', $total === 1 ? '1 nota enviada ao SIGAA.' : "{$total} notas enviadas ao SIGAA.");
    }

    public function registrarPresenca(Request $request, SigaaGateway $sigaa, Escopo $escopo, string $turmaId, string $atividadeId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $vinculo = $this->vinculo($turma);
        abort_unless(in_array($vinculo['papel'], self::REGISTRA_PRESENCA, true), 403, 'Seu papel nesta turma não registra presença.');

        $encontro = collect($sigaa->atividades($turmaId))->where('tipo', 'encontro')->firstWhere('id', $atividadeId) ?? abort(404);
        abort_if(now()->lt($encontro['prazo']), 422, 'A presença só pode ser registrada depois do início da aula.');

        // Quem atua num polo ou subgrupo registra só os seus alunos.
        $alunos = $escopo->alunosDaEquipe($turma, $vinculo) ?? collect($sigaa->participantes($turmaId))->pluck('matricula')->all();

        $dados = $request->validate([
            'presentes' => ['present', 'array'],
            'presentes.*' => ['string', Rule::in($alunos)],
        ]);

        $presencas = array_map(fn ($m) => in_array($m, $dados['presentes'], true), array_combine($alunos, $alunos));
        $sigaa->registrarPresenca($turmaId, $atividadeId, $presencas, $this->usuario());

        return back()->with('sucesso', 'Presença registrada no SIGAA: '.count($dados['presentes']).' de '.count($alunos).' alunos.');
    }

    /** Regra de liberação de uma unidade ou atividade (o SIGAA não tem; fica no AVA). Só o professor. */
    public function salvarRestricao(Request $request, SigaaGateway $sigaa, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->papelNaTurma($turma) === 'regente', 403, 'Só o professor define a liberação.');

        $topicos = array_column($sigaa->topicos($turmaId), 'id');
        $atividades = array_column($sigaa->atividades($turmaId), 'id');
        $avaliacoes = array_column($sigaa->avaliacoes($turmaId), 'id');

        $dados = $request->validate([
            'alvo_tipo' => ['required', 'in:topico,atividade'],
            'alvo_id' => ['required', Rule::in($request->input('alvo_tipo') === 'topico' ? $topicos : $atividades)],
            'condicao' => ['required', 'in:concluir,nota'],
            'ref_id' => ['required', Rule::in($request->input('condicao') === 'nota' ? $avaliacoes : $atividades), Rule::notIn([$request->input('alvo_id')])],
            'nota_minima' => ['nullable', 'required_if:condicao,nota', 'numeric', 'min:0', 'max:10'],
        ], [
            'ref_id.required' => $request->input('condicao') === 'nota' ? 'Escolha a avaliação.' : 'Escolha a atividade a concluir.',
            'ref_id.not_in' => 'A atividade não pode depender dela mesma.',
            'nota_minima.required_if' => 'Informe a nota mínima.',
        ]);

        Restricao::updateOrCreate(
            ['turma_id' => $turmaId, 'alvo_tipo' => $dados['alvo_tipo'], 'alvo_id' => $dados['alvo_id']],
            ['condicao' => $dados['condicao'], 'ref_id' => $dados['ref_id'], 'nota_minima' => $dados['condicao'] === 'nota' ? $dados['nota_minima'] : null, 'criado_por' => $this->usuario()['login']],
        );

        return back()->with('sucesso', 'Regra de liberação salva.');
    }

    /** Tipos e pesos da frequência da EaD. Só o professor. */
    public function salvarPesos(Request $request, SigaaGateway $sigaa, Frequencia $frequencia, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->papelNaTurma($turma) === 'regente' && $turma['oferta']['tipo_oferta'] === 'ead', 403);

        $dados = $request->validate([
            'itens' => ['present', 'array'],
            'itens.*.atividade_id' => ['required', Rule::in(array_column($sigaa->atividades($turmaId), 'id'))],
            'itens.*.tipo' => ['nullable', Rule::in(array_keys($frequencia->tipos()))],
            'itens.*.peso' => ['nullable', 'required_with:itens.*.tipo', 'numeric', 'min:0', 'max:100'],
        ], ['itens.*.peso.required_with' => 'Informe o peso.']);

        $total = collect($dados['itens'])->filter(fn ($i) => $i['tipo'] ?? null)->sum('peso');
        if ($total > 100) {
            return back()->withErrors(['itens' => "Os pesos somam {$total}%. O total não pode passar de 100%."]);
        }

        foreach ($dados['itens'] as $i) {
            if ($i['tipo'] ?? null) {
                PesoFrequencia::updateOrCreate(['turma_id' => $turmaId, 'atividade_id' => $i['atividade_id']], ['tipo' => $i['tipo'], 'peso' => $i['peso'], 'atualizado_por' => $this->usuario()['login']]);
            } else {
                PesoFrequencia::where('turma_id', $turmaId)->where('atividade_id', $i['atividade_id'])->delete();
            }
        }

        return back()->with('sucesso', 'Pesos da frequência salvos.');
    }

    /** Grava no SIGAA o % de frequência de cada aluno (substitui a integração do bloco de progresso do Moodle). */
    public function enviarFrequencia(SigaaGateway $sigaa, Frequencia $frequencia, Escopo $escopo, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->papelNaTurma($turma) === 'regente' && $turma['oferta']['tipo_oferta'] === 'ead', 403);
        abort_unless($frequencia->resumo($turmaId)['configurada'], 422, 'Configure os pesos antes de enviar.');

        $alunos = collect($sigaa->participantes($turmaId))->pluck('matricula')->all();
        $percentuais = array_filter($frequencia->daTurma($turmaId, $alunos), fn ($p) => $p !== null);
        $sigaa->registrarFrequenciaPercentual($turmaId, $percentuais, $this->usuario());

        return back()->with('sucesso', 'Frequência de '.count($percentuais).' alunos registrada no SIGAA.');
    }

    /** Regras de conclusão por atividade. Igual ao padrão do tipo, a linha é apagada. Só o professor. */
    public function salvarConclusao(Request $request, SigaaGateway $sigaa, Conclusao $conclusao, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->papelNaTurma($turma) === 'regente', 403);

        $atividades = collect($sigaa->atividades($turmaId))->keyBy('id');
        $dados = $request->validate([
            'itens' => ['present', 'array'],
            'itens.*.atividade_id' => ['required', Rule::in($atividades->keys()->all())],
            'itens.*.regra' => ['required', Rule::in(Conclusao::REGRAS)],
            'itens.*.minimo_postagens' => ['nullable', 'integer', 'min:1', 'max:10'],
            'itens.*.minimo_respostas' => ['nullable', 'integer', 'min:0', 'max:10'],
            'itens.*.nota_minima' => ['nullable', 'required_if:itens.*.regra,nota', 'numeric', 'min:0', 'max:10'],
        ]);

        foreach ($dados['itens'] as $i) {
            $atividade = $atividades[$i['atividade_id']];
            abort_unless(in_array($i['regra'], $conclusao->regrasDoTipo($atividade['tipo']), true), 422, 'Regra que não se aplica a este tipo de atividade.');

            $regra = ['regra' => $i['regra']] + match ($i['regra']) {
                'postar_e_responder' => ['minimo_postagens' => $i['minimo_postagens'] ?? 1, 'minimo_respostas' => $i['minimo_respostas'] ?? 1],
                'nota' => ['nota_minima' => $i['nota_minima']],
                default => [],
            };
            $chave = ['turma_id' => $turmaId, 'atividade_id' => $i['atividade_id']];
            if ($regra == $conclusao->padrao($atividade)) {
                RegraConclusao::where($chave)->delete();
            } else {
                RegraConclusao::updateOrCreate($chave, $regra + ['minimo_postagens' => null, 'minimo_respostas' => null, 'nota_minima' => null, 'atualizado_por' => $this->usuario()['login']]);
            }
        }

        return back()->with('sucesso', 'Regras de conclusão salvas.');
    }

    public function removerRestricao(string $turmaId, Restricao $restricao)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->papelNaTurma($turma) === 'regente' && $restricao->turma_id === $turmaId, 403);
        $restricao->delete();

        return back()->with('sucesso', 'Regra removida: a liberação volta a seguir só o SIGAA.');
    }

    /** Conversa da equipe, fora da vista dos alunos. Fica no AVA como registro da interação (IACG 2.15). */
    public function mensagem(Request $request, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_if($this->usuario()['perfil'] === 'discente', 403);
        $vinculo = $this->vinculo($turma);

        $dados = $request->validate([
            'texto' => ['required', 'string', 'min:3', 'max:5000'],
            'resposta_a' => ['nullable', 'integer', Rule::exists('mensagens_equipe', 'id')->where('turma_id', $turmaId)],
        ], [
            'texto.required' => 'Escreva a mensagem antes de enviar.',
        ]);

        MensagemEquipe::create($dados + [
            'turma_id' => $turmaId,
            'autor_login' => $this->usuario()['login'],
            'autor_nome' => $this->usuario()['nome'],
            'autor_papel' => $vinculo['papel_rotulo'],
        ]);

        return back()->with('sucesso', 'Mensagem enviada à equipe da turma.');
    }
}
