<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CursoConfig;
use App\Services\Ofertas;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Como o AVA funciona em cada curso: tipo de oferta, nomes dos papéis e critérios. */
class CursoController extends Controller
{
    public function edit(SigaaGateway $sigaa, Ofertas $ofertas, string $codigo): Response
    {
        $curso = $this->curso($sigaa, $codigo);

        return Inertia::render('Admin/Curso', [
            'curso' => $curso,
            'oferta' => $ofertas->doCurso($curso),
            'padroes' => ['presencial' => $ofertas->padrao('presencial'), 'ead' => $ofertas->padrao('ead')],
            // Não usar "turmas": é a lista do menu, compartilhada com todas as páginas.
            'turmas_sigaa' => array_map(fn ($t) => [
                'codigo' => $t['codigo'], 'nome' => $t['nome'], 'ch_total' => $t['ch_total'], 'ch_distancia' => $t['ch_distancia'],
            ], $sigaa->turmasDoCurso($codigo)),
        ]);
    }

    public function update(Request $request, SigaaGateway $sigaa, string $codigo)
    {
        $this->curso($sigaa, $codigo);

        $dados = $request->validate([
            'tipo_oferta' => ['required', 'in:presencial,ead'],
            'percentual_ead' => ['nullable', 'required_if:tipo_oferta,presencial', 'integer', 'min:0', 'max:100'],
            'polos' => ['boolean'],
            'grupos_atividade' => ['boolean'],
            'rotulos.regente' => ['required', 'string', 'max:40'],
            'rotulos.mediador' => ['required', 'string', 'max:40'],
            'rotulos.apoio_polo' => ['required', 'string', 'max:40'],
            'atencao_frequencia' => ['required', 'integer', 'min:50', 'max:100'],
            'atencao_atrasadas' => ['required', 'integer', 'min:1', 'max:20'],
            'prazo_resposta_horas' => ['required', 'integer', 'min:1', 'max:240'],
        ], [
            'percentual_ead.required_if' => 'Informe o limite de carga a distância previsto no PPC.',
            'rotulos.*.required' => 'Dê um nome a cada papel.',
        ]);

        CursoConfig::updateOrCreate(['curso_codigo' => $codigo], [
            ...$dados,
            // Limite de carga a distância só se aplica ao presencial.
            'percentual_ead' => $dados['tipo_oferta'] === 'presencial' ? $dados['percentual_ead'] : null,
            'polos' => $request->boolean('polos'),
            'grupos_atividade' => $request->boolean('grupos_atividade'),
            'atualizado_por' => $this->usuario()['login'],
        ]);

        return redirect()->route('admin.inicio')->with('sucesso', 'Configuração do curso salva.');
    }

    public function destroy(SigaaGateway $sigaa, string $codigo)
    {
        $this->curso($sigaa, $codigo);
        CursoConfig::where('curso_codigo', $codigo)->delete();

        return redirect()->route('admin.curso', $codigo)->with('sucesso', 'O curso voltou ao padrão do tipo de oferta.');
    }

    private function curso(SigaaGateway $sigaa, string $codigo): array
    {
        return collect($sigaa->cursos())->firstWhere('codigo', $codigo) ?? abort(404);
    }
}
