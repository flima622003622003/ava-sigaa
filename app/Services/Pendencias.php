<?php

namespace App\Services;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Support\Carbon;

/**
 * O que a equipe tem para fazer em todas as suas turmas (menu, Início, Correções e Dúvidas da proposta V3):
 * entregas a corrigir (enviadas e sem nota no SIGAA) e dúvidas sem resposta, sempre no escopo de cada pessoa.
 * Lido uma vez por requisição (scoped).
 */
class Pendencias
{
    /**
     * O que espera nota de uma pessoa: tarefa, fórum que vale nota (depois do prazo, quando a conversa termina) e
     * questionário que o SIGAA não conseguiu corrigir sozinho (questão discursiva).
     */
    private static function recebeCorrecao(array $a): bool
    {
        return in_array($a['tipo'], ['tarefa', 'questionario'], true)
            || ($a['tipo'] === 'forum' && $a['avaliacao'] && Carbon::parse($a['prazo'])->isPast());
    }

    private array $memo = [];

    public function __construct(private SigaaGateway $sigaa, private Escopo $escopo, private Acompanhamento $acomp, private Conclusao $conclusao) {}

    /**
     * Entregas a corrigir: [{turma, atividade, alunos: [{matricula, nome, enviado_em}], mais_antiga}], a mais antiga primeiro.
     */
    public function correcoes(array $turmas, string $login): array
    {
        return $this->memo['correcoes:'.$login.':'.implode(',', array_column($turmas, 'id'))] ??= collect($turmas)->flatMap(function ($t) use ($login) {
            $vinculo = collect($t['docentes'])->firstWhere('login', $login) ?? [];
            if (! Permissoes::pode($vinculo, 'envios_ver')) {
                return [];
            }
            $visiveis = $this->escopo->alunosDaEquipe($t, $vinculo);
            $nomes = collect($this->sigaa->participantes($t['id']))->keyBy('matricula');

            return collect($this->sigaa->atividades($t['id']))
                ->filter(fn ($a) => self::recebeCorrecao($a))
                ->map(function ($a) use ($t, $visiveis, $nomes) {
                    $alunos = collect($this->conclusao->enviosDe($t['id'], $a['id']))
                        ->filter(fn ($e, $m) => $e['nota'] === null && ($visiveis === null || in_array((string) $m, $visiveis, true)))
                        ->map(fn ($e, $m) => ['matricula' => (string) $m, 'nome' => $nomes[(string) $m]['nome'] ?? (string) $m, 'enviado_em' => $e['enviado_em']])
                        ->sortBy('enviado_em')->values();

                    return $alunos->isEmpty() ? null : [
                        'turma' => ['id' => $t['id'], 'codigo' => $t['codigo'], 'nome' => $t['nome'], 'turma' => $t['turma']],
                        'atividade' => ['id' => $a['id'], 'titulo' => $a['titulo'], 'tipo' => $a['tipo'], 'prazo' => $a['prazo'], 'avaliacao' => $a['avaliacao']],
                        'alunos' => $alunos->all(),
                        'mais_antiga' => $alunos->first()['enviado_em'],
                    ];
                })
                ->filter();
        })->sortBy('mais_antiga')->values()->all();
    }

    /** Dúvidas sem resposta em todas as turmas: [{...post, topico, turma}], a mais antiga primeiro. */
    public function duvidas(array $turmas, string $login): array
    {
        return $this->memo['duvidas:'.$login.':'.implode(',', array_column($turmas, 'id'))] ??= collect($turmas)->flatMap(function ($t) use ($login) {
            $vinculo = collect($t['docentes'])->firstWhere('login', $login) ?? [];

            return array_map(
                fn ($d) => $d + ['turma' => ['id' => $t['id'], 'codigo' => $t['codigo'], 'nome' => $t['nome'], 'turma' => $t['turma']]],
                $this->acomp->duvidasSemResposta($t['id'], $this->escopo->alunosDaEquipe($t, $vinculo)),
            );
        })->sortBy('publicado_em')->values()->all();
    }

    /** Números do menu: entregas a corrigir e dúvidas sem resposta. */
    public function contagem(array $turmas, string $login): array
    {
        return [
            'correcoes' => collect($this->correcoes($turmas, $login))->sum(fn ($c) => count($c['alunos'])),
            'duvidas' => count($this->duvidas($turmas, $login)),
        ];
    }

    /** "há 5 dias" para a mais antiga. */
    public static function dias(string $iso): int
    {
        return (int) Carbon::parse($iso)->startOfDay()->diffInDays(today());
    }
}
