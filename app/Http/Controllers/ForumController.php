<?php

namespace App\Http\Controllers;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    public function store(Request $request, SigaaGateway $sigaa, string $turmaId, string $topicoId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless(collect($sigaa->topicos($turmaId))->contains('id', $topicoId), 404);

        $dados = $request->validate([
            'texto' => ['required', 'string', 'min:3', 'max:5000'],
            'resposta_a' => ['nullable', 'string'],
        ], [
            'texto.required' => 'Escreva sua mensagem antes de enviar.',
            'texto.min' => 'A mensagem está curta demais.',
        ]);

        $sigaa->responderForum($turmaId, $topicoId, [
            'nome' => $this->usuario()['nome'],
            'papel' => $this->papelNaTurma($turma),
            'matricula' => $this->usuario()['matricula'] ?? null, // recorte da fila de dúvidas por polo
            'papel_rotulo' => $this->usuario()['perfil'] === 'discente' ? null : $this->vinculo($turma)['papel_rotulo'],
        ], $dados['texto'], $dados['resposta_a'] ?? null);

        return back()->with('sucesso', 'Mensagem publicada no fórum da turma.');
    }
}
