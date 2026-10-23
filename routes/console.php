<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Avisos de prazo (sininho e e-mail): uma vez por dia, cedo.
Illuminate\Support\Facades\Schedule::command('ava:avisar-prazos')->dailyAt('07:00')->timezone('America/Sao_Paulo');

// O e-mail que falhou fica em failed_jobs com o endereço: sai depois de 7 dias (LGPD).
Illuminate\Support\Facades\Schedule::command('queue:prune-failed --hours=168')->dailyAt('03:00')->timezone('America/Sao_Paulo');
