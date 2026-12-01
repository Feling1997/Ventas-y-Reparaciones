{{-- Ingreso al sistema (UI-026): Tailwind con el layout de invitado; sin Bootstrap ni CDN. --}}
@extends('core::layouts.invitado')
@section('titulo', 'Ingresar')
@section('encabezado', 'Sistema de Ventas')
@section('subtitulo', 'Ingrese para continuar')
@section('contenido')
<form method="post" action="{{ route('login.store') }}" class="space-y-4">
    @csrf
    <x-ui.campo etiqueta="Usuario" nombre="usuario" id="usuario" :value="old('usuario')" autocomplete="username" autofocus />
    <x-ui.campo etiqueta="Clave" nombre="clave" id="clave" tipo="password" autocomplete="current-password" />
    <label class="flex items-center gap-2 text-sm text-slate-700">
        <input id="recordarme" name="recordarme" type="checkbox" value="1" @checked(old('recordarme')) class="size-4 rounded border-slate-300 text-marca-600">
        Recordarme
    </label>
    <x-ui.boton tipo="submit" class="w-full">Ingresar</x-ui.boton>
</form>
@endsection
