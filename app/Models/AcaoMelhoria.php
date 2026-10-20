<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcaoMelhoria extends Model
{
    protected $table = 'acoes_melhoria';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['prazo' => 'date:Y-m-d'];
    }

    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloAvaliacao::class, 'ciclo_id');
    }
}
