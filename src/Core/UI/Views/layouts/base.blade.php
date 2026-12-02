{{--
    Layout base autenticado con Tailwind y Livewire (UI-001, DEC-2026-11-26-01 y DEC-2026-11-26-04).
    Sin AdminLTE, sin Bootstrap y sin archivos JavaScript propios (solo atributos de Alpine para el foco, DEC-2026-11-30-01).
    Modo oscuro (UI-040, DEC-2026-12-01-03): clase "dark" en <html> según el usuario; el menú lateral (.tema-fijo) no cambia.
    El selector Ventas/Reparaciones siempre lleva al Inicio de cada sistema. En pantallas chicas el menú lateral se abre
    con el atributo HTML popover (no requiere JavaScript). Los datos los prepara ComposicionLayout.
--}}
<!DOCTYPE html>
<html lang="es" @class(['h-full bg-slate-50', 'dark' => $temaOscuro ?? false])>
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
        class="tema-fijo fixed inset-y-0 left-0 right-auto m-0 hidden h-dvh w-72 max-w-[85vw] flex-col overflow-y-auto border-0 bg-slate-900 p-0 text-slate-100 shadow-xl open:flex backdrop:bg-slate-900/50 lg:sticky lg:inset-auto lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:shadow-none">
        <div class="flex h-14 items-center justify-between gap-2 border-b border-white/10 px-4">
            <a href="{{ $inicioUrl }}" wire:navigate class="text-base font-bold text-white">{{ $navegacion['nombre'] }}</a>
            <button type="button" popovertarget="menu-lateral" popovertargetaction="hide" class="rounded-md p-1 text-slate-300 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Cerrar menú">
                <x-ui.icono nombre="cerrar" class="size-5" />
            </button>
        </div>
        <nav class="flex-1 space-y-1 p-3 text-sm">
            <a href="{{ $inicioUrl }}" @class([
                'flex items-center gap-2 rounded-lg px-3 py-2 font-medium',
                'bg-marca-600 text-white' => $inicioActivo,
                'text-slate-200 hover:bg-white/10 hover:text-white' => ! $inicioActivo,
            ]) @if ($inicioActivo) aria-current="page" @endif wire:navigate>
                <x-ui.icono nombre="inicio" class="size-4" /> Inicio
            </a>
            @foreach ($navegacion['secciones'] as $seccion)
                <details class="group" @if ($seccion['activa']) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-3 py-2 font-medium text-slate-200 hover:bg-white/10 hover:text-white [&::-webkit-details-marker]:hidden">
                        <span class="flex items-center gap-2">{{ $seccion['label'] }}
                            @if (($seccion['contador'] ?? 0) > 0)<span class="inline-flex min-w-5 items-center justify-center rounded-full bg-peligro-600 px-1.5 text-xs font-semibold leading-5 text-white group-open:hidden" aria-label="{{ $seccion['contador'] }} sin leer">{{ $seccion['contador'] }}</span>@endif
                        </span>
                        <x-ui.icono nombre="chevron" class="size-4 transition group-open:rotate-90" />
                    </summary>
                    <div class="mt-1 space-y-1 pl-3">
                        @foreach ($seccion['grupos'] as $grupo)
                            @if ($grupo['label'])
                                <p class="px-3 pt-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $grupo['label'] }}</p>
                            @endif
                            @foreach ($grupo['acciones'] as $accion)
                                <a href="{{ $accion['url'] }}" @class([
                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-1.5',
                                    'bg-marca-600 text-white' => $accion['activa'],
                                    'text-slate-300 hover:bg-white/10 hover:text-white' => ! $accion['activa'],
                                ]) @if ($accion['activa']) aria-current="page" @endif @if ($accion['spa']) wire:navigate @endif><span class="min-w-0 truncate">{{ $accion['label'] }}</span>@if (($accion['contador'] ?? 0) > 0)<span class="inline-flex min-w-5 items-center justify-center rounded-full bg-peligro-600 px-1.5 text-xs font-semibold leading-5 text-white" aria-label="{{ $accion['contador'] }} sin leer">{{ $accion['contador'] }}</span>@endif</a>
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
            {{-- UI-037: las pantallas con tituloPropio ponen su título con x-ui.titulo-pantalla (cambia al abrir y cerrar un alta); las demás muestran el general. --}}
            <h1 class="min-w-0 truncate text-base font-semibold text-slate-900"><span id="titulo-pantalla"></span>@unless ($tituloPropio ?? false)<span>@yield('titulo', $title ?? $navegacion['nombre'])</span>@endunless</h1>
            <div class="ms-auto flex items-center gap-2">
                @if ($mostrarSelector)
                <nav aria-label="Selector de sistema" class="hidden gap-1 rounded-lg bg-slate-100 p-1 text-sm sm:flex">
                    @if ($puedeVerVentas)
                        <a href="{{ url('/inicio') }}" wire:navigate @class([
                            'rounded-md px-3 py-1 font-medium',
                            'bg-white text-marca-700 shadow-sm' => $sistemaActivo === 'ventas',
                            'text-slate-600 hover:text-slate-900' => $sistemaActivo !== 'ventas',
                        ]) @if ($sistemaActivo === 'ventas') aria-current="true" @endif>Ventas</a>
                    @endif
                    @if ($puedeVerReparaciones)
                        <a href="{{ url('/reparaciones/inicio') }}" wire:navigate @class([
                            'rounded-md px-3 py-1 font-medium',
                            'bg-white text-marca-700 shadow-sm' => $sistemaActivo === 'reparaciones',
                            'text-slate-600 hover:text-slate-900' => $sistemaActivo !== 'reparaciones',
                        ]) @if ($sistemaActivo === 'reparaciones') aria-current="true" @endif>Reparaciones</a>
                    @endif
                </nav>
                @endif
                @isset($alertas)
                    {{-- Alertas sin leer (UI-036): la campana muestra el total y abre la lista; cada una lleva a su pantalla con la lista abierta. --}}
                    <button type="button" popovertarget="alertas-sistema" class="relative rounded-md p-1.5 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                        aria-label="Alertas{{ $alertas['total'] > 0 ? ': ' . $alertas['total'] . ' sin leer' : '' }}" title="Alertas">
                        <x-ui.icono nombre="campana" class="size-5" />
                        @if ($alertas['total'] > 0)
                            <span class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-peligro-600 px-1.5 text-xs font-semibold leading-5 text-white">{{ $alertas['total'] }}</span>
                        @endif
                    </button>
                    <div id="alertas-sistema" popover="auto" class="fixed inset-auto right-4 top-14 m-0 w-72 rounded-xl bg-white p-2 text-sm text-slate-700 shadow-lg ring-1 ring-slate-200">
                        <p class="px-2 pb-1 text-xs font-semibold uppercase text-slate-500">Alertas</p>
                        @if ($alertas['stock'] > 0)
                            <a href="{{ url('/stock') }}?alertas=1" wire:navigate class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 font-medium hover:bg-slate-100">Stock bajo <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-peligro-600 px-1.5 text-xs font-semibold leading-5 text-white">{{ $alertas['stock'] }}</span></a>
                        @endif
                        @if ($alertas['vencidas'] > 0)
                            <a href="{{ url('/cuentas-corrientes') }}?vencidas=1" wire:navigate class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 font-medium hover:bg-slate-100">Cuotas vencidas <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-peligro-600 px-1.5 text-xs font-semibold leading-5 text-white">{{ $alertas['vencidas'] }}</span></a>
                        @endif
                        @if ($alertas['total'] === 0)
                            <p class="px-2 py-1.5 text-slate-500">No hay alertas nuevas.</p>
                        @endif
                    </div>
                @endisset
                <livewire:usuarios::tema :oscuro="$temaOscuro ?? false" />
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
        {{-- Foco (UI-025, DEC-2026-11-30-01: Alpine solo para teclado y foco). Al abrir cada pantalla el cursor va al campo marcado
             con autofocus; si la pantalla es un listado (x-ui.tabla), a la fila marcada o a la primera (UI-041: como el explorador de Windows,
             el buscador solo al hacer clic); si no, al primer campo. Lo mismo cuando aparece un formulario en la página (x-ui.formulario) o una ventana,
             y al cerrarse una ventana. Los formularios no usan los globos de validación del navegador: los campos vacíos
             los marca el servidor en rojo (ConObligatorios / validate). El servidor también puede pedir un campo con $this->dispatch('enfocar', id: '…'). --}}
        <main id="contenido" class="flex-1 p-4 lg:p-6"
            x-data="{
                filas(tabla) {
                    return [...(tabla.tBodies[0]?.rows ?? [])].filter((f) => f.cells.length > 1 && f.offsetParent !== null);
                },
                marcar(fila, enfocar = true) {
                    const tabla = fila.closest('table');
                    const filas = this.filas(tabla);
                    filas.forEach((f) => { f.classList.remove('fila-marcada'); f.removeAttribute('aria-selected'); f.tabIndex = -1; });
                    fila.classList.add('fila-marcada'); fila.setAttribute('aria-selected', 'true'); fila.tabIndex = 0;
                    window.__filaMarcada = { ruta: location.pathname, clave: fila.getAttribute('wire:key'), indice: filas.indexOf(fila) };
                    if (enfocar) { fila.focus({ preventScroll: true }); fila.scrollIntoView({ block: 'nearest' }); }
                },
                filaInicial(tabla) {
                    const filas = this.filas(tabla);
                    const m = window.__filaMarcada;
                    const previa = m && m.ruta === location.pathname
                        ? (filas.find((f) => m.clave && f.getAttribute('wire:key') === m.clave) ?? filas[Math.min(m.indice, filas.length - 1)])
                        : null;
                    return previa ?? filas[0] ?? null;
                },
                reaplicar() {
                    const tabla = document.querySelector('#contenido table[data-lista]');
                    const activo = document.activeElement;
                    const fila = tabla && window.__filaMarcada && window.__filaMarcada.ruta === location.pathname ? this.filaInicial(tabla) : null;
                    if (fila) this.marcar(fila, ! activo || activo === document.body || (tabla.contains(activo) && activo.matches('tr')));
                },
                clicLista(e) {
                    const fila = e.target.closest('tbody tr');
                    if (fila && fila.cells.length > 1) this.marcar(fila, ! e.target.closest('a, button, input, select, textarea, label'));
                },
                sinAcentos(t) {
                    return t.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                },
                columnaNombre(tabla, filas) {
                    const titulos = [...tabla.tHead.rows[0].cells];
                    let col = titulos.findIndex((th) => /nombre|cliente|producto|articulo|descripcion|razon|usuario|equipo|contacto|moneda/.test(this.sinAcentos(th.textContent)));
                    if (col < 0) {
                        let puntos = -1;
                        titulos.forEach((th, k) => {
                            const p = filas.filter((f) => { const t = this.sinAcentos(f.cells[k]?.textContent ?? ''); return /^[a-zñ]/.test(t) && ! /^n[º°]\s*\d/.test(t); }).length;
                            if (p > puntos) { puntos = p; col = k; }
                        });
                    }
                    return col;
                },
                teclaLista(e) {
                    const fila = e.target.closest('tbody tr');
                    if (! fila || e.target !== fila || e.ctrlKey || e.altKey || e.metaKey) return;
                    const filas = this.filas(fila.closest('table'));
                    const actual = filas.indexOf(fila);
                    const saltos = { ArrowDown: 1, ArrowUp: -1, PageDown: 10, PageUp: -10 };
                    let destino = null;
                    if (e.key in saltos) {
                        destino = filas[Math.min(filas.length - 1, Math.max(0, actual + saltos[e.key]))];
                    } else if (e.key === 'Home' || e.key === 'End') {
                        destino = e.key === 'Home' ? filas[0] : filas[filas.length - 1];
                    } else if (e.key === 'Enter') {
                        // Enter abre la fila marcada: aprieta la acción principal (data-abrir: Ver detalle, Editar o Cobrar).
                        const abrir = fila.querySelector('[data-abrir]:not([disabled])');
                        if (! abrir) return;
                        e.preventDefault();
                        abrir.click();
                        return;
                    } else if (e.key.length === 1 && e.key !== ' ') {
                        // Como en Windows: letras seguidas forman el comienzo buscado; la misma letra repetida pasa a la siguiente fila con esa letra.
                        const ahora = Date.now();
                        const previo = window.__tecleo ?? { texto: '', hora: 0 };
                        const letra = this.sinAcentos(e.key);
                        const texto = ahora - previo.hora > 800 ? letra : previo.texto + letra;
                        window.__tecleo = { texto, hora: ahora };
                        const repetida = [...texto].every((c) => c === texto[0]);
                        const buscado = repetida ? texto[0] : texto;
                        const tabla = fila.closest('table');
                        const componente = tabla.dataset.porLetra !== undefined ? tabla.closest('[wire\\:id]') : null;
                        if (componente) {
                            // La lista completa está en el servidor: busca en todas las páginas, va a la que corresponde y marca la fila (marcar-fila).
                            Livewire.find(componente.getAttribute('wire:id')).call('irALetra', buscado, actual, repetida);
                        } else {
                            const col = this.columnaNombre(tabla, filas);
                            const desde = actual + (repetida ? 1 : 0);
                            destino = [...filas.slice(desde), ...filas.slice(0, desde)].find((f) => this.sinAcentos(f.cells[col]?.textContent ?? '').startsWith(buscado)) ?? null;
                        }
                    } else {
                        return;
                    }
                    e.preventDefault();
                    if (destino) this.marcar(destino);
                },
                enfocar(raiz) {
                    // Si el servidor acaba de pedir un campo (enfocar), se respeta: la ventana que se cierra no lo pisa.
                    const pedido = window.__focoPedido;
                    const campo = ! raiz && pedido && Date.now() - pedido.hora < 1000 ? document.getElementById(pedido.id) : null;
                    if (campo && campo.offsetParent !== null) { campo.focus(); return; }
                    const caja = raiz ?? document.getElementById('contenido');
                    const visible = (e) => e && e.offsetParent !== null && e.offsetWidth > 1 && e.offsetHeight > 1;
                    const lista = raiz ? null : caja.querySelector('table[data-lista]');
                    const filaLista = lista && visible(lista) && ! [...caja.querySelectorAll('[autofocus]')].some(visible) && ! caja.querySelector('[role=dialog], [data-formulario]')
                        ? this.filaInicial(lista) : null;
                    if (filaLista) { this.marcar(filaLista); return; }
                    const candidatos = [...caja.querySelectorAll('[autofocus], input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled])')];
                    const destino = candidatos.find((e) => e.hasAttribute('autofocus') && visible(e)) ?? candidatos.find(visible)
                        ?? [...caja.querySelectorAll('a[href], button:not([disabled])')].find(visible);
                    if (destino) { destino.focus(); if (destino.select && ['text', 'search', 'number', 'tel'].includes(destino.type)) destino.select(); }
                },
                alPrimerError() {
                    // Después de una acción (Guardar, F4…), si quedan campos en rojo el cursor va al primero, aunque los errores ya estuvieran.
                    const pedido = window.__focoPedido;
                    if (pedido && Date.now() - pedido.hora < 1000) return;
                    const actual = document.activeElement;
                    if (actual && actual.getAttribute('aria-invalid') === 'true') return;
                    const ventana = document.querySelector('#contenido [role=dialog], #contenido [data-formulario]');
                    const campo = (ventana ?? document.getElementById('contenido')).querySelector('[aria-invalid=true]');
                    if (campo && campo.offsetParent !== null) campo.focus();
                },
                vigilar() {
                    if (window.__focoListo || ! window.Livewire) return;
                    window.__focoListo = true;
                    Livewire.hook('morph.added', ({ el }) => {
                        if (! (el instanceof Element)) return;
                        if (el.matches('form')) el.noValidate = true; el.querySelectorAll('form').forEach((f) => { f.noValidate = true; });
                        if (el.id && el.id.endsWith('-error')) {
                            // Un campo quedó marcado en rojo: el cursor va al primer campo con error.
                            setTimeout(() => document.querySelector('#contenido [aria-invalid=true]')?.focus(), 0);
                            return;
                        }
                        const ventana = el.matches('[role=dialog], [data-formulario]') ? el : el.querySelector('[role=dialog], [data-formulario]');
                        const nuevo = el.matches('[autofocus]') || el.querySelector('[autofocus]');
                        if (ventana || nuevo) setTimeout(() => this.enfocar(ventana ?? undefined), 0);
                    });
                    Livewire.hook('commit', ({ commit, succeed }) => succeed(() => setTimeout(() => { this.reaplicar(); if ((commit?.calls ?? []).length > 0) this.alPrimerError(); }, 0)));
                    Livewire.hook('morph.removed', ({ el }) => {
                        if (el instanceof Element && el.matches('[role=dialog], [data-formulario]')) setTimeout(() => this.enfocar(), 0);
                    });
                },
            }"
            x-init="vigilar(); document.querySelectorAll('#contenido form').forEach((f) => { f.noValidate = true; }); $nextTick(() => enfocar(document.querySelector('#contenido [role=dialog], #contenido [data-formulario]') ?? undefined))"
            x-on:marcar-fila.window="window.__filaMarcada = { ruta: location.pathname, clave: null, indice: $event.detail.indice }; setTimeout(() => { const t = document.querySelector('#contenido table[data-lista]'); const f = t ? filas(t)[$event.detail.indice] : null; if (f) marcar(f); }, 0)"
            x-on:enfocar.window="window.__focoPedido = { id: $event.detail.id, hora: Date.now() }; setTimeout(() => { const e = document.getElementById($event.detail.id); if (e) { e.focus(); if (e.select) e.select(); } }, 30)">
            @yield('contenido')
        </main>
    </div>
</div>
@livewireScripts
</body>
</html>
