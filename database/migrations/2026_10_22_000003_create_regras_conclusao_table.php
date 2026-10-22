<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O que conta como "concluída" em cada atividade. Sem linha, vale o padrão do tipo (ver Conclusao).
 * Os fatos (entrega, nota, presença, postagens) continuam vindo do SIGAA; aqui fica só a regra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regras_conclusao', function (Blueprint $table) {
            $table->id();
            $table->string('turma_id');
            $table->string('atividade_id');
            $table->string('regra'); // entrega | nota | presenca | postar_e_responder
            $table->unsignedTinyInteger('minimo_postagens')->nullable();
            $table->unsignedTinyInteger('minimo_respostas')->nullable();
            $table->decimal('nota_minima', 4, 1)->nullable();
            $table->string('atualizado_por');
            $table->timestamps();
            $table->unique(['turma_id', 'atividade_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regras_conclusao');
    }
};
