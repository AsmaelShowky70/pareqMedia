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
        $middleware->validateCsrfTokens(except: [
            'login',
            'admin',
            'logout',
            'inquiries',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة.'], 419);
            }

            return redirect()->route('login')->with('info', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.');
        });

        // Opening a POST-only URL directly (refresh after submit, bookmarks, old links) → friendly redirect instead of an error page
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e, $request) {
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect(auth()->check() ? route('dashboard') : route('home'));
            }
        });
    })->create();
