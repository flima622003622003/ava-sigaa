<?php

namespace App\Http\Controllers;

use App\Models\AcaoMelhoria;
use App\Models\CicloAvaliacao;
use App\Services\Avaliacoes;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Questionário da avaliação periódica, respondido por alunos e equipe. */
class AvaliacaoController extends Controller
{
    public function show(SigaaGateway $sigaa, Avaliacoes $avaliacoes, CicloAvaliacao $ciclo): Response
    {
        $this->autorizar($avaliacoes, $ciclo);

        return Inertia::render('Avaliacao/Responder', [
            'ciclo' => $ciclo->only(['id', 'titulo', 'perguntas', 'escala']) + ['fecha_em' => $ciclo->fecha_em->toDateString()],
            'blocos' => config('ava.blocos'),
            'avaliados' => $ciclo->publico === 'discentes' ? $avaliacoes->avaliados($this->turmasDoUsuario(), $ciclo->curso_codigo) : [],
            'respondida' => $avaliacoes->respondeu($ciclo, $this->usuario()),
            'melhorias' => AcaoMelhoria::where('status', 'concluida')->latest('updated_at')->take(4)->get(['id', 'acao', 'resultado', 'updated_at']),
        ]);
    }

    public function store(Request $request, SigaaGateway $sigaa, Avaliacoes $avaliacoes, CicloAvaliacao $ciclo)
    {
        $this->autorizar($avaliacoes, $ciclo);
        abort_unless($ciclo->situacao() === 'aberto', 403, 'Esta avaliação não está aberta.');

        if ($avaliacoes->respondeu($ciclo, $this->usuario())) {
            throw ValidationException::withMessages(['geral' => 'Você já respondeu esta avaliação.']);
        }

        $perguntas = collect($ciclo->perguntas);
        $avaliados = $ciclo->publico === 'discentes'
            ? collect($avaliacoes->avaliados($this->turmasDoUsuario(), $ciclo->curso_codigo))->keyBy('chave')
            : collect();

        // 0 = não se aplica; depois, de 1 até a escala do ciclo (5 ou 10).
        $nota = ['nullable', 'integer', 'min:0', 'max:'.$ciclo->escala];
        $porPessoa = array_keys(Avaliacoes::BLOCOS_POR_PESSOA);

        $regras = [];
        foreach ($perguntas->whereNotIn('bloco', $porPessoa) as $p) {
            $regras['geral.'.$p['id']] = $p['tipo'] === 'escala' ? $nota : ['nullable', 'string', 'max:3000'];
        }
        foreach ($avaliados as $chave => $a) {
            foreach ($perguntas->where('bloco', $a['bloco']) as $p) {
                $regras["pessoas.$chave.{$p['id']}"] = $nota;
            }
        }

        $dados = validator($request->only(['geral', 'pessoas']), $regras)->validate();

        $pessoas = $avaliados
            ->map(fn ($a, $chave) => [
                'bloco' => $a['bloco'],
                'nome' => $a['nome'],
                'papel' => $a['papel'],
                'turma' => $a['turma'],
                'respostas' => array_filter($dados['pessoas'][$chave] ?? [], fn ($v) => $v !== null),
            ])
            ->filter(fn ($a) => $a['respostas'])
            ->all();

        $geral = array_filter($dados['geral'] ?? [], fn ($v) => $v !== null && $v !== '');

        if (! $geral && ! $pessoas) {
            throw ValidationException::withMessages(['geral' => 'Marque pelo menos uma resposta antes de enviar.']);
        }

        $ciclo->respostas()->create([
            'respondente' => CicloAvaliacao::respondente($ciclo->id, $this->usuario()['login']),
            'papel' => $this->usuario()['perfil'],
            'respostas' => ['geral' => $geral, 'pessoas' => $pessoas],
        ]);

        return redirect()->route('inicio')->with('sucesso', 'Obrigado! Sua avaliação foi registrada de forma anônima.');
    }

    private function autorizar(Avaliacoes $avaliacoes, CicloAvaliacao $ciclo): void
    {
        abort_unless($ciclo->publico === $avaliacoes->publicoDo($this->usuario()), 404);
    }
}
