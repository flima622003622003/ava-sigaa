<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * E-mail de saída (como Servidor › E-mail de saída no Moodle): servidor SMTP, segurança, autenticação e remetente.
 * Os avisos do sininho vão por aqui. Só passa a ser usado depois de um envio de teste que deu certo.
 */
class EmailController extends Controller
{
    public function edit(): Response
    {
        $c = ConfigEmail::atual();

        return Inertia::render('Admin/Email', [
            'config' => $c ? $c->toArray() + ['tem_senha' => (bool) $c->senha, 'teste_valido' => $c->testeValido()] : null,
            // Sem configuração no painel: o que está no .env, sem a senha.
            'env' => $c ? null : [
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'porta' => (int) config('mail.mailers.smtp.port'),
                'usuario' => config('mail.mailers.smtp.username'),
                'remetente_email' => config('mail.from.address'),
                'remetente_nome' => config('mail.from.name'),
            ],
            'teste' => session('teste_email'),
            'avisos_por_email' => (bool) config('ava.avisos_por_email'),
        ]);
    }

    public function update(Request $request)
    {
        $dados = $request->validate([
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'porta' => ['required', 'integer', 'min:1', 'max:65535'],
            'seguranca' => ['required', 'in:starttls,ssl,nenhuma'],
            'usuario' => ['nullable', 'string', 'max:255'],
            'senha' => ['nullable', 'string', 'max:255'],
            'apagar_senha' => ['boolean'],
            'remetente_email' => ['required', 'email', 'max:255'],
            'remetente_nome' => ['required', 'string', 'max:100'],
            'responder_para' => ['nullable', 'email', 'max:255'],
            'timeout' => ['required', 'integer', 'min:1', 'max:60'],
        ], [
            'host.regex' => 'Só o nome do servidor, sem smtp:// (ex.: smtp.ufma.br).',
            'remetente_email.email' => 'Use um endereço de e-mail completo.',
            'responder_para.email' => 'Use um endereço de e-mail completo.',
        ]);

        $c = ConfigEmail::atual() ?? new ConfigEmail(['ativo' => false]);
        $senha = match (true) {
            (bool) ($dados['apagar_senha'] ?? false) => null,
            filled($dados['senha'] ?? null) => $dados['senha'],
            ! $c->exists => config('mail.mailers.smtp.password'),
            default => $c->senha,
        };
        $c->fill(array_diff_key($dados, ['senha' => 1, 'apagar_senha' => 1]) + ['senha' => $senha, 'atualizado_por' => $this->usuario()['login']]);
        $desligou = $c->ativo && ! $c->testeValido();
        if ($desligou) {
            $c->ativo = false;
        }
        $c->save();
        $this->reiniciarFila();

        return back()->with('sucesso', $desligou ? 'Configuração salva. O envio por este servidor foi desligado: mande um e-mail de teste e ligue de novo.' : 'Configuração do e-mail salva.');
    }

    /** Manda um e-mail de teste agora (sem fila), para ver o erro do servidor na hora. */
    public function testar(Request $request)
    {
        $dados = $request->validate(['para' => ['required', 'email', 'max:255']], ['para.email' => 'Use um endereço de e-mail completo.']);
        $c = ConfigEmail::atual();
        abort_unless($c, 422, 'Salve a configuração antes de testar.');

        ConfigEmail::aplicar($c, mesmoDesligado: true);
        try {
            Mail::mailer('smtp')->raw(
                "Este é um e-mail de teste do AVA UFMA, enviado pela administração em ".now()->format('d/m/Y H:i').".\nSe chegou, os avisos do AVA também chegam.",
                fn ($m) => $m->to($dados['para'])->subject('[AVA UFMA] Teste do e-mail de saída')->when($c->responder_para, fn ($m) => $m->replyTo($c->responder_para)),
            );
            $resultado = ['passou' => true, 'detalhe' => 'O servidor aceitou a mensagem. Confira a caixa de entrada (e o spam) de '.$dados['para'].'.'];
        } catch (\Throwable $e) {
            $resultado = ['passou' => false, 'detalhe' => $this->explicar($e->getMessage())];
        }
        $c->forceFill(['testado_em' => now(), 'teste_hash' => $resultado['passou'] ? $c->impressao() : null])->save();

        return back()->with('teste_email', $resultado + ['em' => now()->toIso8601String()]);
    }

    public function ativar(Request $request)
    {
        $dados = $request->validate(['ativo' => ['required', 'boolean']]);
        $c = ConfigEmail::atual();
        abort_unless($c, 422, 'Salve a configuração antes.');
        if ($dados['ativo'] && ! $c->testeValido()) {
            return back()->withErrors(['ativo' => 'Mande um e-mail de teste com a configuração atual antes de ligar.']);
        }
        $c->forceFill(['ativo' => $dados['ativo'], 'atualizado_por' => $this->usuario()['login']])->save();
        $this->reiniciarFila();

        return back()->with('sucesso', $dados['ativo'] ? 'Os e-mails do AVA passam a sair por este servidor.' : 'Desligado: os e-mails voltam a seguir o .env do servidor.');
    }

    /** O worker guarda a configuração do e-mail em memória: depois de mudar, ele termina o envio atual e reinicia. */
    private function reiniciarFila(): void
    {
        Artisan::call('queue:restart');
    }

    /** O erro do servidor em português, sem a senha. */
    private function explicar(string $erro): string
    {
        $dica = match (true) {
            str_contains($erro, 'Connection could not be established'), str_contains($erro, 'Connection refused'), str_contains($erro, 'timed out') => 'Não foi possível falar com o servidor (nome, porta ou firewall). O SMTP da UFMA aceita só a rede dos servidores.',
            str_contains($erro, '535'), str_contains($erro, 'authenticat') => 'Usuário ou senha recusados pelo servidor.',
            str_contains($erro, 'certificate'), str_contains($erro, 'SSL'), str_contains($erro, 'TLS') => 'Falha na conexão segura (certificado ou tipo de segurança). Confira se a porta combina: 587 com STARTTLS, 465 com SSL.',
            str_contains($erro, '550'), str_contains($erro, '553'), str_contains($erro, 'relay') => 'O servidor recusou o remetente ou o destinatário (relay). Confira o endereço do remetente.',
            default => 'O servidor recusou o envio.',
        };

        return $dica.' Mensagem do servidor: '.mb_strimwidth($erro, 0, 300, '…');
    }
}
