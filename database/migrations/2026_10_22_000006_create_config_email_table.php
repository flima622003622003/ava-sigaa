<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E-mail de saída configurado pela administração (como Servidor › E-mail de saída no Moodle). Uma linha só.
 * Desligado ou sem linha, valem as variáveis MAIL_* do .env. A senha é guardada criptografada (APP_KEY).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_email', function (Blueprint $table) {
            $table->id();
            $table->boolean('ativo')->default(false);
            $table->string('host');
            $table->unsignedSmallInteger('porta')->default(587);
            $table->string('seguranca', 10)->default('starttls'); // starttls | ssl | nenhuma
            $table->string('usuario')->nullable();
            $table->text('senha')->nullable();
            $table->string('remetente_email');
            $table->string('remetente_nome')->default('AVA UFMA');
            $table->string('responder_para')->nullable();
            $table->unsignedTinyInteger('timeout')->default(10);
            $table->timestamp('testado_em')->nullable();
            $table->string('teste_hash', 64)->nullable();
            $table->string('atualizado_por');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_email');
    }
};
