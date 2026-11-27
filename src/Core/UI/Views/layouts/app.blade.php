<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', config('app.name', 'Sistema de Ventas'))</title>
    @if (request()->routeIs('inicio.index'))
    <link href="{{ asset('vendor/adminlte4/plugins/bootstrap/dist/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/adminlte4/plugins/bootstrap-icons/font/bootstrap-icons.min.css') }}" rel="stylesheet">
    @else
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @endif
    <style>
        :root {
            --app-sidebar-expanded: 248px;
            --app-sidebar-collapsed: 72px;
            --app-sidebar-width: var(--app-sidebar-expanded);
            --app-navbar-height: 50px;
            --erp-sidebar: #111827;
            --erp-bg: #f3f4f6;
            --erp-border: rgba(17, 24, 39, .1);
            --erp-shadow: 0 1px 2px rgba(15, 23, 42, .06);
            --erp-radius: 10px;
        }

        html,
        body {
            height: 100%;
            overflow: hidden;
        }

        body {
            background: var(--erp-bg);
            color: #212529;
            font-size: 12.5px;
        }

        .app-shell {
            height: 100vh;
            overflow: hidden;
        }

        .app-sidebar {
            background: var(--erp-sidebar);
            border-right: 1px solid rgba(255, 255, 255, .08);
            box-sizing: border-box;
            display: flex;
            flex: 0 0 var(--app-sidebar-width);
            flex-direction: column;
            height: 100vh;
            max-width: var(--app-sidebar-width);
            min-width: var(--app-sidebar-width);
            overflow-x: hidden;
            overflow-y: hidden;
            position: sticky;
            top: 0;
            transition: flex-basis 150ms ease, max-width 150ms ease, min-width 150ms ease, width 150ms ease;
            width: var(--app-sidebar-width);
        }

        .app-sidebar .offcanvas-body {
            scrollbar-color: rgba(255, 255, 255, .25) transparent;
            scrollbar-gutter: stable;
            scrollbar-width: thin;
        }

        .app-sidebar .offcanvas-body::-webkit-scrollbar {
            width: 7px;
        }

        .app-sidebar .offcanvas-body::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, .25);
            border-radius: 999px;
        }

        .app-sidebar .offcanvas-body {
            flex: 1 1 auto;
            min-height: 0;
            min-width: 0;
            overflow-x: hidden;
            overflow-y: auto;
            width: 100%;
        }

        .app-sidebar .nav-link {
            align-items: center;
            border-radius: .5rem;
            color: rgba(255, 255, 255, .78);
            display: flex;
            font-weight: 500;
            min-height: 36px;
            white-space: nowrap;
        }

        .app-sidebar .nav-link:hover,
        .app-sidebar .nav-link.active {
            background: rgba(255, 255, 255, .12);
            color: #fff;
        }

        .sidebar-module {
            border-bottom: 1px solid rgba(255, 255, 255, .1);
            color: rgba(255, 255, 255, .92);
            font-size: .76rem;
            font-weight: 800;
            letter-spacing: .06em;
            margin-bottom: .55rem;
            padding: 0 0 .55rem;
            text-transform: uppercase;
        }

        .tree-menu {
            display: grid;
            gap: .25rem;
            min-width: 0;
            width: 100%;
        }

        .tree-section {
            border-radius: .55rem;
            min-width: 0;
        }

        .tree-section-direct .tree-actions,
        .tree-section-direct .tree-chevron {
            display: none;
        }

        .tree-toggle {
            align-items: center;
            background: transparent;
            border: 0;
            border-radius: .5rem;
            color: rgba(255, 255, 255, .82);
            display: grid;
            gap: .45rem;
            grid-template-columns: 22px minmax(0, 1fr) 18px;
            min-height: 36px;
            min-width: 0;
            padding: .35rem .5rem;
            text-align: left;
            transition: background 150ms ease, color 150ms ease;
            width: 100%;
        }

        .tree-toggle:hover,
        .tree-section-active > .tree-toggle {
            background: rgba(255, 255, 255, .1);
            color: #fff;
        }

        .app-sidebar .inicio-enlace.tree-toggle {
            color: rgba(255, 255, 255, .82);
            text-decoration: none;
        }

        .app-sidebar .inicio-enlace.tree-toggle:hover,
        .app-sidebar .tree-section-active > .inicio-enlace.tree-toggle {
            color: #fff;
            text-decoration: none;
        }

        .tree-chevron {
            font-size: .78rem;
            justify-self: end;
            transition: transform 150ms ease;
        }

        .tree-toggle > .bi:first-child,
        .tree-chevron,
        .stock-alert-badge,
        .tree-lock {
            flex-shrink: 0;
        }

        .tree-section-open > .tree-toggle .tree-chevron {
            transform: rotate(90deg);
        }

        .tree-actions {
            display: grid;
            gap: .1rem;
            max-height: 0;
            min-width: 0;
            overflow: hidden;
            padding-left: 1.85rem;
            transition: max-height 150ms ease;
            width: 100%;
        }

        .tree-section-open > .tree-actions {
            max-height: none;
            padding-bottom: .25rem;
        }

        .tree-action {
            align-items: center;
            border-radius: .42rem;
            color: rgba(255, 255, 255, .7);
            display: flex;
            gap: .35rem;
            min-height: 30px;
            min-width: 0;
            padding: .25rem .45rem;
            text-decoration: none;
            width: 100%;
        }

        .tree-action > span:not(.stock-alert-badge) {
            flex: 1 1 auto;
            line-height: 1.2;
            min-width: 0;
            overflow-wrap: anywhere;
            white-space: normal;
        }

        .tree-action:hover,
        .tree-action-active {
            background: rgba(13, 110, 253, .34);
            color: #fff;
            text-decoration: none;
        }

        .tree-action-disabled {
            color: rgba(255, 255, 255, .38);
            cursor: not-allowed;
        }

        .tree-action-disabled:hover {
            background: transparent;
            color: rgba(255, 255, 255, .38);
        }

        .tree-label {
            align-items: center;
            display: grid;
            gap: .4rem;
            grid-template-columns: minmax(0, 1fr) auto;
            min-width: 0;
        }

        .tree-label-text {
            line-height: 1.2;
            min-width: 0;
            overflow-wrap: anywhere;
            white-space: normal;
        }

        .stock-alert-badge {
            align-items: center;
            background: #dc3545;
            border-radius: 999px;
            color: #fff;
            display: inline-flex;
            font-size: .68rem;
            font-weight: 800;
            justify-content: center;
            margin-left: auto;
            min-height: 19px;
            min-width: 19px;
            padding: 0 .35rem;
        }

        .stock-alert-badge[hidden] {
            display: none;
        }

        .tree-subgroup {
            color: rgba(255, 255, 255, .56);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .04em;
            margin: .3rem 0 .05rem;
            text-transform: uppercase;
        }

        .tree-lock {
            color: rgba(255, 255, 255, .45);
            font-size: .8rem;
            margin-left: auto;
        }

        .app-content {
            min-width: 0;
            height: 100vh;
            overflow: hidden;
        }

        .app-main {
            height: calc(100vh - var(--app-navbar-height));
            overflow: auto;
            padding: .65rem !important;
        }

        .module-switcher .btn {
            min-width: 124px;
        }

        .module-switcher .btn.active {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }

        .sidebar-text,
        .sidebar-title {
            opacity: 1;
            transition: opacity 160ms ease;
        }

        .sidebar-collapsed {
            --app-sidebar-width: var(--app-sidebar-collapsed);
        }

        .sidebar-collapsed .sidebar-text,
        .sidebar-collapsed .sidebar-title {
            opacity: 0;
            pointer-events: none;
            width: 0;
        }

        .sidebar-collapsed .app-sidebar .nav-link {
            justify-content: center;
            padding-left: .75rem;
            padding-right: .75rem;
        }

        .sidebar-collapsed .app-sidebar .nav-link i {
            margin-right: 0 !important;
        }

        .sidebar-collapsed .app-sidebar .navbar-brand {
            justify-content: center;
            min-width: 0;
            overflow: hidden;
            width: 100%;
        }

        .sidebar-collapsed .app-sidebar .navbar-brand .sidebar-text {
            overflow: hidden;
            white-space: nowrap;
        }

        .sidebar-collapsed .sidebar-module,
        .sidebar-collapsed .tree-label,
        .sidebar-collapsed .tree-chevron,
        .sidebar-collapsed .tree-actions {
            display: none;
        }

        .sidebar-collapsed .tree-toggle {
            grid-template-columns: 1fr;
            justify-items: center;
            padding-left: .65rem;
            padding-right: .65rem;
        }

        main > h1:first-child,
        .content-panel > h1:first-child {
            font-size: 1.35rem;
            margin-bottom: .75rem;
        }

        .navbar {
            min-height: var(--app-navbar-height);
        }

        main > section,
        .content-panel > section,
        main > form,
        .content-panel > form {
            background: #fff;
            border: 1px solid rgba(15, 23, 42, .08);
            border-radius: .5rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            margin-bottom: .75rem;
            padding: .65rem;
        }

        .compact-screen {
            display: grid;
            gap: .5rem;
            min-height: calc(100vh - 86px);
        }

        .module-header {
            align-items: center;
            display: flex;
            gap: 1rem;
            justify-content: space-between;
        }

        .module-header h1 {
            font-size: 1.18rem;
            margin: 0;
        }

        .module-toolbar {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
        }

        .module-header {
            min-height: 38px;
        }

        .module-header p {
            font-size: .78rem;
        }

        .compact-screen section,
        .compact-screen form {
            margin-bottom: 0;
            padding: .5rem;
        }

        .compact-row {
            display: grid;
            gap: .45rem;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        }

        .fill-panel {
            min-height: 0;
            overflow: auto;
        }

        .reparaciones-screen,
        .productos-screen,
        .stock-screen,
        .contactos-screen,
        .usuarios-screen,
        .equipos-screen {
            grid-template-rows: auto auto auto minmax(0, 1fr) auto;
        }

        .usuarios-screen {
            grid-template-rows: auto auto minmax(0, 1fr);
        }

        .usuarios-grid {
            display: grid;
            gap: .55rem;
            min-height: 0;
        }

        .erp-tabs {
            align-items: center;
            display: flex;
            gap: .35rem;
        }

        .erp-tab {
            background: #fff;
            border: 1px solid var(--erp-border);
            color: #374151;
        }

        .erp-tab.active {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }

        .tab-panel[hidden] {
            display: none !important;
        }

        .switch-row {
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
            display: grid;
            gap: .75rem;
            grid-template-columns: minmax(130px, 1fr) 44px;
            min-height: 38px;
        }

        .switch-row:last-child {
            border-bottom: 0;
        }

        .erp-switch-control {
            -webkit-appearance: none;
            appearance: none;
            background-color: #d2d2d2 !important;
            background-image: none !important;
            border: 0 !important;
            border-radius: 10px;
            box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .04);
            box-sizing: border-box;
            cursor: pointer;
            display: inline-block;
            flex: 0 0 auto;
            height: 18px;
            margin: 0;
            padding: 0;
            position: relative;
            transition: background-color .2s cubic-bezier(.4, 0, .2, 1), box-shadow .2s cubic-bezier(.4, 0, .2, 1);
            vertical-align: middle;
            width: 38px;
        }

        .erp-switch-control::after {
            background-color: #fff;
            border-radius: 50%;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .18);
            content: "";
            height: 14px;
            left: 2px;
            position: absolute;
            top: 2px;
            transform: translateX(0);
            transition: transform .2s cubic-bezier(.4, 0, .2, 1);
            width: 14px;
        }

        .erp-switch-control:checked {
            background-color: #0067c0 !important;
            background-image: none !important;
        }

        .erp-switch-control:checked::after {
            transform: translateX(20px);
        }

        .erp-switch-control:focus-visible {
            outline: 2px solid rgba(0, 103, 192, .3);
            outline-offset: 2px;
        }

        .erp-switch-control:disabled {
            cursor: not-allowed;
            opacity: .5;
        }

        .venta-screen {
            grid-template-rows: auto minmax(0, 1fr);
        }

        .venta-pos-grid {
            display: grid;
            gap: .55rem;
            grid-template-columns: 330px minmax(0, 1fr) 250px;
            min-height: 0;
        }

        .venta-pos-left,
        .venta-pos-center,
        .venta-pos-right {
            display: grid;
            gap: .55rem;
            min-height: 0;
        }

        .venta-pos-left {
            align-content: start;
        }

        .venta-pos-center {
            grid-template-rows: minmax(0, 1fr) auto;
        }

        .venta-pos-right {
            grid-template-rows: repeat(4, auto) minmax(0, 1fr) auto;
        }

        .venta-pos-right .dato:last-of-type strong {
            color: #0d6efd;
            font-size: 1.45rem;
        }

        .venta-carrito {
            min-height: 0;
        }

        .venta-top {
            display: grid;
            gap: .5rem;
            grid-template-columns: minmax(320px, 1fr) 440px;
        }

        .venta-middle {
            display: grid;
            gap: .5rem;
            grid-template-columns: 380px minmax(0, 1fr);
            min-height: 0;
        }

        .venta-confirmacion .compact-row {
            grid-template-columns: 220px minmax(220px, 1fr) auto auto;
        }

        .venta-totales .resumen {
            grid-template-columns: 1fr;
            margin-bottom: 0;
        }

        .stock-alertas .resumen {
            grid-template-columns: repeat(4, minmax(120px, 1fr));
        }

        .resumen {
            display: grid;
            gap: .45rem;
            grid-template-columns: repeat(auto-fit, minmax(116px, 1fr));
            margin-bottom: .45rem;
        }

        .dato {
            background: #fff;
            border: 1px solid var(--erp-border);
            border-radius: var(--erp-radius);
            box-shadow: var(--erp-shadow);
            min-height: 58px;
            padding: .45rem .58rem;
        }

        .dato strong {
            display: block;
            font-size: 1.12rem;
            line-height: 1.15;
            margin-top: .15rem;
        }

        .barra {
            display: grid;
            gap: .5rem;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        }

        .acciones,
        .paginacion {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
            margin-bottom: .5rem;
        }

        table {
            --bs-table-bg: #fff;
            background: #fff;
            border: 1px solid var(--erp-border);
            border-radius: var(--erp-radius);
            overflow: hidden;
            width: 100%;
        }

        .fill-panel table {
            margin-bottom: 0;
        }

        body table {
            border-collapse: collapse;
            font-size: 12.5px;
        }

        body thead th {
            background: #eef2f7;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        body tbody tr:hover {
            background: #f8fafc;
        }

        body th,
        body td {
            border-bottom: 1px solid #e5e7eb;
            height: 34px;
            padding: .28rem .45rem;
            vertical-align: middle;
        }

        input:not(.erp-switch-control),
        select,
        textarea {
            border: 1px solid #ced4da;
            border-radius: 8px;
            display: block;
            max-width: 100%;
            min-height: 32px;
            padding: .24rem .45rem;
            width: 100%;
        }

        label {
            color: #495057;
            font-weight: 600;
            margin-bottom: .18rem;
        }

        button,
        input[type="submit"],
        a.button {
            border-radius: .375rem;
        }

        body button {
            background: #0d6efd;
            border: 1px solid #0d6efd;
            color: #fff;
            min-height: 32px;
            padding: .25rem .55rem;
        }

        .btn-light-action {
            background: #fff;
            border: 1px solid #ced4da;
            color: #212529;
        }

        body a:not(.nav-link):not(.navbar-brand) {
            color: #0d6efd;
            text-decoration: none;
        }

        body a:not(.nav-link):not(.navbar-brand):hover {
            text-decoration: underline;
        }

        .badge,
        .PENDIENTE,
        .EN_REPARACION,
        .REPARADO,
        .ENTREGADO,
        .CANCELADO {
            border-radius: 999px;
            display: inline-block;
            font-size: .75rem;
            font-weight: 700;
            padding: .25rem .55rem;
        }

        .PENDIENTE { background: #fff3cd; color: #664d03; }
        .EN_REPARACION { background: #cff4fc; color: #055160; }
        .REPARADO { background: #d1e7dd; color: #0f5132; }
        .ENTREGADO { background: #e0cffc; color: #3d0a91; }
        .CANCELADO { background: #f8d7da; color: #842029; }

        ul[id^="sugerencias"],
        .suggestions {
            list-style: none;
            margin: .5rem 0 0;
            padding: 0;
        }

        ul[id^="sugerencias"] li {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: .375rem;
            margin-bottom: .35rem;
            padding: .3rem;
        }

        .pos-panel {
            background: #fff;
            border: 1px solid rgba(15, 23, 42, .08);
            border-radius: .5rem;
            padding: .75rem;
        }

        .pagination {
            margin-top: .5rem;
        }

        .filter-strip {
            align-items: end;
            display: grid;
            gap: .45rem;
            grid-template-columns: repeat(auto-fit, minmax(125px, 1fr));
        }

        .erp-card {
            background: #fff;
            border: 1px solid var(--erp-border);
            border-radius: var(--erp-radius);
            box-shadow: var(--erp-shadow);
            padding: .55rem;
        }

        .erp-card h2,
        .erp-card h3,
        section h2 {
            font-size: .92rem;
            margin: 0 0 .45rem;
        }

        .erp-abm-modal .modal-dialog {
            max-width: 700px;
        }

        .erp-abm-modal .modal-content {
            border: 0;
            border-radius: 12px;
            box-shadow: 0 24px 70px rgba(15, 23, 42, .28);
        }

        .erp-abm-modal .modal-header,
        .erp-abm-modal .modal-body {
            padding: .75rem .9rem;
        }

        .erp-abm-form {
            display: grid;
            gap: .65rem;
        }

        .erp-abm-form-grid {
            display: grid;
            gap: .6rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .erp-abm-form-full {
            grid-column: 1 / -1;
        }

        .clientes-screen,
        .presupuestos-screen,
        .cuentas-corrientes-screen {
            grid-template-rows: auto auto auto minmax(0, 1fr) auto;
        }

        .configuracion-screen,
        .io-screen {
            grid-template-rows: auto minmax(0, 1fr);
        }

        .offcanvas-end {
            width: min(460px, 96vw);
        }

        .offcanvas-body form {
            display: grid;
            gap: .45rem;
        }

        .results-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .results-list li {
            border-bottom: 1px solid #dee2e6;
            padding: .45rem .5rem;
        }

        @media (max-width: 991.98px) {
            html,
            body,
            .app-shell,
            .app-content {
                height: auto;
                overflow: auto;
            }

            .app-sidebar {
                flex-basis: min(85vw, 320px);
                height: 100vh;
                max-width: min(85vw, 320px);
                min-width: min(85vw, 320px);
                position: fixed;
                width: min(85vw, 320px);
            }

            .sidebar-collapsed .app-sidebar {
                flex-basis: min(85vw, 320px);
                max-width: min(85vw, 320px);
                min-width: min(85vw, 320px);
                width: min(85vw, 320px);
            }

            .sidebar-collapsed .sidebar-text,
            .sidebar-collapsed .sidebar-title {
                opacity: 1;
                pointer-events: auto;
                width: auto;
            }

            .sidebar-collapsed .sidebar-module {
                display: block;
            }

            .sidebar-collapsed .tree-label,
            .sidebar-collapsed .tree-actions {
                display: grid;
            }

            .sidebar-collapsed .tree-chevron {
                display: block;
            }

            .sidebar-collapsed .tree-toggle {
                grid-template-columns: 22px minmax(0, 1fr) 18px;
                justify-items: stretch;
                padding-left: .5rem;
                padding-right: .5rem;
            }

            .app-content {
                width: 100%;
            }

            .app-main {
                height: auto;
                overflow: visible;
            }

            .compact-screen {
                min-height: auto;
            }

            .venta-confirmacion .resumen,
            .stock-alertas .resumen {
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            }

            .venta-pos-grid,
            .usuarios-grid,
            .venta-top,
            .venta-middle,
            .venta-confirmacion .compact-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 680px) {
            .erp-abm-form-grid {
                grid-template-columns: 1fr;
            }

            .erp-abm-form-full {
                grid-column: auto;
            }
        }

        @media print {
            .navbar,
            .app-sidebar,
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .app-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            main > section,
            .content-panel > section {
                border: 0;
                box-shadow: none;
                padding: 0;
            }
        }
            .form-error-inline {
            align-items: center;
            background: #fee2e2 !important;
            border: 1px solid #ef4444 !important;
            border-radius: 8px;
            color: #7f1d1d !important;
            display: none;
            font-size: .82rem;
            font-weight: 700;
            gap: .4rem;
            margin-top: .35rem;
            padding: .5rem .65rem;
        }

        .form-error-inline.is-visible {
            display: flex !important;
        }
    </style>
    @livewireStyles
    @stack('styles')
</head>
<body>
@php
    $esReparaciones = request()->is('reparaciones*')
        || request()->is('contactos*')
        || request()->is('equipos*');
    $sistemaActivo = $esReparaciones ? 'reparaciones' : 'ventas';
    $usuarioLaravel = session('usuario_logueado');
    $usuarioSesion = is_array($usuarioLaravel) ? $usuarioLaravel : [];
    if ($usuarioSesion === [] && isset($_SESSION['usuario_logueado']) && is_array($_SESSION['usuario_logueado'])) {
        $usuarioSesion = $_SESSION['usuario_logueado'];
    }
    $estadoFuncionalidades = app(\Ventas\Configuracion\Application\EstadoFuncionalidades::class);
    $usuarioIdSesion = (int) ($usuarioSesion['id'] ?? 0);
    $esSistema = $usuarioIdSesion > 0
        && app(\Ventas\Usuarios\Application\VerificarUsuarioSistema::class)->ejecutar($usuarioIdSesion);
    $esAdminInterno = $esSistema;
    $puedeVer = static function (
        ?string $permiso,
        string|array|null $funcionalidad = null,
        bool $soloSistema = false
    ) use ($usuarioSesion, $esSistema, $estadoFuncionalidades): bool {
        $modulos = is_array($funcionalidad)
            ? $funcionalidad
            : [$funcionalidad ?? ($permiso !== null ? $estadoFuncionalidades->moduloDePermiso($permiso) : null)];
        $habilitada = true;

        foreach ($modulos as $modulo) {
            $habilitada = $habilitada
                && ($modulo === null || $estadoFuncionalidades->habilitada((string) $modulo));
        }
        $permitido = $habilitada && (!$soloSistema || $esSistema) && $esSistema;

        if (!$permitido && !$soloSistema && $habilitada && isset($usuarioSesion['id']) && $permiso !== null) {
            try {
                $permitido = app(\Ventas\Permisos\Application\VerificarPermisoSistema::class)
                    ->ejecutar((int) $usuarioSesion['id'], (string) $permiso);
            } catch (\Throwable) {
                $permitido = false;
            }
        }

        return $permitido;
    };
    $puedeVerAccion = static function (array $accion) use ($puedeVer, $usuarioSesion): bool {
        $visibleAccesoLocal = ! empty($accion['acceso_local']) && ! empty($usuarioSesion['acceso_local']);
        $visible = $visibleAccesoLocal || $puedeVer(
            $accion['permiso'] ?? null,
            $accion['funcionalidad'] ?? null,
            (bool) ($accion['solo_sistema'] ?? false)
        );

        return $visible;
    };
    $menuVentas = [
        [
            'id' => 'ventas',
            'label' => 'Ventas',
            'icon' => 'bi-cart4',
            'actions' => [
                ['label' => 'Nueva venta', 'url' => url('/ventas/nueva'), 'match' => 'ventas/nueva*', 'real' => true, 'permiso' => 'ventas.crear'],
                ['label' => 'Consultar ventas', 'url' => route('ventas.consultar'), 'match' => 'ventas', 'real' => true, 'permiso' => 'ventas.ver'],
            ],
        ],
        [
            'id' => 'clientes',
            'label' => 'Clientes',
            'icon' => 'bi-people',
            'actions' => [
                ['label' => 'Ver clientes', 'url' => url('/clientes'), 'match' => 'clientes*', 'real' => true, 'permiso' => 'clientes.ver'],
                ['label' => 'Nuevo cliente', 'url' => url('/clientes') . '#nuevo', 'match' => 'clientes/nuevo*', 'real' => true, 'permiso' => 'clientes.crear'],
            ],
        ],
        [
            'id' => 'productos',
            'label' => 'Productos',
            'icon' => 'bi-box-seam',
            'actions' => [
                ['label' => 'Ver productos', 'url' => url('/productos'), 'match' => 'productos*', 'real' => true, 'permiso' => 'productos.ver'],
                ['label' => 'Nuevo producto', 'url' => url('/productos') . '#nuevo', 'match' => 'productos/nuevo*', 'real' => true, 'permiso' => 'productos.crear'],
            ],
        ],
        [
            'id' => 'stock',
            'label' => 'Stock',
            'icon' => 'bi-boxes',
            'actions' => [
                ['label' => 'Ver stock', 'url' => url('/stock'), 'match' => 'stock*', 'real' => true, 'permiso' => 'stock.ver'],
                ['label' => 'Nuevo stock', 'url' => url('/stock') . '#nuevo', 'match' => 'stock/nuevo*', 'real' => true, 'permiso' => 'stock.crear'],
            ],
        ],
        [
            'id' => 'cuentas-corrientes',
            'label' => 'Cuentas Corrientes',
            'icon' => 'bi-credit-card',
            'actions' => [
                ['label' => 'Ver cuentas', 'url' => url('/cuentas-corrientes'), 'match' => 'cuentas-corrientes', 'real' => true, 'permiso' => 'cuentascorrientes.ver'],
                ['label' => 'Recibos', 'url' => route('cuentas-corrientes.recibos'), 'match' => 'cuentas-corrientes/recibos*', 'real' => true, 'permiso' => 'cuentascorrientes.ver', 'funcionalidad' => 'recibos'],
            ],
        ],
        [
            'id' => 'presupuestos',
            'label' => 'Presupuestos',
            'icon' => 'bi-file-earmark-text',
            'actions' => [
                ['label' => 'Consultar presupuestos', 'url' => url('/presupuestos'), 'match' => 'presupuestos*', 'real' => true, 'permiso' => 'presupuestos.ver'],
            ],
        ],
        [
            'id' => 'importar-exportar',
            'label' => 'Exportaciones',
            'icon' => 'bi-arrow-left-right',
            'actions' => [
                ['label' => 'Centro de reportes', 'url' => url('/exportaciones'), 'match' => 'exportaciones*', 'real' => true, 'permiso' => 'exportaciones.ver'],
                ['label' => 'Importaciones', 'url' => url('/exportaciones'), 'match' => 'importaciones*', 'real' => true, 'permiso' => 'importaciones.ver', 'funcionalidad' => ['importaciones', 'exportaciones']],
            ],
        ],
        [
            'id' => 'estadisticas',
            'label' => 'Estadísticas',
            'icon' => 'bi-bar-chart-line',
            'actions' => [
                ['label' => 'Análisis comercial', 'url' => route('estadisticas.index'), 'match' => 'estadisticas*', 'real' => true, 'permiso' => 'estadisticas.ver'],
            ],
        ],
        [
            'id' => 'configuracion',
            'label' => 'Configuración',
            'icon' => 'bi-gear',
            'groups' => [
                [
                    'label' => 'Negocio',
                    'actions' => [
                        ['label' => 'Funcionalidades', 'url' => route('configuracion.funcionalidades.index'), 'match' => 'configuracion/funcionalidades*', 'real' => true, 'permiso' => null, 'solo_sistema' => true],
                        ['label' => 'Acceso', 'url' => route('configuracion.acceso.index'), 'match' => 'configuracion/acceso*', 'real' => true, 'permiso' => null, 'solo_sistema' => true, 'acceso_local' => true],
                        ['label' => 'Usuarios', 'url' => url('/usuarios'), 'match' => 'usuarios*', 'real' => true, 'permiso' => 'usuarios.ver'],
                        ['label' => 'Datos del negocio', 'url' => url('/configuracion/ventas'), 'match' => 'configuracion/ventas*', 'real' => true, 'permiso' => 'configuracion.negocio'],
                        [
                            'label' => 'Monedas',
                            'url' => url('/configuracion/monedas'),
                            'match' => 'configuracion/monedas*',
                            'real' => true,
                            'permiso' => 'configuracion.monedas',
                        ],
                    ],
                ],
            ],
        ],
    ];
    $menuReparaciones = [
        [
            'id' => 'reparaciones',
            'label' => 'Reparaciones',
            'icon' => 'bi-tools',
            'actions' => [
                ['label' => 'Nueva reparacion', 'url' => url('/reparaciones') . '#nuevo', 'match' => 'reparaciones/nueva*', 'real' => true, 'permiso' => 'reparaciones.crear'],
                ['label' => 'Ver reparaciones', 'url' => url('/reparaciones'), 'match' => 'reparaciones*', 'real' => true, 'permiso' => 'reparaciones.ver'],
                ['label' => 'Pendientes', 'url' => url('/reparaciones?estado=PENDIENTE'), 'match' => 'reparaciones/pendientes*', 'real' => true, 'permiso' => 'reparaciones.ver'],
                ['label' => 'Terminadas', 'url' => url('/reparaciones?estado=ENTREGADO'), 'match' => 'reparaciones/terminadas*', 'real' => true, 'permiso' => 'reparaciones.ver'],
            ],
        ],
        [
            'id' => 'configuracion-reparaciones',
            'label' => 'Configuracion',
            'icon' => 'bi-gear',
            'groups' => [
                [
                    'label' => 'Negocio',
                    'actions' => [
                        ['label' => 'Datos del negocio', 'url' => url('/reparaciones/configuracion'), 'match' => 'reparaciones/configuracion*', 'real' => true, 'permiso' => 'reparaciones.configuracion'],
                    ],
                ],
            ],
        ],
    ];
    $menu = $esReparaciones ? $menuReparaciones : $menuVentas;
    if ($esAdminInterno) {
        $menu[] = [
            'id' => 'administrador',
            'label' => 'Administrador',
            'icon' => 'bi-shield-lock',
            'groups' => [
                [
                    'label' => 'Herramientas del sistema',
                    'actions' => [
                        ['label' => 'Diagnostico', 'url' => url('/sistema/diagnostico'), 'match' => 'sistema/diagnostico*', 'real' => true, 'permiso' => 'configuracion.ver'],
                        ['label' => 'Backups', 'url' => url('/backups'), 'match' => 'backups*', 'real' => true, 'permiso' => 'backups.ver'],
                    ],
                ],
            ],
        ];
    }
    $nombreSistema = $esReparaciones ? 'Reparaciones' : 'Ventas';
    $iconoSistema = $esReparaciones ? 'bi-tools' : 'bi-cart4';
@endphp
<div class="app-shell d-lg-flex">
    <aside class="app-sidebar offcanvas-lg offcanvas-start text-bg-dark" tabindex="-1" id="appSidebar">
        <div class="offcanvas-header border-bottom border-secondary">
            <h5 class="offcanvas-title sidebar-title">Sistema</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <a class="navbar-brand text-white fw-bold mb-3 d-flex align-items-center" href="{{ $esReparaciones ? url('/reparaciones') : url('/ventas/nueva') }}">
                <i class="bi {{ $iconoSistema }} me-2"></i><span class="sidebar-text">{{ $nombreSistema }}</span>
            </a>
            <div class="sidebar-module sidebar-text">
                <i class="bi {{ $iconoSistema }} me-1"></i>{{ $nombreSistema }}
            </div>
            <nav class="tree-menu" aria-label="Menu {{ $nombreSistema }}">
                <div class="tree-section tree-section-direct {{ request()->routeIs('inicio.index') ? 'tree-section-active' : '' }}" data-tree-section="inicio">
                    <a class="tree-toggle inicio-enlace" href="{{ route('inicio.index') }}" data-tree-direct-url="{{ route('inicio.index') }}" title="Inicio" @if(request()->routeIs('inicio.index')) aria-current="page" @endif>
                        <i class="bi bi-house-door" aria-hidden="true"></i><span class="tree-label sidebar-text"><span class="tree-label-text">Inicio</span></span>
                    </a>
                </div>
                @foreach ($menu as $section)
                    @php
                        $sectionActions = collect($section['actions'] ?? []);
                        $sectionGroups = collect($section['groups'] ?? []);
                        $groupActions = $sectionGroups->flatMap(fn ($group) => $group['actions'] ?? []);
                        $allSectionActions = $sectionActions->merge($groupActions)->filter(fn ($action) => $puedeVerAccion($action));
                        $sectionActive = $allSectionActions->contains(fn ($action) => request()->is($action['match']));
                        $sectionId = $sistemaActivo . '-' . $section['id'];
                    @endphp
                    @if (!$allSectionActions->isEmpty())
                    <div class="tree-section {{ $sectionActive ? 'tree-section-active tree-section-open' : '' }} {{ ($section['direct'] ?? false) ? 'tree-section-direct' : '' }}" data-tree-section="{{ $sectionId }}">
                        <button class="tree-toggle" type="button" aria-expanded="{{ $sectionActive ? 'true' : 'false' }}" title="{{ $section['label'] }}" data-tree-direct-url="{{ ($section['direct'] ?? false) ? ($sectionActions->first()['url'] ?? '') : '' }}">
                            <i class="bi {{ $section['icon'] }}"></i>
                            <span class="tree-label sidebar-text">
                                <span class="tree-label-text">{{ $section['label'] }}</span>
                                @if (($section['id'] ?? '') === 'stock')
                                    <span
                                        class="stock-alert-badge"
                                        id="stock-alertas-badge"
                                        data-alertas-url="{{ route('stock.alertas') }}"
                                        data-alertas-evento="stock:alertas-actualizadas"
                                        aria-label="Alertas de stock pendientes"
                                        hidden
                                    >0</span>
                                @elseif (($section['id'] ?? '') === 'cuentas-corrientes')
                                    <span
                                        class="stock-alert-badge"
                                        id="cuentas-vencidas-badge"
                                        data-alertas-url="{{ route('cuentas-corrientes.vencidas') }}"
                                        data-alertas-evento="cuentas-corrientes:vencidas-actualizadas"
                                        aria-label="Cuentas vencidas pendientes"
                                        hidden
                                    >0</span>
                                @endif
                            </span>
                            <i class="bi bi-chevron-right tree-chevron"></i>
                        </button>
                        <div class="tree-actions">
                            @foreach ($sectionActions as $action)
                                @php
                                    $actionActive = request()->is($action['match']);
                                    $actionReal = (bool) $action['real'];
                                @endphp
                                @if ($puedeVerAccion($action) && $actionReal)
                                    <a class="tree-action {{ $actionActive ? 'tree-action-active' : '' }}" href="{{ $action['url'] }}">
                                        <span>{{ $action['label'] }}</span>
                                    </a>
                                @elseif ($puedeVerAccion($action))
                                    <span class="tree-action tree-action-disabled" aria-disabled="true">
                                        <span>{{ $action['label'] }}</span>
                                        <i class="bi bi-lock tree-lock" aria-hidden="true"></i>
                                    </span>
                                @endif
                            @endforeach
                            @foreach ($sectionGroups as $group)
                                @php
                                    $accionesGrupo = collect($group['actions'] ?? [])->filter(fn ($action) => $puedeVerAccion($action));
                                @endphp
                                @if (!$accionesGrupo->isEmpty())
                                <div class="tree-subgroup sidebar-text">{{ $group['label'] }}</div>
                                @foreach ($accionesGrupo as $action)
                                    @php
                                        $actionActive = request()->is($action['match']);
                                        $actionReal = (bool) $action['real'];
                                    @endphp
                                    @if ($actionReal)
                                        <a class="tree-action {{ $actionActive ? 'tree-action-active' : '' }}" href="{{ $action['url'] }}">
                                            <span>{{ $action['label'] }}</span>
                                        </a>
                                    @else
                                        <span class="tree-action tree-action-disabled" aria-disabled="true">
                                            <span>{{ $action['label'] }}</span>
                                            <i class="bi bi-lock tree-lock" aria-hidden="true"></i>
                                        </span>
                                    @endif
                                @endforeach
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endif
                @endforeach
            </nav>
        </div>
    </aside>

    <div class="app-content flex-grow-1">
        <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
            <div class="container-fluid">
                <button class="btn btn-outline-secondary d-none d-lg-inline-flex me-2" type="button" id="sidebarToggle" aria-label="Alternar menu">
                    <i class="bi bi-list"></i>
                </button>
                <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <span class="navbar-brand mb-0 h1">@yield('titulo', $nombreSistema)</span>
                <div class="module-switcher ms-auto btn-group btn-group-sm" role="group" aria-label="Selector de sistema">
                    @if ($puedeVer('ventas.ver') || $puedeVer('ventas.crear'))
                    <a class="btn btn-outline-primary {{ $sistemaActivo === 'ventas' ? 'active' : '' }}" href="{{ url('/ventas/nueva') }}">
                        <i class="bi bi-shop me-1"></i>Ventas
                    </a>
                    @endif
                    @if ($puedeVer('reparaciones.ver'))
                    <a class="btn btn-outline-primary {{ $sistemaActivo === 'reparaciones' ? 'active' : '' }}" href="{{ url('/reparaciones') }}">
                        <i class="bi bi-tools me-1"></i>Reparaciones
                    </a>
                    @endif
                </div>
                <form method="post" action="{{ route('logout') }}" class="ms-2">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm" type="submit">
                        <i class="bi bi-box-arrow-right me-1"></i>Salir
                    </button>
                </form>
            </div>
        </nav>
        @include('core::components.alerta-global')
        <main class="app-main container-fluid py-3">
            <div class="content-panel">
                @yield('contenido')
            </div>
        </main>
    </div>
</div>
@if (request()->routeIs('inicio.index'))
<script src="{{ asset('vendor/adminlte4/plugins/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
@else
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@endif
<script>
(() => {
    const key = 'sistema.sidebar';
    const treeKey = 'sistema.menu.arbol';
    const shell = document.querySelector('.app-shell');
    const toggle = document.getElementById('sidebarToggle');
    const stored = window.localStorage.getItem(key);
    const badgesAlertas = Array.from(document.querySelectorAll('[data-alertas-url][data-alertas-evento]'));
    let treeStored = {};
    const versionesBadgesAlertas = new WeakMap();
    const treeSections = document.querySelectorAll('[data-tree-section]');

    const actualizarBadgeAlertas = (badge, cantidad) => {
        const pendientes = Math.max(0, Number(cantidad || 0));
        badge.textContent = String(pendientes);
        badge.hidden = pendientes === 0;
    };

    const cargarBadgeAlertas = async (badge) => {
        const versionActual = versionesBadgesAlertas.get(badge) || 0;

        try {
            const respuesta = await fetch(badge.dataset.alertasUrl, {
                headers: { 'Accept': 'application/json' },
            });
            const payload = await respuesta.json();

            if (respuesta.ok && versionActual === (versionesBadgesAlertas.get(badge) || 0)) {
                actualizarBadgeAlertas(badge, payload.resumen?.pendientes || 0);
            }
        } catch (error) {
            if (versionActual === (versionesBadgesAlertas.get(badge) || 0)) {
                actualizarBadgeAlertas(badge, 0);
            }
        }
    };

    badgesAlertas.forEach((badge) => {
        versionesBadgesAlertas.set(badge, 0);
        window.addEventListener(badge.dataset.alertasEvento, (event) => {
            versionesBadgesAlertas.set(badge, (versionesBadgesAlertas.get(badge) || 0) + 1);
            actualizarBadgeAlertas(badge, event.detail?.pendientes || 0);
        });
        cargarBadgeAlertas(badge);
    });

    try {
        treeStored = JSON.parse(window.localStorage.getItem(treeKey) || '{}');
    } catch (error) {
        treeStored = {};
    }

    if (stored === 'collapsed') {
        shell.classList.add('sidebar-collapsed');
    }

    const cerrarOtrasSecciones = (sectionActual) => {
        treeSections.forEach((otraSeccion) => {
            if (otraSeccion !== sectionActual) {
                otraSeccion.classList.remove('tree-section-open');

                const otroBoton = otraSeccion.querySelector('.tree-toggle');
                otroBoton?.setAttribute('aria-expanded', 'false');

                treeStored[otraSeccion.dataset.treeSection] = false;
            }
        });
    };

    treeSections.forEach((section) => {
        const sectionId = section.dataset.treeSection;
        const button = section.querySelector('.tree-toggle');
        const esSeccionActiva = section.classList.contains('tree-section-active');
        const hasStoredState = Object.prototype.hasOwnProperty.call(treeStored, sectionId);
        const isOpen = esSeccionActiva || (hasStoredState && treeStored[sectionId] === true);

        if (isOpen) {
            cerrarOtrasSecciones(section);
        }

        section.classList.toggle('tree-section-open', isOpen);
        button?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        treeStored[sectionId] = isOpen;

        button?.addEventListener('click', () => {
            if (button.dataset.treeDirectUrl) {
                window.location.href = button.dataset.treeDirectUrl;
                return;
            }

            const estabaAbierta = section.classList.contains('tree-section-open');

            cerrarOtrasSecciones(section);

            const quedaAbierta = !estabaAbierta;
            section.classList.toggle('tree-section-open', quedaAbierta);
            button.setAttribute('aria-expanded', quedaAbierta ? 'true' : 'false');

            treeStored[sectionId] = quedaAbierta;
            window.localStorage.setItem(treeKey, JSON.stringify(treeStored));
        });
    });

    window.sistemaCapitalizarPrimerCaracter = (elemento) => {
        const valor = elemento.value || '';
        const indice = valor.search(/[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/);
        if (indice >= 0) {
            const caracter = valor.charAt(indice);
            const mayuscula = caracter.toLocaleUpperCase('es-AR');
            if (caracter !== mayuscula) {
                const permiteSeleccion = elemento.tagName === 'TEXTAREA' || elemento.type === 'text' || elemento.type === 'search';
                let inicio = null;
                let fin = null;
                if (permiteSeleccion) {
                    inicio = elemento.selectionStart;
                    fin = elemento.selectionEnd;
                }
                elemento.value =
                    valor.slice(0, indice) +
                    mayuscula +
                    valor.slice(indice + 1);
                if (permiteSeleccion) {
                    elemento.setSelectionRange(inicio, fin);
                }
            }
        }
    };

    const normalizarDecimalVisual = (valor, maximoDecimales, separadorDecimal) => {
        const texto = String(valor ?? '').trim();
        const normalizado = texto.replace(',', '.');
        let resultado = texto;

        if (/^-?\d+(?:\.\d+)?$/.test(normalizado)) {
            const partes = normalizado.split('.', 2);
            const decimales = (partes[1] || '').slice(0, Math.max(0, maximoDecimales)).replace(/0+$/, '');
            resultado = partes[0] + (decimales ? separadorDecimal + decimales : '');
        }

        return resultado;
    };

    window.sistemaPresentacionVisual = {
        decimal: (valor, maximoDecimales = 3) => {
            const resultado = normalizarDecimalVisual(valor, maximoDecimales, ',');

            return resultado;
        },
        decimalEntrada: (valor, maximoDecimales = 3) => {
            const resultado = normalizarDecimalVisual(valor, maximoDecimales, '.');

            return resultado;
        },
        identificador: (id) => {
            const texto = String(id ?? '').trim();
            const resultado = texto ? `Nº ${texto}` : '—';

            return resultado;
        },
        unidad: (unidad) => {
            const texto = String(unidad ?? '').trim();
            const resultado = texto
                ? texto.charAt(0).toLocaleUpperCase('es-AR') + texto.slice(1)
                : '';

            return resultado;
        },
        documento: (tipo, numero) => {
            const tipoLimpio = String(tipo ?? '').trim().toLocaleUpperCase('es-AR');
            const numeroLimpio = String(numero ?? '').trim();
            const etiqueta = tipoLimpio || 'DOCUMENTO';
            const resultado = numeroLimpio ? `${etiqueta}: ${numeroLimpio}` : '';

            return resultado;
        },
    };

    document.addEventListener('input', (event) => {
        const elemento = event.target;
        const selector = 'input[type="text"], input[type="search"], textarea, input[name*="descripcion"], input[name*="nombre"], input[name*="unidad"], input[name*="localidad"], input[name*="ciudad"], input[name*="barrio"], input[name*="cliente"], input[name*="proveedor"], input[name*="producto"], input[name*="stock"], input[name*="marca"], input[name*="modelo"], input[name*="observaciones"], input[name*="reparacion"]';

        if (elemento instanceof HTMLInputElement || elemento instanceof HTMLTextAreaElement) {
            if (elemento.matches(selector) && !elemento.hasAttribute('data-preservar-texto') && !elemento.readOnly && !elemento.disabled) {
                window.sistemaCapitalizarPrimerCaracter(elemento);
            }
        }
    });

    /*const abrirNuevoDesdeHash = () => {
        const debeAbrirNuevo = window.location.hash === '#nuevo';
        if (debeAbrirNuevo) {
            const ruta = window.location.pathname;
            const esClientes = ruta.endsWith('/clientes');
            if (esClientes) {
                const panelCliente = document.getElementById('panelCliente');
                if (panelCliente !== null) {
                    window.dispatchEvent(new CustomEvent('clientes:nuevo'));
                    bootstrap.Modal.getOrCreateInstance(panelCliente).show();
                }
            } else {
                const selectoresPorRuta = [
                    { ruta: '/productos', selector: '[data-bs-target="#panelProducto"]' },
                    { ruta: '/contactos', selector: '[data-bs-target="#panelContacto"]' },
                    { ruta: '/stock', selector: '[data-bs-target="#panelStock"]' },
                    { ruta: '/reparaciones', selector: '[data-bs-target="#panelNuevaReparacion"]' },
                    { ruta: '/equipos', selector: '[data-bs-target="#panelEquipo"]' },
                ];
                const configuracion = selectoresPorRuta.find(
                    (item) => ruta.endsWith(item.ruta)
                );
                if (configuracion !== undefined) {
                    const botonNuevo = document.querySelector(
                        configuracion.selector
                    );

                    if (botonNuevo !== null) {
                        botonNuevo.click();
                    }
                }
            }
        }
    };*/

    window.addEventListener('DOMContentLoaded', () => {
        const ruta = window.location.pathname;

        if (window.location.hash === '#nuevo') {

            if (ruta.endsWith('/productos')) {
                window.dispatchEvent(new CustomEvent('productos:nuevo'));
            }

            if (ruta.endsWith('/stock')) {
                window.dispatchEvent(new CustomEvent('stock:nuevo'));
            }

            if (ruta.endsWith('/clientes')) {
                window.dispatchEvent(new CustomEvent('clientes:nuevo'));
            }
        }
    });

    const abrirNuevoDesdeHash = () => {
        const hash = window.location.hash;
        const ruta = window.location.pathname;

        if (hash === '#nuevo') {

            if (ruta.endsWith('/clientes')) {
                window.dispatchEvent(new CustomEvent('clientes:nuevo'));
            } else if (ruta.endsWith('/productos')) {
                window.dispatchEvent(new CustomEvent('productos:nuevo'));
            } else if (ruta.endsWith('/stock')) {
                window.dispatchEvent(new CustomEvent('stock:nuevo'));
            }
        }
    };

    document.addEventListener('click', (event) => {
        const enlace = event.target.closest('a.tree-action[href$="#nuevo"]');

        if (!enlace) {
            return;
        }

        const url = new URL(enlace.href);

        if (url.pathname === window.location.pathname) {
            event.preventDefault();
            window.history.pushState(null, '', enlace.href);
            abrirNuevoDesdeHash();
        }
    });

    window.addEventListener('hashchange', abrirNuevoDesdeHash);
    abrirNuevoDesdeHash();

    toggle?.addEventListener('click', () => {
        const collapsed = shell.classList.toggle('sidebar-collapsed');
        window.localStorage.setItem(key, collapsed ? 'collapsed' : 'expanded');
    });
})();
</script>
@livewireScripts
@stack('scripts')
</body>
</html>
