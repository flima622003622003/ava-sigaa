<?php

namespace App\Http\Controllers;

use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Login. Em produção será pelo LDAP institucional (mesmo usuário e senha
 * do SIGAA); enquanto isso, o modo "demo" permite escolher um perfil.
 */
class EntrarController extends Controller
{
    private const PERFIS_DEMO = ['joao.silva', 'davi.viana', 'marina.costa'];

    public function create(SigaaGateway $sigaa): Response
    {
        $demo = config('sigaa.auth_driver') === 'demo';

        return Inertia::render('Auth/Entrar', [
            'demo' => $demo,
            'perfis' => $demo ? array_map(fn ($login) => $sigaa->usuario($login), self::PERFIS_DEMO) : [],
        ]);
    }

    public function store(Request $request, SigaaGateway $sigaa)
    {
        $dados = $request->validate([
            'login' => ['required', 'string'],
            'senha' => ['nullable', 'string'],
        ]);

        if (config('sigaa.auth_driver') !== 'demo') {
            // TODO: autenticar no LDAP (LdapRecord) quando a TI liberar o acesso.
            return back()->withErrors(['login' => 'O login institucional ainda não está configurado neste ambiente.']);
        }

        $usuario = in_array($dados['login'], self::PERFIS_DEMO, true) ? $sigaa->usuario($dados['login']) : null;

        if (! $usuario) {
            return back()->withErrors(['login' => 'Perfil de demonstração não encontrado.']);
        }

        $request->session()->regenerate();
        $request->session()->put('usuario', $usuario);

        return redirect()->route('inicio');
    }

    public function destroy(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('entrar');
    }
}
