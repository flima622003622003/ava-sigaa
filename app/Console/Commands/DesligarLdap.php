<?php

namespace App\Console\Commands;

use App\Models\ConfigLdap;
use Illuminate\Console\Command;

/** Emergência: uma configuração errada do LDAP travou a entrada de todos (inclusive da administração). */
class DesligarLdap extends Command
{
    protected $signature = 'ava:ldap-desligar';

    protected $description = 'Desliga o login pelo LDAP configurado no painel (a configuração fica guardada)';

    public function handle(): int
    {
        $c = ConfigLdap::atual();
        if (! $c || ! $c->ativo) {
            $this->info('O login pelo LDAP do painel já está desligado.');

            return self::SUCCESS;
        }
        $c->forceFill(['ativo' => false, 'atualizado_por' => 'ava:ldap-desligar'])->save();
        $this->info('Login pelo LDAP desligado. Vale de novo o AUTH_DRIVER do .env.');

        return self::SUCCESS;
    }
}
