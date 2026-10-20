<?php

namespace App\Providers;

use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Mock\MockSigaaGateway;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SigaaGateway::class, fn () => match (config('sigaa.driver')) {
            'mock' => new MockSigaaGateway,
            default => throw new InvalidArgumentException('SIGAA_DRIVER sem implementação: '.config('sigaa.driver')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
