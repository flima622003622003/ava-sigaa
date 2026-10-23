<?php

namespace App\Services;

use App\Models\Papel;

/**
 * Um lugar só para "esta pessoa pode fazer isto nesta turma?". O aluno não tem nenhuma permissão de equipe; o
 * professor (regente, do SIGAA) tem todas; os outros papéis têm as permissões marcadas em
 * Administração › Papéis e permissões.
 */
class Permissoes
{
    /** Permissões do vínculo da pessoa na turma (o item de turma.docentes). */
    public static function doVinculo(?array $vinculo): array
    {
        $papel = $vinculo['papel'] ?? null;
        if (! $papel || $papel === 'discente') {
            return [];
        }
        if ($papel === 'regente') {
            // O professor pode tudo na turma, menos "ver como aluno": por padrão, só a administração do AVA
            // (e os papéis em que ela marcar a permissão).
            return array_values(array_diff(array_keys(config('ava.permissoes')), ['ver_como_aluno']));
        }
        $p = Papel::porChave()[$papel] ?? null;

        return $p && $p->ativo ? $p->permissoes : [];
    }

    public static function pode(?array $vinculo, string $permissao): bool
    {
        return in_array($permissao, self::doVinculo($vinculo), true);
    }

    /** Mapa permissão => bool para a tela. */
    public static function mapa(?array $vinculo): array
    {
        $tem = self::doVinculo($vinculo);

        return collect(array_keys(config('ava.permissoes')))->mapWithKeys(fn ($p) => [$p => in_array($p, $tem, true)])->all();
    }
}
