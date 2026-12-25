<?php

namespace Tests\Feature;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Turmas, alunos e professores são montados no SIGAA; o AVA só mostra, no presencial e na EaD. */
class TurmasDoSigaaTest extends TestCase
{
    use RefreshDatabase;

    public function test_turma_professor_e_alunos_vem_do_sigaa_no_presencial_e_na_ead(): void
    {
        $sigaa = app(SigaaGateway::class);
        foreach ([['comp301-01', 'davi.viana', 'joao.silva', 'presencial'], ['lc110-01', 'paulo.ramos', 'bianca.sousa', 'ead']] as [$id, $professor, $aluno, $oferta]) {
            $entrar = fn (string $login) => $this->withSession(['usuario' => $sigaa->usuario($login) + ['admin' => false]]);
            $matriculas = collect($sigaa->participantes($id))->pluck('matricula')->sort()->values()->all();

            $entrar($professor)->get("/turmas/{$id}")->assertOk()->assertInertia(fn (Assert $p) => $p
                ->where('turma.oferta.tipo_oferta', $oferta)
                ->where('alunos', fn ($l) => collect($l)->pluck('matricula')->sort()->values()->all() === $matriculas));
            $entrar($aluno)->get("/disciplinas/{$id}?aba=sobre")->assertOk()->assertInertia(fn (Assert $p) => $p
                ->where('participantes.equipe', fn ($e) => collect($e)->contains('login', $professor)));
        }
    }

    public function test_o_ava_nao_guarda_turma_aluno_nem_nota(): void
    {
        foreach (['turmas', 'disciplinas', 'matriculas', 'alunos', 'notas', 'frequencias'] as $tabela) {
            $this->assertFalse(Schema::hasTable($tabela), $tabela);
        }
    }
}
