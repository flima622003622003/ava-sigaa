<?php

namespace App\Jobs;

use App\Models\ConfigEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * E-mail de um aviso, fora da requisição: uma mensagem ao grupo não trava a tela de quem mandou.
 * Três tentativas, com espera crescente; o que falhar de vez fica em failed_jobs (php artisan queue:failed).
 */
class EnviarAvisoPorEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $email, public string $assunto, public string $corpo) {}

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        // O worker fica no ar por horas: relê a configuração do painel antes de cada envio.
        $c = ConfigEmail::atual();
        ConfigEmail::aplicar($c);
        Mail::raw($this->corpo, fn ($m) => $m->to($this->email)->subject($this->assunto)->when($c?->ativo && $c->responder_para, fn ($m) => $m->replyTo($c->responder_para)));
    }

    public function failed(\Throwable $e): void
    {
        // Sem o endereço no log (LGPD): basta saber que falhou e por quê.
        Log::warning('Aviso por e-mail não enviado depois de 3 tentativas', ['erro' => $e->getMessage()]);
    }
}
