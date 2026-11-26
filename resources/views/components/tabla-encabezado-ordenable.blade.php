@props([
    'campo',
    'etiqueta',
    'sort',
    'direction',
    'sortParam' => 'sort',
    'directionParam' => 'direction',
])
@php
    $activo = $sort === $campo;
    $direccionSiguiente = $activo && $direction === 'asc' ? 'desc' : 'asc';
    $parametros = request()->query();
    $parametros[$sortParam] = $campo;
    $parametros[$directionParam] = $direccionSiguiente;
    unset($parametros['page']);
    $url = request()->url().'?'.http_build_query($parametros);
@endphp
<th @if ($activo) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif {{ $attributes }}>
    <a
        class="js-tabla-orden text-reset text-decoration-none d-inline-flex align-items-center gap-1"
        href="{{ $url }}"
        data-sort-param="{{ $sortParam }}"
        data-direction-param="{{ $directionParam }}"
    >
        <span>{{ $etiqueta }}</span>
        @if ($activo)
            <span aria-hidden="true">{{ $direction === 'asc' ? '▲' : '▼' }}</span>
        @endif
    </a>
</th>
@once
    @push('scripts')
        <script>
            document.addEventListener('click', (evento) => {
                const enlace = evento.target.closest('.js-tabla-orden');

                if (enlace && !evento.defaultPrevented) {
                    evento.preventDefault();
                    const destino = new URL(enlace.href, window.location.origin);
                    const parametrosReservados = new Set([
                        'sort',
                        'direction',
                        'page',
                        enlace.dataset.sortParam,
                        enlace.dataset.directionParam,
                    ]);

                    document.querySelectorAll('[data-orden-filtro][name], form[method="get"] [name]').forEach((campo) => {
                        const parametroReservado = parametrosReservados.has(campo.name);
                        const valor = String(campo.value ?? '').trim();

                        if (!parametroReservado) {
                            if (valor === '') {
                                destino.searchParams.delete(campo.name);
                            } else {
                                destino.searchParams.set(campo.name, valor);
                            }
                        }
                    });
                    destino.searchParams.delete('page');
                    window.location.assign(destino.toString());
                }
            });
        </script>
    @endpush
@endonce
