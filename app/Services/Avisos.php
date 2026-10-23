<?php

namespace App\Services;

use App\Jobs\EnviarAvisoPorEmail;
use App\Models\AvisoAva;
use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;

/**
 * Avisos para as pessoas: aparecem no sininho e, quando o SIGAA informa o e-mail, vão também por e-mail.
 * Destinatário: "m:<matrícula>" para o aluno, "l:<login>" para a equipe.
 */
class Avisos
{
    public function __construct(private SigaaGateway $sigaa) {}

    public function enviar(array $destinatarios, string $tipo, string $titulo, ?string $texto, ?string $url, ?string $turmaId = null, ?callable $chave = null, ?string $autor = null): int
    {
        $n = 0;
        foreach (array_unique($destinatarios) as $d) {
            $k = $chave ? $chave($d) : null;
            if ($k && AvisoAva::where('chave', $k)->exists()) {
                continue; // o mesmo aviso (ex.: prazo) não é mandado duas vezes
            }
            AvisoAva::create(['destinatario' => $d, 'tipo' => $tipo, 'autor_login' => $autor, 'titulo' => Destaque::limpar($titulo), 'texto' => Destaque::limpar($texto), 'url' => $url, 'turma_id' => $turmaId, 'chave' => $k]);
            $this->email($d, $titulo, $texto, $url);
            $n++;
        }

        return $n;
    }

    /** Equipe que deve ser avisada sobre um aluno: quem tem esse aluno no seu escopo e responde dúvidas. */
    public function equipeDoAluno(array $turma, string $matricula, string $permissao = 'forum_responder'): array
    {
        $escopo = app(Escopo::class);

        return collect($turma['docentes'])
            // Professor e mediação (com a permissão de responder no fórum): quem atende a fila de dúvidas.
            ->filter(fn ($d) => Permissoes::pode($d, $permissao) && in_array($d['papel'], ['regente', 'mediador'], true))
            ->filter(function ($d) use ($turma, $escopo, $matricula) {
                $alunos = $escopo->alunosDaEquipe($turma, $d);

                return $alunos === null || in_array($matricula, $alunos, true);
            })
            ->map(fn ($d) => 'l:'.$d['login'])
            ->values()
            ->all();
    }

    private function email(string $destinatario, string $titulo, ?string $texto, ?string $url): void
    {
        // O e-mail vem do cadastro (SIGAA/LDAP). Nos dados de exemplo não há e-mail: o aviso fica só no sininho.
        $usuario = str_starts_with($destinatario, 'l:') ? $this->sigaa->usuario(substr($destinatario, 2)) : null;
        $email = $usuario['email'] ?? null;
        if (! $email || ! config('ava.avisos_por_email')) {
            return;
        }
        // Na fila: com muitos destinatários, a requisição não espera o SMTP (EnviarAvisoPorEmail tenta 3 vezes).
        EnviarAvisoPorEmail::dispatch($email, '[AVA UFMA] '.Destaque::limpar($titulo), Destaque::limpar($texto ?? $titulo)."\n\n".url($url ?? '/'));
    }
}
