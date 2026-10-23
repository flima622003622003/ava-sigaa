<?php

namespace App\Http\Controllers;

use App\Models\Subgrupo;
use App\Services\Acompanhamento;
use App\Services\Avisos;
use App\Services\Conclusao;
use App\Services\Escopo;
use App\Services\Liberacao;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fórum avaliativo de uma atividade, dentro do AVA (no Moodle: fórum com grupos separados, um tópico por grupo).
 * O fórum é do SIGAA; o AVA lê, grava e recorta: o aluno vê só o seu grupo (subgrupo ou polo), a equipe vê os
 * grupos do seu escopo e escolhe um.
 */
class ForumAvaliativoController extends Controller
{

    public function show(Request $request, SigaaGateway $sigaa, Acompanhamento $acomp, Conclusao $conclusao, Escopo $escopo, string $turmaId, string $atividadeId): Response
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $matricula = $this->usuario()['matricula'];
        $equipe = $this->papelNaTurma($turma) !== 'discente';
        $atividade = $this->atividade($acomp, $turmaId, $atividadeId, $equipe ? null : $matricula);

        $bloqueio = $equipe ? null : (app(Liberacao::class)->doAluno($turmaId, $matricula)['atividade:'.$atividadeId]['motivo'] ?? null);
        $visiveis = $equipe
            ? $escopo->alunosDaEquipe($turma, $this->vinculo($turma))
            : $escopo->colegasDoAluno($turmaId, $matricula, $this->usuario()['polo'] ?? null);

        // Grupo de cada aluno: subgrupo (se o polo foi dividido no AVA), senão o polo; turma sem polos não tem grupos.
        $grupoDe = $this->grupos($turmaId, $sigaa);
        $doEscopo = $visiveis === null ? $grupoDe : array_intersect_key($grupoDe, array_flip($visiveis));
        $membros = fn (string $g) => array_map('strval', array_keys($doEscopo, $g, true));
        $grupos = array_values(array_unique($doEscopo));
        sort($grupos);
        $grupo = $equipe && in_array($request->query('grupo'), $grupos, true) ? $request->query('grupo') : null;
        if ($grupo) {
            $visiveis = $membros($grupo);
        }

        $posts = $this->recortar($conclusao->forumDe($turmaId, $atividadeId), $visiveis)
            ->map(fn ($p) => $p + [
                'papel_rotulo' => $p['papel_rotulo'] ?? $turma['oferta']['rotulos'][$p['papel']] ?? null,
                'grupo' => $equipe && ! $grupo ? ($grupoDe[$p['matricula'] ?? ''] ?? null) : null,
                'meu' => $matricula !== null && ($p['matricula'] ?? null) === $matricula,
            ]);

        $encerrado = Carbon::parse($atividade['prazo'])->isPast();

        return Inertia::render('ForumAvaliativo/Show', [
            'turma' => $turma,
            'atividade' => $atividade,
            'equipe' => $equipe,
            'pode_postar' => $equipe ? $this->pode($turma, 'forum_responder') : ! $bloqueio && ! $encerrado,
            // Abrir tópico (postagem nova) é permissão à parte: no Moodle a mediação só responde.
            'pode_iniciar' => $equipe ? $this->pode($turma, 'forum_iniciar') : ! $bloqueio && ! $encerrado,
            'encerrado' => $encerrado,
            'bloqueio' => $bloqueio,
            'posts' => $bloqueio ? [] : $posts->values()->all(),
            // Aluno: o nome do seu grupo. Equipe: os grupos do seu escopo para escolher (com quantas postagens).
            'meu_grupo' => $equipe ? null : ($grupoDe[$matricula] ?? null),
            'grupos' => $equipe ? array_map(fn ($g) => [
                'nome' => $g,
                'postagens' => $this->recortar($conclusao->forumDe($turmaId, $atividadeId), $membros($g))->where('papel', 'discente')->count(),
            ], $grupos) : [],
            'grupo' => $grupo,
            'unidade' => collect($sigaa->topicos($turmaId))->first(fn ($t) => collect($t['itens'])->contains('atividade_id', $atividadeId)),
        ]);
    }

    public function store(Request $request, SigaaGateway $sigaa, Acompanhamento $acomp, Conclusao $conclusao, Escopo $escopo, Avisos $avisos, string $turmaId, string $atividadeId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        $matricula = $this->usuario()['matricula'];
        $papel = $this->papelNaTurma($turma);
        $equipe = $papel !== 'discente';
        $atividade = $this->atividade($acomp, $turmaId, $atividadeId, $equipe ? null : $matricula);

        abort_if($equipe && ! $this->pode($turma, 'forum_responder'), 403, 'Seu papel nesta turma acompanha o fórum, sem postar.');
        // Abrir tópico novo é outra permissão (no Moodle, a mediação responde mas não abre tópicos).
        abort_if($equipe && ! ($request->input('resposta_a')) && ! $this->pode($turma, 'forum_iniciar'), 403, 'Seu papel nesta turma responde no fórum, mas não abre tópicos.');
        if (! $equipe) {
            abort_if(app(Liberacao::class)->doAluno($turmaId, $matricula)['atividade:'.$atividadeId]['motivo'] ?? null, 403, 'Esta atividade ainda está bloqueada.');
            abort_if(Carbon::parse($atividade['prazo'])->isPast(), 422, 'O prazo deste fórum terminou.');
        }

        $dados = $request->validate([
            'texto' => ['required', 'string', 'min:3', 'max:5000'],
            'resposta_a' => ['nullable', 'string'],
        ], [
            'texto.required' => 'Escreva sua mensagem antes de publicar.',
            'texto.min' => 'A mensagem está curta demais.',
        ]);

        // Só se responde ao que a pessoa enxerga (o grupo dela).
        $visiveis = $equipe ? $escopo->alunosDaEquipe($turma, $this->vinculo($turma)) : $escopo->colegasDoAluno($turmaId, $matricula, $this->usuario()['polo'] ?? null);
        $alvo = null;
        if ($dados['resposta_a'] ?? null) {
            $alvo = $this->recortar($conclusao->forumDe($turmaId, $atividadeId), $visiveis)->firstWhere('id', $dados['resposta_a']);
            abort_unless($alvo && $alvo['resposta_a'] === null, 422, 'Não foi possível responder a essa postagem.');
        }

        $sigaa->responderForumDaAtividade($turmaId, $atividadeId, [
            'nome' => $this->usuario()['nome'],
            'papel' => $papel,
            'matricula' => $matricula,
            'papel_rotulo' => $equipe ? $this->vinculo($turma)['papel_rotulo'] : null,
        ], $dados['texto'], $dados['resposta_a'] ?? null);
        $conclusao->esquecerForum($turmaId, $atividadeId);

        // Aviso ao aluno quando alguém (colega ou equipe) responde à postagem dele.
        if ($alvo && ($alvo['matricula'] ?? null) && $alvo['matricula'] !== $matricula) {
            $avisos->enviar(['m:'.$alvo['matricula']], 'forum_resposta', 'Responderam à sua postagem',
                Destaque::limpar($this->usuario()['nome']).' em '.Destaque::limpar($atividade['titulo']).'.',
                "/disciplinas/{$turmaId}/atividades/{$atividadeId}/forum", $turmaId);
        }

        if ($equipe) {
            return back()->with('sucesso', 'Publicado no fórum.');
        }
        $agora = $conclusao->doAluno($turmaId, $this->atividade($acomp, $turmaId, $atividadeId, $matricula), $matricula);

        return back()->with('sucesso', $agora['concluida'] ? 'Publicado. Você concluiu esta atividade.' : 'Publicado. Falta: '.$agora['progresso'].'.');
    }

    private function atividade(Acompanhamento $acomp, string $turmaId, string $atividadeId, ?string $matricula): array
    {
        $atividade = collect($acomp->atividadesComSituacao($turmaId, $matricula))->firstWhere('id', $atividadeId);
        abort_unless($atividade && $atividade['tipo'] === 'forum', 404);

        return $matricula ? $atividade : $atividade + ['conclusao' => 'Para concluir: '.app(Conclusao::class)->texto(app(Conclusao::class)->regra($turmaId, $atividade))];
    }

    /** [matrícula => grupo]. Matrículas como texto (numa coleção, viram índice inteiro e se perdem em merge). */
    private function grupos(string $turmaId, SigaaGateway $sigaa): array
    {
        $grupoDe = [];
        foreach ($sigaa->participantes($turmaId) as $a) {
            if ($a['polo']) {
                $grupoDe[(string) $a['matricula']] = Destaque::limpar($a['polo']);
            }
        }
        foreach (Subgrupo::with('alunos')->where('turma_id', $turmaId)->get() as $s) {
            foreach ($s->alunos as $a) {
                $grupoDe[(string) $a->matricula] = $s->nome;
            }
        }

        return $grupoDe;
    }

    /** Postagens dos alunos visíveis e as da equipe; respostas a postagens fora do recorte também somem. */
    private function recortar(array $posts, ?array $visiveis)
    {
        $posts = collect($posts);
        if ($visiveis === null) {
            return $posts;
        }
        $fora = $posts->where('papel', 'discente')->reject(fn ($p) => in_array($p['matricula'] ?? null, $visiveis, true))->pluck('id')->all();

        return $posts->reject(fn ($p) => in_array($p['id'], $fora, true) || in_array($p['resposta_a'], $fora, true))->values();
    }
}
