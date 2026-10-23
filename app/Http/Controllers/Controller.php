<?php

namespace App\Http\Controllers;

use App\Services\Turmas;

abstract class Controller
{
    /**
     * Usuário logado. No modo "ver como aluno" (como o "Acessar como" do Moodle), nas páginas daquela turma a
     * pessoa vira o aluno escolhido: vê as entregas, as notas e a frequência dele. Nada é gravado (VerComoAluno).
     */
    protected function usuario(): array
    {
        $usuario = session('usuario');
        $modo = session('ver_como_aluno');
        if ($modo && request()->route('turma') === $modo['turma_id']) {
            return self::alunoDoModo($modo) + ['admin' => false];
        }

        return $usuario;
    }

    /** O aluno do modo "ver como aluno", no formato do usuário da sessão. */
    public static function alunoDoModo(array $modo): array
    {
        return ['login' => 'ver-como:'.$modo['matricula'], 'nome' => $modo['nome'], 'perfil' => 'discente', 'matricula' => $modo['matricula'],
            'polo' => $modo['polo'], 'curso' => $modo['curso'], 'ver_como' => $modo['turma_id']];
    }

    /** Turmas do usuário logado (SIGAA + cargos vinculados no AVA), com a configuração do curso. */
    protected function turmasDoUsuario(): array
    {
        return app(Turmas::class)->doUsuario($this->usuario());
    }

    /** Turma do usuário logado; 404 se ele não participa dela. */
    protected function turmaDoUsuario(string $turmaId): array
    {
        return app(Turmas::class)->daTurma($this->usuario(), $turmaId) ?? abort(404);
    }

    /** discente, regente, mediador, acompanhamento, interprete ou monitoria. */
    protected function papelNaTurma(array $turma): string
    {
        return $this->usuario()['perfil'] === 'discente' ? 'discente' : $this->vinculo($turma)['papel'];
    }

    /** A pessoa logada tem esta permissão nesta turma? (ver Administração › Papéis e permissões) */
    protected function pode(array $turma, string $permissao): bool
    {
        return $this->usuario()['perfil'] !== 'discente' && \App\Services\Permissoes::pode($this->vinculo($turma), $permissao);
    }

    /** Entrada do usuário na equipe da turma (papel, nome do papel, polo). */
    protected function vinculo(array $turma): array
    {
        return collect($turma['docentes'])->firstWhere('login', $this->usuario()['login']) ?? abort(403);
    }
}
