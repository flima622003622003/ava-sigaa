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
    // Perfis de demonstração, agrupados como aparecem na tela de entrada.
    private const GRUPOS_DEMO = [
        'Presencial com carga a distância' => [
            'joao.silva' => ['discente', 'Discente · Ciência da Computação'],
            'davi.viana' => ['regente', 'Professor regente de COMP-301'],
            'silvia.andrade' => ['mediador', 'Mediadora pedagógica de COMP-301 e COMP-320'],
        ],
        'A distância (UAB)' => [
            'bianca.sousa' => ['discente', 'Discente · Licenciatura em Computação, polo Codó'],
            'marina.costa' => ['mediador', 'Mediadora pedagógica em dois cursos: polo Codó (LC-110) e polo Grajaú (LM-120)'],
            'paulo.ramos' => ['regente', 'Professor em dois cursos UAB: LC-110 e LM-120'],
            'rita.campos' => ['mediador', 'Mediadora do subgrupo Codó 2 (polo dividido no AVA)'],
            'helena.moura' => ['acompanhamento', 'Coordenação de tutoria (vinculada no AVA)'],
        ],
        'Administração' => [
            'equipe.sted' => ['admin', 'Painel de administração do AVA'],
        ],
    ];

    public function create(SigaaGateway $sigaa): Response
    {
        $demo = config('sigaa.auth_driver') === 'demo';

        return Inertia::render('Auth/Entrar', [
            'demo' => $demo,
            'grupos' => $demo ? collect(self::GRUPOS_DEMO)->map(fn ($perfis, $titulo) => [
                'titulo' => $titulo,
                'perfis' => collect($perfis)->map(fn ($p, $login) => [
                    'login' => $login,
                    'nome' => $sigaa->usuario($login)['nome'],
                    'papel' => $p[0],
                    'descricao' => $p[1],
                ])->values()->all(),
            ])->values()->all() : [],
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

        $demo = collect(self::GRUPOS_DEMO)->flatMap(fn ($perfis) => array_keys($perfis))->all();
        $usuario = in_array($dados['login'], $demo, true) ? $sigaa->usuario($dados['login']) : null;

        if (! $usuario) {
            return back()->withErrors(['login' => 'Perfil de demonstração não encontrado.']);
        }

        $usuario['admin'] = in_array($usuario['login'], config('ava.administradores'), true);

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
