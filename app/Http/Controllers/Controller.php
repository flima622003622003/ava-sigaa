<?php

namespace App\Http\Controllers;

use App\Services\Turmas;

abstract class Controller
{
    /**
     * Usuário logado. No modo "ver como" (suporte, como o "Acessar como" do Moodle), é a pessoa escolhida, em todo o
     * AVA: as turmas, os papéis e os dados dela. Nada é gravado nesse modo (middleware VerComo).
     */
    protected function usuario(): array
    {
        return \App\Support\VerComo::usuario() ?? session('usuario');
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
