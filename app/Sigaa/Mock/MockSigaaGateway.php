<?php

namespace App\Sigaa\Mock;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Dados de exemplo no formato que esperamos receber do SIGAA.
 *
 * As datas são relativas a hoje para a demonstração continuar fazendo
 * sentido em qualquer dia. O que o usuário grava (fórum, notas) fica no
 * cache, simulando a escrita no SIGAA.
 */
class MockSigaaGateway implements SigaaGateway
{
    private const ESCRITAS = 'sigaa-mock:escritas';

    private array $dados;

    /** Textos fictícios das postagens de exemplo do fórum avaliativo. */
    private const CONTRIBUICOES = [
        'organizei as ideias principais da unidade em três pontos e deixei um exemplo de cada.',
        'relacionei o texto da unidade com uma situação que vivi no trabalho.',
        'trouxe um resumo da leitura e uma pergunta para a turma pensar.',
        'comparei os dois conceitos da unidade e mostrei onde eles se separam.',
    ];

    private const RESPOSTAS = [
        'Gostei do seu exemplo. Eu acrescentaria a parte da leitura sobre prazos.',
        'Concordo em parte: no meu polo a realidade é um pouco diferente.',
        'Boa síntese. Você pode explicar melhor o segundo ponto?',
    ];

    public function __construct()
    {
        $this->dados = DadosExemplo::montar(Carbon::today());
    }

    public function usuario(string $login): ?array
    {
        return $this->dados['usuarios'][$login] ?? null;
    }

    public function buscarPessoas(string $termo, int $limite = 30): array
    {
        $t = Str::lower(Str::ascii(trim($termo)));
        if (mb_strlen($t) < 2) {
            return [];
        }
        $bate = fn (?string $s) => $s !== null && str_contains(Str::lower(Str::ascii($s)), $t);

        // Alunos (com ou sem login no exemplo) e pessoas com login (docentes e técnicos).
        $porMatricula = collect($this->dados['usuarios'])->filter(fn ($u) => $u['matricula'])->keyBy('matricula');
        $alunos = collect($this->dados['alunos'])
            ->filter(fn ($a) => $bate($a['nome']) || $bate($a['matricula']) || $bate($porMatricula[$a['matricula']]['login'] ?? null))
            ->map(fn ($a) => $this->alunoPorMatricula($a['matricula']));
        $outros = collect($this->dados['usuarios'])
            ->filter(fn ($u) => $u['perfil'] !== 'discente' && ($bate($u['nome']) || $bate($u['login'])))
            ->map(fn ($u) => ['login' => $u['login'], 'matricula' => null, 'nome' => $u['nome'], 'perfil' => $u['perfil'], 'curso' => null, 'polo' => null]);

        return $outros->concat($alunos)->sortBy('nome')->take($limite)->values()->all();
    }

    public function alunoPorMatricula(string $matricula): ?array
    {
        $a = $this->dados['alunos'][$matricula] ?? null;
        if (! $a) {
            return null;
        }
        $comLogin = collect($this->dados['usuarios'])->firstWhere('matricula', $matricula);
        $turma = collect($this->dados['turmas'])->first(fn ($t) => in_array($matricula, $t['matriculados'], true));

        return ['login' => $comLogin['login'] ?? null, 'matricula' => (string) $matricula, 'nome' => $a['nome'], 'perfil' => 'discente',
            'curso' => $comLogin['curso'] ?? ($turma['curso'] ?? null), 'polo' => $a['polo']];
    }

    public function turmasDoUsuario(array $usuario): array
    {
        return collect($this->dados['turmas'])
            ->filter(fn ($t) => $usuario['perfil'] === 'discente'
                ? in_array($usuario['matricula'], $t['matriculados'], true)
                : collect($t['docentes'])->contains('login', $usuario['login']))
            ->map(fn ($t) => Arr::except($t, ['matriculados']))
            ->values()
            ->all();
    }

    public function turma(string $turmaId): ?array
    {
        $turma = $this->dados['turmas'][$turmaId] ?? null;

        return $turma ? Arr::except($turma, ['matriculados']) : null;
    }

    public function cursos(): array
    {
        return array_values($this->dados['cursos']);
    }

    public function turmasDoCurso(string $cursoCodigo): array
    {
        return collect($this->dados['turmas'])
            ->where('curso.codigo', $cursoCodigo)
            ->map(fn ($t) => Arr::except($t, ['matriculados']))
            ->values()
            ->all();
    }

    public function topicos(string $turmaId): array
    {
        return $this->dados['topicos'][$turmaId] ?? [];
    }

    public function atividades(string $turmaId, ?string $matricula = null): array
    {
        $registradas = $this->escritas()['presencas'][$turmaId] ?? [];

        return collect($this->dados['atividades'])
            ->where('turma_id', $turmaId)
            ->map(function ($a) use ($matricula, $registradas) {
                $a['entrega'] = $matricula ? ($a['entregas'][$matricula] ?? null) : null;
                $a['total_entregas'] = count($a['entregas']);
                $presencas = array_replace($a['presencas'], $registradas[$a['id']] ?? []);
                // O aluno vê só a própria presença; a equipe vê a lista.
                $a['presenca'] = $matricula && $presencas ? ($presencas[$matricula] ?? null) : null;
                $a['presencas'] = $matricula ? null : $presencas;
                unset($a['entregas']);

                return $a;
            })
            ->sortBy('prazo')
            ->values()
            ->all();
    }

    public function avisos(array $turmaIds): array
    {
        return collect($this->dados['avisos'])
            ->whereIn('turma_id', $turmaIds)
            ->sortByDesc('publicado_em')
            ->values()
            ->all();
    }

    public function avaliacoes(string $turmaId, ?string $matricula = null): array
    {
        $lancadas = $this->escritas()['notas'][$turmaId] ?? [];

        return collect($this->dados['avaliacoes'][$turmaId] ?? [])
            ->map(function ($av) use ($matricula, $lancadas, $turmaId) {
                $av += ['tipo' => 'regular'];
                // Notas do exemplo vêm como lançadas pelo professor regente no dia da avaliação.
                $regente = collect($this->dados['turmas'][$turmaId]['docentes'] ?? [])->firstWhere('papel', 'regente')['nome'] ?? null;
                $notas = array_replace(
                    array_map(fn ($n) => $n + ['lancada_por' => $regente, 'lancada_em' => Carbon::parse($av['data'])->toIso8601String()], $av['notas']),
                    $lancadas[$av['id']] ?? [],
                );
                $av['resultado'] = $matricula ? ($notas[$matricula] ?? null) : null;
                $av['notas'] = $matricula ? null : $notas;

                return $av;
            })
            ->all();
    }

    public function frequencia(string $turmaId, string $matricula): array
    {
        $freq = $this->dados['frequencia'][$turmaId];
        $faltas = $freq['faltas'][$matricula] ?? [];

        return [
            'aulas_previstas' => $freq['aulas_previstas'],
            'aulas' => collect($freq['aulas'])
                ->map(fn ($data, $i) => ['data' => $data, 'presente' => ! in_array($i, $faltas, true)])
                ->reverse()
                ->values()
                ->all(),
        ];
    }

    public function participantes(string $turmaId): array
    {
        $matriculados = $this->dados['turmas'][$turmaId]['matriculados'] ?? [];

        return collect($matriculados)
            ->map(fn ($m) => $this->dados['alunos'][$m])
            ->sortBy('nome')
            ->values()
            ->all();
    }

    public function gruposDeAtividade(string $turmaId): array
    {
        return $this->dados['grupos'][$turmaId] ?? [];
    }

    public function forum(string $turmaId, string $topicoId): array
    {
        $gravadas = collect($this->escritas()['forum'])
            ->where('turma_id', $turmaId)
            ->where('topico_id', $topicoId);

        // Os dados de exemplo trazem só o nome do autor; a matrícula vem do cadastro de alunos.
        $matriculaDe = collect($this->dados['alunos'])->pluck('matricula', 'nome');

        return collect($this->dados['forum'])
            ->where('turma_id', $turmaId)
            ->where('topico_id', $topicoId)
            ->concat($gravadas)
            ->map(fn ($p) => $p + ['matricula' => $p['papel'] === 'discente' ? ($matriculaDe[$p['autor']] ?? null) : null])
            ->sortBy('publicado_em')
            ->values()
            ->all();
    }

    public function forumDaAtividade(string $turmaId, string $atividadeId): array
    {
        $atividade = collect($this->dados['atividades'])->where('turma_id', $turmaId)->firstWhere('id', $atividadeId);
        if (! $atividade || $atividade['tipo'] !== 'forum') {
            return [];
        }

        // Exemplo: o professor abre o fórum; quem tem entrega registrada postou e respondeu a um colega do mesmo polo
        // (o primeiro do polo responde ao seguinte; quem está sozinho responde à abertura).
        $alunos = $this->dados['alunos'];
        $regente = collect($this->dados['turmas'][$turmaId]['docentes'] ?? [])->firstWhere('papel', 'regente');
        $abertura = "fa-{$atividadeId}-abertura";
        $semente = [['id' => $abertura, 'resposta_a' => null, 'autor' => $regente['nome'] ?? 'Professor', 'papel' => 'regente', 'matricula' => null,
            'texto' => 'Abertura: deixe sua contribuição em uma postagem e comente a de pelo menos um colega.', 'publicado_em' => Carbon::parse($atividade['prazo'])->subDays(10)->toIso8601String()]];
        $porGrupo = [];
        foreach ($atividade['entregas'] as $m => $quando) {
            if (isset($alunos[$m])) {
                $porGrupo[$alunos[$m]['polo'] ?? '-'][] = [(string) $m, $quando];
            }
        }
        foreach ($porGrupo as $membros) {
            foreach ($membros as $i => [$m, $quando]) {
                $id = "fa-{$atividadeId}-{$m}";
                $alvo = count($membros) === 1 ? $abertura : "fa-{$atividadeId}-".($membros[$i - 1][0] ?? $membros[1][0]);
                $semente[] = ['id' => $id, 'resposta_a' => null, 'autor' => $alunos[$m]['nome'], 'papel' => 'discente', 'matricula' => $m,
                    'texto' => 'Minha contribuição: '.self::CONTRIBUICOES[crc32($id) % count(self::CONTRIBUICOES)], 'publicado_em' => $quando];
                $semente[] = ['id' => "{$id}-r", 'resposta_a' => $alvo, 'autor' => $alunos[$m]['nome'], 'papel' => 'discente', 'matricula' => $m,
                    'texto' => self::RESPOSTAS[crc32($id) % count(self::RESPOSTAS)], 'publicado_em' => Carbon::parse($quando)->addMinutes(20)->toIso8601String()];
            }
        }

        return collect($semente)
            ->concat(collect($this->escritas()['forum_atividade'])->where('turma_id', $turmaId)->where('atividade_id', $atividadeId))
            ->sortBy('publicado_em')
            ->values()
            ->all();
    }

    public function envios(string $turmaId, string $atividadeId): array
    {
        $atividade = collect($this->dados['atividades'])->where('turma_id', $turmaId)->firstWhere('id', $atividadeId);
        if (! $atividade) {
            return [];
        }

        // Exemplo: tarefa e questionário com prazo vencido já foram corrigidos no SIGAA.
        $corrigida = $atividade['tipo'] !== 'forum' && Carbon::parse($atividade['prazo'])->isPast();

        return collect($atividade['entregas'])->mapWithKeys(fn ($quando, $m) => [(string) $m => [
            'enviado_em' => $quando,
            'nota' => $corrigida ? 6 + (crc32($atividadeId.$m) % 41) / 10 : null,
            'avaliado_em' => $corrigida ? Carbon::parse($atividade['prazo'])->addDays(2)->min(now())->toIso8601String() : null,
        ]])->all();
    }

    public function responderForumDaAtividade(string $turmaId, string $atividadeId, array $autor, string $texto, ?string $respostaA = null): array
    {
        $post = [
            'id' => 'pa-'.Str::lower(Str::random(8)),
            'turma_id' => $turmaId,
            'atividade_id' => $atividadeId,
            'resposta_a' => $respostaA,
            'autor' => $autor['nome'],
            'papel' => $autor['papel'],
            'papel_rotulo' => $autor['papel_rotulo'] ?? null,
            'matricula' => $autor['matricula'] ?? null,
            'texto' => $texto,
            'publicado_em' => now()->toIso8601String(),
        ];

        $this->gravar(function (array $e) use ($post) {
            $e['forum_atividade'][] = $post;

            return $e;
        });

        return $post;
    }

    public function responderForum(string $turmaId, string $topicoId, array $autor, string $texto, ?string $respostaA = null): array
    {
        $post = [
            'id' => 'p-'.Str::lower(Str::random(8)),
            'turma_id' => $turmaId,
            'topico_id' => $topicoId,
            'resposta_a' => $respostaA,
            'autor' => $autor['nome'],
            'papel' => $autor['papel'],
            'papel_rotulo' => $autor['papel_rotulo'] ?? null,
            'matricula' => $autor['matricula'] ?? null,
            'texto' => $texto,
            'publicado_em' => now()->toIso8601String(),
        ];

        $this->gravar(function (array $e) use ($post) {
            $e['forum'][] = $post;

            return $e;
        });

        return $post;
    }

    public function lancarNota(string $turmaId, string $avaliacaoId, string $matricula, float $nota, ?string $comentario, array $docente): void
    {
        $this->gravar(function (array $e) use ($turmaId, $avaliacaoId, $matricula, $nota, $comentario, $docente) {
            $e['notas'][$turmaId][$avaliacaoId][$matricula] = ['nota' => $nota, 'comentario' => $comentario, 'lancada_por' => $docente['nome'] ?? null, 'lancada_em' => now()->toIso8601String()];

            return $e;
        });
    }

    public function registrarPresenca(string $turmaId, string $atividadeId, array $presencas, array $registradoPor): void
    {
        $this->gravar(function (array $e) use ($turmaId, $atividadeId, $presencas) {
            $e['presencas'][$turmaId][$atividadeId] = array_replace($e['presencas'][$turmaId][$atividadeId] ?? [], $presencas);

            return $e;
        });
    }

    public function registrarFrequenciaPercentual(string $turmaId, array $percentuais, array $registradoPor): void
    {
        $this->gravar(function (array $e) use ($turmaId, $percentuais) {
            foreach ($percentuais as $m => $pct) {
                $e['frequencia_pct'][$turmaId][$m] = ['percentual' => $pct, 'em' => now()->toIso8601String()];
            }

            return $e;
        });
    }

    public function frequenciaPercentual(string $turmaId): array
    {
        return $this->escritas()['frequencia_pct'][$turmaId] ?? [];
    }

    private function escritas(): array
    {
        return Cache::get(self::ESCRITAS, []) + ['forum' => [], 'forum_atividade' => [], 'notas' => [], 'presencas' => [], 'frequencia_pct' => []];
    }

    private function gravar(callable $alterar): void
    {
        Cache::lock(self::ESCRITAS.':lock', 5)->block(3, function () use ($alterar) {
            Cache::forever(self::ESCRITAS, $alterar($this->escritas()));
        });
    }
}
