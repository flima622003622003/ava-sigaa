<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Ver como aluno" passa a ser por aluno escolhido e, por padrão, só da administração do AVA: sai dos papéis
 * que o receberam do Moodle (a administração marca em Papéis e permissões quando quiser).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('papeis')->get(['id', 'permissoes']) as $p) {
            $perm = json_decode($p->permissoes, true);
            if (is_array($perm) && in_array('ver_como_aluno', $perm, true)) {
                DB::table('papeis')->where('id', $p->id)->update(['permissoes' => json_encode(array_values(array_diff($perm, ['ver_como_aluno'])))]);
            }
        }
    }

    public function down(): void {}
};
