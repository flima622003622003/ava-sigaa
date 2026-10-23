<?php

namespace App\Http\Controllers;

use App\Models\AvisoAva;

/** Sininho: abrir um aviso marca como lido e leva ao lugar dele. */
class AvisoController extends Controller
{
    public function abrir(AvisoAva $aviso)
    {
        abort_unless(in_array($aviso->destinatario, AvisoAva::chavesDe($this->usuario()), true), 404);
        if (! \App\Support\VerComo::ativo()) {
            $aviso->lido_em ??= now();
        }
        $aviso->save();

        return redirect($aviso->url ?: '/');
    }

    public function marcarTodos()
    {
        AvisoAva::whereIn('destinatario', AvisoAva::chavesDe($this->usuario()))->whereNull('lido_em')->update(['lido_em' => now()]);

        return back();
    }
}
