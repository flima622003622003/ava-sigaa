<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frequência da EaD pela conclusão das atividades (Nota Técnica 6/2025): cada atividade recebe um tipo e
 * um peso (%). O SIGAA não guarda isso; o professor configura no AVA, e o AVA grava o % no SIGAA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesos_frequencia', function (Blueprint $table) {
            $table->id();
            $table->string('turma_id');
            $table->string('atividade_id');
            $table->string('tipo'); // chave da Nota Técnica (encontro_presencial, aula_online, forum…)
            $table->decimal('peso', 5, 1); // % da carga horária
            $table->string('atualizado_por');
            $table->timestamps();
            $table->unique(['turma_id', 'atividade_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesos_frequencia');
    }
};
