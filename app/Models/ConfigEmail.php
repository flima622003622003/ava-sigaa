<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/** E-mail de saída configurado no painel. Uma linha só; desligado ou sem ela, valem as variáveis MAIL_* do .env. */
class ConfigEmail extends Model
{
    protected $table = 'config_email';

    protected $guarded = ['id'];

    protected $hidden = ['senha'];

    private const CACHE = 'config-email';

    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'porta' => 'integer', 'timeout' => 'integer', 'senha' => 'encrypted', 'testado_em' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE));
    }

    public static function atual(): ?self
    {
        return Schema::hasTable('config_email') ? static::first() : null;
    }

    /**
     * Põe a configuração do painel no mailer "smtp" e no remetente. Chamado a cada requisição (lido do cache) e
     * pelo worker antes de cada e-mail, para o worker não ficar com uma configuração antiga.
     */
    public static function aplicar(?self $c = null, bool $mesmoDesligado = false): void
    {
        // O cache não guarda objetos (serializable_classes): guarda os atributos como estão no banco (senha criptografada).
        if (! $c) {
            try {
                $linha = Cache::rememberForever(self::CACHE, fn () => static::atual()?->getAttributes() ?? []);
            } catch (\Illuminate\Database\QueryException) {
                return; // instalação nova, antes do migrate (o cache fica no banco): vale o e-mail do .env
            }
            $c = $linha ? (new static)->newFromBuilder($linha) : null;
        }
        if (! $c || (! $c->ativo && ! $mesmoDesligado)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => $c->seguranca === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => $c->host,
            'mail.mailers.smtp.port' => $c->porta,
            'mail.mailers.smtp.username' => $c->usuario,
            'mail.mailers.smtp.password' => $c->senha,
            'mail.mailers.smtp.timeout' => $c->timeout,
            // Sem STARTTLS obrigatório só quando a administração escolheu "nenhuma" (rede interna).
            'mail.mailers.smtp.require_tls' => $c->seguranca === 'starttls',
            'mail.mailers.smtp.auto_tls' => $c->seguranca !== 'nenhuma',
            'mail.from.address' => $c->remetente_email,
            'mail.from.name' => $c->remetente_nome,
        ]);
        Mail::purge('smtp');
    }

    public function impressao(): string
    {
        return hash('sha256', json_encode([$this->host, $this->porta, $this->seguranca, $this->usuario, $this->senha, $this->remetente_email, $this->timeout]));
    }

    public function testeValido(): bool
    {
        return $this->teste_hash !== null && hash_equals($this->teste_hash, $this->impressao());
    }
}
