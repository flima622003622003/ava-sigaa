<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Grupos de atividade do SIGAA: ligados por padrão na EaD; no presencial, cada curso decide. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cursos_config', function (Blueprint $table) {
            $table->boolean('grupos_atividade')->nullable()->after('polos');
        });
    }

    public function down(): void
    {
        Schema::table('cursos_config', function (Blueprint $table) {
            $table->dropColumn('grupos_atividade');
        });
    }
};
