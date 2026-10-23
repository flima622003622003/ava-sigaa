<?php

namespace App\Http\Controllers\Admin;

use App\Auth\Ldap;
use App\Http\Controllers\Controller;
use App\Models\ConfigLdap;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Login pelo LDAP configurado na administração (como Autenticação › LDAP no Moodle).
 * Só liga depois de um teste que passou com a configuração atual, e só com ldaps:// ou STARTTLS.
 */
class LdapController extends Controller
{
    public function edit(Ldap $ldap): Response
    {
        $c = ConfigLdap::atual();

        return Inertia::render('Admin/Ldap', [
            'config' => $c ? $c->toArray() + ['tem_senha' => (bool) $c->bind_password, 'teste_valido' => $c->testeValido(), 'seguro' => $c->seguro()] : null,
            // Sem configuração no painel: o que vem do .env, sem a senha, para partir dele.
            'env' => $c ? null : array_diff_key($ldap->config(), ['bind_password' => 1]) + ['ativo' => config('sigaa.auth_driver') === 'ldap', 'tem_senha' => (bool) config('ldap.bind_password')],
            'teste' => session('teste_ldap'),
            'admins' => config('ava.administradores'),
        ]);
    }

    public function update(Request $request)
    {
        $dados = $request->validate([
            'url' => ['required', 'string', 'max:500', 'regex:/^(ldaps?:\/\/[A-Za-z0-9.\-]+(:\d{2,5})?)(\s+ldaps?:\/\/[A-Za-z0-9.\-]+(:\d{2,5})?)*$/i'],
            'starttls' => ['boolean'],
            'timeout' => ['required', 'integer', 'min:1', 'max:30'],
            'modo' => ['required', 'in:busca,direto'],
            'user_dn' => ['nullable', 'required_if:modo,direto', 'string', 'max:500', 'regex:/\{login\}/'],
            'bind_dn' => ['nullable', 'required_if:modo,busca', 'string', 'max:500'],
            'bind_password' => ['nullable', 'string', 'max:200'],
            'apagar_senha' => ['boolean'],
            'contextos' => ['nullable', 'required_if:modo,busca', 'string', 'max:2000'],
            'subcontextos' => ['boolean'],
            'atributo_usuario' => ['required_if:modo,busca', 'nullable', 'regex:/^[A-Za-z][A-Za-z0-9\-]{0,59}$/'],
            'filtro_objeto' => ['nullable', 'string', 'max:200', 'regex:/^\(.*\)$/'],
        ], [
            'url.regex' => 'Use ldaps://servidor:636 (ou ldap://servidor:389 com STARTTLS). Mais de um servidor: separe por espaço.',
            'user_dn.regex' => 'O modelo precisa ter {login}, por exemplo uid={login},ou=people,dc=ufma,dc=br.',
            'user_dn.required_if' => 'Informe o modelo do DN.',
            'bind_dn.required_if' => 'Informe o DN da conta de serviço.',
            'contextos.required_if' => 'Informe ao menos um contexto (DN base).',
            'atributo_usuario.regex' => 'Só letras, números e hífen (ex.: uid, sAMAccountName).',
            'filtro_objeto.regex' => 'O filtro fica entre parênteses, ex.: (objectClass=person).',
        ]);

        $c = ConfigLdap::atual() ?? new ConfigLdap(['ativo' => false]);
        $senha = match (true) {
            (bool) ($dados['apagar_senha'] ?? false) => null,
            filled($dados['bind_password'] ?? null) => $dados['bind_password'],
            // Primeira gravação no painel sem digitar a senha: aproveita a do .env.
            ! $c->exists => config('ldap.bind_password'),
            default => $c->bind_password, // em branco: mantém a que estava
        };

        $c->fill(array_diff_key($dados, ['bind_password' => 1, 'apagar_senha' => 1]) + ['bind_password' => $senha, 'atualizado_por' => $this->usuario()['login']]);
        // Mudou o que o teste provou: o login LDAP desliga até um novo teste.
        $desligou = $c->ativo && ! $c->testeValido();
        if ($desligou) {
            $c->ativo = false;
        }
        $c->save();

        return back()->with('sucesso', $desligou ? 'Configuração salva. O login pelo LDAP foi desligado: teste a nova configuração e ligue de novo.' : 'Configuração do LDAP salva.');
    }

    public function testar(Request $request, Ldap $ldap)
    {
        $dados = $request->validate(['login_teste' => ['nullable', 'regex:/^[a-z0-9._-]{2,64}$/i']], ['login_teste.regex' => 'Login fora do padrão.']);
        $c = ConfigLdap::atual();
        abort_unless($c, 422, 'Salve a configuração antes de testar.');

        $passos = $ldap->testar($ldap->config(), $dados['login_teste'] ?? null);
        $passou = collect($passos)->every(fn ($p) => $p['ok'] !== false);
        $c->forceFill(['testado_em' => now(), 'teste_hash' => $passou ? $c->impressao() : null])->save();

        return back()->with('teste_ldap', ['passos' => $passos, 'passou' => $passou, 'em' => now()->toIso8601String()]);
    }

    public function ativar(Request $request)
    {
        $dados = $request->validate(['ativo' => ['required', 'boolean']]);
        $c = ConfigLdap::atual();
        abort_unless($c, 422, 'Salve a configuração antes.');

        if ($dados['ativo']) {
            if (! $c->seguro()) {
                return back()->withErrors(['ativo' => 'Para ligar, use ldaps:// ou STARTTLS: a senha das pessoas não pode trafegar aberta.']);
            }
            if (! $c->testeValido()) {
                return back()->withErrors(['ativo' => 'Teste a configuração atual antes de ligar.']);
            }
        }
        $c->forceFill(['ativo' => $dados['ativo'], 'atualizado_por' => $this->usuario()['login']])->save();

        return back()->with('sucesso', $dados['ativo']
            ? 'Login pelo LDAP ligado. A próxima entrada de cada pessoa já usa o usuário e a senha do SIGAA.'
            : 'Login pelo LDAP desligado.');
    }
}
