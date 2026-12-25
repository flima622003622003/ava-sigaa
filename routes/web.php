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

    // Menu da proposta V3.
    Route::get('/agenda', [\App\Http\Controllers\GeralController::class, 'agenda'])->name('agenda');
    Route::get('/notas', [\App\Http\Controllers\GeralController::class, 'notas'])->name('notas');
    Route::get('/avisos', [\App\Http\Controllers\GeralController::class, 'avisos'])->name('avisos');
    Route::get('/apoio', [\App\Http\Controllers\GeralController::class, 'apoio'])->name('apoio');
    Route::get('/busca', \App\Http\Controllers\BuscaController::class)->name('busca');
    Route::get('/correcoes', [\App\Http\Controllers\GeralController::class, 'correcoes'])->name('correcoes');
    Route::get('/duvidas', [\App\Http\Controllers\GeralController::class, 'duvidas'])->name('duvidas');

    Route::get('/sala', [SalaDeAulaController::class, 'entrar'])->name('sala.entrar');
    Route::get('/disciplinas/{turma}', [DisciplinaController::class, 'show'])->name('disciplina');
    Route::get('/disciplinas/{turma}/participantes', [ParticipantesController::class, 'show'])->name('participantes');
    Route::get('/disciplinas/{turma}/aulas/{topico}', [SalaDeAulaController::class, 'show'])->name('sala');
    Route::post('/disciplinas/{turma}/itens/{item}/feito', [SalaDeAulaController::class, 'feito'])->middleware('envio.unico')->name('sala.feito');
    // Tudo o que o aluno faz acontece no AVA: material, entrega de tarefa e questionário.
    Route::get('/disciplinas/{turma}/aulas/{topico}/itens/{item}/arquivo', [\App\Http\Controllers\EntregaController::class, 'material'])->name('material');
    Route::post('/disciplinas/{turma}/atividades/{atividade}/entrega', [\App\Http\Controllers\EntregaController::class, 'store'])->middleware(['envio.unico', 'throttle:escrita'])->name('entrega.store');
    Route::get('/disciplinas/{turma}/atividades/{atividade}/entregas/{matricula}/arquivo', [\App\Http\Controllers\EntregaController::class, 'arquivo'])->name('entrega.arquivo');
    Route::post('/disciplinas/{turma}/aulas/{topico}/forum', [ForumController::class, 'store'])->middleware(['envio.unico', 'throttle:escrita'])->name('forum.store');
    Route::get('/disciplinas/{turma}/atividades/{atividade}/forum', [\App\Http\Controllers\ForumAvaliativoController::class, 'show'])->name('forum.avaliativo');
    Route::post('/disciplinas/{turma}/atividades/{atividade}/forum', [\App\Http\Controllers\ForumAvaliativoController::class, 'store'])->middleware(['envio.unico', 'throttle:escrita'])->name('forum.avaliativo.store');

    Route::get('/turmas/{turma}', [TurmaController::class, 'show'])->name('docente.turma');
    // "Ver como" (suporte): a administração vê como qualquer pessoa; um papel com a permissão, como os alunos do seu escopo.
    Route::post('/turmas/{turma}/ver-como-aluno', [\App\Http\Controllers\VerComoAlunoController::class, 'entrar'])->name('ver-como-aluno');
    Route::get('/admin/ver-como', [\App\Http\Controllers\VerComoAlunoController::class, 'index'])->name('admin.ver-como');
    Route::post('/admin/ver-como', [\App\Http\Controllers\VerComoAlunoController::class, 'entrarAdmin'])->name('ver-como.admin');
    Route::post('/ver-como/sair', [\App\Http\Controllers\VerComoAlunoController::class, 'sair'])->name('ver-como.sair');
    Route::post('/turmas/{turma}/notas', [TurmaController::class, 'lancarNotas'])->middleware('envio.unico')->name('docente.notas');
    Route::post('/turmas/{turma}/encontros/{atividade}/presenca', [TurmaController::class, 'registrarPresenca'])->middleware('envio.unico')->name('docente.presenca');
    Route::post('/turmas/{turma}/equipe', [TurmaController::class, 'mensagem'])->middleware(['envio.unico', 'throttle:escrita'])->name('docente.equipe');
    Route::post('/turmas/{turma}/restricoes', [TurmaController::class, 'salvarRestricao'])->name('docente.restricoes');
    Route::get('/turmas/{turma}/atividades/{atividade}', [TurmaController::class, 'atividade'])->name('docente.atividade');
    Route::post('/turmas/{turma}/atividades/{atividade}/notas', [TurmaController::class, 'lancarNotasDaAtividade'])->middleware('envio.unico')->name('docente.atividade.notas');
    Route::post('/turmas/{turma}/mensagens', [TurmaController::class, 'mensagemAoGrupo'])->middleware(['envio.unico', 'throttle:mensagens'])->name('docente.mensagens');
    Route::post('/turmas/{turma}/conclusao', [TurmaController::class, 'salvarConclusao'])->name('docente.conclusao');
    Route::post('/turmas/{turma}/frequencia/pesos', [TurmaController::class, 'salvarPesos'])->name('docente.pesos');
    Route::post('/turmas/{turma}/frequencia/enviar', [TurmaController::class, 'enviarFrequencia'])->middleware('envio.unico')->name('docente.frequencia');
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

        Route::get('/papeis', [\App\Http\Controllers\Admin\PapelController::class, 'index'])->name('papeis');
        Route::post('/papeis', [\App\Http\Controllers\Admin\PapelController::class, 'store']);
        Route::put('/papeis/{papel}', [\App\Http\Controllers\Admin\PapelController::class, 'update']);

        Route::get('/subgrupos', [\App\Http\Controllers\Admin\SubgrupoController::class, 'index'])->name('subgrupos');
        Route::post('/subgrupos', [\App\Http\Controllers\Admin\SubgrupoController::class, 'store']);
        Route::put('/subgrupos/{subgrupo}', [\App\Http\Controllers\Admin\SubgrupoController::class, 'update']);
        Route::delete('/subgrupos/{subgrupo}', [\App\Http\Controllers\Admin\SubgrupoController::class, 'destroy']);

        Route::get('/ldap', [\App\Http\Controllers\Admin\LdapController::class, 'edit'])->name('ldap');
        Route::put('/ldap', [\App\Http\Controllers\Admin\LdapController::class, 'update']);
        Route::post('/ldap/testar', [\App\Http\Controllers\Admin\LdapController::class, 'testar'])->middleware('throttle:10,1');
        Route::post('/ldap/ativar', [\App\Http\Controllers\Admin\LdapController::class, 'ativar']);

        Route::get('/email', [\App\Http\Controllers\Admin\EmailController::class, 'edit'])->name('email');
        Route::put('/email', [\App\Http\Controllers\Admin\EmailController::class, 'update']);
        Route::post('/email/testar', [\App\Http\Controllers\Admin\EmailController::class, 'testar'])->middleware('throttle:5,1');
        Route::post('/email/ativar', [\App\Http\Controllers\Admin\EmailController::class, 'ativar']);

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
