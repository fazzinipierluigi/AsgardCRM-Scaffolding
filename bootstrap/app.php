<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Not registered for Pest's `testing` env: feature tests hit
        // routes without going through the wizard first, and the
        // self-heal check in EnsureAppIsInstalled can't kick in on an
        // empty per-test RefreshDatabase schema.
        if (! app()->runningUnitTests()) {
            $middleware->appendToGroup('web', 'crm.installed');
            $middleware->appendToGroup('web', 'crm.up-to-date');
        }

        // The SAML Assertion Consumer Service receives its POST straight
        // from the IdP, which never had a CSRF token from this app —
        // a documented host contract (see fazzinipierluigi/asgardcrm's
        // routes/web.php), can't be registered from the package's own
        // service provider in Laravel 11+'s bootstrap style.
        $middleware->validateCsrfTokens(except: [
            'login/saml/*/acs',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
