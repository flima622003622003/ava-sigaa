<?php

namespace Tests\Feature;

use App\Auth\Ldap;
use App\Models\ConfigEmail;
use App\Models\ConfigLdap;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Login LDAP e e-mail de saída configurados pela administração. */
class ConfiguracaoServidorTest extends TestCase
{
    use RefreshDatabase;

    private const LDAP = [
        'url' => 'ldaps://ldap.exemplo.test:636', 'starttls' => false, 'timeout' => 5, 'modo' => 'busca',
        'bind_dn' => 'cn=ava,ou=servicos,dc=exemplo,dc=test', 'bind_password' => 'senha-da-conta-de-servico',
        'contextos' => 'ou=pessoas,dc=exemplo,dc=test', 'subcontextos' => true, 'atributo_usuario' => 'uid', 'filtro_objeto' => '(objectClass=person)',
    ];

    private const EMAIL = [
        'host' => 'smtp.exemplo.test', 'porta' => 587, 'seguranca' => 'starttls', 'usuario' => 'ava', 'senha' => 'senha-do-smtp',
        'remetente_email' => 'nao-responda@exemplo.test', 'remetente_nome' => 'AVA UFMA', 'responder_para' => null, 'timeout' => 10,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): static
    {
        return $this->withSession(['usuario' => app(SigaaGateway::class)->usuario('equipe.sted') + ['admin' => true]]);
    }

    public function test_so_a_administracao_abre(): void
    {
        $aluno = app(SigaaGateway::class)->usuario('joao.silva') + ['admin' => false];
        $this->withSession(['usuario' => $aluno])->get('/admin/ldap')->assertForbidden();
        $this->withSession(['usuario' => $aluno])->put('/admin/email', self::EMAIL)->assertForbidden();
    }

    public function test_senha_do_ldap_fica_criptografada_e_nao_volta_para_a_tela(): void
    {
        $this->admin()->put('/admin/ldap', self::LDAP)->assertSessionHasNoErrors();

        $bruto = \DB::table('config_ldap')->value('bind_password');
        $this->assertNotSame(self::LDAP['bind_password'], $bruto);
        $this->assertSame(self::LDAP['bind_password'], ConfigLdap::first()->bind_password);

        $this->admin()->get('/admin/ldap')->assertInertia(fn (Assert $p) => $p
            ->missing('config.bind_password')->where('config.tem_senha', true));

        // Em branco: mantém a senha guardada.
        $this->admin()->put('/admin/ldap', ['bind_password' => ''] + self::LDAP + ['timeout' => 8]);
        $this->assertSame(self::LDAP['bind_password'], ConfigLdap::first()->bind_password);
    }

    public function test_ldap_so_liga_com_teste_que_passou_e_conexao_segura(): void
    {
        $this->admin()->put('/admin/ldap', ['url' => 'ldap://ldap.exemplo.test:389'] + self::LDAP);
        $this->partialMock(Ldap::class)->shouldReceive('testar')->andReturn([['passo' => 'Conexão e conta de serviço', 'ok' => true, 'detalhe' => 'ok']]);

        $this->admin()->post('/admin/ldap/ativar', ['ativo' => true])->assertSessionHasErrors('ativo');
        $this->admin()->post('/admin/ldap/testar')->assertSessionHasNoErrors();
        $this->admin()->post('/admin/ldap/ativar', ['ativo' => true])->assertSessionHasErrors(['ativo' => 'Para ligar, use ldaps:// ou STARTTLS: a senha das pessoas não pode trafegar aberta.']);

        $this->admin()->put('/admin/ldap', self::LDAP);
        $this->admin()->post('/admin/ldap/testar');
        $this->admin()->post('/admin/ldap/ativar', ['ativo' => true])->assertSessionHasNoErrors();
        $this->assertTrue(ConfigLdap::loginAtivo());
    }

    public function test_mudar_a_configuracao_desliga_o_ldap_ate_novo_teste(): void
    {
        $this->partialMock(Ldap::class)->shouldReceive('testar')->andReturn([['passo' => 'x', 'ok' => true, 'detalhe' => 'ok']]);
        $this->admin()->put('/admin/ldap', self::LDAP);
        $this->admin()->post('/admin/ldap/testar');
        $this->admin()->post('/admin/ldap/ativar', ['ativo' => true]);

        $this->admin()->put('/admin/ldap', ['contextos' => 'ou=outros,dc=exemplo,dc=test'] + self::LDAP);
        $this->assertFalse(ConfigLdap::loginAtivo());
    }

    public function test_com_ldap_ligado_no_painel_a_demonstracao_some(): void
    {
        ConfigLdap::create(['ativo' => true, 'atualizado_por' => 'teste'] + self::LDAP);
        $this->get('/entrar')->assertInertia(fn (Assert $p) => $p->where('demo', false));
        $this->mock(Ldap::class)->shouldReceive('autenticar')->andReturnFalse();
        $this->post('/entrar', ['login' => 'equipe.sted'])->assertSessionHasErrors(['login' => 'Usuário ou senha incorretos.']);
    }

    public function test_filtro_ldap_escapa_o_login(): void
    {
        $filtro = app(Ldap::class)->filtro(['atributo_usuario' => 'uid', 'filtro_objeto' => '(objectClass=person)'], 'a*)(uid=*');
        $this->assertSame('(&(objectClass=person)(uid=a\2a\29\28uid=\2a))', $filtro);
    }

    public function test_email_testa_liga_e_passa_a_valer(): void
    {
        Mail::fake();
        $this->admin()->put('/admin/email', self::EMAIL)->assertSessionHasNoErrors();
        $this->assertNotSame(self::EMAIL['senha'], \DB::table('config_email')->value('senha'));

        $this->admin()->post('/admin/email/ativar', ['ativo' => true])->assertSessionHasErrors('ativo');
        $this->admin()->post('/admin/email/testar', ['para' => 'destino@exemplo.test'])->assertSessionHasNoErrors();
        $this->assertTrue(session('teste_email')['passou']);
        $this->admin()->post('/admin/email/ativar', ['ativo' => true])->assertSessionHasNoErrors();

        ConfigEmail::aplicar(ConfigEmail::first());
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.exemplo.test', config('mail.mailers.smtp.host'));
        $this->assertSame('nao-responda@exemplo.test', config('mail.from.address'));
    }

    public function test_email_recusa_servidor_com_protocolo_no_nome(): void
    {
        $this->admin()->put('/admin/email', ['host' => 'smtp://smtp.exemplo.test'] + self::EMAIL)->assertSessionHasErrors('host');
    }
}
