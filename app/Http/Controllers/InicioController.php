<?php

namespace App\Http\Controllers;

use App\Models\AcaoMelhoria;
use App\Models\LinkApoio;
use App\Services\Acompanhamento;
use App\Services\Avaliacoes;
use App\Sigaa\Contracts\SigaaGateway;
use Inertia\Inertia;
use Inertia\Response;

class InicioController extends Controller
{
    public function __invoke(SigaaGateway $sigaa, Acompanhamento $acomp, Avaliacoes $avaliacoes): Response|\Illuminate\Http\RedirectResponse
    {
        $usuario = $this->usuario();

        $turmas = $this->turmasDoUsuario();

        // Sem turma (no SIGAA ou vinculada no AVA): só faz sentido para a administração.
        if (! $turmas) {
            return $usuario['admin'] ? redirect()->route('admin.inicio') : abort(403, 'Você não está vinculado a nenhuma turma neste período.');
        }

        $pendente = $avaliacoes->pendente($usuario, $turmas);
        $avaliacao = $pendente ? ['id' => $pendente->id, 'titulo' => $pendente->titulo, 'fecha_em' => $pendente->fecha_em->toDateString()] : null;

        if ($usuario['perfil'] !== 'discente') {
            return Inertia::render('Docente/Inicio', [
                'avaliacao' => $avaliacao,
                'turmas' => array_map(function ($t) use ($acomp) {
                    // Quem atua num polo ou subgrupo vê os números dos seus alunos.
                    $visiveis = app(\App\Services\Escopo::class)->alunosDaEquipe($t, $this->vinculo($t));
                    $painel = \App\Services\Escopo::filtrar($acomp->painelTurma($t), $visiveis);
                    $papel = $this->papelNaTurma($t);

                    return [
                        'id' => $t['id'],
                        'codigo' => $t['codigo'],
                        'nome' => $t['nome'],
                        'turma' => $t['turma'],
                        'curso' => $t['oferta']['curso_nome'],
                        'tipo_oferta' => $t['oferta']['tipo_oferta'],
                        'modalidade' => $t['modalidade'],
                        'papel' => $papel,
                        'papel_rotulo' => $this->vinculo($t)['papel_rotulo'],
                        'polo' => $this->vinculo($t)['polo'] ?? null,
                        'alunos' => count($painel),
                        'precisam_atencao' => count(array_filter($painel, fn ($a) => $a['nivel'] !== 'em_dia')),
                        'duvidas' => count($acomp->duvidasSemResposta($t['id'], $visiveis)),
                        'correcoes' => collect(app(\App\Services\Pendencias::class)->correcoes([$t], $this->usuario()['login']))->sum(fn ($c) => count($c['alunos'])),
                    ];
                }, $turmas),
            ]);
        }

        $matricula = $usuario['matricula'];
        // "2 avisos novos" no card da disciplina (proposta V3): notícias dos últimos 3 dias.
        $noticias = collect($sigaa->avisos(array_column($turmas, 'id')));
        $disciplinas = array_map(fn ($t) => [
            'avisos_novos' => $noticias->where('turma_id', $t['id'])->filter(fn ($a) => \Illuminate\Support\Carbon::parse($a['publicado_em'])->gte(now()->subDays(3)))->count(),
            'id' => $t['id'],
            'codigo' => $t['codigo'],
            'nome' => $t['nome'],
            'modalidade' => $t['modalidade'],
            'docentes' => $t['docentes'],
            'resumo' => $resumo = $acomp->resumoAluno($t, $matricula),
            'nivel' => $acomp->nivel($t, $resumo),
            'frequencia_minima' => $t['frequencia_minima'],
        ], $turmas);

        $ids = array_column($turmas, 'id');

        $liberacao = app(\App\Services\Liberacao::class);
        $bloqueios = collect($turmas)->mapWithKeys(fn ($t) => [$t['id'] => $liberacao->doAluno($t['id'], $matricula)]);

        return Inertia::render('Aluno/Inicio', [
            'prazos' => array_map(fn ($a) => $a + ['bloqueio' => $bloqueios[$a['turma']['id']]['atividade:'.$a['id']]['motivo'] ?? null], $acomp->prazos($turmas, $matricula)),
            'disciplinas' => $disciplinas,
            'avisos' => array_map(
                fn ($a) => $a + ['turma_codigo' => collect($turmas)->firstWhere('id', $a['turma_id'])['codigo']],
                array_slice($sigaa->avisos($ids), 0, 4),
            ),
            'alertas' => array_values(array_filter(array_map(fn ($d) => $d['resumo']['faltas_restantes'] <= 2
                ? ['turma_id' => $d['id'], 'codigo' => $d['codigo'], 'frequencia' => $d['resumo']['frequencia'], 'faltas_restantes' => $d['resumo']['faltas_restantes'], 'minimo' => $d['frequencia_minima']]
                : null, $disciplinas))),
            'apoio' => LinkApoio::paraCurso(
                $usuario['curso']['codigo'] ?? null,
                isset($usuario['curso']) ? app(\App\Services\Ofertas::class)->doCurso($usuario['curso'])['tipo_oferta'] : null,
            ),
            'avaliacao' => $avaliacao,
            'melhorias' => AcaoMelhoria::where('status', 'concluida')->latest('updated_at')->take(2)->pluck('acao'),
        ]);
    }
}
