<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Configuração do LDAP feita no painel. Uma linha só; sem ela, valem as variáveis LDAP_* do .env. */
class ConfigLdap extends Model
{
    protected $table = 'config_ldap';

    protected $guarded = ['id'];

    // A senha da conta de serviço nunca sai do servidor (nem para a tela de administração).
    protected $hidden = ['bind_password'];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'starttls' => 'boolean',
            'subcontextos' => 'boolean',
            'timeout' => 'integer',
            'bind_password' => 'encrypted',
            'testado_em' => 'datetime',
        ];
    }

    public static function atual(): ?self
    {
        return Schema::hasTable('config_ldap') ? static::first() : null;
    }

    /** Login pelo LDAP: ligado no painel ou, sem configuração no painel, AUTH_DRIVER=ldap no .env. */
    public static function loginAtivo(): bool
    {
        $c = static::atual();

        return $c ? $c->ativo : config('sigaa.auth_driver') === 'ldap';
    }

    /** O que conta para dizer se o teste vale para a configuração atual (muda um campo, precisa testar de novo). */
    public function impressao(): string
    {
        return hash('sha256', json_encode([
            $this->url, $this->starttls, $this->timeout, $this->modo, $this->user_dn, $this->bind_dn, $this->bind_password,
            $this->contextos, $this->subcontextos, $this->atributo_usuario, $this->filtro_objeto,
        ]));
    }

    public function testeValido(): bool
    {
        return $this->teste_hash !== null && hash_equals($this->teste_hash, $this->impressao());
    }

    /** A senha não pode trafegar aberta: ldaps:// ou STARTTLS. */
    public function seguro(): bool
    {
        return $this->starttls || collect(preg_split('/\s+/', trim($this->url)))->every(fn ($u) => str_starts_with(strtolower($u), 'ldaps://'));
    }
}
