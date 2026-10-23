<?php

namespace Tests\Feature;

use App\Auth\Ldap;
use App\Models\AvisoAva;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Autorização com um segundo usuário: cada pessoa só vê e grava o que é do seu papel e do seu escopo.
 * Dados do SIGAA simulado (MockSigaaGateway) e do seeder (subgrupos Codó 1 e Codó 2 na LC-110).
 */
class AutorizacaoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const HUGO = '2025200106'; // polo Grajaú

    private const CODO_2 = ['2025200104', '2025200105']; // subgrupo Codó 2 (Rita)

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function como(string $login): static
    {
        $usuario = app(SigaaGateway::class)->usuario($login);
        $usuario['admin'] = false;

        return $this->withSession(['usuario' => $usuario]);
    }

    public function test_aluno_nao_abre_a_turma_da_equipe(): void
    {
        $this->como('joao.silva')->get('/turmas/comp301-01')->assertForbidden();
    }

    public function test_aluno_nao_abre_turma_em_que_nao_esta(): void
    {
        $this->como('bianca.sousa')->get('/disciplinas/comp301-01')->assertNotFound();
        $this->como('bianca.sousa')->get('/disciplinas/comp301-01/atividades/a4/forum')->assertNotFound();
    }

    public function test_aluna_ve_so_o_forum_do_seu_subgrupo(): void
    {
        $this->como('bianca.sousa')->get('/disciplinas/lc110-01/atividades/e1/forum')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->component('ForumAvaliativo/Show')
                ->where('meu_grupo', 'Codó 1')
                ->where('posts', fn ($posts) => collect($posts)->pluck('matricula')->filter()->every(fn ($m) => in_array($m, ['2025200101', '2025200102', '2025200103'], true))));
    }

    public function test_aluno_nao_ve_nem_responde_postagem_de_outro_polo(): void
    {
        // LM-120, fórum m1 ainda aberto: quem postou e um colega de outro polo.
        $sigaa = app(SigaaGateway::class);
        $alunos = collect($sigaa->participantes('lm120-01'))->keyBy('matricula');
        $autor = collect($sigaa->forumDaAtividade('lm120-01', 'm1'))->firstWhere('papel', 'discente');
        $outro = $alunos->first(fn ($a) => $a['polo'] !== $alunos[$autor['matricula']]['polo']);
        $sessao = ['login' => 'teste.'.$outro['matricula'], 'nome' => $outro['nome'], 'perfil' => 'discente', 'matricula' => $outro['matricula'], 'polo' => $outro['polo'], 'curso' => null, 'admin' => false];

        $this->withSession(['usuario' => $sessao])->get('/disciplinas/lm120-01/atividades/m1/forum')
            ->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('posts', fn ($posts) => ! collect($posts)->contains('id', $autor['id'])));
        $this->withSession(['usuario' => $sessao])->post('/disciplinas/lm120-01/atividades/m1/forum', ['texto' => 'Oi, colega de outro polo.', 'resposta_a' => $autor['id']])
            ->assertStatus(422);
        $this->assertFalse(collect($sigaa->forumDaAtividade('lm120-01', 'm1'))->contains('resposta_a', $autor['id']) && collect($sigaa->forumDaAtividade('lm120-01', 'm1'))->contains('texto', 'Oi, colega de outro polo.'));
    }

    public function test_mediadora_do_subgrupo_avisa_so_os_seus_alunos(): void
    {
        $this->como('marina.costa')->post('/turmas/lc110-01/mensagens', ['destinatarios' => 'todos', 'texto' => 'Lembrete do encontro de sábado.'])
            ->assertSessionHasNoErrors();

        $para = AvisoAva::where('tipo', 'mensagem')->pluck('destinatario')->sort()->values()->all();
        $this->assertSame(['m:2025200101', 'm:2025200102', 'm:2025200103'], $para);
    }

    public function test_aluno_nao_manda_mensagem_ao_grupo(): void
    {
        $this->como('bianca.sousa')->post('/turmas/lc110-01/mensagens', ['destinatarios' => 'todos', 'texto' => 'Oi, turma.'])->assertForbidden();
        $this->assertSame(0, AvisoAva::count());
    }

    public function test_mediadora_nao_lanca_nota_fora_do_seu_escopo(): void
    {
        $this->como('marina.costa')->post('/turmas/lc110-01/notas', ['avaliacao_id' => 'av1', 'notas' => [['matricula' => self::CODO_2[0], 'nota' => 7]]])
            ->assertSessionHasErrors('notas.0.matricula');
        $this->assertNull(collect(app(SigaaGateway::class)->avaliacoes('lc110-01'))->firstWhere('id', 'av1')['notas'][self::CODO_2[0]] ?? null);
    }

    public function test_mediadora_nao_muda_regra_de_conclusao(): void
    {
        $this->como('marina.costa')->post('/turmas/lc110-01/conclusao', ['itens' => [['atividade_id' => 'e2', 'regra' => 'nota', 'nota_minima' => 6]]])
            ->assertForbidden();
    }

    public function test_duplo_clique_nao_grava_duas_vezes(): void
    {
        $dados = ['texto' => 'Minha postagem sobre o modelo incremental.'];
        $this->como('joao.silva')->post('/disciplinas/comp301-01/atividades/a4/forum', $dados)->assertRedirect();
        $this->como('joao.silva')->post('/disciplinas/comp301-01/atividades/a4/forum', $dados)->assertRedirect();

        $minhas = collect(app(SigaaGateway::class)->forumDaAtividade('comp301-01', 'a4'))->where('texto', $dados['texto']);
        $this->assertCount(1, $minhas);
    }

    public function test_login_ldap_com_senha_errada_nao_diz_quem_existe_e_trava_depois_de_5(): void
    {
        config(['sigaa.auth_driver' => 'ldap']);
        $this->mock(Ldap::class)->shouldReceive('autenticar')->andReturnFalse();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', ['login' => 'joao.silva', 'senha' => 'errada'])->assertSessionHasErrors(['login' => 'Usuário ou senha incorretos.']);
        }
        $this->post('/entrar', ['login' => 'joao.silva', 'senha' => 'errada'])->assertSessionHasErrors('login');
        $this->assertStringStartsWith('Muitas tentativas', session('errors')->first('login'));
    }

    public function test_login_ldap_certo_entra_com_o_usuario_do_sigaa(): void
    {
        config(['sigaa.auth_driver' => 'ldap']);
        $this->mock(Ldap::class)->shouldReceive('autenticar')->with('bianca.sousa', 'certa')->andReturnTrue();

        $this->post('/entrar', ['login' => 'bianca.sousa', 'senha' => 'certa'])->assertRedirect('/');
        $this->assertSame('2025200101', session('usuario.matricula'));
    }

    public function test_perfis_de_demonstracao_nao_existem_em_producao(): void
    {
        $this->app['env'] = 'production';
        config(['sigaa.auth_driver' => 'demo']);

        // Em produção o CSRF vale também no teste; aqui o que se testa é o login de demonstração.
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->post('/entrar', ['login' => 'equipe.sted'])->assertSessionHasErrors('login');
        $this->assertNull(session('usuario'));
    }
}
