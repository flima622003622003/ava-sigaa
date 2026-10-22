<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Avisos de prazo (sininho e e-mail): uma vez por dia, cedo.
Illuminate\Support\Facades\Schedule::command('ava:avisar-prazos')->dailyAt('07:00');
