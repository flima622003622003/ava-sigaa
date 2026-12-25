<?php

namespace App\Sigaa\Mock;

/** Questões e PDF de exemplo. O gabarito fica aqui, no lado do "SIGAA": o AVA recebe só o enunciado e a correção. */
final class ConteudoExemplo
{
    /** [id, enunciado, opções, certa, comentário] */
    private const QUESTOES = [
        ['q1', 'O que é um requisito funcional?', ['a' => 'Uma função que o sistema deve oferecer', 'b' => 'O prazo de entrega do projeto', 'c' => 'A linguagem usada no código'], 'a', 'Requisito funcional descreve o que o sistema faz para quem o usa.'],
        ['q2', '"A página deve abrir em até 2 segundos" é um requisito:', ['a' => 'funcional', 'b' => 'não funcional', 'c' => 'de negócio'], 'b', 'Desempenho é uma qualidade do sistema, portanto não funcional.'],
        ['q3', 'Qual técnica ajuda a descobrir requisitos com os usuários?', ['a' => 'Compilação', 'b' => 'Teste de carga', 'c' => 'Entrevista'], 'c', 'A entrevista é uma das técnicas de levantamento de requisitos.'],
    ];

    public static function questoes(): array
    {
        return array_map(fn ($q) => [
            'id' => $q[0], 'enunciado' => $q[1],
            'opcoes' => array_map(fn ($id, $texto) => ['id' => $id, 'texto' => $texto], array_keys($q[2]), $q[2]),
        ], self::QUESTOES);
    }

    /** @return array{0: float, 1: array} nota de 0 a 10 e [questão => ['acertou', 'comentario']] */
    public static function corrigir(array $respostas): array
    {
        $correcao = [];
        foreach (self::QUESTOES as [$id, , , $certa, $comentario]) {
            $correcao[$id] = ['acertou' => ($respostas[$id] ?? null) === $certa, 'comentario' => $comentario];
        }

        return [round(10 * count(array_filter(array_column($correcao, 'acertou'))) / count($correcao), 1), $correcao];
    }

    public static function pdf(string $titulo): string
    {
        $linha = fn (string $t) => strtr(mb_convert_encoding($t, 'Windows-1252', 'UTF-8'), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
        $texto = "BT /F1 18 Tf 60 760 Td ({$linha($titulo)}) Tj /F1 12 Tf 0 -30 Td ({$linha('Material de exemplo. Na versão real, é o arquivo publicado no SIGAA.')}) Tj ET";
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($texto)." >>\nstream\n{$texto}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pdf = "%PDF-1.4\n";
        $posicoes = '';
        foreach ($objetos as $i => $o) {
            $posicoes .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }

        return $pdf."xref\n0 6\n0000000000 65535 f \n{$posicoes}trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF";
    }
}
