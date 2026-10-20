<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Sigaa\Contracts\SigaaGateway;
use Inertia\Inertia;
use Inertia\Response;

class InicioController extends Controller
{
    public function __invoke(SigaaGateway $sigaa, Acompanhamento $acomp): Response
    {
        $usuario = $this->usuario();
        $turmas = $sigaa->turmasDoUsuario($usuario);

        if ($usuario['perfil'] !== 'discente') {
            return Inertia::render('Docente/Inicio', [
                'turmas' => array_map(function ($t) use ($acomp) {
                    $painel = $acomp->painelTurma($t);

                    return [
                        'id' => $t['id'],
                        'codigo' => $t['codigo'],
                        'nome' => $t['nome'],
                        'turma' => $t['turma'],
                        'papel' => $this->papelNaTurma($t),
                        'alunos' => count($painel),
                        'precisam_atencao' => count(array_filter($painel, fn ($a) => $a['nivel'] !== 'em_dia')),
                        'duvidas' => count($acomp->duvidasSemResposta($t['id'])),
                    ];
                }, $turmas),
            ]);
        }

        $matricula = $usuario['matricula'];
        $disciplinas = array_map(fn ($t) => [
            'id' => $t['id'],
            'codigo' => $t['codigo'],
            'nome' => $t['nome'],
            'docentes' => $t['docentes'],
            'resumo' => $resumo = $acomp->resumoAluno($t, $matricula),
            'nivel' => $acomp->nivel($t, $resumo),
            'frequencia_minima' => $t['frequencia_minima'],
        ], $turmas);

        $ids = array_column($turmas, 'id');

        return Inertia::render('Aluno/Inicio', [
            'prazos' => $acomp->prazos($turmas, $matricula),
            'disciplinas' => $disciplinas,
            'avisos' => array_map(
                fn ($a) => $a + ['turma_codigo' => collect($turmas)->firstWhere('id', $a['turma_id'])['codigo']],
                array_slice($sigaa->avisos($ids), 0, 4),
            ),
            'alertas' => array_values(array_filter(array_map(fn ($d) => $d['resumo']['faltas_restantes'] <= 2
                ? ['turma_id' => $d['id'], 'codigo' => $d['codigo'], 'frequencia' => $d['resumo']['frequencia'], 'faltas_restantes' => $d['resumo']['faltas_restantes'], 'minimo' => $d['frequencia_minima']]
                : null, $disciplinas))),
        ]);
    }
}
