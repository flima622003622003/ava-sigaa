<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mensagem da mediação ao grupo: o aviso guarda quem mandou. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('avisos_ava', function (Blueprint $table) {
            $table->string('autor_login')->nullable()->after('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('avisos_ava', function (Blueprint $table) {
            $table->dropColumn('autor_login');
        });
    }
};
