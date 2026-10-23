<?php

namespace App\Http\Controllers;

use App\Services\Turmas;

abstract class Controller
{
    /** Matrícula de um aluno que não existe no SIGAA: sem entregas, notas nem presença ("ver como aluno"). */
    public const ALUNO_VISITANTE = '0000000000';

    /**
     * Usuário logado. No modo "ver como aluno" (como "Mudar papel para Estudante" no Moodle), nas páginas daquela
     * turma a pessoa da equipe vira um aluno sem entregas, do polo do seu vínculo; nada é gravado (VerComoAluno).
     */
    protected function usuario(): array
    {
        $usuario = session('usuario');
        $modo = session('ver_como_aluno');
        if ($modo && request()->route('turma') === $modo['turma_id']) {
            return ['perfil' => 'discente', 'matricula' => self::ALUNO_VISITANTE, 'polo' => $modo['polo'], 'curso' => $modo['curso'], 'ver_como' => $modo['turma_id']]
                + array_intersect_key($usuario, array_flip(['login', 'nome', 'admin']));
        }

        return $usuario;
    }

    /** Turmas do usuário logado (SIGAA + cargos vinculados no AVA), com a configuração do curso. */
    protected function turmasDoUsuario(): array
    {
        return app(Turmas::class)->doUsuario($this->usuario());
    }

    /** Turma do usuário logado; 404 se ele não participa dela. */
    protected function turmaDoUsuario(string $turmaId): array
    {
        $eu = $this->usuario();
        if (! isset($eu['ver_como'])) {
            return app(Turmas::class)->daTurma($eu, $turmaId) ?? abort(404);
        }

        // Vendo como aluno: a turma é a da pessoa da equipe (o aluno visitante não está matriculado), mas a equipe
        // mostrada é a que um aluno daquele polo vê: o professor, a mediação do polo e o apoio que aparece ao aluno.
        $turma = app(Turmas::class)->daTurma(session('usuario'), $turmaId) ?? abort(404);
        $papeis = \App\Models\Papel::porChave();
        $turma['docentes'] = array_values(array_filter($turma['docentes'], fn ($d) => $d['papel'] === 'regente'
            || ($d['papel'] === 'mediador' && (! ($d['polo'] ?? null) || ($d['polo'] ?? null) === $eu['polo']))
            || ($papeis[$d['papel']]->aparece_para_aluno ?? false)));

        return $turma;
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
