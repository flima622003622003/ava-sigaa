<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** O aluno abriu o item (visualizado_em) ou marcou o material como feito (concluido_em). */
class ProgressoItem extends Model
{
    protected $table = 'progresso_itens';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['visualizado_em' => 'datetime', 'concluido_em' => 'datetime'];
    }

    /** Registra a primeira abertura do item (as seguintes não mudam a data). */
    public static function visualizou(string $turmaId, string $itemId, string $matricula): void
    {
        static::firstOrCreate(['turma_id' => $turmaId, 'item_id' => $itemId, 'matricula' => $matricula], ['visualizado_em' => now()]);
    }
}
