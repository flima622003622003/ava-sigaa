<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuração do LDAP feita pela administração (como em Autenticação › LDAP no Moodle). Uma linha só.
 * Sem linha, valem as variáveis LDAP_* do .env. A senha da conta de serviço é guardada criptografada (APP_KEY).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_ldap', function (Blueprint $table) {
            $table->id();
            $table->boolean('ativo')->default(false); // login pelo LDAP ligado
            $table->string('url', 500);
            $table->boolean('starttls')->default(false);
            $table->unsignedTinyInteger('timeout')->default(5);
            $table->string('modo', 10)->default('busca'); // busca | direto
            $table->string('user_dn', 500)->nullable(); // modo direto: uid={login},ou=...
            $table->string('bind_dn', 500)->nullable();
            $table->text('bind_password')->nullable();
            $table->text('contextos')->nullable(); // um ou mais DNs base, separados por ;
            $table->boolean('subcontextos')->default(true);
            $table->string('atributo_usuario', 60)->default('uid');
            $table->string('filtro_objeto', 200)->nullable(); // ex.: (objectClass=person)
            $table->timestamp('testado_em')->nullable();
            $table->string('teste_hash', 64)->nullable(); // configuração que passou no último teste
            $table->string('atualizado_por');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_ldap');
    }
};
