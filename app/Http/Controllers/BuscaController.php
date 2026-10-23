<?php

namespace App\Http\Controllers;

use App\Sigaa\Contracts\SigaaGateway;
use App\Sigaa\Destaque;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Busca do Início (proposta V3): unidades, aulas, materiais e atividades das turmas da pessoa, pelo título. */
class BuscaController extends Controller
{
    public function __invoke(Request $request, SigaaGateway $sigaa): Response
    {
        $q = trim((string) $request->query('q', ''));
        $termo = Str::lower(Str::ascii($q));
        $bate = fn (?string $texto) => $texto !== null && str_contains(Str::lower(Str::ascii(Destaque::limpar($texto))), $termo);
        $equipe = $this->usuario()['perfil'] !== 'discente';

        $resultados = [];
        if (mb_strlen($q) >= 2) {
            foreach ($this->turmasDoUsuario() as $t) {
                $turma = ['id' => $t['id'], 'codigo' => $t['codigo'], 'nome' => $t['nome']];
                $atividades = collect($sigaa->atividades($t['id']))->keyBy('id');
                foreach ($sigaa->topicos($t['id']) as $topico) {
                    $sala = "/disciplinas/{$t['id']}/aulas/{$topico['id']}";
                    if ($bate($topico['titulo']) || $bate($topico['descricao'] ?? null)) {
                        $resultados[] = ['tipo' => 'unidade', 'titulo' => $topico['titulo'], 'detalhe' => $topico['descricao'] ?? null, 'url' => $sala, 'turma' => $turma];
                    }
                    foreach ($topico['itens'] as $item) {
                        $a = $item['tipo'] === 'atividade' ? ($atividades[$item['atividade_id']] ?? null) : null;
                        $titulo = $a['titulo'] ?? $item['titulo'] ?? null;
                        if ($bate($titulo) || ($a && $bate($a['descricao']))) {
                            $resultados[] = ['tipo' => $a['tipo'] ?? $item['tipo'], 'titulo' => $titulo, 'detalhe' => $topico['titulo'], 'url' => "{$sala}?item={$item['id']}", 'turma' => $turma];
                        }
                    }
                }
            }
        }

        return Inertia::render('Busca', ['q' => $q, 'resultados' => array_slice($resultados, 0, 60), 'equipe' => $equipe]);
    }
}
