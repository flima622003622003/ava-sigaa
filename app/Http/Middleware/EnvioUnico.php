<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotência das escritas no SIGAA: o mesmo envio (mesma pessoa, mesmo endereço, mesmos dados) nos próximos
 * segundos não grava de novo. Cobre o duplo clique e o reenvio do navegador em notas, presença, frequência,
 * fórum e mensagens. Quando o driver real existir, a chave também vai ao SIGAA, se ele aceitar.
 */
class EnvioUnico
{
    public function handle(Request $request, Closure $next, int $segundos = 10): Response
    {
        $quem = $request->session()->get('usuario.login');
        if (! $quem || $request->isMethodSafe()) {
            return $next($request);
        }

        $chave = 'envio-unico:'.hash('sha256', $quem.'|'.$request->method().'|'.$request->path().'|'.json_encode($request->except('_token')));
        if (! Cache::add($chave, true, $segundos)) {
            return back()->with('sucesso', 'Esse envio já tinha sido recebido. Nada foi gravado de novo.');
        }

        $resposta = $next($request);

        // Envio recusado (validação ou erro): a pessoa corrige e reenvia sem esperar.
        if ($request->session()->has('errors') || $resposta->getStatusCode() >= 400) {
            Cache::forget($chave);
        }

        return $resposta;
    }
}
