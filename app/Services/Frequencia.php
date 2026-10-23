<?php

namespace App\Services;

use App\Models\PesoFrequencia;
use App\Models\ProgressoItem;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Support\Carbon;

/**
 * Frequência da EaD pela conclusão das atividades (Nota Técnica 6/2025), na mesma lógica do bloco
 * "Completion Progress STED" do Moodle (homolog11):
 * - o professor escolhe os itens que contam (atividades e também materiais) e dá a cada um um tipo e um peso;
 * - o % do aluno é a soma dos pesos dos itens concluídos ("Concluído" ou "Com nota");
 * - cada item tem uma situação: Não iniciado, Visualizado, Concluído, Atrasado ou Com nota;
 * - a barra mostra os itens em sequência, cada um com largura igual ao peso.
 * A conclusão de uma atividade segue a regra dela (Conclusao); a de um material é o "Marcar como feito" do aluno.
 * Os pesos e o progresso ficam no AVA; o percentual é gravado no SIGAA.
 */
class Frequencia
{
    public const ESTADOS = ['nao_iniciado', 'visualizado', 'concluido', 'atrasado', 'com_nota'];

    private array $memo = [];

    public function __construct(private SigaaGateway $sigaa, private Acompanhamento $acomp) {}

    /** Tipos da Nota Técnica, com o grupo (síncrona ou assíncrona) e o peso padrão. */
    public function tipos(): array
    {
        return config('ava.nota_tecnica_frequencia.tipos');
    }

    /** Tipo sugerido para um item (o professor pode trocar). */
    public function tipoSugerido(array $item): ?string
    {
        return match ($item['tipo']) {
            'encontro' => ($item['modalidade'] ?? null) === 'presencial' ? 'encontro_presencial' : 'aula_online',
            'forum' => 'forum',
            'questionario' => 'quiz',
            'tarefa' => 'tarefa',
            'video' => 'video',
            'material' => 'leitura',
            default => null,
        };
    }

    /**
     * Itens que podem contar, na ordem do curso (unidade por unidade, como no SIGAA): as atividades e os
     * materiais e vídeos de cada tópico. [{id, titulo, tipo, topico_id, prazo, modalidade, material}]
     */
    public function itens(string $turmaId): array
    {
        return $this->memo["itens:{$turmaId}"] ??= (function () use ($turmaId) {
            $atividades = collect($this->sigaa->atividades($turmaId))->keyBy('id');
            $lista = [];
            foreach ($this->sigaa->topicos($turmaId) as $t) {
                foreach ($t['itens'] as $i) {
                    $a = $i['tipo'] === 'atividade' ? ($atividades[$i['atividade_id']] ?? null) : null;
                    if ($i['tipo'] === 'atividade' && ! $a) {
                        continue;
                    }
                    $lista[] = $a
                        ? ['id' => $a['id'], 'titulo' => $a['titulo'], 'tipo' => $a['tipo'], 'topico_id' => $t['id'], 'prazo' => $a['prazo'], 'modalidade' => $a['modalidade'], 'material' => false]
                        : ['id' => $i['id'], 'titulo' => $i['titulo'], 'tipo' => $i['tipo'], 'topico_id' => $t['id'], 'prazo' => null, 'modalidade' => null, 'material' => true];
                }
            }

            return $lista;
        })();
    }

    /** Itens com o tipo e o peso configurados (ou só a sugestão, sem peso), para o editor do professor. */
    public function configuracao(string $turmaId): array
    {
        $salvos = PesoFrequencia::where('turma_id', $turmaId)->get()->keyBy('atividade_id');
        $tipos = $this->tipos();

        return array_map(function ($i) use ($salvos, $tipos) {
            $s = $salvos[$i['id']] ?? null;
            $sugerido = $this->tipoSugerido($i);

            return [
                'atividade_id' => $i['id'],
                'titulo' => $i['titulo'],
                'topico_id' => $i['topico_id'],
                'item_tipo' => $i['tipo'],
                'material' => $i['material'],
                'tipo' => $s?->tipo,
                'peso' => $s?->peso,
                'tipo_sugerido' => $sugerido,
                'peso_sugerido' => $sugerido ? $tipos[$sugerido]['peso'] : null,
            ];
        }, $this->itens($turmaId));
    }

    /** Soma por grupo, para o resumo "síncronas (meta 50%) + assíncronas (meta 50%)". */
    public function resumo(string $turmaId): array
    {
        $tipos = $this->tipos();
        $pesos = PesoFrequencia::where('turma_id', $turmaId)->get();
        $soma = fn ($grupo) => round($pesos->filter(fn ($p) => ($tipos[$p->tipo]['grupo'] ?? null) === $grupo)->sum('peso'), 1);

        return ['sincronas' => $soma('sincrona'), 'assincronas' => $soma('assincrona'), 'total' => round($pesos->sum('peso'), 1), 'configurada' => $pesos->isNotEmpty()];
    }

    /** Os itens que contam (peso > 0) na ordem do curso, para quem pergunta se um item conta. */
    public function contados(string $turmaId): array
    {
        $pesos = $this->pesos($turmaId);

        return array_values(array_filter($this->itens($turmaId), fn ($i) => ($pesos[$i['id']]->peso ?? 0) > 0));
    }

    /**
     * % do aluno, o que já deveria estar feito até hoje (prazo vencido), o máximo ainda alcançável, os itens
     * com a situação de cada um (para a barra) e a última vez que abriu algo na disciplina. Null sem pesos.
     */
    public function doAluno(string $turmaId, string $matricula): ?array
    {
        $pesos = $this->pesos($turmaId);
        if ($pesos->isEmpty()) {
            return null;
        }

        $atividades = collect($this->acomp->atividadesComSituacao($turmaId, $matricula))->keyBy('id');
        $progresso = ProgressoItem::where('turma_id', $turmaId)->where('matricula', $matricula)->get()->keyBy('item_id');
        $conclusao = app(Conclusao::class);

        $itens = collect($this->contados($turmaId))->map(function ($i) use ($pesos, $atividades, $progresso, $conclusao, $turmaId, $matricula) {
            $p = $progresso[$i['id']] ?? null;
            $vencida = $i['prazo'] && Carbon::parse($i['prazo'])->isPast();
            if ($i['material']) {
                $concluida = (bool) $p?->concluido_em;
                $comNota = false;
            } else {
                $a = $atividades[$i['id']];
                $concluida = (bool) $a['concluida'];
                // "Com nota": a atividade concluída já tem nota no SIGAA (tarefa ou questionário corrigido, presença lançada).
                $comNota = $concluida && (($conclusao->enviosDe($turmaId, $i['id'])[$matricula]['nota'] ?? null) !== null || ($a['tipo'] === 'encontro' && $a['presenca']));
            }
            $estado = match (true) {
                $comNota => 'com_nota',
                $concluida => 'concluido',
                $vencida => 'atrasado',
                (bool) $p?->visualizado_em => 'visualizado',
                default => 'nao_iniciado',
            };

            return ['id' => $i['id'], 'titulo' => $i['titulo'], 'tipo' => $i['tipo'], 'material' => $i['material'], 'prazo' => $i['prazo'],
                'peso' => $pesos[$i['id']]->peso, 'estado' => $estado, 'concluida' => $concluida, 'vencida' => (bool) $vencida];
        })->values();

        $percentual = min(100, round($itens->where('concluida', true)->sum('peso'), 1));

        return [
            'percentual' => $percentual,
            'esperado' => round($itens->where('vencida', true)->sum('peso'), 1),
            'maximo' => min(100, round($percentual + $itens->where('concluida', false)->where('vencida', false)->sum('peso'), 1)),
            'itens' => $itens->map(fn ($i) => array_diff_key($i, ['vencida' => 1]))->all(),
            'ultimo_acesso' => $progresso->max('updated_at')?->toIso8601String(),
        ];
    }

    /** % de cada aluno da lista (matrículas), para a equipe. */
    public function daTurma(string $turmaId, array $matriculas): array
    {
        return collect($matriculas)->mapWithKeys(fn ($m) => [$m => $this->doAluno($turmaId, $m)['percentual'] ?? null])->all();
    }

    /** Visão geral dos estudantes (como no Moodle): barra, % e última vez de cada aluno. */
    public function visaoGeral(string $turmaId, array $matriculas): array
    {
        return collect($matriculas)->mapWithKeys(function ($m) use ($turmaId) {
            $d = $this->doAluno($turmaId, $m);

            return [$m => $d ? ['percentual' => $d['percentual'], 'ultimo_acesso' => $d['ultimo_acesso'], 'estados' => array_map(fn ($i) => [$i['peso'], $i['estado'], $i['titulo']], $d['itens'])] : null];
        })->all();
    }

    private function pesos(string $turmaId)
    {
        return $this->memo["pesos:{$turmaId}"] ??= PesoFrequencia::where('turma_id', $turmaId)->get()->keyBy('atividade_id');
    }
}
