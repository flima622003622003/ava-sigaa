<?php

namespace App\Providers;

use App\Services\Ofertas;
use App\Services\Turmas;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;
use App\Sigaa\DestaqueSigaaGateway;
use App\Sigaa\Mock\MockSigaaGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SigaaGateway::class, function () {
            $gateway = match (config('sigaa.driver')) {
                'mock' => new MockSigaaGateway,
                default => throw new InvalidArgumentException('SIGAA_DRIVER sem implementação: '.config('sigaa.driver')),
            };

            // TEMPORÁRIO: de-para com o SIGAA (texto vindo de lá em vermelho e negrito).
            return Destaque::ativo() ? new DestaqueSigaaGateway($gateway) : $gateway;
        });

        // Uma leitura da configuração de cada curso por requisição.
        $this->app->scoped(Ofertas::class);
        $this->app->scoped(Turmas::class);
        $this->app->scoped(\App\Services\Conclusao::class);
        $this->app->scoped(\App\Services\Pendencias::class);
        $this->app->scoped(\App\Services\Frequencia::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limites por pessoa (login da sessão; sem sessão, o endereço): fórum e conversa, e mensagens em lote,
        // que avisam muita gente de uma vez.
        $quem = fn (Request $r) => $r->session()->get('usuario.login') ?: $r->ip();
        RateLimiter::for('escrita', fn (Request $r) => Limit::perMinute(20)->by('escrita:'.$quem($r)));
        RateLimiter::for('mensagens', fn (Request $r) => Limit::perHour(15)->by('mensagens:'.$quem($r)));

        // Atrás de um endereço público que não chega no Host (GitHub Codespaces): links e arquivos usam esse endereço.
        if ($publica = config('ava.url_publica')) {
            \Illuminate\Support\Facades\URL::forceRootUrl($publica);
            \Illuminate\Support\Facades\URL::forceScheme(parse_url($publica, PHP_URL_SCHEME));
        }

        // E-mail de saída configurado no painel (Administração › E-mail de saída), quando ligado.
        \App\Models\ConfigEmail::aplicar();

        // TEMPORÁRIO (de-para): as marcas do destaque nunca vão para o banco do AVA.
        if (Destaque::ativo()) {
            Event::listen('eloquent.saving: *', function (string $evento, array $modelos) {
                // Mexe no valor já pronto para o banco (setRawAttributes): setAttribute aplicaria o cast de novo e
                // codificaria duas vezes os campos json (permissões dos papéis) e criptografados (senhas do LDAP e do SMTP).
                foreach ($modelos as $modelo) {
                    $limpos = array_map(fn ($valor) => is_string($valor) ? Destaque::limpar($valor) : $valor, $modelo->getAttributes());
                    if ($limpos !== $modelo->getAttributes()) {
                        $modelo->setRawAttributes($limpos);
                    }
                }
            });
        }
    }
}
