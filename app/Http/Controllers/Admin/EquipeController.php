<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EquipeVinculo;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Quem tem cada papel do AVA (mediação, tutoria, coordenações, apoio): só aluno e professor vêm do SIGAA.
 * Exceção ao "tudo no SIGAA", decidida com a STED: o vínculo fica no AVA, a pessoa continua vindo do LDAP/SIGAA.
 * As permissões de cada papel ficam em Administração › Papéis e permissões.
 */
class EquipeController extends Controller
{
    public function index(SigaaGateway $sigaa): Response
    {
        $cursos = array_map(fn ($c) => $c + [
            'polos' => collect($sigaa->turmasDoCurso($c['codigo']))->pluck('polos')->flatten()->unique()->values()->all(),
            'turmas' => array_map(fn ($t) => ['id' => $t['id'], 'rotulo' => $t['codigo'].' · '.$t['nome'], 'polos' => $t['polos'] ?? []], $sigaa->turmasDoCurso($c['codigo'])),
        ], $sigaa->cursos());

        return Inertia::render('Admin/Equipe', [
            'vinculos' => EquipeVinculo::orderBy('curso_codigo')->orderBy('cargo')->orderBy('nome')->get(),
            'cursos' => $cursos,
            'papeis' => \App\Models\Papel::orderBy('ordem')->get(['chave', 'nome', 'escopo', 'ativo']),
        ]);
    }

    public function store(Request $request, SigaaGateway $sigaa)
    {
        $cursos = collect($sigaa->cursos())->pluck('codigo')->all();
        $dados = $request->validate([
            'login' => ['required', 'string', 'max:60'],
            'cargo' => ['required', Rule::in(\App\Models\Papel::where('ativo', true)->pluck('chave')->all())],
            'curso_codigo' => ['required', Rule::in($cursos)],
            'polo' => ['nullable', 'string', 'max:60'],
            'turma_id' => ['nullable', 'string', 'max:60'],
        ], [
            'login.required' => 'Informe o login institucional da pessoa.',
        ]);

        $usuario = $sigaa->usuario(trim($dados['login']));
        if (! $usuario) {
            throw ValidationException::withMessages(['login' => 'Login não encontrado no SIGAA/LDAP.']);
        }

        $escopo = \App\Models\Papel::where('chave', $dados['cargo'])->value('escopo');
        $turmas = collect($sigaa->turmasDoCurso($dados['curso_codigo']));
        if ($escopo === 'polo' && ! $turmas->pluck('polos')->flatten()->contains($dados['polo'] ?? null)) {
            throw ValidationException::withMessages(['polo' => 'Escolha o polo deste vínculo.']);
        }
        if ($escopo === 'turma' && ! $turmas->contains('id', $dados['turma_id'] ?? null)) {
            throw ValidationException::withMessages(['turma_id' => 'Escolha a turma deste vínculo.']);
        }
        // Na EaD, o vínculo de turma pode ser de um polo dela (o mediador de LC-110 no polo Codó).
        $turma = $turmas->firstWhere('id', $dados['turma_id'] ?? null);
        if ($escopo === 'turma' && ($dados['polo'] ?? null) && ! in_array($dados['polo'], $turma['polos'] ?? [], true)) {
            throw ValidationException::withMessages(['polo' => 'Esse polo não é desta turma.']);
        }

        EquipeVinculo::create([
            'login' => $usuario['login'],
            'nome' => $usuario['nome'],
            'cargo' => $dados['cargo'],
            'curso_codigo' => $dados['curso_codigo'],
            'polo' => in_array($escopo, ['polo', 'turma'], true) ? ($dados['polo'] ?? null) : null,
            'turma_id' => $escopo === 'turma' ? $dados['turma_id'] : null,
            'criado_por' => $this->usuario()['login'],
        ]);

        return back()->with('sucesso', "{$usuario['nome']} vinculado(a) ao curso.");
    }

    public function destroy(EquipeVinculo $vinculo)
    {
        $vinculo->delete();

        return back()->with('sucesso', 'Vínculo removido.');
    }
}
