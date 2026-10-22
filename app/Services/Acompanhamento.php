<?php

namespace App\Services;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Support\Carbon;

/**
 * Indicadores calculados só a partir do que o SIGAA registra:
 * entregas, notas, frequência e datas. Nada de "vídeo assistido".
 */
class Acompanhamento
{
    public function __construct(private SigaaGateway $sigaa) {}

    /** entregue | pendente | atrasada | nao_aberta | agendada | realizada */
    public function situacao(array $atividade): string
    {
        $agora = now();
        $prazo = Carbon::parse($atividade['prazo']);

        if ($atividade['tipo'] === 'encontro') {
            return $prazo->isFuture() ? 'agendada' : 'realizada';
        }
        if ($atividade['entrega']) {
            return 'entregue';
        }
        if ($atividade['abre'] && Carbon::parse($atividade['abre'])->isAfter($agora)) {
            return 'nao_aberta';
        }

        return $prazo->isPast() ? 'atrasada' : 'pendente';
    }

    public function atividadesComSituacao(string $turmaId, ?string $matricula): array
    {
        // Atividade em grupo: o aluno vê o nome do seu grupo (montado no SIGAA).
        $grupos = $matricula ? array_filter(app(Ofertas::class)->gruposDeAtividade($turmaId), fn ($g) => in_array($matricula, $g['membros'], true)) : [];
        $grupoDe = fn ($id) => collect($grupos)->first(fn ($g) => in_array($id, $g['atividades'], true))['nome'] ?? null;

        // Com o aluno, cada atividade diz se está concluída pela regra (padrão do tipo ou a do professor).
        $conclusao = $matricula ? app(Conclusao::class) : null;

        return array_map(function ($a) use ($grupoDe, $conclusao, $turmaId, $matricula) {
            $a += ['situacao' => $this->situacao($a), 'grupo' => $grupoDe($a['id'])];

            return $conclusao ? $a + $conclusao->doAluno($turmaId, $a, $matricula) : $a;
        }, $this->sigaa->atividades($turmaId, $matricula));
    }

    /** Situação do aluno numa turma: entregas, frequência e notas registradas. */
    public function resumoAluno(array $turma, string $matricula): array
    {
        $atividades = $this->atividadesComSituacao($turma['id'], $matricula);
        $avaliaveis = array_filter($atividades, fn ($a) => ! in_array($a['situacao'], ['nao_aberta', 'agendada', 'realizada'], true));

        $freq = $this->sigaa->frequencia($turma['id'], $matricula);
        $registradas = count($freq['aulas']);
        $faltas = count(array_filter($freq['aulas'], fn ($a) => ! $a['presente']));
        $percentual = $registradas ? (int) round(100 * ($registradas - $faltas) / $registradas) : 100;
        $maxFaltas = (int) floor($freq['aulas_previstas'] * (100 - $turma['frequencia_minima']) / 100);

        // Só as notas como estão registradas no SIGAA. Média, reposição e final são consolidadas lá, pelo professor.
        $avaliacoes = collect($this->sigaa->avaliacoes($turma['id'], $matricula));
        $notas = $avaliacoes
            ->filter(fn ($av) => ($av['resultado']['nota'] ?? null) !== null)
            ->map(fn ($av) => ['avaliacao' => $av['nome'], 'tipo' => $av['tipo'], 'nota' => (float) $av['resultado']['nota']])
            ->values()
            ->all();

        $encontros = array_filter($atividades, fn ($a) => $a['tipo'] === 'encontro' && $a['presenca'] !== null);

        return [
            'entregues' => count(array_filter($avaliaveis, fn ($a) => $a['situacao'] === 'entregue')),
            'total' => count($avaliaveis),
            'atrasadas' => count(array_filter($avaliaveis, fn ($a) => $a['situacao'] === 'atrasada')),
            'frequencia' => $percentual,
            // EaD com pesos configurados: a frequência que vale é a das atividades (Nota Técnica 6/2025);
            // o diário do SIGAA fica em 100% porque ninguém faz chamada.
            ...$this->frequenciaEad($turma, $matricula),
            'aulas_registradas' => $registradas,
            'presencas' => $registradas - $faltas,
            'faltas' => $faltas,
            'faltas_restantes' => max(0, $maxFaltas - $faltas),
            'notas' => $notas,
            'avaliacoes_com_nota' => count(array_filter($notas, fn ($n) => $n['tipo'] === 'regular')),
            'avaliacoes_regulares' => $avaliacoes->where('tipo', 'regular')->count(),
            // Aulas on-line e encontros com lista de presença registrada.
            'encontros_registrados' => count($encontros),
            'encontros_presente' => count(array_filter($encontros, fn ($a) => $a['presenca'])),
        ];
    }

    /** Notas registradas no SIGAA abaixo do limite, uma a uma (o AVA não calcula média). */
    private function notasAbaixo(array $resumo, float $limite, float $piso = 0): array
    {
        return array_values(array_filter($resumo['notas'], fn ($n) => $n['nota'] < $limite && $n['nota'] >= $piso));
    }

    /** frequencia_ead (%), frequencia_ead_esperado (prazo vencido) e frequencia_ead_maximo (ainda alcançável). */
    private function frequenciaEad(array $turma, string $matricula): array
    {
        $oferta = $turma['oferta'] ?? app(Ofertas::class)->doCurso($turma['curso']);
        $f = $oferta['tipo_oferta'] === 'ead' ? app(Frequencia::class)->doAluno($turma['id'], $matricula) : null;

        return ['frequencia_ead' => $f['percentual'] ?? null, 'frequencia_ead_esperado' => $f['esperado'] ?? null, 'frequencia_ead_maximo' => $f['maximo'] ?? null];
    }

    /**
     * EaD com pesos: risco se, concluindo tudo o que ainda está aberto, não alcança o mínimo; atenção se está
     * abaixo do esperado até hoje (na proporção do critério de atenção do curso). Null = não se aplica.
     */
    private function situacaoEad(array $turma, array $resumo, array $oferta): ?string
    {
        if (($resumo['frequencia_ead'] ?? null) === null) {
            return null;
        }
        if ($resumo['frequencia_ead_maximo'] < $turma['frequencia_minima']) {
            return 'risco';
        }

        return $resumo['frequencia_ead_esperado'] > 0 && $resumo['frequencia_ead'] < $resumo['frequencia_ead_esperado'] * $oferta['atencao_frequencia'] / 100 ? 'atencao' : 'em_dia';
    }

    /** risco | atencao | em_dia — critérios do curso, ajustáveis no painel de administração */
    public function nivel(array $turma, array $resumo): string
    {
        $oferta = $turma['oferta'] ?? app(Ofertas::class)->doCurso($turma['curso']);

        // EaD com pesos: a frequência é a das atividades; o diário (encontros) não entra no nível.
        $ead = $this->situacaoEad($turma, $resumo, $oferta);
        $freqRisco = $ead !== null ? $ead === 'risco' : $resumo['faltas_restantes'] <= 1;
        $freqAtencao = $ead !== null ? $ead === 'atencao' : $resumo['frequencia'] < $oferta['atencao_frequencia'];

        if ($freqRisco || $this->notasAbaixo($resumo, 5)) {
            return 'risco';
        }
        if ($freqAtencao || $resumo['atrasadas'] >= $oferta['atencao_atrasadas']
            || $this->notasAbaixo($resumo, $turma['media_aprovacao'])) {
            return 'atencao';
        }

        return 'em_dia';
    }

    /** Por que o aluno está em risco ou em atenção, em frases curtas para a equipe. */
    public function motivos(array $turma, array $resumo): array
    {
        $oferta = $turma['oferta'] ?? app(Ofertas::class)->doCurso($turma['curso']);
        $nota = fn ($n) => number_format($n, 1, ',', '');
        $frase = fn ($n, $ref) => "nota {$nota($n['nota'])} na ".mb_strtolower($n['avaliacao']).", abaixo de {$ref}";

        $ead = $this->situacaoEad($turma, $resumo, $oferta);
        $pct = fn ($n) => str_replace('.', ',', (string) $n).'%';

        return array_values(array_filter([
            $ead === 'risco' ? 'frequência pelas atividades não alcança mais '.$turma['frequencia_minima'].'% (máximo '.$pct($resumo['frequencia_ead_maximo']).')' : null,
            $ead === 'atencao' ? 'frequência pelas atividades '.$pct($resumo['frequencia_ead']).', esperado '.$pct($resumo['frequencia_ead_esperado']).' até hoje' : null,
            $ead === null && $resumo['faltas_restantes'] <= 1 ? ($resumo['faltas_restantes'] === 0 ? 'no limite de faltas' : 'só 1 falta antes do limite') : null,
            ...array_map(fn ($n) => $frase($n, '5'), $this->notasAbaixo($resumo, 5)),
            ...array_map(fn ($n) => $frase($n, $nota($turma['media_aprovacao'])), $this->notasAbaixo($resumo, $turma['media_aprovacao'], 5)),
            $ead === null && $resumo['faltas_restantes'] > 1 && $resumo['frequencia'] < $oferta['atencao_frequencia'] ? "frequência {$resumo['frequencia']}%, abaixo de {$oferta['atencao_frequencia']}%" : null,
            $resumo['atrasadas'] >= $oferta['atencao_atrasadas'] ? ($resumo['atrasadas'] === 1 ? '1 entrega atrasada' : "{$resumo['atrasadas']} entregas atrasadas") : null,
        ]));
    }

    /** concluida | em_andamento | pendencias | nao_aberta */
    public function statusTopico(array $topico, array $atividades): array
    {
        $ids = array_column(array_filter($topico['itens'], fn ($i) => $i['tipo'] === 'atividade'), 'atividade_id');
        $doTopico = array_filter($atividades, fn ($a) => in_array($a['id'], $ids, true) && $a['tipo'] !== 'encontro');
        $entregues = count(array_filter($doTopico, fn ($a) => $a['concluida'] ?? $a['situacao'] === 'entregue'));
        $total = count($doTopico);

        $status = match (true) {
            Carbon::parse($topico['inicio'])->isFuture() => 'nao_aberta',
            $total > 0 && $entregues === $total => 'concluida',
            Carbon::parse($topico['fim'])->endOfDay()->isPast() => 'pendencias',
            default => 'em_andamento',
        };

        $proximo = collect($doTopico)->whereIn('situacao', ['pendente', 'atrasada'])->sortBy('prazo')->first();

        return ['status' => $status, 'entregues' => $entregues, 'total' => $total, 'proximo_prazo' => $proximo['prazo'] ?? null];
    }

    /** Prazos dos próximos dias em todas as turmas, mais o que já está atrasado. */
    public function prazos(array $turmas, ?string $matricula, int $dias = 7): array
    {
        $limite = now()->addDays($dias)->endOfDay();

        return collect($turmas)
            ->flatMap(fn ($t) => array_map(
                fn ($a) => $a + ['turma' => ['id' => $t['id'], 'codigo' => $t['codigo'], 'nome' => $t['nome']]],
                $this->atividadesComSituacao($t['id'], $matricula),
            ))
            ->filter(fn ($a) => $a['situacao'] === 'atrasada'
                || (in_array($a['situacao'], ['pendente', 'entregue', 'agendada'], true)
                    && Carbon::parse($a['prazo'])->between(now()->startOfDay(), $limite)))
            ->sortBy('prazo')
            ->values()
            ->all();
    }

    /** Situação de cada aluno da turma, para o docente. Quem precisa de atenção vem primeiro. */
    public function painelTurma(array $turma): array
    {
        $ordem = ['risco' => 0, 'atencao' => 1, 'em_dia' => 2];

        return collect($this->sigaa->participantes($turma['id']))
            ->map(function ($aluno) use ($turma) {
                $resumo = $this->resumoAluno($turma, $aluno['matricula']);

                return $aluno + ['resumo' => $resumo, 'nivel' => $this->nivel($turma, $resumo), 'motivos' => $this->motivos($turma, $resumo)];
            })
            ->sortBy(fn ($a) => [$ordem[$a['nivel']], $a['nome']])
            ->values()
            ->all();
    }

    /**
     * Postagens de discentes que ainda não tiveram resposta, em todos os tópicos.
     * Com $alunos (escopo da equipe: polo ou subgrupo), só as desses alunos: a mediação não vê nome nem texto
     * de alunos fora do seu escopo.
     */
    public function duvidasSemResposta(string $turmaId, ?array $alunos = null): array
    {
        $doPolo = $alunos;

        return collect($this->sigaa->topicos($turmaId))
            ->flatMap(function ($topico) use ($turmaId, $doPolo) {
                $posts = collect($this->sigaa->forum($turmaId, $topico['id']));
                $respondidos = $posts->pluck('resposta_a')->filter()->all();

                return $posts
                    ->where('papel', 'discente')
                    ->whereNull('resposta_a')
                    ->reject(fn ($p) => in_array($p['id'], $respondidos, true))
                    ->when($doPolo !== null, fn ($c) => $c->filter(fn ($p) => in_array($p['matricula'] ?? null, $doPolo, true)))
                    ->map(fn ($p) => $p + ['topico' => ['id' => $topico['id'], 'titulo' => $topico['titulo']]]);
            })
            ->sortBy('publicado_em')
            ->values()
            ->all();
    }
}
