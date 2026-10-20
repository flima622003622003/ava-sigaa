<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CicloAvaliacao extends Model
{
    protected $table = 'ciclos_avaliacao';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['perguntas' => 'array', 'abre_em' => 'date', 'fecha_em' => 'date'];
    }

    public function respostas(): HasMany
    {
        return $this->hasMany(RespostaAvaliacao::class, 'ciclo_id');
    }

    public function acoes(): HasMany
    {
        return $this->hasMany(AcaoMelhoria::class, 'ciclo_id');
    }

    public function scopeAbertos(Builder $q): void
    {
        $hoje = today()->toDateString();
        $q->where('abre_em', '<=', $hoje)->where('fecha_em', '>=', $hoje);
    }

    /** aberto | agendado | encerrado */
    public function situacao(): string
    {
        return match (true) {
            $this->abre_em->isFuture() => 'agendado',
            $this->fecha_em->endOfDay()->isPast() => 'encerrado',
            default => 'aberto',
        };
    }

    /** Identificador anônimo: não dá para voltar ao login, só evita resposta dupla. */
    public static function respondente(int $cicloId, string $login): string
    {
        return hash_hmac('sha256', $cicloId.'|'.$login, config('app.key'));
    }
}
