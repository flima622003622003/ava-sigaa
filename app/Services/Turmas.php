<?php

namespace App\Services;

use App\Models\EquipeVinculo;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Support\Arr;

/**
 * Turmas que cada pessoa vê no AVA: as do SIGAA (discente, docente, mediação,
 * por polo na EaD) mais as dos cargos vinculados no painel (coordenações,
 * pedagogia, intérprete...), já com a configuração do curso.
 */
class Turmas
{
    private array $cache = [];

    public function __construct(private SigaaGateway $sigaa, private Ofertas $ofertas) {}

    public function doUsuario(array $usuario): array
    {
        return $this->cache[$usuario['login']] ??= $this->montar($usuario);
    }

    public function daTurma(array $usuario, string $turmaId): ?array
    {
        return collect($this->doUsuario($usuario))->firstWhere('id', $turmaId);
    }

    private function montar(array $usuario): array
    {
        $turmas = collect($this->sigaa->turmasDoUsuario($usuario))->keyBy('id');

        // Papéis vinculados no AVA (mediação, coordenações, apoio): a pessoa entra na equipe das turmas do vínculo
        // (o curso todo, as turmas do polo ou uma turma) com o papel e as permissões dele.
        foreach (EquipeVinculo::where('login', $usuario['login'])->get() as $v) {
            $papel = $v->papel();
            if (! $papel?->ativo) {
                continue;
            }
            foreach ($this->sigaa->turmasDoCurso($v->curso_codigo) as $t) {
                if (($v->turma_id && $t['id'] !== $v->turma_id) || ($v->polo && ! $v->turma_id && ! in_array($v->polo, $t['polos'] ?? [], true))) {
                    continue;
                }
                $turma = $turmas[$t['id']] ?? $t;
                $turma['docentes'] = $this->comMembro($turma['docentes'] ?? [], $v, $papel);
                $turmas[$t['id']] = $turma;
            }
        }

        // Equipe das turmas: os vínculos do AVA também aparecem para os outros (aluno, professor, colegas de equipe).
        // Para o aluno, só os papéis marcados "aparece para o aluno" e a mediação do polo dele.
        if ($turmas->isNotEmpty()) {
            $discente = $usuario['perfil'] === 'discente';
            foreach (EquipeVinculo::whereIn('curso_codigo', $turmas->pluck('curso.codigo')->unique())->where('login', '!=', $usuario['login'])->get() as $v) {
                $papel = $v->papel();
                if (! $papel?->ativo || ($discente && ! $papel->aparece_para_aluno && $papel->chave !== 'mediador')) {
                    continue;
                }
                foreach ($turmas as $id => $turma) {
                    if ($turma['curso']['codigo'] !== $v->curso_codigo || ($v->turma_id && $v->turma_id !== $id) || ($v->polo && ! in_array($v->polo, $turma['polos'] ?? [], true))) {
                        continue;
                    }
                    if ($discente && $papel->chave === 'mediador' && $v->polo && $v->polo !== ($usuario['polo'] ?? null)) {
                        continue;
                    }
                    $turma['docentes'] = $this->comMembro($turma['docentes'] ?? [], $v, $papel);
                    $turmas[$id] = $turma;
                }
            }
        }

        return $turmas
            ->map(fn ($t) => $this->ofertas->decorar(Arr::except($t, ['matriculados']), $usuario))
            ->values()
            ->all();
    }

    /** Acrescenta a pessoa à equipe da turma (uma vez por login e polo). O mediador usa o nome configurado no curso. */
    private function comMembro(array $docentes, $v, $papel): array
    {
        if (collect($docentes)->contains(fn ($d) => $d['login'] === $v->login && ($d['polo'] ?? null) === $v->polo)) {
            return $docentes;
        }
        $docentes[] = array_filter([
            'login' => $v->login,
            'nome' => $v->nome,
            'papel' => $papel->chave,
            'cargo' => $papel->chave === 'mediador' ? null : $papel->nome,
            'polo' => $v->polo,
        ]);

        return $docentes;
    }
}
