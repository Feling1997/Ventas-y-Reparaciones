<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Core\UI\Http\Middleware\VerificarSistemaInstalado;
use Ventas\Core\UI\Http\Middleware\ComprimirRespuesta;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ARQ-010: «sistema no instalado» (404) se revisa antes que la sesión y los permisos,
        // aunque las rutas agrupen los middleware en otro orden.
        $middleware->appendToPriorityList(SubstituteBindings::class, VerificarAutenticacionSistema::class);
        $middleware->appendToPriorityList(SubstituteBindings::class, VerificarSistemaInstalado::class);
        // Sistema liviano: páginas y respuestas de Livewire comprimidas (pedido del 2026-12-01).
        $middleware->web(append: [ComprimirRespuesta::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
