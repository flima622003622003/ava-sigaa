<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinkApoio extends Model
{
    protected $table = 'links_apoio';

    protected $guarded = ['id'];

    /**
     * Links que o aluno do curso vê: os de todos, os do tipo de oferta do curso (presencial ou
     * a distância) e os do próprio curso. O tipo vem da configuração do curso no painel.
     */
    public static function paraCurso(?string $codigo, ?string $tipoOferta): array
    {
        return static::query()
            ->where(fn ($q) => $q
                ->where(fn ($t) => $t->whereNull('curso_codigo')->whereNull('tipo_oferta'))
                ->orWhere(fn ($t) => $t->whereNull('curso_codigo')->where('tipo_oferta', $tipoOferta))
                ->orWhere('curso_codigo', $codigo))
            ->orderBy('ordem')
            ->get(['id', 'rotulo', 'url', 'icone'])
            ->all();
    }
}
