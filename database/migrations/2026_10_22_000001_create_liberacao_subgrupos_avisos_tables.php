<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O que o SIGAA não tem e fica no AVA (comparativo SIGAA × Moodle, 22/10/2026):
 * - restrição de acesso por conclusão ou nota (no Moodle UAB, 96% dos usos);
 * - subgrupos de um polo grande divididos entre mediadores (SLZ1, SLZ2…);
 * - avisos para as pessoas (sininho e e-mail).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restricoes', function (Blueprint $table) {
            $table->id();
            $table->string('turma_id');
            $table->string('alvo_tipo'); // topico | atividade
            $table->string('alvo_id');
            $table->string('condicao'); // concluir | nota
            $table->string('ref_id'); // atividade a concluir ou avaliação com nota mínima
            $table->decimal('nota_minima', 4, 1)->nullable();
            $table->string('criado_por');
            $table->timestamps();
            $table->unique(['turma_id', 'alvo_tipo', 'alvo_id']);
        });

        Schema::create('subgrupos', function (Blueprint $table) {
            $table->id();
            $table->string('turma_id');
            $table->string('polo');
            $table->string('nome');
            $table->string('mediador_login')->nullable();
            $table->string('criado_por');
            $table->timestamps();
            $table->unique(['turma_id', 'nome']);
        });

        Schema::create('subgrupo_alunos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subgrupo_id')->constrained('subgrupos')->cascadeOnDelete();
            $table->string('matricula');
            $table->unique(['subgrupo_id', 'matricula']);
        });

        Schema::create('avisos_ava', function (Blueprint $table) {
            $table->id();
            $table->string('destinatario')->index(); // m:<matrícula> (aluno) ou l:<login> (equipe)
            $table->string('tipo'); // duvida_respondida | nova_duvida | nota_lancada | prazo
            $table->string('titulo');
            $table->text('texto')->nullable();
            $table->string('url')->nullable();
            $table->string('turma_id')->nullable();
            $table->string('chave')->nullable()->unique(); // evita repetir o mesmo aviso (prazo)
            $table->timestamp('lido_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_ava');
        Schema::dropIfExists('subgrupo_alunos');
        Schema::dropIfExists('subgrupos');
        Schema::dropIfExists('restricoes');
    }
};
