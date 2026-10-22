<?php

namespace App\Providers;

use App\Services\Ofertas;
use App\Services\Turmas;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;
use App\Sigaa\DestaqueSigaaGateway;
use App\Sigaa\Mock\MockSigaaGateway;
use Illuminate\Support\Facades\Event;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // TEMPORÁRIO (de-para): as marcas do destaque nunca vão para o banco do AVA.
        if (Destaque::ativo()) {
            Event::listen('eloquent.saving: *', function (string $evento, array $modelos) {
                foreach ($modelos as $modelo) {
                    foreach ($modelo->getAttributes() as $campo => $valor) {
                        if (is_string($valor)) {
                            $modelo->setAttribute($campo, Destaque::limpar($valor));
                        }
                    }
                }
            });
        }
    }
}
