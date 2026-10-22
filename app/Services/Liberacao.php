<?php

namespace App\Services;

use App\Models\Restricao;
use App\Sigaa\Contracts\SigaaGateway;

/**
 * Liberação de unidades e atividades por regra (o SIGAA só tem data de liberação no questionário).
 * Regras: concluir uma atividade (entrega registrada, ou presença numa aula on-line/encontro)
 * ou tirar nota mínima numa avaliação. O AVA esconde o conteúdo e o botão; a atividade no SIGAA
 * continua acessível por lá, porque o AVA não controla o SIGAA.
 */
class Liberacao
{
    public function __construct(private SigaaGateway $sigaa, private Acompanhamento $acomp) {}

    /** Regras da turma, em texto, para a equipe: ['topico:u2' => 'Conclua "Questionário 1"', …]. */
    public function regras(string $turmaId): array
    {
        $atividades = collect($this->sigaa->atividades($turmaId))->keyBy('id');
        $avaliacoes = collect($this->sigaa->avaliacoes($turmaId))->keyBy('id');

        return Restricao::where('turma_id', $turmaId)->get()->mapWithKeys(fn ($r) => [
            "{$r->alvo_tipo}:{$r->alvo_id}" => ['id' => $r->id, 'condicao' => $r->condicao, 'ref_id' => $r->ref_id, 'nota_minima' => $r->nota_minima, 'texto' => $this->texto($r, $atividades, $avaliacoes)],
        ])->all();
    }

    /** Para o aluno: ['topico:u2' => ['liberado' => false, 'motivo' => '…'], …]. Só traz o que tem regra. */
    public function doAluno(string $turmaId, string $matricula): array
    {
        $regras = Restricao::where('turma_id', $turmaId)->get();
        if ($regras->isEmpty()) {
            return [];
        }

        $atividades = collect($this->acomp->atividadesComSituacao($turmaId, $matricula))->keyBy('id');
        $avaliacoes = collect($this->sigaa->avaliacoes($turmaId, $matricula))->keyBy('id');

        return $regras->mapWithKeys(function ($r) use ($atividades, $avaliacoes) {
            $liberado = match ($r->condicao) {
                'concluir' => $this->concluiu($atividades[$r->ref_id] ?? null),
                'nota' => ($avaliacoes[$r->ref_id]['resultado']['nota'] ?? -1) >= $r->nota_minima,
                default => true,
            };

            return ["{$r->alvo_tipo}:{$r->alvo_id}" => ['liberado' => $liberado, 'motivo' => $liberado ? null : 'Libera quando você '.lcfirst($this->texto($r, $atividades, $avaliacoes))]];
        })->all();
    }

    private function concluiu(?array $atividade): bool
    {
        if (! $atividade) {
            return true; // atividade removida no SIGAA: a regra não trava ninguém
        }

        return $atividade['tipo'] === 'encontro' ? (bool) $atividade['presenca'] : $atividade['situacao'] === 'entregue';
    }

    private function texto(Restricao $r, $atividades, $avaliacoes): string
    {
        $nota = fn ($n) => number_format((float) $n, 1, ',', '');

        return $r->condicao === 'nota'
            ? 'Tirar nota '.$nota($r->nota_minima).' ou mais na '.mb_strtolower($avaliacoes[$r->ref_id]['nome'] ?? 'avaliação')
            : 'Concluir "'.($atividades[$r->ref_id]['titulo'] ?? 'a atividade').'"';
    }
}
