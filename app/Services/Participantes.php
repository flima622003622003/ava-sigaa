<?php

namespace App\Services;

use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;

/**
 * Participantes da turma, como no Moodle: equipe com o papel e alunos com os grupos.
 * Dois tipos de grupo, ambos montados no SIGAA: o polo (grupo da turma na EaD, que recorta o que cada um vê)
 * e os grupos de atividade (equipes de um trabalho). Turma sem grupos: todos juntos.
 * Mudanças de grupo são feitas no SIGAA; o AVA lê a cada acesso e não guarda cópia.
 */
class Participantes
{
    public function __construct(private SigaaGateway $sigaa, private Ofertas $ofertas) {}

    /** $turma já decorada (Turmas::daTurma), vista por $usuario. */
    public function daTurma(array $turma, array $usuario): array
    {
        $discente = $usuario['perfil'] === 'discente';
        $vinculo = collect($turma['docentes'])->firstWhere('login', $usuario['login']);

        // Grupo de quem vê: o polo do aluno, ou o polo em que a pessoa da equipe atua.
        $grupo = $discente ? ($usuario['polo'] ?? null) : ($vinculo['polo'] ?? null);

        $gruposAtividade = $this->ofertas->gruposDeAtividade($turma);
        $gruposDe = fn (string $m) => array_values(array_map(fn ($g) => $g['nome'], array_filter($gruposAtividade, fn ($g) => in_array($m, $g['membros'], true))));

        // Grupos separados, como no Moodle: o aluno vê só os colegas do mesmo grupo (subgrupo do polo, se houver;
        // senão o polo); a equipe vê os alunos do seu escopo (polo ou subgrupo).
        $escopo = app(Escopo::class);
        $visiveisIds = $discente
            ? $escopo->colegasDoAluno($turma['id'], $usuario['matricula'], $grupo)
            : ($vinculo ? $escopo->alunosDaEquipe($turma, $vinculo) : null);
        $subgrupo = $discente ? $escopo->subgrupoDoAluno($turma['id'], $usuario['matricula']) : $escopo->nomesDosSubgrupos($turma['id'], $usuario['login']);
        $alunos = collect($this->sigaa->participantes($turma['id']))
            ->when($grupo, fn ($c) => $c->where('polo', $grupo))
            ->when($visiveisIds !== null, fn ($c) => $c->whereIn('matricula', $visiveisIds))
            ->map(fn ($a) => [
                'matricula' => $discente ? null : $a['matricula'], // matrícula só para a equipe
                'nome' => $a['nome'],
                'polo' => Destaque::marcar($a['polo']),
                'grupos' => $gruposDe($a['matricula']),
                'voce' => $discente && $a['matricula'] === $usuario['matricula'],
            ])
            ->sortBy('nome')
            ->values()
            ->all();
        $visiveis = $visiveisIds ?? collect($this->sigaa->participantes($turma['id']))->when($grupo, fn ($c) => $c->where('polo', $grupo))->pluck('matricula')->all();

        return [
            'grupo' => Destaque::marcar($grupo),
            'subgrupo' => $subgrupo,
            'discente' => $discente,
            'polos' => array_map(Destaque::marcar(...), $turma['polos']),
            // Agrupamentos de atividade: nome, atividades que usam e grupos (só os nomes; os membros vêm em cada aluno).
            'agrupamentos' => collect($gruposAtividade)
                ->filter(fn ($g) => array_intersect($g['membros'], $visiveis))
                ->groupBy('agrupamento')->map(fn ($gs, $nome) => [
                'nome' => $nome,
                'atividades' => collect($this->sigaa->atividades($turma['id']))->whereIn('id', $gs->pluck('atividades')->flatten()->unique()->all())->pluck('titulo')->values()->all(),
                'grupos' => $gs->pluck('nome')->values()->all(),
            ])->values()->all(),
            'meus_grupos' => $discente ? $gruposDe($usuario['matricula']) : [],
            'equipe' => array_map(fn ($d) => [
                'login' => $d['login'],
                'nome' => $d['nome'],
                'papel' => $d['papel'],
                'papel_rotulo' => $d['papel_rotulo'],
                'polo' => Destaque::marcar($d['polo'] ?? null),
                'voce' => $d['login'] === $usuario['login'],
            ], $turma['docentes']),
            'alunos' => $alunos,
        ];
    }
}
