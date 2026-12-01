{{-- Configuración › Acceso de la instalación (UI-009). --}}
<div>
    @if ($esSistema)
        <x-ui.tarjeta>
            <x-slot:acciones>
                <x-ui.boton tipo="submit" form="form-acceso" accion="guardar">Guardar</x-ui.boton>
            </x-slot:acciones>
            <p class="mb-4 text-sm text-slate-600">Define cómo ingresa normalmente el comercio en esta PC.</p>
            <form wire:submit="guardar" id="form-acceso" class="grid gap-4 md:grid-cols-[2fr_3fr]">
                <x-ui.error-general style="flex-basis: 100%; grid-column: 1 / -1" />
                <x-ui.campo etiqueta="Modo de acceso" nombre="modo" tipo="select" wire:model.live="modo">
                    <option value="login">Login normal</option>
                    <option value="local_directo">Acceso local sin contraseña</option>
                </x-ui.campo>
                @if ($modo === 'local_directo')
                    <x-ui.campo etiqueta="Usuario local" nombre="usuarioLocalId" tipo="select" wire:model="usuarioLocalId"
                        ayuda="Este usuario iniciará automáticamente al utilizar esta instalación.">
                        <option value="0">Seleccionar usuario</option>
                        @foreach ($usuarios as $usuario)
                            <option value="{{ $usuario['id'] }}">{{ $usuario['etiqueta'] }}</option>
                        @endforeach
                    </x-ui.campo>
                @endif
            </form>
        </x-ui.tarjeta>
    @else
        <x-ui.tarjeta titulo="Acceso administrativo">
            <p class="mb-4 text-sm text-slate-600">Ingrese como Sistema para administrar esta instalación. El modo de acceso del comercio no cambiará.</p>
            <a href="{{ route('acceso.administrativo.create') }}" class="inline-flex items-center rounded-md border border-marca-600 bg-marca-600 px-2.5 py-1 text-[13px] leading-5 text-white hover:bg-marca-700">Acceso al sistema</a>
        </x-ui.tarjeta>
    @endif
</div>
