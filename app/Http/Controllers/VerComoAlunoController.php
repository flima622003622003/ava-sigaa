<?php

namespace App\Http\Controllers;

use App\Services\Escopo;
use App\Services\Turmas;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Ver como aluno" (como o "Acessar como" do Moodle): a pessoa escolhe um aluno da turma e vê a disciplina
 * exatamente como ele, com as entregas, as notas e a frequência dele. Nada é gravado nesse modo.
 * Por padrão, só a administração do AVA; nos papéis, só quando a administração marca a permissão (e só os
 * alunos do escopo de quem vê).
 */
class VerComoAlunoController extends Controller
{
    /** Administração: escolher curso, turma e aluno. */
    public function index(Request $request, SigaaGateway $sigaa): Response
    {
        abort_unless($this->usuario()['admin'] ?? false, 403);
        $cursos = array_map(fn ($c) => $c + ['turmas' => array_map(fn ($t) => ['id' => $t['id'], 'rotulo' => Destaque::limpar($t['codigo'].' · '.$t['nome'])], $sigaa->turmasDoCurso($c['codigo']))], $sigaa->cursos());
        $turmaId = $request->query('turma');

        return Inertia::render('Admin/VerComoAluno', [
            'cursos' => $cursos,
            'turma' => $turmaId,
            'alunos' => $turmaId && $sigaa->turma($turmaId) ? $sigaa->participantes($turmaId) : [],
        ]);
    }

    public function entrar(Request $request, SigaaGateway $sigaa, Escopo $escopo, string $turmaId)
    {
        $dados = $request->validate(['matricula' => ['required', 'string', 'max:20']]);
        // Trocar de aluno: as checagens valem para a pessoa logada, não para o aluno que ela está vendo.
        session()->forget('ver_como_aluno');
        $aluno = collect($sigaa->participantes($turmaId))->firstWhere('matricula', $dados['matricula']) ?? abort(404);

        $admin = session('usuario')['admin'] ?? false;
        if (! $admin) {
            $turma = $this->turmaDoUsuario($turmaId);
            abort_unless($this->pode($turma, 'ver_como_aluno'), 403, 'Seu papel nesta turma não tem "ver como aluno".');
            $visiveis = $escopo->alunosDaEquipe($turma, $this->vinculo($turma));
            abort_unless($visiveis === null || in_array($aluno['matricula'], $visiveis, true), 403, 'Esse aluno não é do seu polo ou grupo.');
        }

        $turmaSigaa = $sigaa->turma($turmaId) ?? abort(404);
        $modo = ['turma_id' => $turmaId, 'codigo' => Destaque::limpar($turmaSigaa['codigo']), 'matricula' => $aluno['matricula'], 'nome' => Destaque::limpar($aluno['nome']),
            'polo' => $aluno['polo'], 'curso' => $turmaSigaa['curso'], 'voltar' => $admin ? "/admin/ver-como-aluno?turma={$turmaId}" : "/turmas/{$turmaId}"];
        // O aluno precisa ver a turma (matrícula no SIGAA).
        abort_unless(app(Turmas::class)->daTurma(self::alunoDoModo($modo), $turmaId), 404);
        session(['ver_como_aluno' => $modo]);

        return redirect("/disciplinas/{$turmaId}");
    }

    public function sair()
    {
        $modo = session()->pull('ver_como_aluno');

        return redirect($modo['voltar'] ?? '/');
    }
}
