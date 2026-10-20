<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CicloAvaliacao;
use App\Services\Avaliacoes;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Ciclos da avaliação periódica e seus relatórios (IACG 1.14, 1.15, 1.17 e 2.15, níveis 4 e 5). */
class CicloController extends Controller
{
    public function index(Avaliacoes $avaliacoes): Response
    {
        return Inertia::render('Admin/Avaliacoes', [
            'ciclos' => CicloAvaliacao::withCount(['respostas', 'acoes'])->latest('abre_em')->get()->map(fn ($c) => [
                'id' => $c->id,
                'titulo' => $c->titulo,
                'publico' => $c->publico,
                'curso_codigo' => $c->curso_codigo,
                'abre_em' => $c->abre_em->toDateString(),
                'fecha_em' => $c->fecha_em->toDateString(),
                'situacao' => $c->situacao(),
                'respostas' => $c->respostas_count,
                'elegiveis' => $avaliacoes->elegiveis($c),
                'acoes' => $c->acoes_count,
            ]),
        ]);
    }

    public function create(SigaaGateway $sigaa): Response
    {
        return Inertia::render('Admin/CicloNovo', [
            'modelos' => config('ava.questionarios'),
            'blocos' => config('ava.blocos'),
            'indicadores' => config('ava.indicadores'),
            'cursos' => $sigaa->cursos(),
        ]);
    }

    public function store(Request $request, SigaaGateway $sigaa)
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:120'],
            'publico' => ['required', 'in:discentes,equipe'],
            'escala' => ['required', 'in:5,10'],
            'curso_codigo' => ['nullable', 'in:'.implode(',', array_column($sigaa->cursos(), 'codigo'))],
            'abre_em' => ['required', 'date'],
            'fecha_em' => ['required', 'date', 'after_or_equal:abre_em'],
            'perguntas' => ['required', 'array', 'min:1', 'max:30'],
            'perguntas.*.id' => ['nullable', 'string', 'max:20'],
            'perguntas.*.texto' => ['required', 'string', 'max:300'],
            'perguntas.*.bloco' => ['required', 'in:'.implode(',', array_keys(config('ava.blocos')))],
            'perguntas.*.tipo' => ['required', 'in:escala,texto'],
            'perguntas.*.indicador' => ['required', 'in:'.implode(',', array_keys(config('ava.indicadores')))],
        ], [
            'fecha_em.after_or_equal' => 'O encerramento deve ser depois da abertura.',
            'perguntas.*.texto.required' => 'Escreva o texto da pergunta.',
        ]);

        $dados['perguntas'] = array_map(
            fn ($p) => ['id' => $p['id'] ?: 'p'.Str::lower(Str::random(6))] + $p,
            $dados['perguntas'],
        );

        $ciclo = CicloAvaliacao::create($dados + ['criado_por' => $this->usuario()['login']]);

        return redirect()->route('admin.ciclo', $ciclo)->with('sucesso', 'Avaliação criada. Ela aparece no Início de quem deve responder enquanto estiver aberta.');
    }

    public function show(Avaliacoes $avaliacoes, CicloAvaliacao $ciclo): Response
    {
        return Inertia::render('Admin/Ciclo', [
            'ciclo' => [
                'id' => $ciclo->id,
                'titulo' => $ciclo->titulo,
                'publico' => $ciclo->publico,
                'escala' => $ciclo->escala,
                'curso_codigo' => $ciclo->curso_codigo,
                'abre_em' => $ciclo->abre_em->toDateString(),
                'fecha_em' => $ciclo->fecha_em->toDateString(),
                'situacao' => $ciclo->situacao(),
                'criado_por' => $ciclo->criado_por,
            ],
            'relatorio' => $avaliacoes->relatorio($ciclo),
            'minimo_por_pessoa' => Avaliacoes::MINIMO_POR_PESSOA,
            'blocos' => config('ava.blocos'),
            'indicadores' => config('ava.indicadores'),
            'acoes' => $ciclo->acoes()->latest()->get(),
        ]);
    }

    /** Encerra hoje (ou reabre até a data informada). */
    public function update(Request $request, CicloAvaliacao $ciclo)
    {
        $dados = $request->validate(['fecha_em' => ['required', 'date', 'after_or_equal:'.$ciclo->abre_em->toDateString()]]);
        $ciclo->update($dados);

        return back()->with('sucesso', 'Prazo da avaliação atualizado.');
    }
}
