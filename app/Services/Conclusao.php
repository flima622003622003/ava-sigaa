<?php

namespace App\Services;

use App\Models\RegraConclusao;
use App\Sigaa\Contracts\SigaaGateway;

/**
 * Quando uma atividade conta como concluída, para o roteiro, a liberação por regra e a frequência da EaD.
 * Padrão pelo tipo (tarefa e questionário: envio; aula on-line e encontro: presença; fórum: postar e
 * responder a um colega); o professor pode trocar por atividade. Tudo é verificado no que o SIGAA registra:
 * não existe "marcar como feito" nem "vídeo assistido".
 */
class Conclusao
{
    public const REGRAS = ['entrega', 'nota', 'presenca', 'postar_e_responder'];

    /** Lidos uma vez por requisição (o serviço é scoped). */
    private array $regras = [];

    private array $envios = [];

    private array $foruns = [];

    public function __construct(private SigaaGateway $sigaa) {}

    public function padrao(array $atividade): array
    {
        return match ($atividade['tipo']) {
            'encontro' => ['regra' => 'presenca'],
            'forum' => ['regra' => 'postar_e_responder', 'minimo_postagens' => 1, 'minimo_respostas' => 1],
            default => ['regra' => 'entrega'],
        };
    }

    /** Regras que o tipo admite (um encontro não tem envio; um fórum pode valer por nota). */
    public function regrasDoTipo(string $tipo): array
    {
        return match ($tipo) {
            'encontro' => ['presenca'],
            'forum' => ['postar_e_responder', 'entrega', 'nota'],
            default => ['entrega', 'nota'],
        };
    }

    /** Regra em vigor: a salva pelo professor ou o padrão do tipo (com 'padrao' => true). */
    public function regra(string $turmaId, array $atividade): array
    {
        $salva = $this->salvas($turmaId)[$atividade['id']] ?? null;
        if (! $salva || ! in_array($salva->regra, $this->regrasDoTipo($atividade['tipo']), true)) {
            return $this->padrao($atividade) + ['padrao' => true];
        }

        return array_filter([
            'regra' => $salva->regra,
            'minimo_postagens' => $salva->minimo_postagens,
            'minimo_respostas' => $salva->minimo_respostas,
            'nota_minima' => $salva->nota_minima,
        ], fn ($v) => $v !== null) + ['padrao' => false];
    }

    /** "Para concluir: …", em linguagem do aluno. */
    public function texto(array $regra): string
    {
        $vezes = fn (int $n, string $um, string $varios) => $n === 1 ? "1 {$um}" : "{$n} {$varios}";

        return match ($regra['regra']) {
            'presenca' => 'ter presença registrada',
            'nota' => 'receber nota '.number_format((float) ($regra['nota_minima'] ?? 0), 1, ',', '').' ou mais',
            'postar_e_responder' => 'fazer '.$vezes($regra['minimo_postagens'] ?? 1, 'postagem', 'postagens')
                .(($regra['minimo_respostas'] ?? 1) > 0 ? ' e responder a '.$vezes($regra['minimo_respostas'] ?? 1, 'colega', 'colegas') : ''),
            default => 'enviar a atividade',
        };
    }

    /**
     * Situação de conclusão do aluno numa atividade (já com 'situacao' e 'entrega' do SIGAA):
     * ['concluida' => bool, 'conclusao' => 'Para concluir: …', 'progresso' => '1 de 1 postagem · 0 de 1 resposta' | null].
     */
    public function doAluno(string $turmaId, array $atividade, string $matricula): array
    {
        $regra = $this->regra($turmaId, $atividade);
        $progresso = null;

        $concluida = match ($regra['regra']) {
            'presenca' => (bool) ($atividade['presenca'] ?? false),
            'nota' => ($this->enviosDe($turmaId, $atividade['id'])[$matricula]['nota'] ?? -1) >= ($regra['nota_minima'] ?? 0),
            'postar_e_responder' => (function () use ($turmaId, $atividade, $matricula, $regra, &$progresso) {
                $meus = collect($this->forumDe($turmaId, $atividade['id']))->where('matricula', $matricula);
                $postagens = $meus->whereNull('resposta_a')->count();
                $respostas = $meus->whereNotNull('resposta_a')->count();
                $minP = $regra['minimo_postagens'] ?? 1;
                $minR = $regra['minimo_respostas'] ?? 1;
                $progresso = min($postagens, $minP)." de {$minP} ".($minP === 1 ? 'postagem' : 'postagens')
                    .($minR > 0 ? ' · '.min($respostas, $minR)." de {$minR} ".($minR === 1 ? 'resposta' : 'respostas') : '');

                return $postagens >= $minP && $respostas >= $minR;
            })(),
            default => ($atividade['situacao'] ?? null) === 'entregue',
        };

        return ['concluida' => $concluida, 'conclusao' => 'Para concluir: '.$this->texto($regra), 'progresso' => $progresso];
    }

    /** Para o editor da equipe: cada atividade com a regra em vigor e as opções do tipo. */
    public function configuracao(string $turmaId): array
    {
        return array_map(fn ($a) => [
            'atividade_id' => $a['id'],
            'titulo' => $a['titulo'],
            'tipo' => $a['tipo'],
            'topico_id' => $a['topico_id'],
            'opcoes' => $this->regrasDoTipo($a['tipo']),
            'texto' => $this->texto($this->regra($turmaId, $a)),
        ] + $this->regra($turmaId, $a), $this->sigaa->atividades($turmaId));
    }

    public function enviosDe(string $turmaId, string $atividadeId): array
    {
        return $this->envios["{$turmaId}:{$atividadeId}"] ??= $this->sigaa->envios($turmaId, $atividadeId);
    }

    public function forumDe(string $turmaId, string $atividadeId): array
    {
        return $this->foruns["{$turmaId}:{$atividadeId}"] ??= $this->sigaa->forumDaAtividade($turmaId, $atividadeId);
    }

    /** Depois de uma entrega ou nota, a próxima leitura precisa ver o que foi gravado. */
    public function esquecerEnvios(string $turmaId, string $atividadeId): void
    {
        unset($this->envios["{$turmaId}:{$atividadeId}"]);
    }

    /** Depois de postar no fórum avaliativo, a próxima leitura precisa ver a postagem nova. */
    public function esquecerForum(string $turmaId, string $atividadeId): void
    {
        unset($this->foruns["{$turmaId}:{$atividadeId}"]);
    }

    private function salvas(string $turmaId)
    {
        return $this->regras[$turmaId] ??= RegraConclusao::where('turma_id', $turmaId)->get()->keyBy('atividade_id');
    }
}
