<?php

use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Middleware\EnsureRole;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias middleware pembatas peran: ->middleware('role:admin')
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        // Otomatis logout ke landing page jika tidak ada interaksi >= 1 jam (prioritas sebelum auth)
        $middleware->web(append: [
            EnforceIdleTimeout::class,
        ]);
        $middleware->prependToPriorityList(Authenticate::class, EnforceIdleTimeout::class);

        // Jika sebelumnya login lalu sesi server kedaluwarsa, arahkan ke landing page tanpa notifikasi.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->cookie(EnforceIdleTimeout::AUTH_FLAG_COOKIE) === '1') {
                Cookie::queue(Cookie::forget(EnforceIdleTimeout::AUTH_FLAG_COOKIE));

                return route('home');
            }

            return route('login');
        });

        // Pengguna yang sudah login dan membuka halaman guest diarahkan ke dashboard.
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handleExpiredSession = function (Request $request) {
            if (Auth::check()) {
                Auth::logout();
            }

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $expiredCookie = Cookie::forget(EnforceIdleTimeout::AUTH_FLAG_COOKIE);

            if ($request->expectsJson()) {
                return response()->json(['redirect' => route('home')], 401)->withCookie($expiredCookie);
            }

            return redirect()->route('home')->withCookie($expiredCookie);
        };

        // Sesi/token CSRF berakhir (419): langsung logout ke landing page tanpa tampilan notifikasi sesi.
        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handleExpiredSession) {
            return $handleExpiredSession($request);
        });

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'Ukuran berkas yang diunggah terlalu besar. Pastikan masing-masing file PDF maksimal 2 MB.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            if ($request->headers->has('referer')) {
                return back()->with('error', $message);
            }

            return response()->view('errors.413', ['message' => $message], 413);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($handleExpiredSession) {
            if ($e->getStatusCode() === 419) {
                return $handleExpiredSession($request);
            }

            return null;
        });
    })->create();
