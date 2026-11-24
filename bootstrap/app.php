<?php

use App\Modules\Complaints\Domain\ComplaintUnavailable;
use App\Modules\Identity\Presentation\EnsureActiveAccount;
use App\Modules\Identity\Presentation\RequireRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['active' => EnsureActiveAccount::class, 'role' => RequireRole::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureActiveAccount::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, RequireRole::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->role->home()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([ComplaintUnavailable::class]);
        $exceptions->report(function (QueryException $exception): void {
            Log::error('Operasi database gagal.', ['sqlstate' => $exception->getCode()]);
        })->stop();
        $exceptions->render(fn (ComplaintUnavailable $exception) => response()->view('errors.404', status: 404));
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() === 419 && ! $request->hasHeader('X-Livewire') && ! $request->expectsJson()) {
                return to_route('login')->with('notice', 'Sesi telah berakhir. Silakan masuk kembali.');
            }
        });
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson() || $request->hasHeader('X-Livewire'));
    })->create();
