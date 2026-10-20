<?php

namespace App\Http\Controllers;

use App\Sigaa\Contracts\SigaaGateway;

abstract class Controller
{
    protected function usuario(): array
    {
        return session('usuario');
    }

    /** Turma do usuário logado; 404 se ele não participa dela. */
    protected function turmaDoUsuario(SigaaGateway $sigaa, string $turmaId): array
    {
        $turma = collect($sigaa->turmasDoUsuario($this->usuario()))->firstWhere('id', $turmaId);

        abort_unless($turma, 404);

        return $turma;
    }

    /** Papel do usuário na turma: discente, regente ou mediador. */
    protected function papelNaTurma(array $turma): string
    {
        $usuario = $this->usuario();

        return $usuario['perfil'] === 'discente'
            ? 'discente'
            : collect($turma['docentes'])->firstWhere('login', $usuario['login'])['papel'];
    }
}
