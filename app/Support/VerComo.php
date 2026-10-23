<?php

namespace App\Support;

/**
 * Modo "ver como" (suporte): a administração (ou um papel com a permissão, para os alunos do seu escopo) vê o AVA
 * como outra pessoa. A sessão guarda quem é a pessoa vista; quem está logado continua sendo quem entrou.
 */
final class VerComo
{
    /** A pessoa vista, no formato do usuário da sessão; null fora do modo. */
    public static function usuario(): ?array
    {
        $modo = session('ver_como');

        return $modo ? $modo['usuario'] + ['ver_como' => true, 'admin' => false] : null;
    }

    public static function ativo(): bool
    {
        return session()->has('ver_como');
    }
}
