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
 * Cargos que o SIGAA não registra (coordenações, pedagogia, supervisão,
 * secretaria, intérprete, monitoria). Exceção ao "tudo no SIGAA", decidida
 * com a STED: o vínculo fica no AVA, a pessoa continua vindo do LDAP/SIGAA.
 */
class EquipeController extends Controller
{
    public function index(SigaaGateway $sigaa): Response
    {
        $cursos = array_map(fn ($c) => $c + [
            'polos' => collect($sigaa->turmasDoCurso($c['codigo']))->pluck('polos')->flatten()->unique()->values()->all(),
            'turmas' => array_map(fn ($t) => ['id' => $t['id'], 'rotulo' => $t['codigo'].' · '.$t['nome']], $sigaa->turmasDoCurso($c['codigo'])),
        ], $sigaa->cursos());

        return Inertia::render('Admin/Equipe', [
            'vinculos' => EquipeVinculo::orderBy('curso_codigo')->orderBy('cargo')->orderBy('nome')->get(),
            'cursos' => $cursos,
            'cargos' => config('ava.cargos'),
        ]);
    }

    public function store(Request $request, SigaaGateway $sigaa)
    {
        $cursos = collect($sigaa->cursos())->pluck('codigo')->all();
        $dados = $request->validate([
            'login' => ['required', 'string', 'max:60'],
            'cargo' => ['required', Rule::in(array_keys(config('ava.cargos')))],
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

        $escopo = config("ava.cargos.{$dados['cargo']}.escopo");
        $turmas = collect($sigaa->turmasDoCurso($dados['curso_codigo']));
        if ($escopo === 'polo' && ! $turmas->pluck('polos')->flatten()->contains($dados['polo'] ?? null)) {
            throw ValidationException::withMessages(['polo' => 'Escolha o polo deste vínculo.']);
        }
        if ($escopo === 'turma' && ! $turmas->contains('id', $dados['turma_id'] ?? null)) {
            throw ValidationException::withMessages(['turma_id' => 'Escolha a turma deste vínculo.']);
        }

        EquipeVinculo::create([
            'login' => $usuario['login'],
            'nome' => $usuario['nome'],
            'cargo' => $dados['cargo'],
            'curso_codigo' => $dados['curso_codigo'],
            'polo' => $escopo === 'polo' ? $dados['polo'] : null,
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
