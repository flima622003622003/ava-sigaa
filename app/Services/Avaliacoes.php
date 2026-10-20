<?php

namespace App\Services;

use App\Models\CicloAvaliacao;
use App\Sigaa\Contracts\SigaaGateway;

/**
 * Avaliação periódica do AVA, dos professores, da mediação e da interação
 * da equipe (IACG 1.14, 1.15, 1.17, 1.19 e 2.15). As respostas são anônimas.
 */
class Avaliacoes
{
    /** Resultados por pessoa só aparecem com pelo menos este número de respostas. */
    public const MINIMO_POR_PESSOA = 3;

    /** Blocos que se repetem por pessoa, e o papel avaliado em cada um. */
    public const BLOCOS_POR_PESSOA = ['docente' => 'regente', 'tutoria' => 'mediador'];

    public function __construct(private SigaaGateway $sigaa) {}

    public function publicoDo(array $usuario): string
    {
        return $usuario['perfil'] === 'discente' ? 'discentes' : 'equipe';
    }

    /** Ciclo aberto que o usuário ainda não respondeu. */
    public function pendente(array $usuario, array $turmas): ?CicloAvaliacao
    {
        $cursos = collect($turmas)->pluck('curso.codigo')->push($usuario['curso']['codigo'] ?? null)->filter()->unique()->all();

        return CicloAvaliacao::abertos()
            ->where('publico', $this->publicoDo($usuario))
            ->where(fn ($q) => $q->whereNull('curso_codigo')->orWhereIn('curso_codigo', $cursos))
            ->orderBy('fecha_em')
            ->get()
            ->first(fn ($c) => ! $this->respondeu($c, $usuario));
    }

    public function respondeu(CicloAvaliacao $ciclo, array $usuario): bool
    {
        return $ciclo->respostas()->where('respondente', CicloAvaliacao::respondente($ciclo->id, $usuario['login']))->exists();
    }

    /**
     * Quem o aluno avalia, por disciplina: o professor responsável (bloco "docente")
     * e a mediação do seu polo (bloco "tutoria").
     */
    public function avaliados(array $turmas, ?string $cursoCodigo): array
    {
        return collect($turmas)
            ->when($cursoCodigo, fn ($c) => $c->where('curso.codigo', $cursoCodigo))
            ->flatMap(fn ($t) => collect(self::BLOCOS_POR_PESSOA)->flatMap(fn ($papel, $bloco) => collect($t['docentes'])
                ->where('papel', $papel)
                ->map(fn ($d) => [
                    // Sem pontos: a chave entra nas regras de validação ("pessoas.<chave>.doc1").
                    'chave' => substr(sha1($t['id'].'|'.$d['login'].'|'.$bloco), 0, 12),
                    'bloco' => $bloco,
                    'nome' => $d['nome'],
                    'papel' => $d['papel_rotulo'],
                    'turma_id' => $t['id'],
                    'turma' => $t['codigo'].' · '.$t['nome'],
                ])))
            ->values()
            ->all();
    }

    /** Quantas pessoas podem responder o ciclo: discentes pelo SIGAA; equipe pelo SIGAA e pelos vínculos do AVA. */
    public function elegiveis(CicloAvaliacao $ciclo): int
    {
        $cursos = $ciclo->curso_codigo ? [$ciclo->curso_codigo] : array_column($this->sigaa->cursos(), 'codigo');
        $turmas = collect($cursos)->flatMap(fn ($c) => $this->sigaa->turmasDoCurso($c));

        if ($ciclo->publico === 'discentes') {
            return $turmas->flatMap(fn ($t) => array_column($this->sigaa->participantes($t['id']), 'matricula'))->unique()->count();
        }

        return $turmas->flatMap(fn ($t) => array_column($t['docentes'], 'login'))
            ->merge(\App\Models\EquipeVinculo::whereIn('curso_codigo', $cursos)->pluck('login'))
            ->unique()
            ->count();
    }

    /** Médias, distribuição e comentários, prontos para o relatório. */
    public function relatorio(CicloAvaliacao $ciclo): array
    {
        $respostas = $ciclo->respostas()->pluck('respostas');
        $perguntas = collect($ciclo->perguntas);
        $porPessoa = array_keys(self::BLOCOS_POR_PESSOA);
        $valido = fn ($v) => $v !== null && $v !== '' && $v !== 0;

        $geral = $perguntas->whereNotIn('bloco', $porPessoa)->map(function ($p) use ($respostas, $ciclo, $valido) {
            $valores = $respostas->pluck('geral.'.$p['id'])->filter($valido);

            return $p + ($p['tipo'] === 'escala' ? $this->escala($valores, $ciclo->escala) : ['textos' => $valores->values()->all()]);
        })->values()->all();

        $pessoas = $respostas
            ->flatMap(fn ($r) => collect($r['pessoas'] ?? [])->map(fn ($t, $chave) => $t + ['chave' => $chave])->values())
            ->groupBy('chave')
            ->map(function ($grupo) use ($perguntas, $ciclo, $valido) {
                $primeiro = $grupo->first();
                $n = $grupo->count();
                $visivel = $n >= self::MINIMO_POR_PESSOA;

                return [
                    'bloco' => $primeiro['bloco'],
                    'nome' => $primeiro['nome'],
                    'papel' => $primeiro['papel'],
                    'turma' => $primeiro['turma'],
                    'n' => $n,
                    'visivel' => $visivel,
                    'perguntas' => $visivel
                        ? $perguntas->where('bloco', $primeiro['bloco'])->map(fn ($p) => $p + $this->escala(
                            $grupo->pluck('respostas.'.$p['id'])->filter($valido),
                            $ciclo->escala,
                        ))->values()->all()
                        : [],
                ];
            })
            ->sortBy(['bloco', 'nome'])
            ->values()
            ->all();

        return [
            'respostas' => $respostas->count(),
            'elegiveis' => $this->elegiveis($ciclo),
            'escala' => $ciclo->escala,
            'favoravel_a_partir' => $this->favoravel($ciclo->escala),
            'geral' => $geral,
            'pessoas' => $pessoas,
        ];
    }

    /** Nota a partir da qual a resposta conta como favorável: 4 na escala de 5, 7 na de 10. */
    private function favoravel(int $escala): int
    {
        return (int) ceil(0.7 * $escala);
    }

    private function escala($valores, int $max): array
    {
        $n = $valores->count();
        $dist = collect(range(1, $max))->mapWithKeys(fn ($v) => [$v => $valores->filter(fn ($x) => (int) $x === $v)->count()])->all();
        $favoraveis = collect($dist)->filter(fn ($q, $v) => $v >= $this->favoravel($max))->sum();

        return [
            'n' => $n,
            'media' => $n ? round($valores->avg(), 1) : null,
            'favoraveis' => $n ? (int) round(100 * $favoraveis / $n) : null,
            'distribuicao' => $dist,
        ];
    }
}
