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

        // Cargos vinculados no AVA: a pessoa entra na lista de equipe da turma.
        foreach (EquipeVinculo::where('login', $usuario['login'])->get() as $v) {
            $cargo = $v->definicao();

            foreach ($this->sigaa->turmasDoCurso($v->curso_codigo) as $t) {
                if ($v->turma_id && $t['id'] !== $v->turma_id) {
                    continue;
                }
                $turma = $turmas[$t['id']] ?? $t;
                $turma['docentes'][] = array_filter([
                    'login' => $v->login,
                    'nome' => $v->nome,
                    'papel' => $cargo['funcao'],
                    'cargo' => $cargo['rotulo'],
                    'polo' => $v->polo,
                ]);
                $turmas[$t['id']] = $turma;
            }
        }

        // O aluno vê o intérprete e a monitoria vinculados às turmas dele.
        if ($usuario['perfil'] === 'discente' && $turmas->isNotEmpty()) {
            $apoio = EquipeVinculo::whereIn('turma_id', $turmas->keys())->get()
                ->filter(fn ($v) => in_array($v->definicao()['funcao'], ['interprete', 'monitoria'], true));

            foreach ($apoio as $v) {
                $turma = $turmas[$v->turma_id];
                $turma['docentes'][] = ['login' => $v->login, 'nome' => $v->nome, 'papel' => $v->definicao()['funcao'], 'cargo' => $v->definicao()['rotulo']];
                $turmas[$v->turma_id] = $turma;
            }
        }

        return $turmas
            ->map(fn ($t) => $this->ofertas->decorar(Arr::except($t, ['matriculados']), $usuario))
            ->values()
            ->all();
    }
}
