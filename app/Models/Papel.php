<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Papel do AVA (além de aluno e professor, que vêm do SIGAA), com as permissões marcadas no painel. */
class Papel extends Model
{
    protected $table = 'papeis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['permissoes' => 'array', 'ativo' => 'boolean', 'aparece_para_aluno' => 'boolean'];
    }

    /** Todos os papéis por chave, lidos uma vez por requisição. */
    public static function porChave(): \Illuminate\Support\Collection
    {
        return app()->bound('papeis.cache') ? app('papeis.cache') : tap(static::orderBy('ordem')->get()->keyBy('chave'), fn ($c) => app()->instance('papeis.cache', $c));
    }

    public function pode(string $permissao): bool
    {
        return $this->ativo && in_array($permissao, $this->permissoes ?? [], true);
    }
}
