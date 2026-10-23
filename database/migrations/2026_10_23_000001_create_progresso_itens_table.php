<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Progresso do aluno em cada item da sala, como o bloco "Completion Progress STED" do Moodle:
 * quando abriu o item ("Visualizado") e quando marcou um material como feito ("Marcar como feito").
 * O SIGAA não registra nenhum dos dois; é a única ação do aluno que fica no banco do AVA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progresso_itens', function (Blueprint $table) {
            $table->id();
            $table->string('turma_id');
            $table->string('item_id'); // atividade do SIGAA (a4) ou item do tópico (u2-i1)
            $table->string('matricula');
            $table->timestamp('visualizado_em')->nullable();
            $table->timestamp('concluido_em')->nullable(); // "Marcar como feito" (só materiais)
            $table->timestamps();
            $table->unique(['turma_id', 'item_id', 'matricula']);
            $table->index(['turma_id', 'matricula']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progresso_itens');
    }
};
