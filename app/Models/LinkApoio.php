<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinkApoio extends Model
{
    protected $table = 'links_apoio';

    protected $guarded = ['id'];

    /** Links de um curso mais os que valem para todos. */
    public static function paraCursos(array $codigos): array
    {
        return static::query()
            ->where(fn ($q) => $q->whereNull('curso_codigo')->orWhereIn('curso_codigo', $codigos))
            ->orderBy('ordem')
            ->get(['id', 'rotulo', 'url', 'icone'])
            ->all();
    }
}
