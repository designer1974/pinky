<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn ($r) => route($r->is('compte*') ? 'client.connexion' : 'login'));
        $middleware->redirectUsersTo(fn ($r) => route($r->is('compte*') ? 'compte' : 'admin.tableau'));
        $middleware->web(append: [App\Http\Middleware\SessionValide::class]);
        $middleware->prependToPriorityList(Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, App\Http\Middleware\SessionValide::class);
        $middleware->validateCsrfTokens(except: ['paiement/cmi/*', 'paiement/youcan/*', 'paiement/*/retour']);
        $middleware->trustProxies(at: '127.0.0.1');
    })
    ->withExceptions(function (Exceptions $exceptions): void {})->create();
