<?php

namespace App\Console\Commands;

use App\Services\Acompanhamento;
use App\Services\Avisos;
use App\Services\Liberacao;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/** Avisa o aluno das atividades que vencem nas próximas 48 horas e ainda não foram entregues. Roda uma vez por dia. */
class AvisarPrazos extends Command
{
    protected $signature = 'ava:avisar-prazos {--horas=48 : Janela antes do prazo}';

    protected $description = 'Avisa os alunos (sininho e e-mail) das atividades que vencem em breve';

    public function handle(SigaaGateway $sigaa, Acompanhamento $acomp, Avisos $avisos, Liberacao $liberacao): int
    {
        $limite = now()->addHours((int) $this->option('horas'));
        $total = 0;

        foreach ($sigaa->cursos() as $curso) {
            foreach ($sigaa->turmasDoCurso($curso['codigo']) as $turma) {
                foreach ($sigaa->participantes($turma['id']) as $aluno) {
                    $bloqueios = $liberacao->doAluno($turma['id'], $aluno['matricula']);
                    foreach ($acomp->atividadesComSituacao($turma['id'], $aluno['matricula']) as $a) {
                        $prazo = Carbon::parse($a['prazo']);
                        $bloqueada = ($bloqueios['atividade:'.$a['id']]['liberado'] ?? true) === false;
                        if ($a['situacao'] !== 'pendente' || $bloqueada || $prazo->isPast() || $prazo->gt($limite)) {
                            continue;
                        }
                        $total += $avisos->enviar(
                            ['m:'.$aluno['matricula']],
                            'prazo',
                            'Prazo chegando: '.$a['titulo'],
                            $turma['codigo'].' · até '.$prazo->timezone('America/Sao_Paulo')->format('d/m \à\s H\hi'),
                            "/disciplinas/{$turma['id']}/aulas/{$a['topico_id']}?atividade={$a['id']}",
                            $turma['id'],
                            fn ($d) => "prazo:{$turma['id']}:{$a['id']}:{$d}",
                        );
                    }
                }
            }
        }

        $this->info("{$total} avisos de prazo enviados.");

        return self::SUCCESS;
    }
}
