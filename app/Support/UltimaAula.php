<?php

namespace App\Support;

/**
 * Onde o aluno parou: a última disciplina e, em cada uma, a última aula aberta. Fica só na sessão, por matrícula
 * (no "ver como", cada aluno tem o seu), para voltar das notas ou do Meu painel à mesma aula.
 */
class UltimaAula
{
    public static function guardarTurma(string $matricula, string $turmaId): void
    {
        self::gravar($matricula, ['turma' => $turmaId] + self::ler($matricula));
    }

    public static function guardar(string $matricula, string $turmaId, string $topicoId, ?string $itemId): void
    {
        $dados = self::ler($matricula);
        $dados['turma'] = $turmaId;
        $dados['aulas'][$turmaId] = ['topico' => $topicoId, 'item' => $itemId];
        self::gravar($matricula, $dados);
    }

    public static function turma(string $matricula): ?string
    {
        return self::ler($matricula)['turma'] ?? null;
    }

    /** @return array{topico: string, item: ?string}|null */
    public static function daTurma(string $matricula, string $turmaId): ?array
    {
        return self::ler($matricula)['aulas'][$turmaId] ?? null;
    }

    private static function ler(string $matricula): array
    {
        return session('ultima_aula', [])["m:{$matricula}"] ?? [];
    }

    private static function gravar(string $matricula, array $dados): void
    {
        session(['ultima_aula' => ["m:{$matricula}" => $dados] + session('ultima_aula', [])]);
    }
}
