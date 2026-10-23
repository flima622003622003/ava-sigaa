<?php

namespace Tests\Feature;

use App\Models\EquipeVinculo;
use App\Models\Papel;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Papéis definidos no AVA (só aluno e professor vêm do SIGAA): as permissões do painel valem nas turmas. */
class PapeisTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function como(string $login, bool $admin = false): static
    {
        return $this->withSession(['usuario' => app(SigaaGateway::class)->usuario($login) + ['admin' => $admin]]);
    }

    public function test_os_15_papeis_do_moodle_uab_vem_cadastrados(): void
    {
        $this->assertSame(15, Papel::count());
        $mediador = Papel::where('chave', 'mediador')->first();
        $this->assertSame('mediadorpedagogico', $mediador->origem_moodle);
        $this->assertTrue($mediador->pode('notas_lancar'));
        $this->assertFalse($mediador->pode('forum_iniciar')); // no Moodle a mediação só responde
        $this->assertFalse($mediador->pode('todos_polos'));
        $this->assertFalse(Papel::where('chave', 'tutor_administrativo')->first()->pode('notas_lancar'));
    }

    public function test_tirar_a_permissao_tira_a_acao(): void
    {
        Papel::where('chave', 'mediador')->first()->update(['permissoes' => ['participantes', 'acompanhamento', 'forum_responder']]);

        $this->como('marina.costa')->post('/turmas/lc110-01/notas', ['avaliacao_id' => 'av1', 'notas' => [['matricula' => '2025200101', 'nota' => 8]]])->assertForbidden();
        $this->como('marina.costa')->get('/turmas/lc110-01')->assertInertia(fn (Assert $p) => $p
            ->where('pode.notas_lancar', false)
            ->where('avaliacoes.0.notas', [])
            ->where('mensagens', []));
    }

    public function test_papel_desativado_perde_o_acesso_a_turma(): void
    {
        Papel::where('chave', 'mediador')->first()->update(['ativo' => false]);
        $this->como('marina.costa')->get('/turmas/lc110-01')->assertNotFound();
    }

    public function test_ver_todos_os_polos_vem_do_papel(): void
    {
        // Secretaria vinculada ao polo Codó, mas com "ver todos os polos": vê a turma toda.
        EquipeVinculo::create(['login' => 'ines.duarte', 'nome' => 'Inês Duarte', 'cargo' => 'secretaria', 'curso_codigo' => 'LC-EAD', 'polo' => 'Codó', 'criado_por' => 'teste']);
        $this->como('ines.duarte')->get('/turmas/lc110-01')->assertInertia(fn (Assert $p) => $p->has('alunos', 9));
        // Sem a permissão, só o polo.
        $sec = Papel::where('chave', 'secretaria')->first();
        $sec->update(['permissoes' => array_values(array_diff($sec->permissoes, ['todos_polos']))]);
        app()->forgetInstance('papeis.cache');
        $this->como('ines.duarte')->get('/turmas/lc110-01')->assertInertia(fn (Assert $p) => $p->where('alunos', fn ($a) => collect($a)->every(fn ($x) => $x['polo'] === 'Codó')));
    }

    public function test_mediacao_responde_mas_nao_abre_topico_no_forum_avaliativo(): void
    {
        $this->como('marina.costa')->post('/disciplinas/lc110-01/atividades/e1/forum', ['texto' => 'Abrindo um tópico novo.'])->assertForbidden();
        $this->como('marina.costa')->post('/disciplinas/lc110-01/atividades/e1/forum', ['texto' => 'Respondendo à aluna.', 'resposta_a' => 'fa-e1-2025200101'])->assertRedirect();
    }

    public function test_so_a_administracao_define_papeis_e_cria_papel_novo(): void
    {
        $this->como('paulo.ramos')->get('/admin/papeis')->assertForbidden();
        $this->como('equipe.sted', true)->post('/admin/papeis', ['nome' => 'Tutor de Libras', 'escopo' => 'turma', 'permissoes' => ['participantes', 'forum_responder'], 'ativo' => true, 'aparece_para_aluno' => true])->assertSessionHasNoErrors();
        $novo = Papel::where('nome', 'Tutor de Libras')->first();
        $this->assertSame('tutor_de_libras', $novo->chave);
        $this->como('equipe.sted', true)->post('/admin/papeis', ['nome' => 'X', 'escopo' => 'turma', 'permissoes' => ['apagar_tudo']])->assertSessionHasErrors('permissoes.0');
    }

    public function test_ver_como_um_aluno_mostra_o_que_ele_ve_sem_gravar_nada(): void
    {
        // A administração vê a LC-110 como a Bianca (entregas, notas e frequência dela).
        $this->como('equipe.sted', true)->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200101'])->assertRedirect('/disciplinas/lc110-01');
        $sessao = ['ver_como_aluno' => session('ver_como_aluno')];
        $this->assertSame('Codó', $sessao['ver_como_aluno']['polo']);

        $this->como('equipe.sted', true)->withSession($sessao)->get('/disciplinas/lc110-01')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Disciplina/Show')
                ->where('frequencia_ead.percentual', 45)
                ->where('ver_como_aluno.nome', 'Bianca Sousa')
                // Equipe que a Bianca vê: professor e mediação de Codó (sem Grajaú nem coordenação).
                ->where('participantes.equipe', fn ($e) => collect($e)->pluck('login')->sort()->values()->all() === ['marina.costa', 'paulo.ramos', 'rita.campos']));
        $antes = \App\Models\ProgressoItem::count();
        $this->como('equipe.sted', true)->withSession($sessao)->get('/disciplinas/lc110-01/aulas/u1?item=e1-i4')->assertOk();
        $this->assertSame($antes, \App\Models\ProgressoItem::count()); // abrir não conta como "Visualizado"

        // Nada é gravado.
        $this->como('equipe.sted', true)->withSession($sessao)->post('/disciplinas/lc110-01/aulas/u1/forum', ['texto' => 'Dúvida de teste no modo aluno.'])->assertSessionHas('aviso');
        $this->como('equipe.sted', true)->withSession($sessao)->post('/disciplinas/lc110-01/itens/e1-i2/feito', ['feito' => false])->assertSessionHas('aviso');
        $this->assertFalse(collect(app(SigaaGateway::class)->forum('lc110-01', 'u1'))->contains('texto', 'Dúvida de teste no modo aluno.'));
        $this->assertSame(45.0, (float) app(\App\Services\Frequencia::class)->doAluno('lc110-01', '2025200101')['percentual']);

        $this->como('equipe.sted', true)->withSession($sessao)->post('/ver-como-aluno/sair')->assertRedirect('/admin/ver-como-aluno?turma=lc110-01');
        $this->assertNull(session('ver_como_aluno'));
    }

    public function test_ver_como_aluno_so_da_administracao_ou_de_quem_recebeu_a_permissao(): void
    {
        // Por padrão, nem o professor nem a mediação.
        $this->como('paulo.ramos')->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200101'])->assertForbidden();
        $this->como('marina.costa')->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200101'])->assertForbidden();

        // A administração marca a permissão no papel do mediador: vale só para os alunos do escopo dela.
        $m = Papel::where('chave', 'mediador')->first();
        $m->update(['permissoes' => [...$m->permissoes, 'ver_como_aluno']]);
        app()->forgetInstance('papeis.cache');
        $this->como('marina.costa')->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200101'])->assertRedirect('/disciplinas/lc110-01');
        $this->como('marina.costa')->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200106'])->assertForbidden(); // Grajaú
    }
}
