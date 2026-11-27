{{--
    Layout base autenticado con Tailwind y Livewire (UI-001, DEC-2026-11-26-01 y DEC-2026-11-26-04).
    Sin AdminLTE, sin Bootstrap y sin JavaScript propio. En pantallas chicas el menú lateral se abre
    con el atributo HTML popover (no requiere JavaScript). Los datos los prepara ComposicionLayout.
--}}
<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', $title ?? config('app.name', 'Sistema de Ventas'))</title>
    @vite('resources/css/app.css')
    @livewireStyles
</head>
<body class="h-full font-sans text-slate-900 antialiased">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Saltar al contenido</a>
<div class="min-h-full lg:flex">
    <aside id="menu-lateral" popover="auto" aria-label="Menú {{ $navegacion['nombre'] }}"
        class="fixed inset-y-0 left-0 right-auto m-0 hidden h-dvh w-72 max-w-[85vw] flex-col overflow-y-auto border-0 bg-slate-900 p-0 text-slate-100 shadow-xl open:flex backdrop:bg-slate-900/50 lg:sticky lg:inset-auto lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:shadow-none">
        <div class="flex h-14 items-center justify-between gap-2 border-b border-white/10 px-4">
            <a href="{{ route('inicio.index') }}" class="text-base font-bold text-white">{{ $navegacion['nombre'] }}</a>
            <button type="button" popovertarget="menu-lateral" popovertargetaction="hide" class="rounded-md p-1 text-slate-300 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Cerrar menú">
                <x-ui.icono nombre="cerrar" class="size-5" />
            </button>
        </div>
        <nav class="flex-1 space-y-1 p-3 text-sm">
            <a href="{{ route('inicio.index') }}" @class([
                'flex items-center gap-2 rounded-lg px-3 py-2 font-medium',
                'bg-marca-600 text-white' => request()->routeIs('inicio.index'),
                'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('inicio.index'),
            ]) @if (request()->routeIs('inicio.index')) aria-current="page" @endif>
                <x-ui.icono nombre="inicio" class="size-4" /> Inicio
            </a>
            @foreach ($navegacion['secciones'] as $seccion)
                <details class="group" @if ($seccion['activa']) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-3 py-2 font-medium text-slate-200 hover:bg-white/10 hover:text-white [&::-webkit-details-marker]:hidden">
                        {{ $seccion['label'] }}
                        <x-ui.icono nombre="chevron" class="size-4 transition group-open:rotate-90" />
                    </summary>
                    <div class="mt-1 space-y-1 pl-3">
                        @foreach ($seccion['grupos'] as $grupo)
                            @if ($grupo['label'])
                                <p class="px-3 pt-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $grupo['label'] }}</p>
                            @endif
                            @foreach ($grupo['acciones'] as $accion)
                                <a href="{{ $accion['url'] }}" @class([
                                    'block rounded-lg px-3 py-1.5',
                                    'bg-marca-600 text-white' => $accion['activa'],
                                    'text-slate-300 hover:bg-white/10 hover:text-white' => ! $accion['activa'],
                                ]) @if ($accion['activa']) aria-current="page" @endif @if ($accion['spa']) wire:navigate @endif>{{ $accion['label'] }}</a>
                            @endforeach
                        @endforeach
                    </div>
                </details>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-4">
            <button type="button" popovertarget="menu-lateral" class="rounded-md p-1.5 text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50 lg:hidden" aria-label="Abrir menú">
                <x-ui.icono nombre="menu" class="size-5" />
            </button>
            <h1 class="min-w-0 truncate text-base font-semibold text-slate-900">@yield('titulo', $title ?? $navegacion['nombre'])</h1>
            <div class="ms-auto flex items-center gap-2">
                <nav aria-label="Selector de sistema" class="hidden gap-1 rounded-lg bg-slate-100 p-1 text-sm sm:flex">
                    @if ($puedeVerVentas)
                        <a href="{{ url('/ventas/nueva') }}" @class([
                            'rounded-md px-3 py-1 font-medium',
                            'bg-white text-marca-700 shadow-sm' => $sistemaActivo === 'ventas',
                            'text-slate-600 hover:text-slate-900' => $sistemaActivo !== 'ventas',
                        ]) @if ($sistemaActivo === 'ventas') aria-current="true" @endif>Ventas</a>
                    @endif
                    @if ($puedeVerReparaciones)
                        <a href="{{ url('/reparaciones') }}" @class([
                            'rounded-md px-3 py-1 font-medium',
                            'bg-white text-marca-700 shadow-sm' => $sistemaActivo === 'reparaciones',
                            'text-slate-600 hover:text-slate-900' => $sistemaActivo !== 'reparaciones',
                        ]) @if ($sistemaActivo === 'reparaciones') aria-current="true" @endif>Reparaciones</a>
                    @endif
                </nav>
                @if ($usuarioNombre !== '')
                    <span class="hidden text-sm text-slate-600 md:inline">{{ $usuarioNombre }}</span>
                @endif
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.boton tipo="submit" variante="secundario">
                        <x-ui.icono nombre="salir" class="size-4" /> Salir
                    </x-ui.boton>
                </form>
            </div>
        </header>
        <livewire:core::aviso-global />
        <main id="contenido" class="flex-1 p-4 lg:p-6">
            @yield('contenido')
        </main>
    </div>
</div>
@livewireScripts
</body>
</html>
