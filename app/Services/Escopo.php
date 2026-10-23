<?php

namespace App\Services;

use App\Models\Subgrupo;
use App\Sigaa\Contracts\SigaaGateway;

/**
 * Quais alunos a pessoa da equipe vê numa turma. Um lugar só para a regra, aplicada no servidor:
 * - mediação com subgrupo (polo grande dividido no AVA): só os alunos dos seus subgrupos;
 * - quem atua num polo: só os alunos do polo;
 * - o resto da equipe: a turma toda (null).
 */
class Escopo
{
    public function __construct(private SigaaGateway $sigaa) {}

    /** Matrículas visíveis para a pessoa da equipe; null = todas. */
    public function alunosDaEquipe(array $turma, array $vinculo): ?array
    {
        $subgrupos = $this->subgruposDe($turma['id'], $vinculo['login'] ?? null);
        if ($subgrupos->isNotEmpty()) {
            return $subgrupos->flatMap(fn ($s) => $s->alunos->pluck('matricula'))->unique()->values()->all();
        }

        // Papel com "ver todos os polos" (coordenação de curso, secretaria...) vê a turma toda, mesmo vinculado a um polo.
        if (($polo = $vinculo['polo'] ?? null) && ! Permissoes::pode($vinculo, 'todos_polos')) {
            return collect($this->sigaa->participantes($turma['id']))->where('polo', $polo)->pluck('matricula')->values()->all();
        }

        return null;
    }

    /**
     * Colegas que o aluno vê (grupos separados, como no Moodle): os do seu subgrupo, se o polo foi dividido;
     * senão os do seu polo; sem polo, a turma toda (null). Inclui o próprio aluno.
     */
    public function colegasDoAluno(string $turmaId, string $matricula, ?string $polo): ?array
    {
        $subgrupo = Subgrupo::with('alunos')->where('turma_id', $turmaId)
            ->whereHas('alunos', fn ($q) => $q->where('matricula', $matricula))->first();
        if ($subgrupo) {
            return $subgrupo->alunos->pluck('matricula')->all();
        }

        return $polo ? collect($this->sigaa->participantes($turmaId))->where('polo', $polo)->pluck('matricula')->values()->all() : null;
    }

    /** Nome do subgrupo do aluno, para dizer na tela de quem é a lista. */
    public function subgrupoDoAluno(string $turmaId, string $matricula): ?string
    {
        return Subgrupo::where('turma_id', $turmaId)->whereHas('alunos', fn ($q) => $q->where('matricula', $matricula))->value('nome');
    }

    /** Nome dos subgrupos de que a pessoa cuida na turma ("SLZ1, SLZ2"), para mostrar na tela. */
    public function nomesDosSubgrupos(string $turmaId, ?string $login): ?string
    {
        $nomes = $this->subgruposDe($turmaId, $login)->pluck('nome')->all();

        return $nomes ? implode(', ', $nomes) : null;
    }

    /** Filtra uma lista de alunos (com "matricula") pelo escopo. */
    public static function filtrar(array $alunos, ?array $matriculas): array
    {
        return $matriculas === null ? $alunos : array_values(array_filter($alunos, fn ($a) => in_array($a['matricula'], $matriculas, true)));
    }

    private function subgruposDe(string $turmaId, ?string $login)
    {
        return $login ? Subgrupo::with('alunos')->where('turma_id', $turmaId)->where('mediador_login', $login)->get() : collect();
    }
}
