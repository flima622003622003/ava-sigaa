<?php

namespace App\Http\Middleware;

use App\Sigaa\Contracts\SigaaGateway;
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
                ? collect(app(SigaaGateway::class)->turmasDoUsuario($usuario))
                    ->map(fn ($t) => [
                        'id' => $t['id'],
                        'codigo' => $t['codigo'],
                        'nome' => $t['nome'],
                        'turma' => $t['turma'],
                        'periodo' => $t['periodo'],
                    ])
                    ->all()
                : [],
            'flash' => fn () => ['sucesso' => $request->session()->get('sucesso')],
        ];
    }
}
