@extends('core::layouts.base', ['title' => 'Prueba de Livewire'])
@section('titulo', 'Prueba de Livewire')
@section('contenido')
<div class="space-y-2">
    <p class="text-sm text-slate-600">Al tocar el botón, el número debe subir sin recargar la página.</p>
    <livewire:sistema::prueba-livewire />
</div>
@endsection
