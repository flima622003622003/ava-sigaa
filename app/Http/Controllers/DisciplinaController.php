<?php

namespace App\Http\Controllers;

use App\Services\Acompanhamento;
use App\Services\Liberacao;
use App\Services\Participantes;
use App\Sigaa\Contracts\SigaaGateway;
use App\Support\UltimaAula;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DisciplinaController extends Controller
{
    /** Valores de ?aba= em uso e os antigos, de links já enviados. Sem aba (ou "aulas"), a disciplina abre na Sala de Aula. */
    private const ABAS = ['notas' => 'notas', 'sobre' => 'sobre', 'plano' => 'sobre', 'participantes' => 'sobre'];

    public function show(Request $request, SigaaGateway $sigaa, Acompanhamento $acomp, Participantes $participantes, Liberacao $liberacao, string $turmaId): Response|RedirectResponse
    {
        $turma = $this->turmaDoUsuario($turmaId);

        if ($this->usuario()['perfil'] !== 'discente') {
            return redirect()->route('docente.turma', $turmaId);
        }

        $matricula = $this->usuario()['matricula'];
        // Regras de liberação do AVA (o SIGAA não tem): unidade ou atividade travada até cumprir a condição.
        $bloqueios = $liberacao->doAluno($turmaId, $matricula);
        $atividades = $acomp->atividadesComSituacao($turmaId, $matricula);
        $topicos = $sigaa->topicos($turmaId);
        UltimaAula::guardarTurma($matricula, $turmaId);

        $aba = self::ABAS[$request->query('aba')] ?? null;
        $aula = $topicos ? "/disciplinas/{$turmaId}/aulas/".$this->aulaAtual($turmaId, $matricula, $topicos, $atividades, $bloqueios, $acomp) : null;
        if ($aba === null && $aula) {
            $request->session()->reflash(); // o aviso de quem mandou para cá aparece na Sala

            return redirect()->to($aula);
        }

        return Inertia::render('Disciplina/Show', [
            'turma' => $turma,
            'aba' => $aba ?? 'sobre',
            'aula' => $aula, // a aula em que o aluno parou
            'resumo' => $acomp->resumoAluno($turma, $matricula),
            'atividades' => $atividades,
            'avaliacoes' => $sigaa->avaliacoes($turmaId, $matricula),
            // Nota de cada atividade que vale nota, como está no SIGAA (a automática do questionário e a lançada pela equipe).
            'notas_atividades' => $aba === 'notas' ? collect($atividades)->filter(fn ($a) => $a['avaliacao'] && $a['tipo'] !== 'encontro' && $a['situacao'] !== 'nao_aberta')
                ->map(fn ($a) => ['id' => $a['id'], 'titulo' => $a['titulo'], 'topico_id' => $a['topico_id'], 'avaliacao' => $a['avaliacao'],
                    'nota' => app(\App\Services\Conclusao::class)->enviosDe($turmaId, $a['id'])[$matricula]['nota'] ?? null])->values()->all() : [],
            'frequencia' => $sigaa->frequencia($turmaId, $matricula),
            'participantes' => $participantes->daTurma($turma, $this->usuario()),
            'frequencia_ead' => $turma['oferta']['tipo_oferta'] === 'ead' ? app(\App\Services\Frequencia::class)->doAluno($turmaId, $matricula) : null,
        ]);
    }

    /** Onde o aluno parou nesta sessão; senão a unidade em andamento, a que ficou com pendência ou a última aberta. */
    private function aulaAtual(string $turmaId, string $matricula, array $topicos, array $atividades, array $bloqueios, Acompanhamento $acomp): string
    {
        $ultima = UltimaAula::daTurma($matricula, $turmaId);
        if ($ultima && in_array($ultima['topico'], array_column($topicos, 'id'), true)) {
            return $ultima['topico'].($ultima['item'] ? '?item='.urlencode($ultima['item']) : '');
        }

        $abertas = collect($topicos)
            ->reject(fn ($t) => isset($bloqueios['topico:'.$t['id']]['motivo']))
            ->map(fn ($t) => ['id' => $t['id'], 'status' => $acomp->statusTopico($t, $atividades)['status']]);

        return ($abertas->firstWhere('status', 'em_andamento')
            ?? $abertas->firstWhere('status', 'pendencias')
            ?? $abertas->where('status', '!=', 'nao_aberta')->last()
            ?? $topicos[0])['id'];
    }
}
