@extends('core::layouts.app')
@section('titulo', 'Backups del sistema')
@section('contenido')
@php
    $configBackup = $estado['configuracion'];
    $ultimo = $estado['archivos'][0] ?? null;
    $tamano = static fn ($bytes) => $bytes === null ? 'No disponible' : number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    $fecha = static fn ($valor) => $valor ? \Carbon\CarbonImmutable::parse($valor)->setTimezone($configBackup['zona'])->format('d/m/Y H:i') : 'Sin registro';
@endphp
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div><h1 class="h3 mb-1">Backups del sistema</h1><p class="small text-muted mb-0">Respaldo local de datos · {{ $configBackup['zona'] }}</p></div>
        <button type="button" id="crear-backup" class="btn btn-primary">Crear backup ahora</button>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3"><div class="erp-card p-3 h-100"><small>Último backup disponible</small><p class="fw-semibold mb-0">{{ $ultimo ? $fecha($ultimo['fecha']) : 'Sin backups' }}</p></div></div>
        <div class="col-sm-6 col-xl-3"><div class="erp-card p-3 h-100"><small>Próximo automático previsto</small><p class="fw-semibold mb-0">{{ $configBackup['automatico'] ? $fecha($estado['proximo']) : 'Desactivado' }}</p></div></div>
        <div class="col-sm-6 col-xl-3"><div class="erp-card p-3 h-100"><small>Estado local</small><p class="fw-semibold mb-0">{{ ['OK' => '✓ Correcto', 'WARNING' => '! Atención', 'ERROR' => '✕ Requiere revisión'][$estado['estado']] }}</p></div></div>
        <div class="col-sm-6 col-xl-3"><div class="erp-card p-3 h-100"><small>Espacio disponible</small><p class="fw-semibold mb-0">{{ $tamano($estado['espacio']) }}</p></div></div>
    </div>
    @foreach ($estado['problemas'] as $problema)
    <p class="small text-{{ $problema['estado'] === 'ERROR' ? 'danger' : 'warning-emphasis' }} mb-2">{{ $problema['estado'] === 'ERROR' ? '✕' : '!' }} {{ $problema['mensaje'] }}</p>
    @endforeach
    <section class="erp-card p-3 my-3"><h2 class="h5">Configuración de backup local</h2>
        <form id="configuracion-backups">
            <label class="form-label" for="backup-ruta">Ubicación de backups en el servidor</label>
            <input class="form-control mb-1" type="text" id="backup-ruta" name="ruta" value="{{ $configBackup['ruta'] }}" required maxlength="240" data-preservar-texto>
            <p class="small text-muted">Ejemplo: D:\Backups\Sistema de Ventas. La unidad debe existir; el servidor comprobará y, si corresponde, creará la carpeta.</p>
            <div class="row g-3 align-items-end">
                <div class="col-md-3"><label for="backup-auto" class="form-label">Backup automático diario</label><select name="automatico" id="backup-auto" class="form-select"><option value="0" @selected(!$configBackup['automatico'])>Desactivado</option><option value="1" @selected($configBackup['automatico'])>Activado</option></select></div>
                <div class="col-md-2"><label for="backup-hora" class="form-label">Hora</label><input type="time" name="hora" id="backup-hora" class="form-control" value="{{ $configBackup['hora'] }}" required></div>
                <div class="col-md-4"><label for="backup-zona" class="form-label">Zona horaria</label><select name="zona" id="backup-zona" class="form-select">@foreach (DateTimeZone::listIdentifiers() as $zona)<option value="{{ $zona }}" @selected($configBackup['zona'] === $zona)>{{ $zona }}</option>@endforeach</select></div>
                <div class="col-md-3"><label for="backup-retencion" class="form-label">Conservar últimos backups</label><input type="number" name="retencion" id="backup-retencion" class="form-control" min="1" max="3650" value="{{ $configBackup['retencion'] }}" required></div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Guardar configuración</button>
        </form>
        <hr><h3 class="h6">Estado de automatización</h3><p class="small">Backup automático {{ $configBackup['automatico'] ? 'configurado' : 'desactivado' }}. La evidencia del programador se muestra por separado.</p><p class="small mb-1"><strong>Última ejecución automática:</strong> {{ $fecha($estado['automatico']['fecha'] ?? null) }} · {{ $estado['automatico']['estado'] ?? 'Sin ejecución registrada' }}</p>
        <p class="small mb-1"><strong>Última señal del programador:</strong> {{ $fecha($estado['programador']['fecha'] ?? null) }}. Una señal sólo confirma una ejecución reciente, no garantiza las siguientes.</p>
        <details class="small mt-2"><summary>Activar la ejecución en Windows</summary><p class="mt-2">Configurá una tarea de Windows para ejecutar <code>php artisan schedule:run</code> cada minuto, desde la carpeta de esta instalación, aunque nadie haya iniciado sesión. Debe usar el PHP configurado para el ERP y una cuenta con acceso a las bases y permisos sobre storage y el destino. El interruptor del ERP no instala esa tarea.</p></details>
    </section>
    <section class="erp-card p-3 mb-3"><h2 class="h5">Copia externa · Backblaze</h2>
        <p class="mb-1">{{ $estado['backblaze'] ? 'Configurado' : 'No configurado' }}</p>
        <p class="small text-muted">La copia externa es opcional. Su fallo no elimina el backup local. Cuando está configurada, se sube el backup local más reciente del catálogo.</p>
        @if ($estado['backblaze'])<button type="button" id="subir-backblaze" class="btn btn-outline-primary" @disabled(!$ultimo)>Subir último backup local</button>@endif
    </section>
    <section class="erp-card p-3 mb-3"><h2 class="h5">Contenido del respaldo</h2>
        <p class="small">Se exporta una sola vez cada base física configurada. El manifiesto conserva el mapeo de las tres conexiones lógicas.</p>
        <ul class="small mb-0">@foreach ($estado['mapeo'] as $logica => $base)<li>{{ ['sistema_core' => 'Core', 'sistema_ventas' => 'Ventas', 'sistema_reparaciones' => 'Reparaciones'][$logica] }} → {{ $base['base_real'] }} · {{ $base['archivo'] }}</li>@endforeach</ul>
    </section>
    <section class="erp-card p-3 mb-3"><h2 class="h5">Backups disponibles</h2>
        <p class="small text-muted">Destino: {{ $configBackup['ruta'] }}. Sólo se administran archivos registrados por esta instalación.</p>
        <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Fecha</th><th>Origen</th><th>Tamaño</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
        @forelse ($estado['archivos'] as $archivo)
        <tr><td>{{ $fecha($archivo['fecha']) }}<br><small class="text-muted">{{ $archivo['nombre'] }}</small></td><td>{{ $archivo['origen'] === 'automatico' ? 'Automático' : 'Manual' }}</td><td>{{ $tamano($archivo['tamano']) }}</td><td>{{ $archivo['estado'] }}</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('backups.descargar', ['id' => $archivo['nombre']]) }}">Descargar</a> <button type="button" class="btn btn-sm btn-outline-danger" data-eliminar-backup="{{ $archivo['nombre'] }}">Eliminar</button></td></tr>
        @empty <tr><td colspan="5" class="text-muted">No hay backups disponibles.</td></tr> @endforelse
        </tbody></table></div>
    </section>
    <details class="erp-card p-3"><summary>Cómo restaurar un backup</summary>
        <div class="small mt-3"><p>El archivo .tar.gz contiene un dump MySQL por base física distinta, los archivos de datos encontrados y un manifiesto con el contenido exacto. No es un instalador ni realiza restauraciones automáticas.</p>
        <ol><li>Prepará una instalación compatible del ERP y guardá una copia del estado que vas a reemplazar.</li><li>Abrí el archivo con una herramienta compatible con TAR/GZIP y revisá manifiesto.json.</li><li>Con el sistema fuera de uso, un técnico debe importar los SQL de bases/ según el campo base_real del manifiesto y las conexiones de destino. Si Core, Ventas y Reparaciones comparten una base física, restaurala una sola vez; usá el archivo compartido indicado en el manifiesto.</li><li>Copiá los archivos de archivos/ respetando sus rutas relativas. Configurá por separado las credenciales, la clave de aplicación y los servicios externos.</li><li>Verificá integridad, permisos y Diagnóstico antes de volver a operar.</li></ol>
        <p class="mb-0">No incluye código/dependencias, .env, credenciales externas, sesiones/cachés/colas ni el antiguo sistema SQLite/Python. Conservá una copia independiente del código y las credenciales de instalación. El respaldo contiene datos privados: protegé su acceso. Para coordinar las tres bases, creá el backup sin operaciones comerciales simultáneas.</p></div>
    </details>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const base = @json(url('/backups'));
    const ejecutar = async (url, opciones, control, procesando) => {
        const respuesta = await window.operacionesERP.solicitar(url, {
            ...opciones, headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': token, ...opciones.headers},
        }, {control, procesando, tiempoLimite: 1800000});
        if (respuesta.ok) {
            const datos = await respuesta.json();
            if (datos.backup?.advertencia) window.mostrarAlertaGlobal(datos.backup.advertencia, 'advertencia');
            window.operacionesERP.conservarAviso();
            window.location.reload();
        }
    };
    document.getElementById('crear-backup').addEventListener('click', evento => ejecutar(base, {method: 'POST'}, evento.currentTarget, 'Creando backup...'));
    document.getElementById('configuracion-backups').addEventListener('submit', evento => {
        evento.preventDefault();
        ejecutar(base + '/configuracion', {method: 'POST', body: new FormData(evento.currentTarget)}, evento.submitter, 'Guardando configuración...');
    });
    document.getElementById('subir-backblaze')?.addEventListener('click', evento => ejecutar(base + '/backblaze', {method: 'POST'}, evento.currentTarget, 'Subiendo copia externa...'));
    document.querySelectorAll('[data-eliminar-backup]').forEach(boton => boton.addEventListener('click', () => {
        if (window.confirm('¿Eliminar este backup? Esta acción no se puede deshacer.')) ejecutar(base + '/' + encodeURIComponent(boton.dataset.eliminarBackup), {method: 'DELETE'}, boton, 'Eliminando backup...');
    }));
})();
</script>
@endpush
