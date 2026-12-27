<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // visitors sign in with Google, admins with a password
        $middleware->redirectGuestsTo(fn (Request $request) => route(config('services.google.client_id') && $request->is('builds/*', 'account') ? 'sign-in' : 'login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()?->password === null ? 'builds.mine' : 'dashboard'));

        // on the server requests come through Caddy, which tells the visitor's address and that it is https
        $middleware->trustProxies(at: 'PRIVATE_SUBNETS');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
