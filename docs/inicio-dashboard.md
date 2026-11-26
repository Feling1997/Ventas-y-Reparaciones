# Inicio del ERP

Implementación cerrada sobre el diff existente el 10/10/2026. Validación visual pendiente por login.

## Navegación y presentación

- Ruta: **GET /inicio**, nombre `inicio.index`, protegida por autenticación y el middleware existente de permisos de rutas.
- Primera opción del sidebar de ambos contextos, con `bi-house-door`, enlace activo y clases existentes de expansión/contracción. No se reemplazó el menú ni su JavaScript. Se añadió un estilo limitado al enlace Inicio para conservar el color del sidebar frente al estilo global de enlaces.
- La raíz `/` conserva su resolver. Login y acceso local llevan por defecto a `/inicio`. El usuario técnico Sistema conserva `/configuracion/funcionalidades`; una URL intencional existente en sesión mantiene prioridad. No se cambiaron reglas de autenticación ni permisos centrales.
- Bootstrap y componentes actuales, tarjetas compactas y colores contenidos, tomando como referencia la organización de [AdminLTE 4](https://adminlte.io/themes/v4/). No se instaló AdminLTE, Tailwind ni otra dependencia.
- CSS propio limitado a `.inicio-panel`, grilla automática, gráfico flexible y tabla con desplazamiento interno. No hay JavaScript nuevo, polling, AJAX ni caché persistente.
- Fecha y jornada según `config('app.timezone')`, que actualmente define UTC. No se cambió la zona de la instalación.

## Indicadores y autorización

Inicio no requiere un permiso nuevo: el contenido se autoriza antes de consultar datos. Un usuario sin permisos comerciales obtiene bienvenida y sólo sus accesos autorizados. Ante fallo de autorización no se consultan indicadores.

| Contenido | Fuente existente | Permisos y módulos |
|---|---|---|
| Ventas del día y unidades | `EstadisticasRepository::resumenVentas` | Ventas habilitado + `ventas.ver` |
| Importe por moneda y ganancia estimada | `EstadisticasRepository::importesVentas` | Ventas y Estadísticas habilitados + `ventas.ver` + `estadisticas.ver` |
| Cantidad diaria, últimos 7 días | `EstadisticasRepository::evolucionVentas` | Ventas habilitado + `ventas.ver` |
| Actividad reciente | `VentaRepository::consultar`, máximo 5 ventas de los últimos 7 días | Ventas habilitado + `ventas.ver`, igual que consultar ventas |
| Productos con stock crítico y aviso | `EstadisticasRepository::situacionStock`, campo `bajo_minimo` | Stock habilitado + `stock.ver` |

Se utiliza `EstadoFuncionalidades`, `PermisoRepository` y la identificación existente de Sistema. El técnico mantiene el tratamiento especial de permisos, pero no ve indicadores de módulos deshabilitados. El acceso a detalles de venta conserva `ventas.ver`. Los nombres de clientes de la actividad pertenecen al mismo conjunto que ya permite la consulta de ventas.

Accesos rápidos: Nueva venta (`ventas.crear`), Productos (`productos.ver`), Clientes (`clientes.ver`), Stock (`stock.ver`), Presupuestos (`presupuestos.ver`), Cuentas corrientes (`cuentascorrientes.ver`). Cada uno exige módulo habilitado, permiso y ruta existente. No se agregaron accesos indiscriminados.

## Datos y reglas preservadas

- Importes separados por contexto monetario histórico: código, símbolo, decimales y separadores persistidos. No hay conversiones con tasas actuales ni suma entre divisas. El formato lo resuelve `FormateadorMoneda` con `ContextoMonetario`.
- Ganancia: criterio existente `subtotal - costo_unit × cantidad`, usando el costo guardado en el detalle. No consulta el costo actual del producto. Se acotó el subquery de esta consulta compartida al período solicitado, conservando su resultado, para evitar agregar toda la historia en cada carga de Inicio.
- El gráfico suma **cantidades de operaciones**, nunca dinero. Completa los siete días con cero sólo cuando la consulta fue correcta. No representa un cero como una barra con altura ficticia.
- Stock crítico: regla existente de productos y stock activos, con cantidad menor o igual al mínimo. No se creó un segundo cálculo ni un sistema de alertas.
- Actividad limitada a cinco registros y siete días, con fecha, identificación, cliente, total histórico por moneda y estado existente.
- **Limitación conservada:** la consulta actual de ventas devuelve `REGISTRADA`; no define una regla de anulación comercial. Inicio reutiliza exactamente esa semántica y no inventa columnas ni exclusiones. No se confunden estados fiscales ni anulaciones de recibos con anulaciones de ventas. Resolver una futura anulación comercial está fuera de esta tarea.
- Fallos e indicadores incompletos se presentan como “No disponible”, sin detalles internos y sin convertirlos en cero. Ganancias negativas o inexistentes no se resaltan en verde. Los módulos ocultos no reservan tarjetas vacías.

## Arquitectura y rendimiento

Controlador delgado; composición y autorización en Aplicación; puerto de consultas en Dominio; adaptador que delega en los repositorios existentes. El adaptador resuelve las consultas al invocarlas, permitiendo manejar fallos por sección y no cargar datos de módulos sin autorización.

No se llama al caso de uso completo de Estadísticas ni a rankings/comparaciones innecesarias. Una carga autorizada completa hace una consulta de resumen, una de importes, una de evolución, una de stock y las dos consultas existentes de actividad (conteo y listado). Sin N+1 por filas del dashboard; sin caché persistente. El sidebar conserva sus consultas y comportamiento previos.

## Archivos creados

- `app/Http/Controllers/Inicio/InicioController.php`
- `app/Providers/InicioServiceProvider.php`
- `src/Inicio/Domain/Repositorios/ResumenInicioRepository.php`
- `src/Inicio/Application/AutorizarInicio.php`
- `src/Inicio/Application/ConsultarInicio.php`
- `src/Inicio/Infrastructure/ResumenInicioExistenteRepository.php`
- `src/Inicio/Infrastructure/RutasInicio.php`
- `resources/views/inicio/index.blade.php`
- `public/css/inicio.css`
- `tests/Feature/Inicio/InicioTest.php`
- `docs/inicio-dashboard.md`

## Archivos modificados respecto del estado previo a Inicio

- `bootstrap/providers.php`: registro del proveedor.
- `routes/web.php`: controlador y ruta protegida.
- `resources/views/layouts/app.blade.php`: primera entrada Inicio, estado activo, estilos del enlace y punto de extensión de estilos.
- `src/Auth/Application/ResolverRutaInicial.php`: destino operativo por defecto; excepción Sistema conservada.
- `src/Estadisticas/Infrastructure/MySQLEstadisticasRepository.php`: filtro temporal del agregado de detalles, sin cambiar el criterio de ganancia.

El resto del diff previo se conservó. No se modificaron Backups, Diagnóstico, Reparaciones, precios, datos históricos ni configuración comercial para esta tarea. Sin migraciones ni cambios de dependencias.

## Validaciones

- `phpunit tests/Feature/Inicio/InicioTest.php tests/Unit/Auth/IniciarAccesoLocalTest.php`: **16 pruebas aprobadas, 103 aserciones**. Tras el ajuste final del enlace se repitió únicamente su prueba de integración: 1 aprobada, 8 aserciones.
- Fixtures SQLite `:memory:` y repositorios simulados. Todas las conexiones Laravel del test se sustituyen por SQLite antes de consultar. Las consultas comerciales se prueban además con `PRAGMA query_only = ON`: no pueden escribir sobre sus fixtures.
- Cubiertos: HTTP protegido, primera opción/estado activo, login predeterminado e intencional, acceso local, elevación administrativa y retorno, destino Sistema, vendedor limitado, módulos deshabilitados, consultas no ejecutadas sin permiso, multimoneda, costo histórico independiente del costo actual, gráfico con días vacíos, actividad acotada, errores sin secretos, respuesta incompleta y ganancia negativa.
- `php -l`: 12 archivos PHP de Inicio/integración/pruebas sin errores.
- `view:clear` y `view:cache`: correctos; caché de vistas regenerada después del ajuste final.
- `route:list --path=inicio -v`: confirma GET /inicio y ambos middleware.
- `git diff --check`: correcto.
- Navegador: único intento a `/inicio` redirigió a `/login`. No se eludió autenticación ni se reintentó. **Pendientes manuales:** visualización autenticada, escritorio/notebook/tablet/móvil, sidebar abierto/cerrado y consola del dashboard. No se afirma “0 errores de consola” sin haber llegado a Inicio.
- No se ejecutó la suite completa: su configuración general utiliza MySQL real. Las pruebas de esta tarea sí están aisladas.
- **Residuos de fixtures: 0**; bases sólo en memoria, sin registros ni archivos comerciales creados, sin credenciales de prueba persistidas. Servidor temporal detenido. Los archivos de implementación, documentación y caché normal de Blade son entregables, no fixtures.
# Actualización visual del 11/10/2026

La presentación anterior fue sustituida por los recursos originales de AdminLTE 4.10.0 exclusivamente en Inicio. Ver [instalación, dependencias, aislamiento y validaciones](inicio-adminlte4.md). Las reglas de datos, permisos y navegación descritas abajo siguen vigentes; las referencias al gráfico CSS y ausencia de dependencias describen la implementación anterior.

