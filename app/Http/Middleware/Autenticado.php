<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Autenticado
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('usuario')) {
            return redirect()->route('entrar');
        }

        return $next($request);
    }
}
