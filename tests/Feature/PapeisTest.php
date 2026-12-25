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

    public function test_administracao_busca_pelo_nome_e_ve_como_qualquer_pessoa(): void
    {
        // Busca por nome: alunos (mesmo sem login no exemplo) e equipe.
        $this->como('equipe.sted', true)->get('/admin/ver-como?q=bianca')->assertInertia(fn (Assert $p) => $p
            ->component('Admin/VerComoAluno')->where('pessoas.0.matricula', '2025200101')->where('pessoas.0.perfil', 'discente'));
        $this->como('equipe.sted', true)->get('/admin/ver-como?q=marina')->assertInertia(fn (Assert $p) => $p
            ->where('pessoas.0.login', 'marina.costa')->where('pessoas.0.papeis', fn ($papeis) => count($papeis) === 2));

        // Ver como a mediadora: o AVA dela, com as turmas e o papel dela (em todas as páginas).
        $this->como('equipe.sted', true)->post('/admin/ver-como', ['login' => 'marina.costa'])->assertRedirect('/');
        $sessao = ['ver_como' => session('ver_como')];
        $this->como('equipe.sted', true)->withSession($sessao)->get('/')->assertInertia(fn (Assert $p) => $p
            ->component('Docente/Inicio')->where('ver_como.nome', 'Marina Costa')->where('usuario.login', 'marina.costa'));
        $this->como('equipe.sted', true)->withSession($sessao)->get('/turmas/lc110-01')->assertOk()->assertInertia(fn (Assert $p) => $p->where('papel', 'mediador'));

        // Nada é gravado (nem nota, nem aviso lido).
        $this->como('equipe.sted', true)->withSession($sessao)->post('/turmas/lc110-01/notas', ['avaliacao_id' => 'av1', 'notas' => [['matricula' => '2025200101', 'nota' => 9]]])->assertSessionHas('aviso');
        $this->assertNull(collect(app(SigaaGateway::class)->avaliacoes('lc110-01'))->firstWhere('id', 'av1')['notas']['2025200101'] ?? null);

        $this->como('equipe.sted', true)->withSession($sessao)->post('/ver-como/sair')->assertRedirect('/admin/ver-como');
        $this->assertNull(session('ver_como'));
    }

    public function test_ver_como_aluno_sem_login_mostra_os_dados_dele_sem_gravar(): void
    {
        $this->como('equipe.sted', true)->post('/admin/ver-como', ['matricula' => '2025200101', 'q' => 'bianca'])->assertRedirect('/');
        $sessao = ['ver_como' => session('ver_como')];

        $this->como('equipe.sted', true)->withSession($sessao)->get('/disciplinas/lc110-01?aba=notas')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Disciplina/Show')->where('frequencia_ead.percentual', 45)
                ->where('participantes.equipe', fn ($e) => collect($e)->pluck('login')->sort()->values()->all() === ['marina.costa', 'paulo.ramos', 'rita.campos']));
        $antes = \App\Models\ProgressoItem::count();
        $this->como('equipe.sted', true)->withSession($sessao)->get('/disciplinas/lc110-01/aulas/u1?item=e1-i4')->assertOk();
        $this->assertSame($antes, \App\Models\ProgressoItem::count()); // abrir não conta como "Visualizado"
        $this->como('equipe.sted', true)->withSession($sessao)->post('/disciplinas/lc110-01/itens/e1-i2/feito', ['feito' => false])->assertSessionHas('aviso');
        $this->assertSame(45.0, (float) app(\App\Services\Frequencia::class)->doAluno('lc110-01', '2025200101')['percentual']);
        $this->como('equipe.sted', true)->withSession($sessao)->post('/ver-como/sair')->assertRedirect('/admin/ver-como?q=bianca');
    }

    public function test_ver_como_so_da_administracao_ou_de_quem_recebeu_a_permissao(): void
    {
        $this->como('paulo.ramos')->get('/admin/ver-como')->assertForbidden();
        $this->como('paulo.ramos')->post('/admin/ver-como', ['login' => 'joao.silva'])->assertForbidden();
        $this->como('paulo.ramos')->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200101'])->assertForbidden();

        // Com a permissão marcada no papel: só os alunos do escopo, a partir da turma.
        $m = Papel::where('chave', 'mediador')->first();
        $m->update(['permissoes' => [...$m->permissoes, 'ver_como_aluno']]);
        app()->forgetInstance('papeis.cache');
        $this->como('marina.costa')->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200101'])->assertRedirect('/disciplinas/lc110-01');
        $this->como('marina.costa')->post('/turmas/lc110-01/ver-como-aluno', ['matricula' => '2025200106'])->assertForbidden(); // Grajaú
    }

    public function test_ver_como_filtra_por_curso(): void
    {
        // Só o curso: todas as pessoas dele (alunos, professor e mediação vinculada no AVA).
        $this->como('equipe.sted', true)->get('/admin/ver-como?curso=LC-EAD')->assertInertia(fn (Assert $p) => $p
            ->where('pessoas', fn ($ps) => collect($ps)->pluck('nome')->map(fn ($n) => \App\Sigaa\Destaque::limpar($n))->intersect(['Bianca Sousa', 'Paulo Ramos', 'Marina Costa', 'Joana Reis'])->count() === 4
                && ! collect($ps)->contains('login', 'joao.silva')));
        // Nome e curso: a Marina não está em Ciência da Computação.
        $this->como('equipe.sted', true)->get('/admin/ver-como?q=marina&curso=CC')->assertInertia(fn (Assert $p) => $p->where('pessoas', []));
        $this->como('equipe.sted', true)->get('/admin/ver-como?q=marina&curso=LM-EAD')->assertInertia(fn (Assert $p) => $p->where('pessoas.0.login', 'marina.costa'));
    }

    public function test_ver_como_filtra_por_papel(): void
    {
        $logins = fn ($ps) => collect($ps)->pluck('login')->filter()->values();
        // Só o papel: todas as pessoas com ele (papel do AVA, professor e aluno vindos do SIGAA).
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=mediador')->assertInertia(fn (Assert $p) => $p
            ->where('papel', 'mediador')->where('pessoas', fn ($ps) => $logins($ps)->contains('marina.costa') && ! $logins($ps)->contains('paulo.ramos')));
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=professor')->assertInertia(fn (Assert $p) => $p
            ->where('pessoas', fn ($ps) => $logins($ps)->contains('paulo.ramos') && ! $logins($ps)->contains('marina.costa') && collect($ps)->every(fn ($x) => $x['perfil'] === 'docente')));
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=aluno&curso=LC-EAD')->assertInertia(fn (Assert $p) => $p
            ->where('pessoas', fn ($ps) => count($ps) > 0 && collect($ps)->every(fn ($x) => $x['perfil'] === 'discente')));
        // Combinado com o nome e o curso.
        $this->como('equipe.sted', true)->get('/admin/ver-como?q=marina&papel=professor')->assertInertia(fn (Assert $p) => $p->where('pessoas', []));
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=mediador&curso=CC')->assertInertia(fn (Assert $p) => $p->where('pessoas', fn ($ps) => ! $logins($ps)->contains('marina.costa')));
        // Polo: alunos do polo e quem tem vínculo com ele; professor (curso todo) não entra.
        $this->como('equipe.sted', true)->get('/admin/ver-como?polo=Codó')->assertInertia(fn (Assert $p) => $p
            ->where('polo', 'Codó')->where('polos_por_curso.LC-EAD', ['Codó', 'Grajaú'])
            ->where('pessoas', fn ($ps) => $logins($ps)->contains('marina.costa') && $logins($ps)->contains('rita.campos') && ! $logins($ps)->contains('paulo.ramos')
                && ! $logins($ps)->contains('joana.reis') && collect($ps)->where('perfil', 'discente')->every(fn ($x) => \App\Sigaa\Destaque::limpar($x['polo']) === 'Codó')));
        $this->como('equipe.sted', true)->get('/admin/ver-como?polo=Grajaú&papel=aluno')->assertInertia(fn (Assert $p) => $p
            ->where('pessoas', fn ($ps) => collect($ps)->pluck('matricula')->contains('2025200106') && collect($ps)->every(fn ($x) => $x['perfil'] === 'discente')));
        // Polo que não é do curso escolhido é ignorado.
        $this->como('equipe.sted', true)->get('/admin/ver-como?polo=Pinheiro&curso=LC-EAD')->assertInertia(fn (Assert $p) => $p->where('polo', null));
        // Paginação: o total é de todas as páginas; a página traz só a fatia; página fora do fim vai para a última.
        $todos = null;
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=aluno')->assertInertia(function (Assert $p) use (&$todos) {
            $p->where('por', 25)->where('pagina', 1)->where('total', function ($t) use (&$todos) { $todos = $t; return $t > 10; });
        });
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=aluno&por=10&pagina=2')->assertInertia(fn (Assert $p) => $p
            ->where('pagina', 2)->where('total', $todos)->where('pessoas', fn ($ps) => count($ps) === min(10, $todos - 10)));
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=aluno&por=10&pagina=999')->assertInertia(fn (Assert $p) => $p->where('pagina', (int) ceil($todos / 10)));
        // Voltar do "ver como" leva para a mesma página.
        $this->como('equipe.sted', true)->post('/admin/ver-como', ['login' => 'marina.costa', 'papel' => 'mediador', 'pagina' => 2, 'por' => 10]);
        $this->assertSame('/admin/ver-como?papel=mediador&pagina=2&por=10', session('ver_como')['voltar']);
        // Papel desconhecido é ignorado.
        $this->como('equipe.sted', true)->get('/admin/ver-como?papel=xyz')->assertInertia(fn (Assert $p) => $p->where('papel', null)->where('pessoas', []));
    }
}
