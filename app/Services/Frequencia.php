<?php

namespace App\Services;

use App\Models\PesoFrequencia;
use App\Sigaa\Contracts\SigaaGateway;

/**
 * Frequência da EaD pela conclusão das atividades (Nota Técnica 6/2025), como o bloco "Completion Progress STED"
 * do Moodle: o percentual do aluno é a soma dos pesos das atividades concluídas (entrega registrada, ou presença
 * na aula on-line ou no encontro). Os pesos ficam no AVA; o percentual é gravado no SIGAA.
 */
class Frequencia
{
    public function __construct(private SigaaGateway $sigaa, private Acompanhamento $acomp) {}

    /** Tipos da Nota Técnica, com o grupo (síncrona ou assíncrona) e o peso padrão. */
    public function tipos(): array
    {
        return config('ava.nota_tecnica_frequencia.tipos');
    }

    /** Tipo sugerido para uma atividade do SIGAA (o professor pode trocar). */
    public function tipoSugerido(array $atividade): ?string
    {
        return match ($atividade['tipo']) {
            'encontro' => $atividade['modalidade'] === 'presencial' ? 'encontro_presencial' : 'aula_online',
            'forum' => 'forum',
            'questionario' => 'quiz',
            'tarefa' => 'tarefa',
            default => null,
        };
    }

    /** Atividades da turma com o tipo e o peso configurados (ou só a sugestão, sem peso). */
    public function configuracao(string $turmaId): array
    {
        $salvos = PesoFrequencia::where('turma_id', $turmaId)->get()->keyBy('atividade_id');
        $tipos = $this->tipos();

        return array_values(array_map(function ($a) use ($salvos, $tipos) {
            $s = $salvos[$a['id']] ?? null;
            $sugerido = $this->tipoSugerido($a);

            return [
                'atividade_id' => $a['id'],
                'titulo' => $a['titulo'],
                'topico_id' => $a['topico_id'],
                'tipo' => $s?->tipo,
                'peso' => $s?->peso,
                'tipo_sugerido' => $sugerido,
                'peso_sugerido' => $sugerido ? $tipos[$sugerido]['peso'] : null,
            ];
        }, $this->sigaa->atividades($turmaId)));
    }

    /** Soma por grupo, para o resumo "síncronas (meta 50%) + assíncronas (meta 50%)". */
    public function resumo(string $turmaId): array
    {
        $tipos = $this->tipos();
        $pesos = PesoFrequencia::where('turma_id', $turmaId)->get();
        $soma = fn ($grupo) => round($pesos->filter(fn ($p) => ($tipos[$p->tipo]['grupo'] ?? null) === $grupo)->sum('peso'), 1);

        return ['sincronas' => $soma('sincrona'), 'assincronas' => $soma('assincrona'), 'total' => round($pesos->sum('peso'), 1), 'configurada' => $pesos->isNotEmpty()];
    }

    /** % do aluno e as atividades que contaram. Null se a turma ainda não tem pesos. */
    public function doAluno(string $turmaId, string $matricula): ?array
    {
        $pesos = PesoFrequencia::where('turma_id', $turmaId)->get()->keyBy('atividade_id');
        if ($pesos->isEmpty()) {
            return null;
        }

        $itens = collect($this->acomp->atividadesComSituacao($turmaId, $matricula))
            ->filter(fn ($a) => isset($pesos[$a['id']]) && $pesos[$a['id']]->peso > 0)
            ->map(fn ($a) => [
                'titulo' => $a['titulo'],
                'peso' => $pesos[$a['id']]->peso,
                'concluida' => $a['tipo'] === 'encontro' ? (bool) $a['presenca'] : $a['situacao'] === 'entregue',
                'vencida' => \Illuminate\Support\Carbon::parse($a['prazo'])->isPast(),
            ])
            ->values();

        $percentual = min(100, round($itens->where('concluida', true)->sum('peso'), 1));

        return [
            'percentual' => $percentual,
            // O que já deveria estar feito até hoje (prazo vencido) e o máximo que ainda dá para alcançar.
            'esperado' => round($itens->where('vencida', true)->sum('peso'), 1),
            'maximo' => min(100, round($percentual + $itens->where('concluida', false)->where('vencida', false)->sum('peso'), 1)),
            'itens' => $itens->map(fn ($i) => array_diff_key($i, ['vencida' => 1]))->all(),
        ];
    }

    /** % de cada aluno da lista (matrículas), para a equipe. */
    public function daTurma(string $turmaId, array $matriculas): array
    {
        return collect($matriculas)->mapWithKeys(fn ($m) => [$m => $this->doAluno($turmaId, $m)['percentual'] ?? null])->all();
    }
}
