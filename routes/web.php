<?php

use App\Http\Controllers\DisciplinaController;
use App\Http\Controllers\Docente\TurmaController;
use App\Http\Controllers\EntrarController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\SalaDeAulaController;
use App\Http\Middleware\Autenticado;
use Illuminate\Support\Facades\Route;

Route::get('/entrar', [EntrarController::class, 'create'])->name('entrar');
Route::post('/entrar', [EntrarController::class, 'store'])->middleware('throttle:10,1');
Route::post('/sair', [EntrarController::class, 'destroy'])->name('sair');

Route::middleware(Autenticado::class)->group(function () {
    Route::get('/', InicioController::class)->name('inicio');

    Route::get('/disciplinas/{turma}', [DisciplinaController::class, 'show'])->name('disciplina');
    Route::get('/disciplinas/{turma}/aulas/{topico}', [SalaDeAulaController::class, 'show'])->name('sala');
    Route::post('/disciplinas/{turma}/aulas/{topico}/forum', [ForumController::class, 'store'])->name('forum.store');

    Route::get('/turmas/{turma}', [TurmaController::class, 'show'])->name('docente.turma');
    Route::post('/turmas/{turma}/notas', [TurmaController::class, 'lancarNota'])->name('docente.notas');
});
