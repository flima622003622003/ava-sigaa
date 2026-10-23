<?php

namespace App\Http\Controllers;

use App\Auth\Ldap;
use App\Models\ConfigLdap;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Demonstração nunca aparece em produção, mesmo com AUTH_DRIVER=demo esquecido no .env.
        $demo = ! ConfigLdap::loginAtivo() && config('sigaa.auth_driver') === 'demo' && ! app()->isProduction();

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

    public function store(Request $request, SigaaGateway $sigaa, Ldap $ldap)
    {
        $dados = $request->validate([
            'login' => ['required', 'string'],
            'senha' => ['nullable', 'string'],
        ]);

        // Força bruta: 5 tentativas por minuto para o mesmo login e endereço.
        $chave = 'entrar:'.mb_strtolower($dados['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($chave, 5)) {
            return back()->withErrors(['login' => 'Muitas tentativas. Tente de novo em '.RateLimiter::availableIn($chave).' segundos.']);
        }

        if (ConfigLdap::loginAtivo()) {
            // Mesma mensagem para usuário inexistente e senha errada: não revela quem tem conta.
            if (! $ldap->autenticar($dados['login'], (string) ($dados['senha'] ?? ''))) {
                RateLimiter::hit($chave, 60);

                return back()->withErrors(['login' => 'Usuário ou senha incorretos.']);
            }
            $usuario = $sigaa->usuario($dados['login']);
            if (! $usuario) {
                return back()->withErrors(['login' => 'Seu usuário entrou, mas não tem vínculo ativo no SIGAA neste período. Procure a coordenação do curso.']);
            }
        } elseif (config('sigaa.auth_driver') === 'demo' && ! app()->isProduction()) {
            $demo = collect(self::GRUPOS_DEMO)->flatMap(fn ($perfis) => array_keys($perfis))->all();
            $usuario = in_array($dados['login'], $demo, true) ? $sigaa->usuario($dados['login']) : null;
            if (! $usuario) {
                RateLimiter::hit($chave, 60);

                return back()->withErrors(['login' => 'Perfil de demonstração não encontrado.']);
            }
        } else {
            return back()->withErrors(['login' => 'O login institucional ainda não está configurado neste ambiente.']);
        }
        RateLimiter::clear($chave);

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
