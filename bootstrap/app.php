<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__ . '/../routes/web.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['ops.admin' => \App\Http\Middleware\OpsAdmin::class]);
        $middleware->web(prepend: [\App\Http\Middleware\StagingLock::class]);
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);
        $middleware->validateCsrfTokens(except: ['api/teams/*', 'deploy/finish']);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
