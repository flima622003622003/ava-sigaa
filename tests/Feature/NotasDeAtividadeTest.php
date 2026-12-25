<?php

namespace Tests\Feature;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Nota de atividade: fórum e tarefa entram pelo AVA e ficam no SIGAA; a do questionário só vem de lá. */
class NotasDeAtividadeTest extends TestCase
{
    use RefreshDatabase;

    private function como(string $login): static
    {
        return $this->withSession(['usuario' => app(SigaaGateway::class)->usuario($login) + ['admin' => false]]);
    }

    private function nota(string $turma, string $atividade, string $matricula): ?array
    {
        return app(SigaaGateway::class)->envios($turma, $atividade)[$matricula] ?? null;
    }

    public function test_nota_de_forum_e_tarefa_e_gravada_no_sigaa_e_o_aluno_ve(): void
    {
        // Presencial (tarefa) e EaD (fórum).
        $this->como('davi.viana')->post('/turmas/comp301-01/atividades/a6/notas', ['notas' => [['matricula' => '2024001234', 'nota' => 8.5]]])->assertSessionHasNoErrors();
        $this->assertSame(8.5, $this->nota('comp301-01', 'a6', '2024001234')['nota']);
        $this->assertStringContainsString('Davi', $this->nota('comp301-01', 'a6', '2024001234')['lancada_por']);

        $this->assertNull($this->nota('lc110-01', 'e1', '2025200101')['nota']);
        $this->como('paulo.ramos')->post('/turmas/lc110-01/atividades/e1/notas', ['notas' => [['matricula' => '2025200101', 'nota' => 9]]])->assertSessionHasNoErrors();
        $this->assertSame(9.0, $this->nota('lc110-01', 'e1', '2025200101')['nota']);

        $this->como('bianca.sousa')->get('/disciplinas/lc110-01/aulas/u1?atividade=e1')->assertInertia(fn (Assert $p) => $p->where('nota_atual', 9));
        $this->como('bianca.sousa')->get('/disciplinas/lc110-01?aba=notas')
            ->assertInertia(fn (Assert $p) => $p->where('notas_atividades', fn ($l) => collect($l)->firstWhere('id', 'e1')['nota'] == 9));
    }

    public function test_nota_do_questionario_so_vem_do_sigaa(): void
    {
        $antes = $this->nota('comp301-01', 'a2', '2024001234')['nota'];
        $this->assertNotNull($antes);
        $this->como('davi.viana')->post('/turmas/comp301-01/atividades/a2/notas', ['notas' => [['matricula' => '2024001234', 'nota' => 1]]])->assertStatus(422);
        $this->assertSame($antes, $this->nota('comp301-01', 'a2', '2024001234')['nota']);
    }

    public function test_so_quem_pode_so_os_seus_alunos_e_so_quem_enviou(): void
    {
        $nota = fn (string $m, $n = 7) => ['notas' => [['matricula' => $m, 'nota' => $n]]];
        $this->como('joao.silva')->post('/turmas/comp301-01/atividades/a6/notas', $nota('2024001234'))->assertForbidden();
        // Mediação do polo Codó: a aluna de Grajaú fica fora.
        $this->como('marina.costa')->post('/turmas/lc110-01/atividades/e1/notas', $nota('2025200106'))->assertSessionHasErrors('notas.0.matricula');
        $this->como('davi.viana')->post('/turmas/comp301-01/atividades/a6/notas', $nota('2024001110'))->assertSessionHasErrors('notas.0.matricula');
        $this->como('davi.viana')->post('/turmas/comp301-01/atividades/a6/notas', $nota('2024001234', 11))->assertSessionHasErrors('notas.0.nota');
        $this->assertNull($this->nota('comp301-01', 'a6', '2024001234')['nota']);
    }
}
