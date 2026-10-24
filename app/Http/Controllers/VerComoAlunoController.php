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
        // Papel: aluno e professor (vêm do SIGAA) ou um papel do AVA.
        $papel = in_array($request->query('papel'), ['aluno', 'professor'], true) || isset($papeis[$request->query('papel')]) ? $request->query('papel') : null;
        // Polo (só nos cursos a distância): um dos polos do curso escolhido ou, sem curso, de qualquer curso.
        $polosPorCurso = collect($cursos)->mapWithKeys(fn ($c) => [$c['codigo'] => collect($sigaa->turmasDoCurso($c['codigo']))
            ->flatMap(fn ($t) => array_map([Destaque::class, 'limpar'], $t['polos'] ?? []))->unique()->sort()->values()->all()])->filter()->all();
        $polo = in_array($request->query('polo'), $curso ? ($polosPorCurso[$curso] ?? []) : array_merge([], ...array_values($polosPorCurso)), true) ? $request->query('polo') : null;

        // Candidatos: pelo nome (ou login, ou matrícula), pelo curso ou pelo papel; os filtros se combinam.
        $candidatos = match (true) {
            mb_strlen($q) >= 2 => $sigaa->buscarPessoas($q, 200),
            (bool) $curso => $this->pessoasDoCurso($sigaa, $curso),
            (bool) $papel => $this->pessoasDoPapel($sigaa, $papel),
            (bool) $polo => $this->pessoasDoPolo($sigaa, $polo),
            default => [],
        };
        $chave = fn ($p) => $p['login'] ?? 'm:'.$p['matricula'];
        if ($curso) {
            $no = array_flip(array_map($chave, $this->pessoasDoCurso($sigaa, $curso)));
            $candidatos = array_values(array_filter($candidatos, fn ($p) => isset($no[$chave($p)])));
        }
        if ($papel) {
            $com = array_flip(array_map($chave, $this->pessoasDoPapel($sigaa, $papel, $curso)));
            $candidatos = array_values(array_filter($candidatos, fn ($p) => isset($com[$chave($p)])));
        }
        if ($polo) {
            $doPolo = array_flip(array_map($chave, $this->pessoasDoPolo($sigaa, $polo, $curso)));
            $candidatos = array_values(array_filter($candidatos, fn ($p) => isset($doPolo[$chave($p)])));
        }

        // Paginação: 10, 25 ou 50 por página (como na lista de participantes).
        $por = in_array((int) $request->query('por'), [10, 25, 50], true) ? (int) $request->query('por') : 25;
        $total = count($candidatos);
        $pagina = min(max(1, (int) $request->query('pagina', 1)), max(1, (int) ceil($total / $por)));

        $pessoas = array_map(function ($p) use ($papeis) {
            // Papéis no AVA (vínculos da equipe), para a administração saber quem é quem.
            $vinculos = $p['login'] ? EquipeVinculo::where('login', $p['login'])->get()->map(fn ($v) => ($papeis[$v->cargo]->nome ?? $v->cargo).($v->polo ? " · {$v->polo}" : ''))->unique()->values()->all() : [];

            return $p + ['perfil_rotulo' => self::PERFIL[$p['perfil']] ?? $p['perfil'], 'papeis' => $vinculos, 'curso_nome' => $p['curso']['nome'] ?? null];
        }, array_slice($candidatos, ($pagina - 1) * $por, $por));

        return Inertia::render('Admin/VerComoAluno', [
            'q' => $q,
            'curso' => $curso,
            'papel' => $papel,
            'polo' => $polo,
            'polos_por_curso' => (object) $polosPorCurso,
            'papeis' => array_merge([['valor' => 'aluno', 'rotulo' => 'Aluno'], ['valor' => 'professor', 'rotulo' => 'Professor']], $papeis->filter->ativo->map(fn ($p) => ['valor' => $p->chave, 'rotulo' => $p->nome])->values()->all()),
            'cursos' => array_map(fn ($c) => ['codigo' => $c['codigo'], 'nome' => Destaque::limpar($c['nome'])], $cursos),
            'pessoas' => $pessoas,
            'total' => $total,
            'pagina' => $pagina,
            'por' => $por,
        ]);
    }

    /**
     * Pessoas com um papel (num curso, se informado): alunos, professores das turmas (SIGAA) ou quem tem o papel do
     * AVA vinculado (Equipe dos cursos).
     */
    private function pessoasDoPapel(SigaaGateway $sigaa, string $papel, ?string $curso = null): array
    {
        $cursos = $curso ? [$curso] : array_column($sigaa->cursos(), 'codigo');
        if ($papel === 'aluno') {
            return array_values(array_filter(array_merge(...array_map(fn ($c) => $this->pessoasDoCurso($sigaa, $c), $cursos)), fn ($p) => $p['perfil'] === 'discente'));
        }
        $logins = [];
        if ($papel === 'professor') {
            foreach ($cursos as $c) {
                foreach ($sigaa->turmasDoCurso($c) as $t) {
                    foreach ($t['docentes'] ?? [] as $d) {
                        if ($d['papel'] === 'regente') {
                            $logins[] = Destaque::limpar($d['login']);
                        }
                    }
                }
            }
        } else {
            $logins = EquipeVinculo::where('cargo', $papel)->when($curso, fn ($q) => $q->where('curso_codigo', $curso))->pluck('login')->all();
        }

        return collect(array_unique($logins))->map(fn ($l) => $sigaa->usuario($l))->filter()
            ->map(fn ($u) => ['login' => $u['login'], 'matricula' => null, 'nome' => $u['nome'], 'perfil' => $u['perfil'], 'curso' => null, 'polo' => null])
            ->sortBy(fn ($p) => Destaque::limpar($p['nome']))->values()->all();
    }

    /**
     * Pessoas de um polo (num curso, se informado): os alunos do polo e quem tem vínculo no AVA com ele (mediação e
     * outros papéis por polo). Professor e coordenação, que respondem pelo curso todo, não entram.
     */
    private function pessoasDoPolo(SigaaGateway $sigaa, string $polo, ?string $curso = null): array
    {
        $chave = fn ($p) => $p['login'] ?? 'm:'.$p['matricula'];
        $pessoas = [];
        foreach ($curso ? [$curso] : array_column($sigaa->cursos(), 'codigo') as $c) {
            foreach ($this->pessoasDoCurso($sigaa, $c) as $p) {
                if ($p['perfil'] === 'discente' && Destaque::limpar((string) $p['polo']) === $polo) {
                    $pessoas[$chave($p)] = $p;
                }
            }
        }
        foreach (EquipeVinculo::where('polo', $polo)->when($curso, fn ($q) => $q->where('curso_codigo', $curso))->pluck('login')->unique() as $login) {
            if ($u = $sigaa->usuario($login)) {
                $pessoas[$login] ??= ['login' => $u['login'], 'matricula' => null, 'nome' => $u['nome'], 'perfil' => $u['perfil'], 'curso' => null, 'polo' => null];
            }
        }

        return collect($pessoas)->sortBy(fn ($p) => Destaque::limpar($p['nome']))->values()->all();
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
        $dados = $request->validate(['login' => ['nullable', 'string', 'max:80'], 'matricula' => ['nullable', 'required_without:login', 'string', 'max:20'], 'q' => ['nullable', 'string', 'max:80'], 'curso' => ['nullable', 'string', 'max:40'], 'papel' => ['nullable', 'string', 'max:40'], 'polo' => ['nullable', 'string', 'max:80'], 'pagina' => ['nullable', 'integer', 'min:1'], 'por' => ['nullable', 'integer', 'in:10,25,50']]);

        $pessoa = ($dados['login'] ?? null) ? $sigaa->usuario($dados['login']) : $sigaa->alunoPorMatricula($dados['matricula']);
        abort_unless($pessoa, 404, 'Pessoa não encontrada no SIGAA.');

        $volta = http_build_query(array_filter(['q' => $dados['q'] ?? null, 'curso' => $dados['curso'] ?? null, 'papel' => $dados['papel'] ?? null, 'polo' => $dados['polo'] ?? null, 'pagina' => ($dados['pagina'] ?? 1) > 1 ? $dados['pagina'] : null, 'por' => ($dados['por'] ?? 25) != 25 ? $dados['por'] : null]));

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
