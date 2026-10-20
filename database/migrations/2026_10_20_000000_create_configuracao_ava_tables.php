<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Banco próprio do AVA: só configuração e avaliação periódica.
 * Turmas, alunos, conteúdo e notas continuam no SIGAA.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Como cada curso usa o AVA: presencial com carga a distância ou EaD (UAB).
        Schema::create('cursos_config', function (Blueprint $table) {
            $table->id();
            $table->string('curso_codigo')->unique();
            $table->string('tipo_oferta'); // presencial | ead
            $table->unsignedTinyInteger('percentual_ead')->nullable();
            $table->boolean('polos')->default(false);
            $table->json('rotulos');
            $table->unsignedTinyInteger('atencao_frequencia');
            $table->unsignedTinyInteger('atencao_atrasadas');
            $table->unsignedSmallInteger('prazo_resposta_horas');
            $table->string('atualizado_por')->nullable();
            $table->timestamps();
        });

        Schema::create('links_apoio', function (Blueprint $table) {
            $table->id();
            $table->string('curso_codigo')->nullable(); // vazio = todos os cursos
            $table->string('rotulo');
            $table->string('url');
            $table->string('icone')->default('pi pi-link');
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('ciclos_avaliacao', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->string('publico'); // discentes | equipe
            $table->string('curso_codigo')->nullable(); // vazio = todos os cursos
            $table->date('abre_em');
            $table->date('fecha_em');
            $table->unsignedTinyInteger('escala')->default(10); // 5 ou 10
            $table->json('perguntas');
            $table->string('criado_por');
            $table->timestamps();
        });

        // Anônima: guarda só um hash para impedir resposta dupla.
        Schema::create('respostas_avaliacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ciclo_id')->constrained('ciclos_avaliacao')->cascadeOnDelete();
            $table->string('respondente', 64);
            $table->string('papel');
            $table->json('respostas');
            $table->timestamps();
            $table->unique(['ciclo_id', 'respondente']);
        });

        Schema::create('acoes_melhoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ciclo_id')->nullable()->constrained('ciclos_avaliacao')->nullOnDelete();
            $table->string('indicador');
            $table->text('constatacao');
            $table->text('acao');
            $table->string('responsavel');
            $table->date('prazo')->nullable();
            $table->string('status')->default('planejada'); // planejada | em_andamento | concluida
            $table->text('resultado')->nullable();
            $table->string('criado_por');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acoes_melhoria');
        Schema::dropIfExists('respostas_avaliacao');
        Schema::dropIfExists('ciclos_avaliacao');
        Schema::dropIfExists('links_apoio');
        Schema::dropIfExists('cursos_config');
    }
};
