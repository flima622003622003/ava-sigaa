<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Administrador
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->session()->get('usuario.admin'), 403, 'Acesso restrito à administração do AVA.');

        return $next($request);
    }
}
