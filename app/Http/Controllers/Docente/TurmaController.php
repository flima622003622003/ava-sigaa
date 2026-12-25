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
use App\Sigaa\Destaque;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Visão da equipe da turma: professor, mediação, acompanhamento, intérprete e monitoria. */
class TurmaController extends Controller
{
    // Quem faz o quê vem do papel (Administração › Papéis e permissões); o professor do SIGAA pode tudo.

    /** Atividades com envio (as aulas e encontros têm presença, não envio). */
    private const COM_ENVIO = ['tarefa', 'questionario', 'forum'];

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
                'lancar_notas' => $this->pode($turma, 'notas_lancar'),
                'registrar_presenca' => $this->pode($turma, 'presenca_registrar'),
                'liberar' => $this->pode($turma, 'liberacao'),
                'pesos_frequencia' => $this->pode($turma, 'frequencia_pesos'),
                'mensagem' => $this->pode($turma, 'mensagens'),
            ] + \App\Services\Permissoes::mapa($vinculo),
            // Resumo de envios por atividade, no escopo de quem vê (sem lista de nomes: ela fica na página da atividade).
            'envios' => ! $this->pode($turma, 'envios_ver') ? [] : array_values(array_map(function ($a) use ($turmaId, $doPolo) {
                $r = $this->resumoEnvios($turmaId, $a, $doPolo);

                return ['id' => $a['id'], 'titulo' => $a['titulo'], 'tipo' => $a['tipo'], 'prazo' => $a['prazo'], 'topico_id' => $a['topico_id']]
                    + array_diff_key($r, ['alunos' => 1]) + ['sem_envio' => array_column(array_filter($r['alunos'], fn ($x) => in_array($x['situacao'], ['sem_envio', 'atrasado'], true)), 'matricula')];
            }, array_filter($atividades, fn ($a) => in_array($a['tipo'], self::COM_ENVIO, true)))),
            // Sem "ver as notas", as notas saem do resumo de cada aluno (a situação continua).
            'alunos' => $this->pode($turma, 'notas_ver') || $this->pode($turma, 'notas_lancar') ? $alunos : array_map(fn ($a) => ['resumo' => ['notas' => []] + $a['resumo']] + $a, $alunos),
            'duvidas' => $acomp->duvidasSemResposta($turmaId, $visiveis),
            'frequencia' => $ead ? [
                'tipos' => $frequencia->tipos(),
                'itens' => $frequencia->configuracao($turmaId),
                'resumo' => $frequencia->resumo($turmaId),
                'alunos' => $frequencia->daTurma($turmaId, $doPolo),
                // Visão geral dos estudantes (como no Moodle): barra por peso, % e última vez.
                'visao_geral' => $frequencia->visaoGeral($turmaId, $doPolo),
                'no_sigaa' => array_intersect_key($sigaa->frequenciaPercentual($turmaId), array_flip($doPolo)),
            ] : null,
            'liberacao' => [
                'regras' => $liberacao->regras($turmaId),
                'conclusao' => app(Conclusao::class)->configuracao($turmaId),
                'topicos' => array_map(fn ($t) => ['id' => $t['id'], 'titulo' => $t['titulo']], $sigaa->topicos($turmaId)),
                'atividades' => array_values(array_map(fn ($a) => ['id' => $a['id'], 'titulo' => $a['titulo'], 'tipo' => $a['tipo'], 'topico_id' => $a['topico_id']], $atividades)),
            ],
            'avaliacoes' => array_map(
                fn ($av) => ['notas' => $this->pode($turma, 'notas_ver') || $this->pode($turma, 'notas_lancar') ? array_intersect_key($av['notas'], array_flip($doPolo)) : []] + $av,
                $sigaa->avaliacoes($turmaId),
            ),
            'topicos' => array_map(fn ($t) => ['id' => $t['id'], 'titulo' => $t['titulo'], 'inicio' => $t['inicio'], 'fim' => $t['fim']], $sigaa->topicos($turmaId)),
            'encontros' => array_values(array_map(
                fn ($a) => ['presencas' => array_intersect_key($a['presencas'] ?? [], array_flip($doPolo))] + $a,
                array_filter($atividades, fn ($a) => $a['tipo'] === 'encontro'),
            )),
            'mensagens' => $this->pode($turma, 'conversa_equipe') ? MensagemEquipe::where('turma_id', $turmaId)->orderBy('created_at')->get() : [],
            'participantes' => $participantes->daTurma($turma, $this->usuario()),
            // Correções da proposta V3: entregas enviadas e sem nota no SIGAA, no escopo de quem vê.
            'correcoes' => $this->pode($turma, 'envios_ver') ? app(\App\Services\Pendencias::class)->correcoes([$turma], $this->usuario()['login']) : [],
        ]);
    }

    /** Envia ao SIGAA as notas digitadas na lista (uma avaliação, vários alunos). O AVA só faz a entrada; o resto é do SIGAA. */
    public function lancarNotas(Request $request, SigaaGateway $sigaa, Escopo $escopo, Avisos $avisos, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $vinculo = $this->vinculo($turma);
        abort_unless($this->pode($turma, 'notas_lancar'), 403, 'Seu papel nesta turma não lança notas.');

        $avaliacoes = collect($sigaa->avaliacoes($turmaId))->keyBy('id');
        // Quem atua num polo ou subgrupo lança só para os seus alunos.
        $alunos = $escopo->alunosDaEquipe($turma, $vinculo) ?? collect($sigaa->participantes($turmaId))->pluck('matricula')->all();

        $dados = $this->validarNotas($request, $alunos, ['avaliacao_id' => ['required', Rule::in($avaliacoes->keys()->all())]]);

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

    /**
     * Envia ao SIGAA as notas de uma atividade corrigida por pessoa (fórum ou tarefa). No questionário a nota é
     * calculada pelo SIGAA e aqui só aparece.
     */
    public function lancarNotasDaAtividade(Request $request, SigaaGateway $sigaa, Escopo $escopo, Avisos $avisos, string $turmaId, string $atividadeId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->pode($turma, 'notas_lancar'), 403, 'Seu papel nesta turma não lança notas.');
        $atividade = collect($sigaa->atividades($turmaId))->firstWhere('id', $atividadeId) ?? abort(404);
        abort_unless(self::notaPeloAva($atividade), 422, 'A nota desta atividade não é lançada pelo AVA.');

        // Só quem participou ou enviou, e só os alunos de quem lança (polo ou subgrupo).
        $enviaram = array_map('strval', array_keys($sigaa->envios($turmaId, $atividadeId)));
        $visiveis = $escopo->alunosDaEquipe($turma, $this->vinculo($turma));
        $dados = $this->validarNotas($request, $visiveis === null ? $enviaram : array_values(array_intersect($enviaram, $visiveis)));

        $titulo = Destaque::limpar($atividade['titulo']);
        foreach ($dados['notas'] as $n) {
            $sigaa->lancarNotaDaAtividade($turmaId, $atividadeId, $n['matricula'], (float) $n['nota'], $this->usuario());
            $avisos->enviar(['m:'.$n['matricula']], 'nota_lancada', "Nota registrada: {$titulo}", number_format((float) $n['nota'], 1, ',', '').' em '.Destaque::limpar($turma['codigo']).'. A nota da avaliação é consolidada pelo professor, no SIGAA.', "/disciplinas/{$turmaId}/aulas/{$atividade['topico_id']}?atividade={$atividadeId}", $turmaId);
        }

        app(Conclusao::class)->esquecerEnvios($turmaId, $atividadeId);
        $total = count($dados['notas']);

        return back()->with('sucesso', $total === 1 ? '1 nota enviada ao SIGAA.' : "{$total} notas enviadas ao SIGAA.");
    }

    /** Fórum e tarefa que valem nota: a equipe digita no AVA. */
    private static function notaPeloAva(array $atividade): bool
    {
        return in_array($atividade['tipo'], ['forum', 'tarefa'], true) && $atividade['avaliacao'];
    }

    private function validarNotas(Request $request, array $alunos, array $regras = []): array
    {
        return $request->validate($regras + [
            'notas' => ['required', 'array', 'min:1', 'max:500'],
            'notas.*.matricula' => ['required', 'distinct', Rule::in($alunos)],
            'notas.*.nota' => ['required', 'numeric', 'min:0', 'max:10'],
        ], [
            'notas.required' => 'Digite ao menos uma nota antes de enviar.',
            'notas.*.nota.required' => 'Preencha a nota ou apague o campo.',
            'notas.*.nota.min' => 'A nota vai de 0 a 10.',
            'notas.*.nota.max' => 'A nota vai de 0 a 10.',
        ]);
    }

    public function registrarPresenca(Request $request, SigaaGateway $sigaa, Escopo $escopo, string $turmaId, string $atividadeId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $vinculo = $this->vinculo($turma);
        abort_unless($this->pode($turma, 'presenca_registrar'), 403, 'Seu papel nesta turma não registra presença.');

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
        abort_unless($this->pode($turma, 'liberacao'), 403, 'Seu papel nesta turma não define a liberação.');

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
        abort_unless($this->pode($turma, 'frequencia_pesos') && $turma['oferta']['tipo_oferta'] === 'ead', 403);

        $dados = $request->validate([
            'itens' => ['present', 'array'],
            // Atividades e materiais (itens do tópico), como as "atividades selecionadas" do bloco do Moodle.
            'itens.*.atividade_id' => ['required', Rule::in(array_column($frequencia->itens($turmaId), 'id'))],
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
        abort_unless($this->pode($turma, 'frequencia_pesos') && $turma['oferta']['tipo_oferta'] === 'ead', 403);
        abort_unless($frequencia->resumo($turmaId)['configurada'], 422, 'Configure os pesos antes de enviar.');

        $alunos = collect($sigaa->participantes($turmaId))->pluck('matricula')->all();
        $percentuais = array_filter($frequencia->daTurma($turmaId, $alunos), fn ($p) => $p !== null);
        $sigaa->registrarFrequenciaPercentual($turmaId, $percentuais, $this->usuario());

        return back()->with('sucesso', 'Frequência de '.count($percentuais).' alunos registrada no SIGAA.');
    }

    /** Resumo de envios de uma tarefa, questionário ou fórum (F12), no escopo de quem vê. */
    public function atividade(SigaaGateway $sigaa, Escopo $escopo, string $turmaId, string $atividadeId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_if($this->usuario()['perfil'] === 'discente', 403);
        $vinculo = $this->vinculo($turma);

        $atividade = collect($sigaa->atividades($turmaId))->firstWhere('id', $atividadeId);
        abort_unless($atividade && in_array($atividade['tipo'], self::COM_ENVIO, true), 404);
        abort_unless($this->pode($turma, 'envios_ver'), 403, 'Seu papel nesta turma não vê os envios.');

        $visiveis = array_column(Escopo::filtrar($sigaa->participantes($turmaId), $escopo->alunosDaEquipe($turma, $vinculo)), 'matricula');

        return Inertia::render('Docente/Atividade', [
            'turma' => $turma,
            'atividade' => $atividade + ['conclusao' => 'Para concluir: '.app(Conclusao::class)->texto(app(Conclusao::class)->regra($turmaId, $atividade))],
            'resumo' => $this->resumoEnvios($turmaId, $atividade, $visiveis),
            'polo' => $vinculo['polo'] ?? null,
            'subgrupo' => $escopo->nomesDosSubgrupos($turmaId, $vinculo['login']),
            'pode' => ['mensagem' => $this->pode($turma, 'mensagens'), 'lancar_notas' => $this->pode($turma, 'notas_lancar')],
            'nota_pelo_ava' => self::notaPeloAva($atividade),
            'unidade' => collect($sigaa->topicos($turmaId))->firstWhere('id', $atividade['topico_id']),
        ]);
    }

    /**
     * Mensagem em lote aos alunos do escopo (F03): o grupo todo, quem está em Atenção ou Risco, ou quem não enviou
     * uma atividade. Vira aviso no sininho (e e-mail, quando houver). Os destinatários são calculados aqui, nunca
     * vindos da tela.
     */
    public function mensagemAoGrupo(Request $request, SigaaGateway $sigaa, Acompanhamento $acomp, Escopo $escopo, Avisos $avisos, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $vinculo = $this->vinculo($turma);
        abort_unless($this->pode($turma, 'mensagens'), 403, 'Seu papel nesta turma não manda mensagens aos alunos.');

        $atividades = collect($sigaa->atividades($turmaId))->whereIn('tipo', self::COM_ENVIO);
        $dados = $request->validate([
            'destinatarios' => ['required', Rule::in(['todos', 'atencao', 'sem_envio', 'selecionados'])],
            'matriculas' => ['nullable', 'required_if:destinatarios,selecionados', 'array', 'max:500'],
            'matriculas.*' => ['string'],
            'atividade_id' => ['nullable', 'required_if:destinatarios,sem_envio', Rule::in($atividades->pluck('id')->all())],
            'texto' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'texto.required' => 'Escreva a mensagem.',
            'texto.min' => 'A mensagem está curta demais.',
            'atividade_id.required_if' => 'Escolha a atividade.',
        ]);

        $visiveis = array_column(Escopo::filtrar($sigaa->participantes($turmaId), $escopo->alunosDaEquipe($turma, $vinculo)), 'matricula');
        $para = match ($dados['destinatarios']) {
            'atencao' => array_column(array_filter(Escopo::filtrar($acomp->painelTurma($turma), $visiveis), fn ($a) => $a['nivel'] !== 'em_dia'), 'matricula'),
            // Selecionados na tabela: só os que estão no escopo de quem manda (o resto é ignorado).
            'selecionados' => array_values(array_intersect($visiveis, $dados['matriculas'] ?? [])),
            'sem_envio' => array_column(array_filter($this->resumoEnvios($turmaId, $atividades->firstWhere('id', $dados['atividade_id']), $visiveis)['alunos'], fn ($a) => in_array($a['situacao'], ['sem_envio', 'atrasado'], true)), 'matricula'),
            default => $visiveis,
        };
        if (! $para) {
            return back()->withErrors(['destinatarios' => 'Ninguém se encaixa nesse grupo agora. Nada foi enviado.']);
        }

        $nome = Destaque::limpar($this->usuario()['nome']);
        $n = $avisos->enviar(array_map(fn ($m) => 'm:'.$m, $para), 'mensagem', "Mensagem de {$nome} · ".Destaque::limpar($turma['codigo']), $dados['texto'], "/disciplinas/{$turmaId}", $turmaId, null, $this->usuario()['login']);

        return back()->with('sucesso', 'Mensagem enviada a '.$n.($n === 1 ? ' aluno' : ' alunos').'. Ela aparece no sininho de cada um.');
    }

    /**
     * Números e lista de uma atividade no escopo: enviados, a avaliar (enviado e sem nota), atrasados (sem envio e
     * prazo vencido), sem envio (ainda no prazo). A nota é a que está no SIGAA para a atividade.
     */
    private function resumoEnvios(string $turmaId, array $atividade, array $matriculas): array
    {
        $envios = app(Conclusao::class)->enviosDe($turmaId, $atividade['id']);
        $vencida = \Illuminate\Support\Carbon::parse($atividade['prazo'])->isPast();
        $nomes = collect(app(SigaaGateway::class)->participantes($turmaId))->keyBy('matricula');

        $alunos = collect($matriculas)->map(function ($m) use ($envios, $vencida, $nomes, $atividade) {
            $e = $envios[$m] ?? null;
            $situacao = match (true) {
                $e && $e['nota'] !== null => 'avaliado',
                $e !== null => $atividade['tipo'] === 'forum' && ! $atividade['avaliacao'] ? 'enviado' : 'a_avaliar',
                $vencida => 'atrasado',
                default => 'sem_envio',
            };

            return ['matricula' => $m, 'nome' => $nomes[$m]['nome'] ?? $m, 'polo' => $nomes[$m]['polo'] ?? null, 'situacao' => $situacao,
                'enviado_em' => $e['enviado_em'] ?? null, 'nota' => $e['nota'] ?? null, 'avaliado_em' => $e['avaliado_em'] ?? null, 'lancada_por' => $e['lancada_por'] ?? null,
                'texto' => $e['texto'] ?? null, 'arquivo' => $e['arquivo'] ?? null];
        })->sortBy(fn ($a) => [['atrasado' => 0, 'a_avaliar' => 1, 'sem_envio' => 2, 'enviado' => 3, 'avaliado' => 4][$a['situacao']], Destaque::limpar($a['nome'])])->values();

        return [
            'participantes' => $alunos->count(),
            'enviados' => $alunos->whereNotNull('enviado_em')->count(),
            'a_avaliar' => $alunos->where('situacao', 'a_avaliar')->count(),
            'atrasados' => $alunos->where('situacao', 'atrasado')->count(),
            'encerrada' => $vencida,
            'alunos' => $alunos->all(),
        ];
    }

    /** Regras de conclusão por atividade. Igual ao padrão do tipo, a linha é apagada. Só o professor. */
    public function salvarConclusao(Request $request, SigaaGateway $sigaa, Conclusao $conclusao, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->pode($turma, 'liberacao'), 403);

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
        abort_unless($this->pode($turma, 'liberacao') && $restricao->turma_id === $turmaId, 403);
        $restricao->delete();

        return back()->with('sucesso', 'Regra removida: a liberação volta a seguir só o SIGAA.');
    }

    /** Conversa da equipe, fora da vista dos alunos. Fica no AVA como registro da interação (IACG 2.15). */
    public function mensagem(Request $request, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_if($this->usuario()['perfil'] === 'discente', 403);
        abort_unless($this->pode($turma, 'conversa_equipe'), 403, 'Seu papel nesta turma não participa da conversa da equipe.');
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
