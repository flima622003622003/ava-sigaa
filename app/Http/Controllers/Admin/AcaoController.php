<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcaoMelhoria;
use App\Models\CicloAvaliacao;
use Illuminate\Http\Request;

/** Ações de melhoria que nascem dos resultados da avaliação (o "resultam em ações" do conceito 5). */
class AcaoController extends Controller
{
    public function store(Request $request, CicloAvaliacao $ciclo)
    {
        $ciclo->acoes()->create($this->validar($request) + ['criado_por' => $this->usuario()['login']]);

        return back()->with('sucesso', 'Ação de melhoria registrada.');
    }

    public function update(Request $request, AcaoMelhoria $acao)
    {
        $acao->update($this->validar($request));

        return back()->with('sucesso', 'Ação de melhoria atualizada.');
    }

    public function destroy(AcaoMelhoria $acao)
    {
        $acao->delete();

        return back()->with('sucesso', 'Ação de melhoria removida.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'indicador' => ['required', 'in:'.implode(',', array_keys(config('ava.indicadores')))],
            'constatacao' => ['required', 'string', 'max:2000'],
            'acao' => ['required', 'string', 'max:2000'],
            'responsavel' => ['required', 'string', 'max:120'],
            'prazo' => ['nullable', 'date'],
            'status' => ['required', 'in:planejada,em_andamento,concluida'],
            'resultado' => ['nullable', 'required_if:status,concluida', 'string', 'max:2000'],
        ], [
            'constatacao.required' => 'Descreva o que a avaliação mostrou.',
            'acao.required' => 'Descreva o que será feito.',
            'resultado.required_if' => 'Para concluir, registre o resultado da ação.',
        ]);
    }
}
