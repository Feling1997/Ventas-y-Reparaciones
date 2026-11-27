@extends('core::layouts.app')
@section('titulo', 'Prueba de Livewire')
@section('contenido')
<div class="container-fluid py-3">
    <h1 class="h3">Prueba de Livewire</h1>
    <p class="text-muted">Pantalla de comprobación de UI-005. Al tocar el botón, el número debe subir sin recargar la página.</p>
    <livewire:sistema::prueba-livewire />
</div>
@endsection
