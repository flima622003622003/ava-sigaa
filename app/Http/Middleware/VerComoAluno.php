<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** No modo "ver como aluno", nada é gravado nas páginas daquela turma (fórum, marcar como feito...). */
class VerComoAluno
{
    public function handle(Request $request, Closure $next): Response
    {
        $modo = $request->session()->get('ver_como_aluno');
        // Trocar de aluno (ou sair do modo) é permitido; o resto que grava, não.
        if ($modo && ! $request->isMethodSafe() && $request->route('turma') === $modo['turma_id'] && ! $request->routeIs('ver-como-aluno')) {
            return back()->with('aviso', 'Você está vendo a disciplina como aluno: nada foi gravado. Volte ao seu papel para agir.');
        }

        return $next($request);
    }
}
