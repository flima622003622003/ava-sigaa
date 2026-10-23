<?php

namespace App\Http\Controllers;

/**
 * "Ver como aluno" (como "Mudar papel para... Estudante" no Moodle): a pessoa da equipe abre a disciplina como
 * um aluno sem entregas, do polo do seu vínculo, para conferir o que o aluno vê. Nada é gravado nesse modo.
 */
class VerComoAlunoController extends Controller
{
    public function entrar(string $turmaId)
    {
        $turma = $this->turmaDoUsuario($turmaId);
        abort_unless($this->pode($turma, 'ver_como_aluno'), 403, 'Seu papel nesta turma não tem "ver como aluno".');

        session(['ver_como_aluno' => ['turma_id' => $turmaId, 'codigo' => \App\Sigaa\Destaque::limpar($turma['codigo']), 'polo' => $this->vinculo($turma)['polo'] ?? null, 'curso' => $turma['curso']]]);

        return redirect("/disciplinas/{$turmaId}");
    }

    public function sair()
    {
        $modo = session()->pull('ver_como_aluno');

        return redirect($modo ? "/turmas/{$modo['turma_id']}" : '/');
    }
}
