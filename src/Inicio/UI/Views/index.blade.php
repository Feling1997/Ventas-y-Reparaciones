@extends('core::layouts.app')
@section('titulo', 'Inicio')
@section('contenido')
{{-- Documento aislado: los CSS/JS originales no alcanzan al encabezado ni al menú del ERP. --}}
<iframe id="inicio-dashboard" title="Inicio: resumen del negocio" srcdoc="{{ view('inicio::dashboard', ['inicio' => $inicio])->render() }}" style="display:block;width:100%;border:0;min-height:640px" loading="eager"></iframe>
@endsection
@push('scripts')
<script src="{{ asset('js/inicio-marco.js') }}"></script>
@endpush
