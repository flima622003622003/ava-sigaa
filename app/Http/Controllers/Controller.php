<?php

namespace App\Http\Controllers;

use App\Services\Turmas;

abstract class Controller
{
    protected function usuario(): array
    {
        return session('usuario');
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

    /** discente, regente, mediador, apoio_polo, acompanhamento, interprete ou monitoria. */
    protected function papelNaTurma(array $turma): string
    {
        return $this->usuario()['perfil'] === 'discente' ? 'discente' : $this->vinculo($turma)['papel'];
    }

    /** Entrada do usuário na equipe da turma (papel, nome do papel, polo). */
    protected function vinculo(array $turma): array
    {
        return collect($turma['docentes'])->firstWhere('login', $this->usuario()['login']) ?? abort(403);
    }
}
