<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\TeamApiController;
use Illuminate\Support\Facades\Route;

// Machine doors (each checks its own secret)
Route::post('/deploy/finish', [DeployController::class, 'finish'])->middleware('throttle:deploy');
Route::prefix('api/teams')->middleware('throttle:teamapi')->controller(TeamApiController::class)->group(function () {
    Route::get('/brain', 'brain');
    Route::get('/items', 'items');
    Route::post('/items', 'saveItems');
    Route::post('/notes/{kind}', 'addNotes')->where('kind', 'learnings|suggestions');
    Route::post('/review', 'review');
    Route::post('/runs', 'logRun');
    Route::get('/runs', 'runs');
    Route::get('/seo/fields', 'seoFields');
    Route::post('/factories/sync', 'syncFactories');
});
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});

Route::middleware(['auth', 'ops.admin'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::post('/password', [AuthController::class, 'updatePassword'])->middleware('throttle:login')->name('password.update');
    Route::get('/two-factor', [AuthController::class, 'setup'])->name('2fa.setup');
    Route::post('/two-factor', [AuthController::class, 'confirm'])->middleware('throttle:twofactor')->name('2fa.confirm');
    Route::get('/two-factor/check', [AuthController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/two-factor/check', [AuthController::class, 'verify'])->middleware('throttle:twofactor')->name('2fa.challenge.verify');

    Route::controller(DashboardController::class)->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/work', 'items')->name('items');
        Route::get('/work/{item}', 'show')->name('item');
        Route::post('/work/{item}', 'decide')->name('decide');
        Route::post('/work/{item}/blog', 'toBlog')->name('toblog');
        Route::post('/work/{item}/website', 'toWebsite')->name('towebsite');
        Route::post('/work/{item}/seo-undo', 'seoUndo')->name('seoundo');
        Route::get('/brain', 'brain')->name('brain');
        Route::post('/brain', 'saveNote')->name('note.store');
        Route::post('/brain/{note}', 'saveNote')->name('note.update');
        Route::delete('/brain/{note}', 'deleteNote')->name('note.delete');
        Route::get('/log', 'runs')->name('runs');
    });
});
