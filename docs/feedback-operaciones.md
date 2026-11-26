# Feedback de operaciones

## Mecanismo compartido

`resources/views/components/alerta-global.blade.php`, ya incluido una vez por `layouts/app.blade.php`, carga `public/js/operaciones-erp.js`. El layout no necesita otra inclusión.

Un solo aviso superior centrado: procesando con spinner, éxito verde (3,2 segundos), error rojo y advertencia ámbar (7 segundos, con cierre). Desvanecimiento de 180 ms, regiones accesibles y ancho adaptable. Los mensajes se escriben como texto y se filtran detalles técnicos crudos.

API para las mutaciones existentes:

```js
const respuesta = await window.operacionesERP.solicitar(url, opcionesFetch, {
    control: boton, // Opcional; el evento de submit/clic también identifica el control.
    procesando: 'Guardando...',
    exito: 'Guardado correctamente.',
});
```

Conserva el transporte y los datos enviados. GET pasa sin feedback ni bloqueo. Deshabilita el control de la operación y evita repetir el submit y solicitudes idénticas pendientes. Permite otras acciones y cancelar/navegar. Finalmente restaura controles. Un límite de espera de 60 segundos termina solicitudes detenidas.

No declara éxito ante HTTP de error, JSON inválido, redirección de sesión o fallo semántico (`ok: false`, `success: false`, `error`, estado de error). Un fallo semántico HTTP 200 se adapta a una respuesta de error **sólo en el cliente**, conservando el payload, para que los handlers existentes no sigan su rama de éxito. No cambia contratos ni respuestas del servidor. Los errores de transporte generan una respuesta de error segura; los errores de campos siguen disponibles.

`mostrarAlertaGlobal` y `ocultarAlertaGlobal` siguen disponibles. La API no reproduce audio.

## Inventario integrado

Todas estas pantallas usan AJAX existente; las que empleaban modales los conservan.

| Vista, bajo `resources/views/` | Acciones |
| --- | --- |
| `productos/index.blade.php` | Crear, editar, activar/desactivar, eliminar; incluye los datos de listas/asociaciones que ya guardaba el formulario. |
| `stock/index.blade.php` | Alta, editar, estado, eliminar, ajuste de cantidad, marcar alertas individuales/todas como leídas. |
| `clientes/index.blade.php` | Crear, editar, estado y eliminar. |
| `contactos/index.blade.php` | Crear, editar y desactivar. |
| `ventas/nueva.blade.php` | Únicamente confirmación comercial: venta o presupuesto. Mantiene un sonido por error. |
| `cuentas-corrientes/index.blade.php` | Registrar pago, marcar vencimientos individuales/todos como leídos. |
| `cuentas-corrientes/recibos.blade.php` | Anular recibo, conservando la confirmación existente. |
| `usuarios/index.blade.php` | Alta/edición con estado y permisos/rol ya incluidos en el formulario, y cambio de clave propia existente. Conserva el aviso confirmado al recargar. |
| `configuracion/index.blade.php` | Guardar financiación. |
| `configuracion/ventas.blade.php` | Guardar configuración de ventas. |
| `configuracion/acceso.blade.php` | Guardar configuración de acceso. |
| `configuracion/funcionalidades.blade.php` | Guardar funcionalidades. |
| `configuracion/monedas.blade.php` | Alta, edición y cambios de monedas mediante el guardado existente. |
| `reparaciones/index.blade.php` | Crear, editar, eliminar, entregar, agregar/eliminar adjuntos y ocultar sugerencia de contacto. |
| `reparaciones/equipos.blade.php` | Crear/editar equipos. |
| `reparaciones/configuracion.blade.php` | Guardar; reemplaza su aviso independiente y conserva validaciones y guardia de doble envío. |
| `instalacion/index.blade.php` | Preparar instalación y guardar modo. Evalúa también estados ERROR/WARNING anidados. |
| `backups/index.blade.php` | Crear backup/subir Backblaze. Inicio es informativo; sólo el estado `completado` del job habilita el aviso de finalización. |

Se retiraron resultados generales inferiores duplicados. Permanecen errores útiles de campos, confirmaciones, estados de filas y progreso de jobs. No se alteraron PIN, paginación, búsquedas, cálculos ni datos de negocio.

## Formularios tradicionales y flashes

El componente representa `success`, `exito`, `error`, `danger`, `warning`, `advertencia`, `status`, `message` y `mensaje`. Prioriza error/advertencia para mantener un aviso principal. `status/message/mensaje` son informativos cuando no indican un tipo explícito.

Un formulario POST tradicional puede optar al procesamiento con `data-feedback-operacion="Guardando..."`: mantiene su navegación nativa, el valor del submitter y muestra el flash del servidor después del redirect. No convierte POST a AJAX. Recupera sus controles al volver mediante la caché de navegación.

En el inventario actual no hay POST/redirect de negocio expuesto que requiera adaptar: los POST tradicionales encontrados son login, acceso administrativo y logout, excluidos por la restricción de autenticación. La integración tradicional se verificó con un formulario simulado.

## Exclusiones del inventario

- Carrito de Nueva Venta: agregar, modificar, quitar y vaciar quedan fuera por instrucción expresa; mantienen su feedback rápido y audio.
- Presupuestos: los endpoints independientes POST/PUT/DELETE no tienen controles mutables conectados en las vistas actuales. La creación operativa desde la confirmación del POS sí está integrada.
- Usuarios: endpoints independientes de eliminación, gestión de biblioteca de roles y activar/quitar permisos de rol no tienen acciones independientes conectadas en la vista actual. El guardado operativo del formulario sí usa el helper.
- Backups: DELETE de archivos no tiene botón conectado en su vista actual.
- Importaciones y exportaciones POST: existen endpoints, pero no formularios/botones conectados a ellos en la pantalla actual de reportes. Sus descargas GET no son mutaciones; mantienen su comportamiento y usan el estilo global cuando ya mostraban avisos.
- Proveedores, compras, encargos y un CRUD independiente de listas de precios: no se encontraron acciones operativas en el inventario inicial; no se implementaron módulos nuevos.
- Lecturas, filtros, autocompletados, paginación y autenticación: fuera del alcance de mutaciones de negocio.

No se dejaron fuera otras acciones de interfaz mutables del inventario inicial.

## Validación

- `tests/Js/operaciones-erp.test.mjs`: 29 pruebas/subpruebas aprobadas. Estados, duración/cierre, deduplicación, concurrencia, restauración, HTTP 422, HTTP 200 fallido, red, timeout, mensajes seguros, flashes, POST nativo simulado, jobs, llamadas reales extraídas de 18 vistas con transporte simulado y handler de confirmación de venta/presupuesto con un solo sonido de error.
- `tests/Js/reparaciones-interfaz.test.mjs`: 7 aprobadas; adaptado al aviso compartido.
- `tests/Js/nueva-venta-pos.test.mjs`: 11 aprobadas.
- Compilación de vistas Blade aprobada y sintaxis PHP del componente compilado verificada.
- `git diff --check`: aprobado.
- No se ejecutó la suite completa: no hubo cambios de dominio/controladores; se verificaron las partes modificadas sin conectar pruebas a datos comerciales.
- Navegador y consola: **pendientes**. La URL local rechazó la conexión; se inició el servidor temporal, pero la herramienta bloqueó recuperar la pestaña de error. No se insistió ni se afirmó validación visual. Se detuvo el servidor temporal al terminar.
- Fixtures en base de datos: **0**. No se confirmaron ventas, ajustó stock, modificaron cuentas, usuarios/configuraciones ni generaron backups de prueba.

Cambios limitados al JavaScript compartido, componente Blade, las 18 vistas enumeradas, pruebas y este informe. Sin paquetes, migraciones, esquema, rutas, cambios contables, monetarios, de permisos o reglas comerciales. Se preservó el diff preexistente.
