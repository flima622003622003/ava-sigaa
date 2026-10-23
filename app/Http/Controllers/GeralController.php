<?php

namespace App\Http\Controllers;

use App\Models\AvisoAva;
use App\Models\LinkApoio;
use App\Services\Acompanhamento;
use App\Services\Liberacao;
use App\Services\Ofertas;
use App\Services\Pendencias;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas do menu da proposta V3 que reúnem todas as disciplinas: Agenda, Notas e frequência, Avisos e Apoio
 * (aluno); Correções e Dúvidas (equipe). Tudo lido do SIGAA, no escopo de quem vê.
 */
class GeralController extends Controller
{
    /** Prazos, encontros e avaliações de todas as disciplinas, por data. */
    public function agenda(SigaaGateway $sigaa, Acompanhamento $acomp, Liberacao $liberacao): Response
    {
        $matricula = $this->aluno();
        $turmas = $this->turmasDoUsuario();

        $itens = collect($turmas)->flatMap(function ($t) use ($acomp, $liberacao, $sigaa, $matricula) {
            $bloqueios = $liberacao->doAluno($t['id'], $matricula);
            $turma = ['id' => $t['id'], 'codigo' => $t['codigo'], 'nome' => $t['nome']];
            $atividades = array_map(fn ($a) => $a + ['turma' => $turma, 'bloqueio' => $bloqueios['atividade:'.$a['id']]['motivo'] ?? null, 'evento' => 'atividade'],
                $acomp->atividadesComSituacao($t['id'], $matricula));
            // Avaliações do plano de curso (provas presenciais etc.): data, sem situação de entrega.
            $avaliacoes = array_map(fn ($av) => [
                'id' => 'av-'.$av['id'], 'evento' => 'avaliacao', 'titulo' => $av['nome'], 'prazo' => Carbon::parse($av['data'])->setTime(8, 0)->toIso8601String(),
                'descricao' => $av['composicao'], 'presencial' => $av['presencial'] ?? false, 'turma' => $turma, 'turma_id' => $t['id'],
                'nota' => $av['resultado']['nota'] ?? null,
            ], $sigaa->avaliacoes($t['id'], $matricula));

            return [...$atividades, ...$avaliacoes];
        })->sortBy('prazo')->values();

        return Inertia::render('Aluno/Agenda', ['itens' => $itens->all()]);
    }

    /** Notas e frequência de todas as disciplinas, como estão no SIGAA (sem média: a consolidação é no SIGAA). */
    public function notas(SigaaGateway $sigaa, Acompanhamento $acomp): Response
    {
        $matricula = $this->aluno();

        return Inertia::render('Aluno/Notas', [
            'disciplinas' => array_map(fn ($t) => [
                'id' => $t['id'], 'codigo' => $t['codigo'], 'nome' => $t['nome'], 'modalidade' => $t['modalidade'],
                'frequencia_minima' => $t['frequencia_minima'], 'media_aprovacao' => $t['media_aprovacao'],
                'avaliacoes' => array_map(fn ($av) => ['id' => $av['id'], 'nome' => $av['nome'], 'tipo' => $av['tipo'], 'data' => $av['data'], 'composicao' => $av['composicao'], 'nota' => $av['resultado']['nota'] ?? null, 'comentario' => $av['resultado']['comentario'] ?? null],
                    $sigaa->avaliacoes($t['id'], $matricula)),
                'resumo' => $acomp->resumoAluno($t, $matricula),
            ], $this->turmasDoUsuario()),
        ]);
    }

    /** Notícias das disciplinas (SIGAA) e os avisos do AVA para a pessoa (sininho). */
    public function avisos(SigaaGateway $sigaa): Response
    {
        $turmas = collect($this->turmasDoUsuario());

        return Inertia::render('Aluno/Avisos', [
            'noticias' => array_map(fn ($a) => $a + ['turma_codigo' => $turmas->firstWhere('id', $a['turma_id'])['codigo'] ?? null], $sigaa->avisos($turmas->pluck('id')->all())),
            'para_voce' => AvisoAva::whereIn('destinatario', AvisoAva::chavesDe($this->usuario()))->latest()->take(50)->get(['id', 'tipo', 'titulo', 'texto', 'url', 'lido_em', 'created_at']),
        ]);
    }

    public function apoio(): Response
    {
        $usuario = $this->usuario();

        return Inertia::render('Aluno/Apoio', [
            'apoio' => LinkApoio::paraCurso(
                $usuario['curso']['codigo'] ?? null,
                isset($usuario['curso']) ? app(Ofertas::class)->doCurso($usuario['curso'])['tipo_oferta'] : null,
            ),
        ]);
    }

    /** Entregas enviadas e ainda sem nota no SIGAA, em todas as turmas da pessoa (no seu escopo). */
    public function correcoes(Pendencias $pendencias): Response
    {
        abort_if($this->usuario()['perfil'] === 'discente', 403);

        return Inertia::render('Docente/Correcoes', [
            'correcoes' => $pendencias->correcoes($this->turmasDoUsuario(), $this->usuario()['login']),
        ]);
    }

    /** A fila de dúvidas de todas as turmas: professor e mediação veem a mesma, no seu escopo. */
    public function duvidas(Pendencias $pendencias): Response
    {
        abort_if($this->usuario()['perfil'] === 'discente', 403);
        $turmas = $this->turmasDoUsuario();

        return Inertia::render('Docente/Duvidas', [
            'duvidas' => $pendencias->duvidas($turmas, $this->usuario()['login']),
            'prazo_horas' => collect($turmas)->map(fn ($t) => $t['oferta']['prazo_resposta_horas'])->min(),
        ]);
    }

    private function aluno(): string
    {
        return $this->usuario()['matricula'] ?? abort(403, 'Esta página é do aluno.');
    }
}
