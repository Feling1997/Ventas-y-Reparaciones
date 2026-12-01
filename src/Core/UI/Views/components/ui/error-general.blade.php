{{-- Error al guardar que no es de un campo en particular (pedido del 2026-12-01): en rojo dentro del formulario o la
     ventana, sin aviso flotante. Lo carga ConAvisos::ejecutarConAviso con $campoError = 'general'. --}}
@props(['nombre' => 'general'])
@if (isset($errors) && $errors->has($nombre))
    <p {{ $attributes->class('text-sm font-medium text-peligro-700') }} role="alert">{{ $errors->first($nombre) }}</p>
@endif
