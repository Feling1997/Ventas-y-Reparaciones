{{-- Íconos SVG en línea (UI-001), sin fuentes ni kits externos. --}}
@props(['nombre'])
@php
    $trazos = [
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'cerrar' => 'M6 6l12 12M18 6L6 18',
        'chevron' => 'M9 6l6 6-6 6',
        'salir' => 'M15 12H4m0 0l4-4m-4 4l4 4M14 4h4a2 2 0 012 2v12a2 2 0 01-2 2h-4',
        'check' => 'M5 13l4 4L19 7',
        'alerta' => 'M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z',
        'info' => 'M12 16v-4m0-4h.01M22 12a10 10 0 11-20 0 10 10 0 0120 0z',
        'inicio' => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
        'luna' => 'M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z',
        'sol' => 'M12 17a5 5 0 100-10 5 5 0 000 10zM12 1v2m0 18v2M4.2 4.2l1.4 1.4m12.8 12.8l1.4 1.4M1 12h2m18 0h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4',
        'campana' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes }}>
    <path d="{{ $trazos[$nombre] ?? $trazos['info'] }}" />
</svg>
