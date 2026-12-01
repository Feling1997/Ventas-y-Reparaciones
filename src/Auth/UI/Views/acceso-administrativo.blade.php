{{-- Acceso administrativo de Sistema (UI-026): Tailwind con el layout de invitado; sin Bootstrap ni CDN. Sin globos del navegador. --}}
@extends('core::layouts.invitado')
@section('titulo', 'Acceso al sistema')
@section('encabezado', 'Acceso al sistema')
@section('subtitulo', 'Ingreso administrativo exclusivo de Sistema')
@section('icono', 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z')
@section('contenido')
<form method="post" action="{{ route('acceso.administrativo.store') }}" class="space-y-4" novalidate>
    @csrf
    <x-ui.campo etiqueta="Usuario" obligatorio nombre="usuario" id="usuario" :value="old('usuario')" autocomplete="username" autofocus />
    <x-ui.campo etiqueta="Contraseña" obligatorio nombre="clave" id="clave" tipo="password" autocomplete="current-password" />
    <div class="flex justify-end gap-2">
        <a href="{{ route('configuracion.acceso.index') }}" class="inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]">Cancelar</a>
        <x-ui.boton tipo="submit">Ingresar</x-ui.boton>
    </div>
</form>
@endsection
