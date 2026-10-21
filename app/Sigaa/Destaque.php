<?php

namespace App\Sigaa;

/**
 * TEMPORÁRIO, para o de-para com o SIGAA (atividades, recursos, usuários, grupos e papéis).
 *
 * Com AVA_DESTACAR_SIGAA=true, todo texto de exibição que vem do SIGAA é cercado por dois
 * caracteres invisíveis; a tela (resources/js/destaqueSigaa.js) pinta esse trecho de vermelho
 * em negrito. Desligado, nada muda. Para remover de vez: apagar esta classe, o
 * DestaqueSigaaGateway, o destaqueSigaa.js e as chamadas a Destaque::.
 */
final class Destaque
{
    public const INICIO = "\u{2061}";

    public const FIM = "\u{2062}";

    /**
     * Só campos de exibição. Identificadores, matrículas, logins, códigos, datas, URLs e
     * campos usados em comparação (tipo, papel, polo, situação) ficam como estão.
     */
    private const CAMPOS = [
        'nome', 'titulo', 'descricao', 'texto', 'composicao', 'ementa', 'objetivos', 'referencia',
        'autor', 'horario', 'avaliacao', 'duracao', 'formato', 'agrupamento', 'curso_nome',
    ];

    public static function ativo(): bool
    {
        return (bool) config('ava.destacar_sigaa');
    }

    public static function marcar(?string $texto): ?string
    {
        if (! self::ativo() || $texto === null || $texto === '' || str_starts_with($texto, self::INICIO)) {
            return $texto;
        }

        return self::INICIO.$texto.self::FIM;
    }

    /** Marca, recursivamente, os campos de exibição de um retorno do SIGAA. */
    public static function dados(mixed $dados, ?string $campo = null): mixed
    {
        if (! self::ativo()) {
            return $dados;
        }
        if (is_array($dados)) {
            $saida = [];
            foreach ($dados as $chave => $valor) {
                // Lista sob um campo de exibição (ex.: objetivos) herda o campo.
                $saida[$chave] = self::dados($valor, is_string($chave) ? $chave : $campo);
            }

            return $saida;
        }

        return is_string($dados) && in_array($campo, self::CAMPOS, true) ? self::marcar($dados) : $dados;
    }

    /** O que volta da tela não leva as marcas para o SIGAA nem para o banco do AVA. */
    public static function limpar(mixed $dados): mixed
    {
        if (is_array($dados)) {
            return array_map(self::limpar(...), $dados);
        }

        return is_string($dados) ? str_replace([self::INICIO, self::FIM], '', $dados) : $dados;
    }
}
