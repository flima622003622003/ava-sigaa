<?php

use App\Http\Controllers\Admin\AcaoController;
use App\Http\Controllers\Admin\ApoioController;
use App\Http\Controllers\Admin\CicloController;
use App\Http\Controllers\Admin\CursoController;
use App\Http\Controllers\Admin\EquipeController;
use App\Http\Controllers\Admin\PainelController;
use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\DisciplinaController;
use App\Http\Controllers\Docente\TurmaController;
use App\Http\Controllers\EntrarController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ParticipantesController;
use App\Http\Controllers\SalaDeAulaController;
use App\Http\Middleware\Administrador;
use App\Http\Middleware\Autenticado;
use Illuminate\Support\Facades\Route;

Route::get('/entrar', [EntrarController::class, 'create'])->name('entrar');
Route::post('/entrar', [EntrarController::class, 'store'])->middleware('throttle:10,1');
Route::post('/sair', [EntrarController::class, 'destroy'])->name('sair');

Route::middleware(Autenticado::class)->group(function () {
    Route::get('/', InicioController::class)->name('inicio');

    Route::get('/disciplinas/{turma}', [DisciplinaController::class, 'show'])->name('disciplina');
    Route::get('/disciplinas/{turma}/participantes', [ParticipantesController::class, 'show'])->name('participantes');
    Route::get('/disciplinas/{turma}/aulas/{topico}', [SalaDeAulaController::class, 'show'])->name('sala');
    Route::post('/disciplinas/{turma}/aulas/{topico}/forum', [ForumController::class, 'store'])->name('forum.store');
    Route::get('/disciplinas/{turma}/atividades/{atividade}/forum', [\App\Http\Controllers\ForumAvaliativoController::class, 'show'])->name('forum.avaliativo');
    Route::post('/disciplinas/{turma}/atividades/{atividade}/forum', [\App\Http\Controllers\ForumAvaliativoController::class, 'store'])->name('forum.avaliativo.store');

    Route::get('/turmas/{turma}', [TurmaController::class, 'show'])->name('docente.turma');
    Route::post('/turmas/{turma}/notas', [TurmaController::class, 'lancarNotas'])->name('docente.notas');
    Route::post('/turmas/{turma}/encontros/{atividade}/presenca', [TurmaController::class, 'registrarPresenca'])->name('docente.presenca');
    Route::post('/turmas/{turma}/equipe', [TurmaController::class, 'mensagem'])->name('docente.equipe');
    Route::post('/turmas/{turma}/restricoes', [TurmaController::class, 'salvarRestricao'])->name('docente.restricoes');
    Route::get('/turmas/{turma}/atividades/{atividade}', [TurmaController::class, 'atividade'])->name('docente.atividade');
    Route::post('/turmas/{turma}/mensagens', [TurmaController::class, 'mensagemAoGrupo'])->name('docente.mensagens');
    Route::post('/turmas/{turma}/conclusao', [TurmaController::class, 'salvarConclusao'])->name('docente.conclusao');
    Route::post('/turmas/{turma}/frequencia/pesos', [TurmaController::class, 'salvarPesos'])->name('docente.pesos');
    Route::post('/turmas/{turma}/frequencia/enviar', [TurmaController::class, 'enviarFrequencia'])->name('docente.frequencia');
    Route::delete('/turmas/{turma}/restricoes/{restricao}', [TurmaController::class, 'removerRestricao']);

    // Avisos (sininho): abrir marca como lido e leva ao destino.
    Route::get('/avisos/{aviso}', [\App\Http\Controllers\AvisoController::class, 'abrir'])->name('avisos.abrir');
    Route::post('/avisos/lidos', [\App\Http\Controllers\AvisoController::class, 'marcarTodos'])->name('avisos.lidos');

    Route::get('/avaliacoes/{ciclo}', [AvaliacaoController::class, 'show'])->name('avaliacao');
    Route::post('/avaliacoes/{ciclo}', [AvaliacaoController::class, 'store'])->middleware('throttle:10,1');

    // Administração do AVA: configuração por curso e avaliação periódica.
    Route::middleware(Administrador::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', PainelController::class)->name('inicio');

        Route::get('/cursos/{codigo}', [CursoController::class, 'edit'])->name('curso');
        Route::put('/cursos/{codigo}', [CursoController::class, 'update']);
        Route::delete('/cursos/{codigo}', [CursoController::class, 'destroy']);

        Route::get('/equipe', [EquipeController::class, 'index'])->name('equipe');
        Route::post('/equipe', [EquipeController::class, 'store']);
        Route::delete('/equipe/{vinculo}', [EquipeController::class, 'destroy']);

        Route::get('/subgrupos', [\App\Http\Controllers\Admin\SubgrupoController::class, 'index'])->name('subgrupos');
        Route::post('/subgrupos', [\App\Http\Controllers\Admin\SubgrupoController::class, 'store']);
        Route::put('/subgrupos/{subgrupo}', [\App\Http\Controllers\Admin\SubgrupoController::class, 'update']);
        Route::delete('/subgrupos/{subgrupo}', [\App\Http\Controllers\Admin\SubgrupoController::class, 'destroy']);

        Route::get('/apoio', [ApoioController::class, 'index'])->name('apoio');
        Route::post('/apoio', [ApoioController::class, 'store']);
        Route::put('/apoio/{link}', [ApoioController::class, 'update']);
        Route::delete('/apoio/{link}', [ApoioController::class, 'destroy']);

        Route::get('/avaliacoes', [CicloController::class, 'index'])->name('avaliacoes');
        Route::get('/avaliacoes/nova', [CicloController::class, 'create'])->name('avaliacoes.nova');
        Route::post('/avaliacoes', [CicloController::class, 'store']);
        Route::get('/avaliacoes/{ciclo}', [CicloController::class, 'show'])->name('ciclo');
        Route::put('/avaliacoes/{ciclo}', [CicloController::class, 'update']);

        Route::post('/avaliacoes/{ciclo}/acoes', [AcaoController::class, 'store']);
        Route::put('/acoes/{acao}', [AcaoController::class, 'update']);
        Route::delete('/acoes/{acao}', [AcaoController::class, 'destroy']);
    });
});
