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
        // No "ver como", tudo o que a tela mostra é da pessoa vista (menu, turmas, sininho, curso).
        $usuario = \App\Support\VerComo::usuario() ?? $request->session()->get('usuario');

        return [
            ...parent::share($request),
            'usuario' => $usuario,
            // Menu lateral (curso > período > disciplina) e barra do topo (curso e polo). Chave própria:
            // algumas páginas (o Início da equipe) têm uma prop "turmas" que substitui a compartilhada.
            'menu_turmas' => fn () => $usuario
                ? collect(app(Turmas::class)->doUsuario($usuario))
                    ->map(fn ($t) => [
                        'id' => $t['id'],
                        'codigo' => $t['codigo'],
                        'nome' => $t['nome'],
                        'periodo' => $t['periodo'],
                        'turma' => $t['turma'],
                        'papel_rotulo' => ($usuario['perfil'] ?? null) === 'discente' ? null : (collect($t['docentes'])->firstWhere('login', $usuario['login'])['papel_rotulo'] ?? null),
                        'curso_codigo' => $t['curso']['codigo'],
                        'curso_nome' => $t['oferta']['curso_nome'],
                        'tipo_oferta' => $t['oferta']['tipo_oferta'],
                        // Polo de quem vê: o do aluno, ou aquele em que a pessoa da equipe atua nesta turma.
                        'polo' => ($usuario['perfil'] ?? null) === 'discente'
                            ? ($usuario['polo'] ?? null)
                            : (collect($t['docentes'])->firstWhere('login', $usuario['login'])['polo'] ?? null),
                    ])
                    ->all()
                : [],
            // Menu da equipe (proposta V3): entregas a corrigir e dúvidas sem resposta, no escopo de cada pessoa.
            'menu_pendencias' => fn () => $usuario && ($usuario['perfil'] ?? null) !== 'discente'
                ? app(\App\Services\Pendencias::class)->contagem(app(Turmas::class)->doUsuario($usuario), $usuario['login'])
                : null,
            // Curso do aluno (um só), com o tipo de oferta configurado no painel.
            'curso_usuario' => fn () => ($usuario['perfil'] ?? null) === 'discente' && isset($usuario['curso'])
                ? ['nome' => $usuario['curso']['nome'], 'tipo_oferta' => app(\App\Services\Ofertas::class)->doCurso($usuario['curso'])['tipo_oferta'], 'polo' => $usuario['polo'] ?? null]
                : null,
            // Sininho: os 12 avisos mais recentes e quantos não foram lidos. Chave própria: as páginas
            // do aluno têm uma prop "avisos" (notícias da turma) que substituiria a compartilhada.
            'sininho' => fn () => $usuario ? (function () use ($usuario) {
                $chaves = \App\Models\AvisoAva::chavesDe($usuario);

                return [
                    'nao_lidos' => \App\Models\AvisoAva::whereIn('destinatario', $chaves)->whereNull('lido_em')->count(),
                    'itens' => \App\Models\AvisoAva::whereIn('destinatario', $chaves)->latest()->limit(12)
                        ->get(['id', 'tipo', 'titulo', 'texto', 'lido_em', 'created_at'])->all(),
                ];
            })() : null,
            // TEMPORÁRIO: de-para com o SIGAA (faixa de aviso no topo).
            'destacar_sigaa' => \App\Sigaa\Destaque::ativo(),
            'flash' => fn () => ['sucesso' => $request->session()->get('sucesso'), 'aviso' => $request->session()->get('aviso'), 'papel_novo' => $request->session()->get('papel_novo')],
            // "Ver como aluno": a faixa no topo e o botão de voltar ao próprio papel.
            'ver_como' => fn () => $request->session()->get('ver_como') ? array_intersect_key($request->session()->get('ver_como'), array_flip(['nome', 'perfil'])) : null,
        ];
    }
}
