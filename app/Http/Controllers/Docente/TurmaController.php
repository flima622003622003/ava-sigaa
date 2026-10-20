<?php

namespace App\Http\Controllers\Docente;

use App\Http\Controllers\Controller;
use App\Services\Acompanhamento;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TurmaController extends Controller
{
    public function show(SigaaGateway $sigaa, Acompanhamento $acomp, string $turmaId): Response
    {
        $turma = $this->turmaDoUsuario($sigaa, $turmaId);
        abort_if($this->usuario()['perfil'] === 'discente', 403);

        $atividades = $sigaa->atividades($turmaId);

        return Inertia::render('Docente/Turma', [
            'turma' => $turma,
            'papel' => $this->papelNaTurma($turma),
            'alunos' => $acomp->painelTurma($turma),
            'duvidas' => $acomp->duvidasSemResposta($turmaId),
            'avaliacoes' => $sigaa->avaliacoes($turmaId),
            'topicos' => array_map(fn ($t) => ['id' => $t['id'], 'titulo' => $t['titulo'], 'inicio' => $t['inicio'], 'fim' => $t['fim']], $sigaa->topicos($turmaId)),
            'atividades' => $atividades,
        ]);
    }

    public function lancarNota(Request $request, SigaaGateway $sigaa, string $turmaId)
    {
        $turma = $this->turmaDoUsuario($sigaa, $turmaId);
        abort_unless($this->papelNaTurma($turma) === 'regente', 403, 'Só o professor regente lança notas.');

        $dados = $request->validate([
            'avaliacao_id' => ['required', 'string'],
            'matricula' => ['required', 'string'],
            'nota' => ['required', 'numeric', 'min:0', 'max:10'],
            'comentario' => ['nullable', 'string', 'max:2000'],
        ], [
            'nota.max' => 'A nota vai de 0 a 10.',
            'nota.min' => 'A nota vai de 0 a 10.',
        ]);

        abort_unless(collect($sigaa->avaliacoes($turmaId))->contains('id', $dados['avaliacao_id']), 404);
        abort_unless(collect($sigaa->participantes($turmaId))->contains('matricula', $dados['matricula']), 404);

        $sigaa->lancarNota($turmaId, $dados['avaliacao_id'], $dados['matricula'], (float) $dados['nota'], $dados['comentario'] ?? null, $this->usuario());

        return back()->with('sucesso', 'Nota lançada no SIGAA.');
    }
}
