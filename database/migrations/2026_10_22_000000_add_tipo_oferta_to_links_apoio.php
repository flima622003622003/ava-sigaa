<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link de apoio por tipo de oferta: só presencial, só a distância (UAB), um curso ou todos.
 * Vazio nos dois campos = todos os alunos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('links_apoio', function (Blueprint $table) {
            $table->string('tipo_oferta')->nullable()->after('curso_codigo'); // presencial | ead
        });
    }

    public function down(): void
    {
        Schema::table('links_apoio', function (Blueprint $table) {
            $table->dropColumn('tipo_oferta');
        });
    }
};
