<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Models\MensagemEquipe;
use App\Services\Acompanhamento;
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

    public function show(SigaaGateway $sigaa, Acompanhamento $acomp, Participantes $participantes, string $turmaId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_if($this->usuario()['perfil'] === 'discente', 403);

        $vinculo = $this->vinculo($turma);
        $papel = $vinculo['papel'];
        $polo = $vinculo['polo'] ?? null;
        $atividades = $sigaa->atividades($turmaId);

        // Quem atua em um polo (mediação, apoio, coordenação de polo) só recebe os alunos dele.
        // Grupos de atividade montados no SIGAA, mostrados junto de cada aluno.
        $grupos = app(Ofertas::class)->gruposDeAtividade($turma);
        $alunos = collect($acomp->painelTurma($turma))
            ->when($polo, fn ($c) => $c->where('polo', $polo))
            ->map(fn ($a) => $a + ['grupos' => array_values(array_map(fn ($g) => $g['nome'], array_filter($grupos, fn ($g) => in_array($a['matricula'], $g['membros'], true))))])
            ->values()
            ->all();
        $doPolo = array_column($alunos, 'matricula');

        return Inertia::render('Docente/Turma', [
            'turma' => $turma,
            'papel' => $papel,
            'papel_rotulo' => $vinculo['papel_rotulo'],
            'polo' => $polo,
            'pode' => [
                'lancar_notas' => in_array($papel, self::LANCA_NOTAS, true),
                'registrar_presenca' => in_array($papel, self::REGISTRA_PRESENCA, true),
            ],
            'alunos' => $alunos,
            'duvidas' => $acomp->duvidasSemResposta($turmaId, $polo),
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
    public function lancarNotas(Request $request, SigaaGateway $sigaa, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $vinculo = $this->vinculo($turma);
        abort_unless(in_array($vinculo['papel'], self::LANCA_NOTAS, true), 403, 'Seu papel nesta turma não lança notas.');

        $avaliacoes = collect($sigaa->avaliacoes($turmaId))->pluck('id')->all();
        // Quem atua em um polo lança só para os alunos dele.
        $alunos = collect($sigaa->participantes($turmaId))
            ->when($vinculo['polo'] ?? null, fn ($c, $polo) => $c->where('polo', $polo))
            ->pluck('matricula')
            ->all();

        $dados = $request->validate([
            'avaliacao_id' => ['required', Rule::in($avaliacoes)],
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

        return back()->with('sucesso', $total === 1 ? '1 nota enviada ao SIGAA.' : "{$total} notas enviadas ao SIGAA.");
    }

    public function registrarPresenca(Request $request, SigaaGateway $sigaa, string $turmaId, string $atividadeId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $vinculo = $this->vinculo($turma);
        abort_unless(in_array($vinculo['papel'], self::REGISTRA_PRESENCA, true), 403, 'Seu papel nesta turma não registra presença.');

        $encontro = collect($sigaa->atividades($turmaId))->where('tipo', 'encontro')->firstWhere('id', $atividadeId) ?? abort(404);
        abort_if(now()->lt($encontro['prazo']), 422, 'A presença só pode ser registrada depois do início da aula.');

        // Quem atua em um polo registra só os alunos dele.
        $alunos = collect($sigaa->participantes($turmaId))
            ->when($vinculo['polo'] ?? null, fn ($c, $polo) => $c->where('polo', $polo))
            ->pluck('matricula')
            ->all();

        $dados = $request->validate([
            'presentes' => ['present', 'array'],
            'presentes.*' => ['string', Rule::in($alunos)],
        ]);

        $presencas = array_map(fn ($m) => in_array($m, $dados['presentes'], true), array_combine($alunos, $alunos));
        $sigaa->registrarPresenca($turmaId, $atividadeId, $presencas, $this->usuario());

        return back()->with('sucesso', 'Presença registrada no SIGAA: '.count($dados['presentes']).' de '.count($alunos).' alunos.');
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
