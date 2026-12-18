<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->web(prepend: [\App\Http\Middleware\ForcerHttps::class], append: [\App\Http\Middleware\EntetesSecurite::class]);
        $middleware->alias([
            'compte' => \App\Http\Middleware\CompteValide::class,
            'mdp' => \App\Http\Middleware\MotDePasseAChanger::class,
            'admin' => \App\Http\Middleware\Admin::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('accueil'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
