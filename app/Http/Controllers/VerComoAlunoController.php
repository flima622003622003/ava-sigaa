<?php

namespace App\Http\Controllers;

use App\Models\EquipeVinculo;
use App\Models\Papel;
use App\Services\Escopo;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Ver como" (suporte, como o "Acessar como" do Moodle): a administração procura qualquer pessoa pelo nome
 * (aluno, professor, mediação, coordenação, apoio) e vê o AVA exatamente como ela, em todas as páginas.
 * Um papel com a permissão "ver como" pode ver como os alunos do seu escopo, a partir da turma.
 * Nada é gravado nesse modo.
 */
class VerComoAlunoController extends Controller
{
    private const PERFIL = ['discente' => 'Aluno', 'docente' => 'Docente', 'tecnico' => 'Técnico'];

    public function index(Request $request, SigaaGateway $sigaa): Response
    {
        abort_unless(session('usuario')['admin'] ?? false, 403);
        $q = trim((string) $request->query('q', ''));
        $cursos = $sigaa->cursos();
        $curso = collect($cursos)->firstWhere('codigo', $request->query('curso'))['codigo'] ?? null;
        $papeis = Papel::porChave();

        // Candidatos: pelo nome (ou login, ou matrícula) e, com curso, só quem está nele (alunos, docentes das turmas e
        // vínculos do AVA). Só o curso, sem nome: todas as pessoas do curso.
        $candidatos = mb_strlen($q) >= 2 ? $sigaa->buscarPessoas($q, 200) : ($curso ? $this->pessoasDoCurso($sigaa, $curso) : []);
        if ($curso) {
            $chave = fn ($p) => $p['login'] ?? 'm:'.$p['matricula'];
            $no = array_flip(array_map($chave, $this->pessoasDoCurso($sigaa, $curso)));
            $candidatos = array_values(array_filter($candidatos, fn ($p) => isset($no[$chave($p)])));
        }

        $pessoas = array_map(function ($p) use ($papeis) {
            // Papéis no AVA (vínculos da equipe), para a administração saber quem é quem.
            $vinculos = $p['login'] ? EquipeVinculo::where('login', $p['login'])->get()->map(fn ($v) => ($papeis[$v->cargo]->nome ?? $v->cargo).($v->polo ? " · {$v->polo}" : ''))->unique()->values()->all() : [];

            return $p + ['perfil_rotulo' => self::PERFIL[$p['perfil']] ?? $p['perfil'], 'papeis' => $vinculos, 'curso_nome' => $p['curso']['nome'] ?? null];
        }, array_slice($candidatos, 0, 60));

        return Inertia::render('Admin/VerComoAluno', [
            'q' => $q,
            'curso' => $curso,
            'cursos' => array_map(fn ($c) => ['codigo' => $c['codigo'], 'nome' => Destaque::limpar($c['nome'])], $cursos),
            'pessoas' => $pessoas,
            'mais' => count($candidatos) > 60,
        ]);
    }

    /** Pessoas de um curso: alunos matriculados nas turmas, docentes das turmas (SIGAA) e vínculos do AVA. */
    private function pessoasDoCurso(SigaaGateway $sigaa, string $curso): array
    {
        $pessoas = [];
        $doLogin = function (string $login) use ($sigaa, &$pessoas) {
            if (! isset($pessoas[$login]) && ($u = $sigaa->usuario($login))) {
                $pessoas[$login] = ['login' => $u['login'], 'matricula' => null, 'nome' => $u['nome'], 'perfil' => $u['perfil'], 'curso' => null, 'polo' => null];
            }
        };
        foreach ($sigaa->turmasDoCurso($curso) as $t) {
            foreach ($sigaa->participantes($t['id']) as $a) {
                $pessoas['m:'.$a['matricula']] ??= $sigaa->alunoPorMatricula($a['matricula']);
            }
            foreach ($t['docentes'] ?? [] as $d) {
                $doLogin(Destaque::limpar($d['login']));
            }
        }
        foreach (EquipeVinculo::where('curso_codigo', $curso)->get() as $v) {
            $doLogin($v->login);
        }

        return collect(array_filter($pessoas))->sortBy(fn ($p) => Destaque::limpar($p['nome']))->values()->all();
    }

    /** Administração: ver como qualquer pessoa (por login ou, sem login, pela matrícula do aluno). */
    public function entrarAdmin(Request $request, SigaaGateway $sigaa)
    {
        abort_unless(session('usuario')['admin'] ?? false, 403);
        $dados = $request->validate(['login' => ['nullable', 'string', 'max:80'], 'matricula' => ['nullable', 'required_without:login', 'string', 'max:20'], 'q' => ['nullable', 'string', 'max:80'], 'curso' => ['nullable', 'string', 'max:40']]);

        $pessoa = ($dados['login'] ?? null) ? $sigaa->usuario($dados['login']) : $sigaa->alunoPorMatricula($dados['matricula']);
        abort_unless($pessoa, 404, 'Pessoa não encontrada no SIGAA.');

        $volta = http_build_query(array_filter(['q' => $dados['q'] ?? null, 'curso' => $dados['curso'] ?? null]));

        return $this->comecar($pessoa, '/admin/ver-como'.($volta ? "?{$volta}" : ''));
    }

    /** Papel com a permissão: ver como um aluno do seu escopo, a partir da turma. */
    public function entrar(Request $request, SigaaGateway $sigaa, Escopo $escopo, string $turmaId)
    {
        $dados = $request->validate(['matricula' => ['required', 'string', 'max:20']]);
        session()->forget('ver_como'); // trocar de aluno: as checagens valem para quem está logado
        $turma = $this->turmaDoUsuario($turmaId);
        $aluno = collect($sigaa->participantes($turmaId))->firstWhere('matricula', $dados['matricula']) ?? abort(404);
        if (! (session('usuario')['admin'] ?? false)) {
            abort_unless($this->pode($turma, 'ver_como_aluno'), 403, 'Seu papel nesta turma não tem "ver como".');
            $visiveis = $escopo->alunosDaEquipe($turma, $this->vinculo($turma));
            abort_unless($visiveis === null || in_array($aluno['matricula'], $visiveis, true), 403, 'Esse aluno não é do seu polo ou grupo.');
        }

        return $this->comecar($sigaa->alunoPorMatricula($aluno['matricula']) ?? abort(404), "/turmas/{$turmaId}", "/disciplinas/{$turmaId}");
    }

    public function sair()
    {
        $modo = session()->pull('ver_como');

        return redirect($modo['voltar'] ?? '/');
    }

    private function comecar(array $pessoa, string $voltar, string $destino = '/')
    {
        $usuario = [
            'login' => $pessoa['login'] ?? 'matricula:'.$pessoa['matricula'],
            'nome' => $pessoa['nome'],
            'perfil' => $pessoa['perfil'],
            'matricula' => $pessoa['matricula'] ?? null,
            'curso' => $pessoa['curso'] ?? null,
            'polo' => $pessoa['polo'] ?? null,
        ];
        session(['ver_como' => ['usuario' => $usuario, 'nome' => Destaque::limpar($pessoa['nome']), 'perfil' => self::PERFIL[$pessoa['perfil']] ?? $pessoa['perfil'], 'voltar' => $voltar]]);

        return redirect($destino);
    }
}
