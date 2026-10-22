<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LinkApoio;
use App\Sigaa\Contracts\SigaaGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Links de apoio ao estudante exibidos no Início do aluno (IACG 1.12). */
class ApoioController extends Controller
{
    public function index(SigaaGateway $sigaa): Response
    {
        return Inertia::render('Admin/Apoio', [
            'links' => LinkApoio::orderBy('ordem')->get(),
            'cursos' => $sigaa->cursos(),
        ]);
    }

    public function store(Request $request, SigaaGateway $sigaa)
    {
        LinkApoio::create($this->validar($request, $sigaa) + ['ordem' => LinkApoio::max('ordem') + 1]);

        return back()->with('sucesso', 'Link incluído.');
    }

    public function update(Request $request, SigaaGateway $sigaa, LinkApoio $link)
    {
        $link->update($this->validar($request, $sigaa));

        return back()->with('sucesso', 'Link atualizado.');
    }

    public function destroy(LinkApoio $link)
    {
        $link->delete();

        return back()->with('sucesso', 'Link removido.');
    }

    private function validar(Request $request, SigaaGateway $sigaa): array
    {
        // "Mostrar para": todos, presencial, ead ou um curso. Grava só o campo que vale.
        $dados = $request->validate([
            'rotulo' => ['required', 'string', 'max:60'],
            'url' => ['required', 'url:https,http', 'max:500'],
            'icone' => ['required', 'string', 'starts_with:pi pi-', 'max:40'],
            'para' => ['required', 'in:todos,presencial,ead,curso'],
            'curso_codigo' => ['nullable', 'required_if:para,curso', 'in:'.implode(',', array_column($sigaa->cursos(), 'codigo'))],
        ], [
            'url.url' => 'Use um endereço completo, começando com https://',
            'curso_codigo.required_if' => 'Escolha o curso.',
        ]);

        return [
            'rotulo' => $dados['rotulo'],
            'url' => $dados['url'],
            'icone' => $dados['icone'],
            'curso_codigo' => $dados['para'] === 'curso' ? $dados['curso_codigo'] : null,
            'tipo_oferta' => in_array($dados['para'], ['presencial', 'ead'], true) ? $dados['para'] : null,
        ];
    }
}
