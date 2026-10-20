<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exceções ao "tudo no SIGAA", decididas com a STED:
 * - cargos que o SIGAA não registra (coordenações, pedagogia, intérprete...);
 * - mensagens entre a equipe de cada turma (registro da interação, IACG 2.15).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipe_vinculos', function (Blueprint $table) {
            $table->id();
            $table->string('login');
            $table->string('nome');
            $table->string('cargo'); // chave de config('ava.cargos')
            $table->string('curso_codigo');
            $table->string('polo')->nullable();
            $table->string('turma_id')->nullable();
            $table->string('criado_por');
            $table->timestamps();
            $table->index('login');
        });

        Schema::create('mensagens_equipe', function (Blueprint $table) {
            $table->id();
            $table->string('turma_id')->index();
            $table->foreignId('resposta_a')->nullable()->constrained('mensagens_equipe')->cascadeOnDelete();
            $table->string('autor_login');
            $table->string('autor_nome');
            $table->string('autor_papel');
            $table->text('texto');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensagens_equipe');
        Schema::dropIfExists('equipe_vinculos');
    }
};
