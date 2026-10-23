<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** "Ver como aluno" (role:switchroles no Moodle UAB): mediação, coordenação de tutoria e supervisão de estágio. */
return new class extends Migration
{
    private const PAPEIS = ['mediador', 'coordenador_tutoria', 'supervisor_estagio'];

    public function up(): void
    {
        foreach (DB::table('papeis')->whereIn('chave', self::PAPEIS)->get() as $p) {
            $perm = json_decode($p->permissoes, true);
            if (! in_array('ver_como_aluno', $perm, true)) {
                $perm[] = 'ver_como_aluno';
                DB::table('papeis')->where('id', $p->id)->update(['permissoes' => json_encode($perm)]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('papeis')->whereIn('chave', self::PAPEIS)->get() as $p) {
            DB::table('papeis')->where('id', $p->id)->update(['permissoes' => json_encode(array_values(array_diff(json_decode($p->permissoes, true), ['ver_como_aluno'])))]);
        }
    }
};
