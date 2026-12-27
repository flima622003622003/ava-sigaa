<?php

namespace Tests\Feature;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Meu painel (tudo do aluno) separado da Sala de Aula (uma disciplina). */
class NavegacaoAlunoTest extends TestCase
{
    use RefreshDatabase;

    private function como(string $login): static
    {
        return $this->withSession(['usuario' => app(SigaaGateway::class)->usuario($login) + ['admin' => false]]);
    }

    public function test_disciplina_abre_na_sala_de_aula(): void
    {
        $r = $this->como('joao.silva')->get('/disciplinas/comp301-01');
        $this->assertStringContainsString('/disciplinas/comp301-01/aulas/', $r->headers->get('Location'));
        // Links antigos continuam valendo.
        foreach (['aulas', 'atividades', 'visao'] as $aba) {
            $this->get("/disciplinas/comp301-01?aba={$aba}")->assertRedirectContains('/aulas/');
        }
        foreach (['notas' => 'notas', 'sobre' => 'sobre', 'plano' => 'sobre', 'participantes' => 'sobre'] as $aba => $abre) {
            $this->get("/disciplinas/comp301-01?aba={$aba}")->assertOk()
                ->assertInertia(fn (Assert $p) => $p->component('Disciplina/Show')->where('aba', $abre));
        }
    }

    public function test_volta_para_a_aula_em_que_parou(): void
    {
        $sigaa = app(SigaaGateway::class);
        $topico = $sigaa->topicos('comp301-01')[0];
        $item = end($topico['itens'])['id'];

        $this->como('joao.silva')->get("/disciplinas/comp301-01/aulas/{$topico['id']}?item={$item}")->assertOk();
        $this->get('/sala')->assertRedirect('/disciplinas/comp301-01');
        $this->get('/disciplinas/comp301-01')->assertRedirect("/disciplinas/comp301-01/aulas/{$topico['id']}?item={$item}");
    }

    public function test_prazo_abre_a_propria_atividade_e_o_roteiro_traz_todas_as_unidades(): void
    {
        $topicos = app(SigaaGateway::class)->topicos('comp301-01');
        $item = collect($topicos[0]['itens'])->firstWhere('tipo', 'atividade');

        $this->como('joao.silva')->get("/disciplinas/comp301-01/aulas/{$topicos[0]['id']}?atividade={$item['atividade_id']}")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('SalaDeAula/Show')->where('atual.id', $item['id'])->has('unidades', count($topicos)));
    }

    public function test_sala_so_para_quem_tem_disciplina(): void
    {
        $this->como('davi.viana')->get('/sala')->assertRedirect('/');
        $this->como('joao.silva')->get('/sala')->assertRedirectContains('/disciplinas/');
    }
}
