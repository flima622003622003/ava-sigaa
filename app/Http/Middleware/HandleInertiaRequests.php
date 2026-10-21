<?php

namespace App\Http\Middleware;

use App\Services\Turmas;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $usuario = $request->session()->get('usuario');

        return [
            ...parent::share($request),
            'usuario' => $usuario,
            'turmas' => fn () => $usuario
                ? collect(app(Turmas::class)->doUsuario($usuario))
                    ->map(fn ($t) => [
                        'id' => $t['id'],
                        'codigo' => $t['codigo'],
                        'nome' => $t['nome'],
                        'turma' => $t['turma'],
                        'periodo' => $t['periodo'],
                    ])
                    ->all()
                : [],
            // TEMPORÁRIO: de-para com o SIGAA (faixa de aviso no topo).
            'destacar_sigaa' => \App\Sigaa\Destaque::ativo(),
            'flash' => fn () => ['sucesso' => $request->session()->get('sucesso')],
        ];
    }
}
