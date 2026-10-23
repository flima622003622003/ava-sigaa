<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EquipeVinculo;
use App\Models\Papel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Papéis e permissões (como "Definir papéis" no Moodle). Aluno e professor vêm do SIGAA e aparecem só para
 * leitura; os outros papéis (mediação, tutoria, coordenações, apoio) são definidos aqui.
 */
class PapelController extends Controller
{
    public function index(): Response
    {
        $usados = EquipeVinculo::selectRaw('cargo, count(*) as n')->groupBy('cargo')->pluck('n', 'cargo');

        return Inertia::render('Admin/Papeis', [
            'papeis' => Papel::orderBy('ordem')->get()->map(fn ($p) => $p->toArray() + ['vinculos' => $usados[$p->chave] ?? 0]),
            'permissoes' => config('ava.permissoes'),
            'escopos' => config('ava.escopos'),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $this->validar($request);
        $chave = Str::of($dados['nome'])->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(36, '')->toString();
        if ($chave === '' || in_array($chave, ['regente', 'discente'], true) || Papel::where('chave', $chave)->exists()) {
            $chave .= '_'.Str::lower(Str::random(4));
        }
        $papel = Papel::create($dados + ['chave' => $chave, 'ordem' => (int) Papel::max('ordem') + 1, 'atualizado_por' => $this->usuario()['login']]);

        return back()->with('sucesso', "Papel \"{$papel->nome}\" criado.")->with('papel_novo', $papel->chave);
    }

    public function update(Request $request, Papel $papel)
    {
        $papel->update($this->validar($request) + ['atualizado_por' => $this->usuario()['login']]);

        return back()->with('sucesso', "Papel \"{$papel->nome}\" salvo. Vale a partir da próxima página que cada pessoa abrir.");
    }

    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:80'],
            'descricao' => ['nullable', 'string', 'max:300'],
            'escopo' => ['required', Rule::in(array_keys(config('ava.escopos')))],
            'aparece_para_aluno' => ['boolean'],
            'ativo' => ['boolean'],
            'permissoes' => ['present', 'array'],
            'permissoes.*' => [Rule::in(array_keys(config('ava.permissoes')))],
        ], ['nome.required' => 'Dê um nome ao papel.']);
        $dados['permissoes'] = array_values(array_unique($dados['permissoes']));

        return $dados;
    }
}
