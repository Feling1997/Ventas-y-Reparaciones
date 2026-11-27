@props(['asociado' => false])

<span class="badge {{ $asociado ? 'text-bg-light border' : 'text-bg-primary' }}">
    {{ $asociado ? 'Asociado' : 'Único' }}
</span>
