<?php

namespace App\Auth;

use App\Models\ConfigLdap;
use Illuminate\Support\Facades\Log;

/**
 * Login institucional: o mesmo usuário e senha do SIGAA, conferidos no LDAP da UFMA.
 * A senha só é usada no bind e nunca é guardada nem registrada em log.
 *
 * A configuração vem do painel (Administração › Login LDAP) ou, sem ela, das variáveis LDAP_* do .env.
 * Dois modos, como no Moodle:
 * - busca: a conta de serviço acha o DN do usuário nos contextos (atributo + filtro de classe) e o bind é feito com ele;
 * - direto: o DN é montado pelo modelo (uid={login},ou=people,dc=...), sem conta de serviço.
 */
class Ldap
{
    public function autenticar(string $login, string $senha): bool
    {
        // Login fora do padrão institucional e senha vazia não chegam ao servidor (senha vazia vira bind anônimo).
        if ($senha === '' || ! $this->loginValido($login)) {
            return false;
        }

        $c = $this->config();
        $conexao = $this->conectar($c);
        if (! $conexao) {
            return false;
        }

        try {
            $dn = $c['modo'] === 'direto' ? $this->dnDireto($c, $login) : $this->buscarDn($conexao, $c, $login);

            return $dn !== null && @ldap_bind($conexao, $dn, $senha);
        } finally {
            @ldap_unbind($conexao);
        }
    }

    /**
     * Teste do painel, passo a passo, sem senha de usuário: conexão (e STARTTLS), conta de serviço e, com um login
     * de exemplo, se ele é achado nos contextos. Cada passo: ['passo', 'ok' => bool|null, 'detalhe'].
     */
    public function testar(array $c, ?string $loginTeste = null): array
    {
        $passos = [];
        $conexao = @ldap_connect($c['url']);
        if (! $conexao) {
            return [['passo' => 'Endereço do servidor', 'ok' => false, 'detalhe' => 'Endereço inválido. Use ldaps://servidor:636 ou ldap://servidor:389.']];
        }
        $this->opcoes($conexao, $c);
        if ($c['starttls'] && ! @ldap_start_tls($conexao)) {
            return [['passo' => 'Conexão segura (STARTTLS)', 'ok' => false, 'detalhe' => $this->erro($conexao)]];
        }

        if ($c['modo'] === 'direto') {
            // Sem conta de serviço, só dá para provar a conexão; a senha de um usuário real não passa pelo teste.
            $ok = @ldap_bind($conexao);
            // Sem resposta nenhuma é falha; anônimo recusado é comum e não prova nada.
            $semResposta = ! $ok && ldap_errno($conexao) === -1;
            $passos[] = ['passo' => 'Conexão com o servidor', 'ok' => $ok ? true : ($semResposta ? false : null), 'detalhe' => $ok ? 'O servidor respondeu.' : ($semResposta ? $this->erro($conexao) : 'O servidor respondeu, mas recusou o acesso anônimo. Isso é comum; a senha será provada no primeiro login.')];
            if ($loginTeste) {
                $passos[] = ['passo' => 'DN montado para o login', 'ok' => null, 'detalhe' => $this->dnDireto($c, $loginTeste) ?? 'Login fora do padrão.'];
            }
            @ldap_unbind($conexao);

            return $passos;
        }

        if (! @ldap_bind($conexao, $c['bind_dn'], $c['bind_password'])) {
            $erro = $this->erro($conexao); // antes de fechar a conexão
            @ldap_unbind($conexao);

            return [['passo' => 'Conexão e conta de serviço', 'ok' => false, 'detalhe' => $erro]];
        }
        $passos[] = ['passo' => 'Conexão e conta de serviço', 'ok' => true, 'detalhe' => 'A conta de serviço entrou no servidor.'];

        foreach ($this->contextos($c) as $base) {
            $busca = @ldap_read($conexao, $base, '(objectClass=*)', ['dn']);
            $passos[] = ['passo' => "Contexto {$base}", 'ok' => (bool) $busca, 'detalhe' => $busca ? 'Encontrado.' : $this->erro($conexao)];
        }

        if ($loginTeste) {
            $achados = $this->loginValido($loginTeste) ? $this->procurar($conexao, $c, $loginTeste) : [];
            $passos[] = match (count($achados)) {
                1 => ['passo' => "Usuário {$loginTeste}", 'ok' => true, 'detalhe' => 'Encontrado: '.$achados[0]],
                0 => ['passo' => "Usuário {$loginTeste}", 'ok' => false, 'detalhe' => 'Não encontrado com o atributo, o filtro e os contextos informados.'],
                default => ['passo' => "Usuário {$loginTeste}", 'ok' => false, 'detalhe' => 'Encontrado em mais de um lugar: o login fica ambíguo e não entra. Restrinja os contextos ou o filtro.'],
            };
        }
        @ldap_unbind($conexao);

        return $passos;
    }

    /** Configuração em vigor: a do painel ou a do .env. */
    public function config(): array
    {
        $p = ConfigLdap::atual();
        if ($p) {
            return [
                'url' => $p->url, 'starttls' => $p->starttls, 'timeout' => $p->timeout, 'modo' => $p->modo,
                'user_dn' => $p->user_dn, 'bind_dn' => $p->bind_dn, 'bind_password' => $p->bind_password,
                'contextos' => $p->contextos, 'subcontextos' => $p->subcontextos,
                'atributo_usuario' => $p->atributo_usuario, 'filtro_objeto' => $p->filtro_objeto,
            ];
        }

        $e = config('ldap');

        return [
            'url' => $e['url'], 'starttls' => $e['starttls'], 'timeout' => $e['timeout'], 'modo' => $e['user_dn'] ? 'direto' : 'busca',
            'user_dn' => $e['user_dn'], 'bind_dn' => $e['bind_dn'], 'bind_password' => $e['bind_password'],
            'contextos' => $e['base_dn'], 'subcontextos' => true, 'filtro' => $e['filter'],
        ];
    }

    private function conectar(array $c)
    {
        $conexao = @ldap_connect($c['url']);
        if (! $conexao) {
            Log::error('LDAP: endereço inválido');

            return null;
        }
        $this->opcoes($conexao, $c);
        if ($c['starttls'] && ! @ldap_start_tls($conexao)) {
            Log::error('LDAP: STARTTLS falhou', ['erro' => ldap_error($conexao)]);

            return null;
        }

        return $conexao;
    }

    private function opcoes($conexao, array $c): void
    {
        ldap_set_option($conexao, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conexao, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($conexao, LDAP_OPT_NETWORK_TIMEOUT, $c['timeout']);
    }

    private function buscarDn($conexao, array $c, string $login): ?string
    {
        if (! @ldap_bind($conexao, $c['bind_dn'], $c['bind_password'])) {
            Log::error('LDAP: a conta de serviço não autenticou', ['erro' => ldap_error($conexao)]);

            return null;
        }
        $achados = $this->procurar($conexao, $c, $login);

        // Nenhum ou mais de um: não autentica (login ambíguo não escolhe ninguém).
        return count($achados) === 1 ? $achados[0] : null;
    }

    /** DNs encontrados para o login em todos os contextos. */
    private function procurar($conexao, array $c, string $login): array
    {
        $filtro = $this->filtro($c, $login);
        $dns = [];
        foreach ($this->contextos($c) as $base) {
            $busca = $c['subcontextos'] ? @ldap_search($conexao, $base, $filtro, ['dn'], 0, 2) : @ldap_list($conexao, $base, $filtro, ['dn'], 0, 2);
            $itens = $busca ? ldap_get_entries($conexao, $busca) : ['count' => 0];
            for ($i = 0; $i < $itens['count']; $i++) {
                $dns[] = $itens[$i]['dn'];
            }
        }

        return array_values(array_unique($dns));
    }

    /** (&(objectClass=person)(uid=login)), com o login escapado. */
    public function filtro(array $c, string $login): string
    {
        $valor = ldap_escape($login, '', LDAP_ESCAPE_FILTER);
        if (isset($c['filtro'])) {
            return str_replace('{login}', $valor, $c['filtro']); // .env: LDAP_FILTER
        }
        $usuario = '('.$c['atributo_usuario'].'='.$valor.')';

        return $c['filtro_objeto'] ? '(&'.$c['filtro_objeto'].$usuario.')' : $usuario;
    }

    private function contextos(array $c): array
    {
        return array_values(array_filter(array_map('trim', explode(';', (string) $c['contextos']))));
    }

    private function dnDireto(array $c, string $login): ?string
    {
        return $this->loginValido($login) && $c['user_dn'] ? str_replace('{login}', ldap_escape($login, '', LDAP_ESCAPE_DN), $c['user_dn']) : null;
    }

    private function loginValido(string $login): bool
    {
        return (bool) preg_match('/^[a-z0-9._-]{2,64}$/i', $login);
    }

    private function erro($conexao): string
    {
        $erro = ldap_error($conexao);

        return match (ldap_errno($conexao)) {
            -1 => 'Não foi possível falar com o servidor (endereço, porta, firewall ou certificado).',
            49 => 'Usuário ou senha da conta de serviço recusados.',
            32 => 'Contexto não existe no servidor.',
            default => $erro,
        };
    }
}
