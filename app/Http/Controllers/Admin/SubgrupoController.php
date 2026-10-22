<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subgrupo;
use App\Services\Turmas;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Subgrupos de um polo grande, cada um com a sua mediação (SLZ1, SLZ2…). O SIGAA separa a turma por polo,
 * mas não divide um polo entre vários mediadores: isso fica no AVA (cerca de 1/3 dos cursos UAB).
 */
class SubgrupoController extends Controller
{
    public function index(SigaaGateway $sigaa, Turmas $turmas): Response
    {
        // Só turmas com polos (EaD).
        $comPolos = collect($sigaa->cursos())
            ->flatMap(fn ($c) => $sigaa->turmasDoCurso($c['codigo']))
            ->filter(fn ($t) => ! empty($t['polos']))
            ->map(function ($t) use ($sigaa) {
                $alunos = collect($sigaa->participantes($t['id']));
                $subgrupos = Subgrupo::with('alunos')->where('turma_id', $t['id'])->orderBy('polo')->orderBy('nome')->get();

                return [
                    'id' => $t['id'],
                    'codigo' => $t['codigo'],
                    'nome' => $t['nome'],
                    'curso' => $t['curso']['nome'],
                    'polos' => collect($t['polos'])->map(fn ($p) => [
                        'polo' => $p,
                        'alunos' => $alunos->where('polo', $p)->map(fn ($a) => ['matricula' => $a['matricula'], 'nome' => $a['nome']])->values()->all(),
                        'mediadores' => collect($t['docentes'])->where('papel', 'mediador')->where('polo', $p)->map(fn ($d) => ['login' => $d['login'], 'nome' => $d['nome']])->values()->all(),
                        'subgrupos' => $subgrupos->where('polo', $p)->map(fn ($s) => [
                            'id' => $s->id,
                            'nome' => $s->nome,
                            'mediador_login' => $s->mediador_login,
                            'alunos' => $s->alunos->pluck('matricula')->all(),
                        ])->values()->all(),
                    ])->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Admin/Subgrupos', ['turmas' => $comPolos]);
    }

    public function store(Request $request, SigaaGateway $sigaa)
    {
        $this->salvar($request, $sigaa, new Subgrupo);

        return back()->with('sucesso', 'Subgrupo criado.');
    }

    public function update(Request $request, SigaaGateway $sigaa, Subgrupo $subgrupo)
    {
        $this->salvar($request, $sigaa, $subgrupo);

        return back()->with('sucesso', 'Subgrupo atualizado.');
    }

    public function destroy(Subgrupo $subgrupo)
    {
        $subgrupo->delete();

        return back()->with('sucesso', 'Subgrupo removido: a mediação volta a ver o polo inteiro.');
    }

    private function salvar(Request $request, SigaaGateway $sigaa, Subgrupo $subgrupo): void
    {
        $turma = $sigaa->turma((string) $request->input('turma_id')) ?? abort(422, 'Turma não encontrada.');
        $polo = (string) $request->input('polo');
        $doPolo = collect($sigaa->participantes($turma['id']))->where('polo', $polo)->pluck('matricula')->all();
        $mediadores = collect($turma['docentes'])->where('papel', 'mediador')->where('polo', $polo)->pluck('login')->all();
        // Um aluno fica em um só subgrupo do polo.
        $emOutros = Subgrupo::where('turma_id', $turma['id'])->where('polo', $polo)->where('id', '!=', $subgrupo->id ?? 0)
            ->with('alunos')->get()->flatMap(fn ($s) => $s->alunos->pluck('matricula'))->all();

        $dados = $request->validate([
            'turma_id' => ['required'],
            'polo' => ['required', Rule::in($turma['polos'])],
            'nome' => ['required', 'string', 'max:30', Rule::unique('subgrupos', 'nome')->where('turma_id', $turma['id'])->ignore($subgrupo->id)],
            'mediador_login' => ['nullable', Rule::in($mediadores)],
            'alunos' => ['required', 'array', 'min:1'],
            'alunos.*' => ['string', Rule::in($doPolo), Rule::notIn($emOutros)],
        ], [
            'nome.unique' => 'Já existe um subgrupo com esse nome nesta turma.',
            'alunos.required' => 'Escolha os alunos do subgrupo.',
            'alunos.*.not_in' => 'Um aluno já está em outro subgrupo deste polo.',
            'mediador_login.in' => 'Escolha uma mediação deste polo (cadastrada no SIGAA).',
        ]);

        $subgrupo->fill(['turma_id' => $turma['id'], 'polo' => $polo, 'nome' => $dados['nome'], 'mediador_login' => $dados['mediador_login'] ?? null]);
        $subgrupo->criado_por ??= $this->usuario()['login'];
        $subgrupo->save();
        $subgrupo->alunos()->delete();
        $subgrupo->alunos()->createMany(array_map(fn ($m) => ['matricula' => $m], $dados['alunos']));
    }
}
