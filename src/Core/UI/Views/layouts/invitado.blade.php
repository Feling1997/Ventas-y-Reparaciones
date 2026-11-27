{{-- Layout de invitado (sin sesión) con Tailwind y Livewire (UI-001). Sin AdminLTE ni JavaScript propio. --}}
<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', config('app.name', 'Sistema de Ventas'))</title>
    @vite('resources/css/app.css')
    @livewireStyles
</head>
<body class="flex min-h-full items-center justify-center p-4 font-sans text-slate-900 antialiased">
    <livewire:core::aviso-global />
    <main id="contenido" class="w-full max-w-md">
        <p class="mb-6 text-center text-xl font-bold text-marca-700">{{ config('app.name', 'Sistema de Ventas') }}</p>
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            @yield('contenido')
        </div>
    </main>
    @livewireScripts
</body>
</html>
