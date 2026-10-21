<?php

namespace App\Services;

use App\Sigaa\Contracts\SigaaGateway;

/**
 * Participantes da turma, como no Moodle: equipe com o papel e alunos com o grupo (polo).
 * Tudo vem do SIGAA, onde a turma, os alunos e os grupos são montados.
 */
class Participantes
{
    public function __construct(private SigaaGateway $sigaa) {}

    /** $turma já decorada (Turmas::daTurma), vista por $usuario. */
    public function daTurma(array $turma, array $usuario): array
    {
        $discente = $usuario['perfil'] === 'discente';
        $vinculo = collect($turma['docentes'])->firstWhere('login', $usuario['login']);

        // Grupo de quem vê: o polo do aluno, ou o polo em que a pessoa da equipe atua.
        $grupo = $discente ? ($usuario['polo'] ?? null) : ($vinculo['polo'] ?? null);

        // Com grupos, cada um vê os colegas do próprio grupo (grupos separados, como na UAB).
        $alunos = collect($this->sigaa->participantes($turma['id']))
            ->when($grupo, fn ($c) => $c->where('polo', $grupo))
            ->map(fn ($a) => [
                'matricula' => $discente ? null : $a['matricula'], // matrícula só para a equipe
                'nome' => $a['nome'],
                'polo' => $a['polo'],
                'voce' => $discente && $a['matricula'] === $usuario['matricula'],
            ])
            ->sortBy('nome')
            ->values()
            ->all();

        return [
            'grupo' => $grupo,
            'discente' => $discente,
            'polos' => $turma['polos'],
            'equipe' => array_map(fn ($d) => [
                'login' => $d['login'],
                'nome' => $d['nome'],
                'papel' => $d['papel'],
                'papel_rotulo' => $d['papel_rotulo'],
                'polo' => $d['polo'] ?? null,
                'voce' => $d['login'] === $usuario['login'],
            ], $turma['docentes']),
            'alunos' => $alunos,
        ];
    }
}
