<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** No modo "ver como", nada é gravado: só trocar de pessoa, voltar ao próprio papel e sair do AVA. */
class VerComoAluno
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('ver_como') && ! $request->isMethodSafe()
            && ! $request->routeIs('ver-como-aluno', 'ver-como.admin', 'ver-como.sair') && ! $request->is('sair')) {
            return back()->with('aviso', 'Você está vendo o AVA como outra pessoa: nada foi gravado. Volte ao seu papel para agir.');
        }

        return $next($request);
    }
}
