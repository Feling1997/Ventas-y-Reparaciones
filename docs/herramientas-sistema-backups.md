# Diagnóstico y backups — cierre de implementación

## Estado comprobado

Validación del 26/09/2026, sobre el diff existente y sin cambios en datos comerciales ni configuración persistida.

- Diagnóstico: **WARNING / Atención**. PHP, extensiones, servidor MySQL, conexiones lógicas, migraciones comprobadas, almacenamiento y checks de Reparaciones: **OK**.
- Backups: advertencias reales por catálogo vacío, ausencia de señal reciente del programador y ausencia del backup automático esperado. No se fuerza el estado verde.
- Se conservan los seis eventos críticos históricos de Reparaciones de julio. Todos corresponden a `Attempt to read property "nombre" on string` al buscar/generar tickets. Se presentan con fecha, acción, descripción segura y estado histórico, separados de la salud actual. No se borraron ni se afirma que su causa esté resuelta.
- Las dos vistas usan UTF-8, tarjetas compactas, tablas adaptables y detalles técnicos colapsados. El JSON no es contenido principal. Las operaciones usan el feedback global existente.

## Configuración observada, conservada

Destino: `C:\laragon\www\PRUEBA SISTEMA DE VENTAS\Sistema-de-ventas\laravel\almacenamiento\backups`.
Automático: activado; hora: **09:17**; zona: **UTC**; retención: **30 archivos**. La zona está visible y puede cambiarse junto con la hora desde Backups. No se presupone que 09:17 UTC sea la hora local del usuario.

La ruta admite unidades locales distintas y espacios, siempre que existan la unidad y los permisos. Backend valida ruta absoluta, componentes, enlaces/redirecciones, creación, escritura, lectura y espacio disponible. Rechaza rutas públicas, de sistema, UNC, traversal y nombres reservados. Manual, automático, catálogo, descarga, eliminación y retención utilizan el mismo destino.

Cambiar de destino no mueve archivos anteriores. Los archivos ajenos y los backups sin registro firmado quedan fuera de la retención.

## Mapeo y contenido

La configuración real actual tiene **tres conexiones lógicas y una base física compartida**:

| Módulo | Conexión Laravel | Base física | Archivo único |
|---|---|---|---|
| Core | sistema_core | sistema_ventas | bases/sistema_core.sql |
| Ventas | mysql | sistema_ventas | bases/sistema_core.sql |
| Reparaciones | sistema_reparaciones | sistema_ventas | bases/sistema_core.sql |

El nombre del SQL identifica la primera conexión del grupo; su destino de restauración se determina por `base_real`, no por el nombre del archivo. La deduplicación agrupa servidor, puerto, socket, driver y base. Si una instalación utiliza bases distintas, genera un SQL por base. El manifiesto y el registro del catálogo conservan el mapeo lógico/físico sin contraseñas.

Cada TAR/GZIP contiene:

- `manifiesto.json`: versión, fecha, origen, conexiones, bases físicas, archivos SQL y lista exacta de archivos de datos.
- `bases/`: dump por base física distinta; tablas, datos, vistas, rutinas, eventos y triggers según permisos de mysqldump. La tabla configuraciones se exporta aparte omitiendo claves de secretos.
- `archivos/`: archivos existentes en `storage/app/private/reparaciones`, `storage/app/private/ventas`, `storage/app/public`, `almacenamiento/tickets` y `publico/assets/img`, conservando rutas relativas.

No incluye código/dependencias, `.env`, llaves privadas, archivos PHP, credenciales externas de configuración, sesiones, caché, colas ni el antiguo módulo Python/SQLite. Los hashes de usuarios y los datos técnicos/comerciales necesarios para restaurar siguen siendo datos privados del respaldo. No se alteró su almacenamiento.

Se comprueba apertura del comprimido, manifiesto, SQL no vacíos, tamaño y SHA-256 de la copia final antes de informar éxito. Cada archivo tiene un registro `.tar.gz.json` firmado con la clave de esta instalación. Conservar ambos y custodiar `APP_KEY` por separado: cambiar la clave impide reconocer registros antiguos en el catálogo, aunque el TAR/GZIP continúa siendo extraíble manualmente.

Descarga y eliminación requieren archivo reconocido y hash correcto. La eliminación pide confirmación. La retención conserva los N más recientes y sólo elimina archivos reconocidos dentro del directorio administrado. Un fallo de retención informa advertencia y conserva el nuevo backup válido.

## Programación diaria y Windows

Laravel ejecuta `backups:programados` cada minuto mediante Scheduler con `withoutOverlapping`. El servicio respeta activación, hora, zona, destino y retención; realiza como máximo un intento automático por fecha local. Si falla, registra ERROR y permite un backup manual; no reintenta cada minuto. Si el equipo se enciende después de la hora, intenta el respaldo pendiente de ese día. No recupera días anteriores ni funciona con el equipo apagado.

La pantalla muestra último resultado automático, última señal y próximo horario previsto. Una señal reciente sólo prueba esa invocación: no garantiza ejecuciones futuras. El interruptor del ERP **no instala una tarea de Windows**. No se instaló ni se certificó activa una tarea del sistema operativo durante esta intervención.

Para esta instalación, en **Programador de tareas → Crear tarea**:

1. Usar una cuenta de Windows con lectura del proyecto, ejecución de PHP/mysqldump, acceso MySQL y escritura en `storage`, `bootstrap/cache` y la carpeta de backups. Restringir el acceso a los backups. No hace falta administrador si esos permisos ya existen.
2. Elegir «Ejecutar tanto si el usuario inició sesión como si no». El administrador debe proporcionar las credenciales de Windows directamente al programador cuando éste las solicite.
3. Desencadenador diario, repetir **cada 1 minuto**, duración **indefinidamente**. Activar la tarea y permitir ejecución a petición; evitar instancias simultáneas. Si corresponde a la operación del equipo, habilitar ejecución tras un inicio programado omitido.
4. Acción «Iniciar un programa», con estos campos:

| Campo | Valor de esta instalación |
|---|---|
| Programa | `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe` |
| Argumentos | `artisan schedule:run --no-interaction` |
| Iniciar en | `C:\laragon\www\PRUEBA SISTEMA DE VENTAS\Sistema-de-ventas\laravel` |

En otra instalación, sustituir **ambas rutas** por su PHP real y la carpeta que contiene `artisan`. No copiar rutas personales como configuración universal. Usar un PHP CLI con PDO MySQL y Phar/GZIP; mysqldump se busca en PATH/Laragon o en `BACKUP_MYSQLDUMP`. Ejecutable detectado aquí: `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe`.

Para comprobar la configuración sin generar backups: `php artisan schedule:list`. Para comprobar la tarea instalada, revisar historial/resultado en Windows y la señal reciente en Backups. **Ejecutar `schedule:run` o `backups:programados` puede crear un backup si ya corresponde por horario**. Hacerlo sólo en el momento operativo elegido. Verificar posteriormente archivo, fecha, resultado y catálogo; un código 0 de Windows por sí solo no confirma una copia.

## Restauración

1. Preparar una instalación compatible y una copia del estado que se reemplazará. Realizar el procedimiento con el ERP fuera de uso.
2. Extraer el TAR/GZIP en una carpeta protegida y revisar el manifiesto y el mapeo de conexiones.
3. Importar **una sola vez cada archivo SQL único** a su base física de destino. Actualmente Core/Ventas/Reparaciones comparten `sistema_ventas`: no crear tres bases ni importar tres veces sobre la misma.
4. Reponer `archivos/` respetando las rutas relativas. Preparar las tablas transitorias de sesiones/caché/colas desde la instalación compatible, si se utilizan; no están en el dump. Configurar credenciales, servicios externos y clave de aplicación por separado.
5. Verificar integridad, permisos y Diagnóstico antes de habilitar operaciones. No se implementa ni se ejecutó restauración automática.

Los snapshots son independientes entre bases físicas y los archivos se copian durante la ejecución. Para una copia coordinada, programar fuera del horario de operaciones y evitar cambios concurrentes, especialmente con tablas no transaccionales.

## Backblaze

Actualmente **no configurado**: la pantalla no muestra un botón de subida funcional. No se realizó conexión externa. Se reutilizan las claves existentes de habilitación, key ID, application key, bucket ID y prefijo; el bucket debe contener el ID de B2. Mantener secretos fuera de capturas/documentación. Cuando esté configurado, la subida exige confirmación real del proveedor; su fallo conserva el backup local.

## Evidencia y límites

- Pruebas finales PHP: **14 aprobadas, 62 aserciones**; la prueba real optativa quedó omitida deliberadamente. Cubren configuración, rutas, catálogo, generación con fixtures, retención, errores, exclusión mutua, scheduler, diagnóstico, permisos, B2 no configurado y mapeo deduplicado.
- Pruebas JavaScript: **29 aprobadas**, incluida la llamada real al feedback desde la vista de Backups. No se cambió el componente global.
- Prueba real previa: aprobada el 24/09/2026, **267.365 bytes**, 4 archivos de datos, apertura/catálogo/eliminación verificados, 17 aserciones. Evidencia: `prueba-backup-controlado.json`. Esa evidencia corresponde al formato anterior con tres dumps redundantes; la deduplicación posterior se verificó con fixtures y no se presenta como una segunda prueba real.
- PHP lint: 23 archivos de esta tarea sin errores. `view:clear` y `view:cache`: correctos. `git diff --check`: sin errores; avisos de conversión CRLF/LF en archivos previos del diff.
- Navegador: único intento final a Diagnóstico redirigió al login. Revisión visual de ambas pantallas, acciones reales desde UI y consola: **pendientes manuales**, sin afirmar cero errores observados en esas pantallas. Servidor temporal detenido.
- Suite completa no ejecutada: la configuración de pruebas apunta a la base real y hay pruebas que escriben datos. Se priorizaron pruebas aisladas sin modificaciones comerciales.
- Respaldo real de prueba eliminado y ningún directorio `storage/framework/prueba-backups-*` restante. La prueba utilizó repositorio de configuración simulado, por lo que no alteró la configuración persistida. No se restauraron bases ni se cambiaron datos comerciales. Residuos del backup de prueba: **0**.

## Archivos de esta implementación

Backend: `src/Backups/Application/{ConfiguracionBackups,ConsultarEstadoBackups,GestionarBackups,ProgramarBackupDiario}.php`, `src/Backups/Infrastructure/{CatalogoBackups,DirectorioBackup,EstadoBackups,MysqlExportadorBasesBackup}.php`, contrato `ExportadorBasesBackup`, `app/Providers/BackupsServiceProvider.php`, `config/backups.php`, controlador Backups y jobs Crear/Subir.

Integración: `bootstrap/providers.php`, `routes/web.php`, `routes/console.php`, middleware `VerificarPermisoRutaSistema`, defaults de `MySQLConfiguracionRepository`. Diagnóstico: `GenerarDiagnosticoSistema`, `PresentarDiagnosticoSistema`; CLI manual: `CrearBackupSistema`.

Presentación: `resources/views/sistema/diagnostico.blade.php`, `resources/views/backups/index.blade.php`. Pruebas: `tests/Unit/Backups/HerramientasSistemaTest.php`, ajuste de fixture en `tests/Js/operaciones-erp.test.mjs`. Los demás cambios previos del workspace se conservaron.
