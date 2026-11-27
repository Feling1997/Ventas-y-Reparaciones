{{-- Pantalla de muestra de la base visual (UI-001): todos los componentes comunes y una mutación real con aviso. --}}
@extends('core::layouts.base')
@section('titulo', 'Muestra de la interfaz')
@section('contenido')
<div class="mx-auto max-w-5xl space-y-6">
    <x-ui.aviso tipo="info">Esta es la pantalla de muestra del diseño nuevo. Las demás pantallas siguen con el diseño anterior hasta su migración.</x-ui.aviso>

    <x-ui.tarjeta titulo="Mutación real con aviso global">
        <p class="mb-4 text-sm text-slate-600">
            Cambia el nombre de una moneda con el caso de uso real. Mientras guarda, el botón muestra la carga y se bloquea.
            Si elegís la moneda principal, el sistema lo rechaza y aparece el aviso de error.
        </p>
        <livewire:monedas::editar-nombre-moneda />
    </x-ui.tarjeta>

    <div class="grid gap-6 md:grid-cols-2">
        <x-ui.tarjeta titulo="Botones">
            <div class="flex flex-wrap gap-2">
                <x-ui.boton>Primario</x-ui.boton>
                <x-ui.boton variante="secundario">Secundario</x-ui.boton>
                <x-ui.boton variante="peligro">Peligro</x-ui.boton>
                <x-ui.boton variante="enlace">Enlace</x-ui.boton>
                <x-ui.boton disabled>Deshabilitado</x-ui.boton>
            </div>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Campos">
            <div class="space-y-4">
                <x-ui.campo etiqueta="Nombre del cliente" nombre="muestra_nombre" ayuda="Como figura en el comprobante." placeholder="Juan Pérez" />
                <x-ui.campo etiqueta="Correo" nombre="muestra_correo" tipo="email" error="El correo no es válido." value="juan@" />
            </div>
        </x-ui.tarjeta>
    </div>

    <x-ui.tarjeta titulo="Avisos">
        <div class="space-y-3">
            <x-ui.aviso tipo="exito">La venta se guardó correctamente.</x-ui.aviso>
            <x-ui.aviso tipo="advertencia">Hay productos con stock bajo.</x-ui.aviso>
            <x-ui.aviso tipo="error">No se pudo conectar con la base de datos.</x-ui.aviso>
        </div>
    </x-ui.tarjeta>

    <x-ui.tarjeta titulo="Tabla">
        <x-ui.tabla titulo="Ejemplo de tabla">
            <x-slot:encabezado>
                <th scope="col">Producto</th>
                <th scope="col">Categoría</th>
                <th scope="col" class="text-right">Precio</th>
            </x-slot:encabezado>
            <tr><td>Producto de ejemplo A</td><td>Accesorios</td><td class="text-right">1.500,00</td></tr>
            <tr><td>Producto de ejemplo B</td><td>Repuestos</td><td class="text-right">12.300,00</td></tr>
        </x-ui.tabla>
    </x-ui.tarjeta>
</div>
@endsection
