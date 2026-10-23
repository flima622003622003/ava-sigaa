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
        // A equipe responde conforme o papel (Administração › Papéis e permissões).
        abort_if($this->usuario()['perfil'] !== 'discente' && ! $this->pode($turma, 'forum_responder'), 403, 'Seu papel nesta turma acompanha o fórum, sem responder.');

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

        // Avisos: ao aluno, quando a equipe responde a sua dúvida; à equipe do aluno, quando chega dúvida nova.
        $avisos = app(\App\Services\Avisos::class);
        $url = "/disciplinas/{$turmaId}/aulas/{$topicoId}#duvidas";
        $equipe = $this->usuario()['perfil'] !== 'discente';
        if ($equipe && ($dados['resposta_a'] ?? null)) {
            $pergunta = collect($sigaa->forum($turmaId, $topicoId))->firstWhere('id', $dados['resposta_a']);
            if ($pergunta && ($pergunta['matricula'] ?? null)) {
                $avisos->enviar(['m:'.$pergunta['matricula']], 'duvida_respondida', 'Sua dúvida foi respondida', \App\Sigaa\Destaque::limpar($this->usuario()['nome']).' respondeu em '.\App\Sigaa\Destaque::limpar($turma['codigo']).'.', $url, $turmaId);
            }
        } elseif (! $equipe && ! ($dados['resposta_a'] ?? null)) {
            $avisos->enviar($avisos->equipeDoAluno($turma, $this->usuario()['matricula']), 'nova_duvida', 'Nova dúvida em '.\App\Sigaa\Destaque::limpar($turma['codigo']), \App\Sigaa\Destaque::limpar($this->usuario()['nome']).': '.mb_strimwidth($dados['texto'], 0, 120, '…'), $url, $turmaId);
        }

        return back()->with('sucesso', 'Mensagem publicada no fórum da turma.');
    }
}
