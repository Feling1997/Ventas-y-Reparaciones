# Arquitectura hexagonal: correcciones derivadas de INI-002

## Propósito y fuentes

Llevar el código existente a la arquitectura hexagonal acordada sin dejar de funcionar. Fuentes: [informe INI-002](informes/INI-002.md), DEC-2026-11-26-06, DEC-2026-11-26-08 y DEC-2026-11-26-09 (que sustituye a DEC-2026-11-26-07), y la [arquitectura](../arquitectura/README.md).

## Lenguaje y fronteras

Contextos, datos propios y contratos según las secciones 6 y 7 del informe INI-002. Productos, Stock, ListasPrecios y UnidadesMedida forman el contexto «Catálogo» (DEC-2026-12-02-01, 2026-12-02).

## Reglas y recorridos

- Cada cambio conserva el comportamiento observable y se prueba con la suite completa (`php artisan test`).
- Se respaldan los archivos tocados en `.respaldos-kit/`.
- Un solo inicio y un solo final.
- Ningún traslado de código fuera de una tarea autorizada.

## Estado observado y límites

Ver el informe INI-002 (2026-11-26). Suite actual: 276 pruebas pasadas, 1 deprecación y 1 omisión que ya existían.

## Tareas

### [HECHO] ARQ-001 — Corregir mayúsculas de carpetas que no cumplen PSR-4 (CuentasCorrientes y subcarpetas de Domain)

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-08, respuesta del usuario del 2026-11-26
- **Contexto propietario:** Cuentas corrientes
- **Dependencias:** INI-002
- **Alcance:** cambiar solo las mayúsculas de src/Cuentascorrientes y de las subcarpetas de Domain en minúscula (Auth, Backups y Configuracion/repositorios; Clientes/entidades, excepciones, repositorios y servicios) en dos pasos con Git, y regenerar el autoload
- **Fuera de alcance:** cambiar el contenido, los namespaces o las tablas
- **Invariantes:** los 30 archivos conservan contenido y namespace `Ventas\CuentasCorrientes`; el historial de Git sigue los archivos
- **Contratos y archivos previstos:** src/CuentasCorrientes/** (antes src/Cuentascorrientes/**)
- **Criterios de aceptación:** la carpeta se lista como CuentasCorrientes; git status muestra renombres sin cambios de contenido; composer dump-autoload sin advertencias de PSR-4 para esas clases; php artisan test igual que antes (276 pasadas)
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno
- **Evidencia actual:** ningún archivo de src, app, routes, config, tests, composer.json ni phpunit.xml depende del nombre en minúsculas; los 30 archivos declaran Ventas\CuentasCorrientes. 2026-11-26 18:30: el usuario renombró src/CuentasCorrientes con git mv y composer dump-autoload; php artisan test dio 281 pasadas, 1 deprecación y 1 omisión que ya existían. composer informó otras 14 clases que no cumplen PSR-4 por estar en subcarpetas de Domain escritas en minúscula. 2026-11-26 18:46: el usuario renombró las 7 subcarpetas de Domain con git mv en dos pasos; composer dump-autoload ya no informa clases fuera de PSR-4 (7503 clases, antes 7484), según storage/logs/autoload.txt. Suite completa: 284 pasadas, 1 deprecación y 1 omisión que ya existían (storage/logs/pruebas-backups.txt). AnulacionRecibosCuentaCorrienteTest se corrigió para leer src/CuentasCorrientes

### [HECHO] ARQ-002 — Unificar usuarios en el contexto propio src/Usuarios

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-09 (pedido del usuario del 2026-11-26 21:22), que sustituye a DEC-2026-11-26-07
- **Contexto propietario:** Usuarios
- **Dependencias:** INI-002, ARQ-007
- **Alcance:** juntar en src/Usuarios el modelo de src/Core/Usuarios (Eloquent, RBAC y administración) y el modelo legacy de src/Usuarios (PDO); redirigir login (Auth), administración de usuarios, el comando usuarios:restablecer-acceso y la escritura de Ventas sobre usuarios a un solo conjunto de contratos; retirar el modelo duplicado
- **Fuera de alcance:** cambiar la tabla usuarios, contraseñas o permisos existentes
- **Invariantes:** todo usuario que hoy inicia sesión lo sigue haciendo con la misma clave y los mismos permisos; el comando usuarios:restablecer-acceso sigue funcionando
- **Contratos y archivos previstos:** src/Usuarios/**, src/Core/Usuarios (a retirar), src/Auth/Application, src/Ventas/Infrastructure/MySQLVentaRepository.php, app/Providers/CoreServiceProvider.php
- **Criterios de aceptación:** ningún import de Ventas\Core\Usuarios; un solo UsuarioRepository; pruebas de login, jerarquía de usuarios, acceso local y administrativo y restablecimiento en verde; suite completa sin regresiones
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-27
- **Próximo paso:** ninguno
- **Evidencia actual:** dos modelos sobre la tabla usuarios (informe INI-002, sección 5); los dos tienen una interfaz llamada UsuarioRepository con métodos distintos. Inventario del 2026-11-26: del modelo legado solo se usan el login (AutenticarUsuario, por medio de MySQLUsuarioRepository) y una prueba de Inicio; ListarUsuarios, BuscarUsuarioPorId, CrearUsuario, ActualizarUsuario, EliminarUsuario, VerificarPermisoModulo y 7 excepciones no tienen ningún uso. Etapa 1, estructural y sin cambio de comportamiento, copiada: src/Core/Usuarios pasa a src/Usuarios (namespace Ventas\Usuarios), la interfaz legada se renombra a UsuarioLegacyRepository para no chocar con UsuarioRepository, se eliminan las 13 piezas sin uso y se actualizan 33 archivos; respaldo en .respaldos-kit/2026-11-26-arq-002a/. Etapa 1 terminada el 2026-11-27 07:45: el usuario ejecutó git rm y composer dump-autoload; php artisan test dio 318 pasadas y ninguna falla; src/Core ya no contiene Usuarios. Etapa 2 copiada el 2026-11-27: AutenticarUsuario lee los usuarios con UsuarioRepository::buscarCredencialesPorUsuario (Eloquent, conexión sistema_core) y guarda en la sesión el mismo formato histórico (id, usuario, rol ADMIN/VENDEDOR, permisos por módulo); se retiran MySQLUsuarioRepository, RegistroUsuarios, UsuarioLegacyRepository, Usuario y RolUsuarioInvalidoException; pruebas nuevas AutenticarUsuarioTest (unitaria) e InicioSesionUsuarioUnicoTest (contra la base real, en transacción) cubren acceso total, módulos elegidos, ningún módulo, usuario inactivo y clave incorrecta; respaldo en .respaldos-kit/2026-11-27-arq-002b/. SincronizarUsuarioLegacy se conserva: sincroniza el rol RBAC y no depende del modelo PDO. Etapa 2 terminada el 2026-11-27 07:56: el usuario ejecutó git rm y composer dump-autoload; php artisan test dio 328 pasadas y ninguna falla (incluidas AutenticarUsuarioTest e InicioSesionUsuarioUnicoTest); el usuario confirmó que entra con su usuario. Queda un solo UsuarioRepository y ningún import de Ventas\Core\Usuarios

### [HECHO] ARQ-003 — Puertos para que Application de Reparaciones no dependa de Eloquent ni de Laravel

- **Capa:** SOLICITADO
- **Fuente:** informe INI-002, sección 3; autorizada por el usuario el 2026-12-02 22:20 («si» a seguir con ARQ-003)
- **Contexto propietario:** Reparaciones
- **Dependencias:** INI-002
- **Alcance:** definir en Domain los repositorios y servicios (almacenamiento de adjuntos, caché de estados, reloj) que hoy usan 19 casos de uso, implementarlos en Infrastructure con los modelos existentes y adaptar los casos de uso
- **Fuera de alcance:** cambiar tablas, rutas o pantallas
- **Invariantes:** mismos resultados, tickets y auditoría; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Reparaciones/Domain/Repositorios, src/Reparaciones/Infrastructure, src/Reparaciones/Application, app/Providers/ReparacionesServiceProvider.php
- **Criterios de aceptación:** ningún import de Illuminate ni de Infrastructure en src/Reparaciones/Application; pruebas de Reparaciones nuevas y existentes en verde; suite completa sin regresiones
- **Responsable:** Claude — chat session_01P8yBwguyqGu7AzR4Mx9a85
- **Fecha de inicio:** 2026-12-02
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno
- **Evidencia actual:** puertos nuevos en `src/Reparaciones/Domain`: `ReparacionRepository`, `EstadoReparacionRepository`, `EquipoRepository`, `AdjuntoRepository` (antes vacíos), `ArchivoReparacionRepository` (archivos subidos y disco), `AuditoriaReparacionRepository`, `Servicios\VerificadorSaludReparaciones` y `Servicios\EnlacesReparaciones`; adaptadores en `Infrastructure/Repositories` (Eloquent*/LaravelArchivoReparacionRepository) e `Infrastructure/Servicios` (Laravel*), enlazados en `ReparacionesServiceProvider`. Los 19 casos de uso conservan sus reglas (estados permitidos, fecha de entrega, límites de archivos, filtros y orden del listado) y piden los datos por esos puertos; el caché de estados y del resumen quedó dentro de los repositorios; el ticket escapa el texto igual que el helper de Laravel. `tests/Unit/Reparaciones/ApplicationSinFrameworkTest.php` falla ante `use Illuminate|Carbon`, `Reparaciones\Infrastructure`, fachadas o helpers de Laravel en Application. Resultado del usuario del 2026-12-02 22:45 (storage/logs/pruebas-arq003.txt): 442 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes

### [HECHO] ARQ-004 — Puertos para Backups, Instalación, Sistema y Core/Usuarios en Application

- **Capa:** SOLICITADO
- **Fuente:** informe INI-002, sección 3; autorizada por el usuario el 2026-12-02 11:09 («si» a la propuesta de empezar ARQ-004)
- **Contexto propietario:** Operación del sistema, Configuración e Identidad
- **Dependencias:** INI-002
- **Alcance:** reemplazar en 8 casos de uso los usos directos de Artisan, File, DB, PDO, config(), now() y clases de Infrastructure por puertos con sus implementaciones
- **Fuera de alcance:** cambiar el formato o el destino de los backups
- **Invariantes:** backups, diagnóstico e instalación se comportan igual; HerramientasSistemaTest en verde
- **Contratos y archivos previstos:** src/Backups, src/Instalacion, src/Sistema, src/Usuarios/Application/SincronizarUsuarioLegacy.php (Core/Usuarios pasó a src/Usuarios), src/Roles
- **Criterios de aceptación:** ningún import de Illuminate ni de Infrastructure en esos Application; suite completa sin regresiones
- **Responsable:** Claude — chat session_01P8yBwh7FVQQYaVbfBs6RRi
- **Fecha de inicio:** 2026-12-02
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno
- **Evidencia actual:** puertos nuevos en Domain: Backups (DirectorioBackups, CatalogoBackupsRepository, EstadoBackupsRepository, EntornoBackups; ExportadorBasesBackup suma mapa()), Instalacion (EntornoInstalacion) y Sistema (EntornoSistema); RolRepository suma buscarIdPorNombre. Implementaciones: DirectorioBackup, CatalogoBackups, EstadoBackups y MysqlExportadorBasesBackup los implementan; nuevas LaravelEntornoBackups, LaravelEntornoInstalacion (Artisan, File, PDO, env(), config()) y LaravelEntornoSistema (DB, config(), modelo de auditoría de Reparaciones); EloquentRolRepository::buscarIdPorNombre. Enlaces en BackupsServiceProvider y CoreServiceProvider. Los 8 casos de uso (ConfiguracionBackups, ConsultarEstadoBackups, GestionarBackups, ProgramarBackupDiario, GuardarModoReparaciones, VerificarInstalacion, GenerarDiagnosticoSistema, SincronizarUsuarioLegacy) ya no importan Illuminate ni Infrastructure ni usan config(), env(), now(), base_path() o storage_path() (now() pasó a CarbonImmutable::now(), misma zona horaria). HerramientasSistemaTest ajustada solo en los constructores, con las implementaciones reales. Resultado del usuario del 2026-12-02 11:19 (storage/logs/pruebas-arq004.txt): 438 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes

### [HECHO] ARQ-005 — Contratos entre contextos en lugar de escribir tablas ajenas

- **Capa:** SOLICITADO
- **Fuente:** informe INI-002, secciones 5 y 7; autorizada por el usuario el 2026-12-02 22:05 (eligió «ARQ-005» entre las tareas pendientes); «Catálogo» decidido en DEC-2026-12-02-01
- **Contexto propietario:** Ventas, Cuentas corrientes, Monedas, Importación y los contextos de catálogo
- **Dependencias:** INI-002
- **Alcance:** puertos Ventas→Stock/Catálogo, Ventas↔Cuentas corrientes, Monedas→recálculo de precios e Importación→casos de uso de catálogo, coordinados con TransactionManager
- **Fuera de alcance:** cambiar el modelo de datos o separar bases
- **Invariantes:** las operaciones que hoy se revierten juntas siguen haciéndolo; mismos importes y stock
- **Contratos y archivos previstos:** Domain/Repositorios de cada contexto involucrado y sus adaptadores
- **Criterios de aceptación:** ninguna escritura de la sección 5 del informe queda fuera de su contexto dueño (salvo las que se decidan expresamente); suite completa sin regresiones, incluidas las de reversión
- **Responsable:** Claude — chat session_01P8yBwh7KidjwyvuCoi67k7
- **Fecha de inicio:** 2026-12-02
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno
- **Evidencia actual:** contratos del dueño según DEC-2026-12-02-02: Ventas→Catálogo `Stock\Domain\Repositorios\DescuentoStockVentaRepository` (MySQLDescuentoStockVentaRepository); Ventas→Cuentas corrientes `CrearCuentaCorrienteVentaRepository` y `MonedaCuentaCorrienteVentaRepository`; Ventas→Usuarios `UsuarioSistemaRepository` (PdoUsuarioSistemaRepository); Cuentas corrientes→Ventas `Ventas\Domain\Repositorios\PagoVentaRepository` (MySQLPagoVentaRepository); Monedas→Catálogo `Productos\Domain\Repositorios\RecalculoPreciosMonedaRepository` (LaravelRecalculoPreciosMonedaRepository); los adaptadores de Importación que escriben catálogo pasaron a `src/Productos/Infrastructure/`. Cada adaptador usa la conexión de quien lo llama, así que lo que se revertía junto se sigue revirtiendo junto. Productos, Stock, ListasPrecios y UnidadesMedida forman «Catálogo» y pueden escribirse entre sí; Backups no escribe la base (genera el archivo); el modelo legacy de usuarios ya no existe (ARQ-002). `tests/Unit/Core/ContratosEntreContextosTest.php` vigila que no vuelvan las escrituras ajenas. Resultado del usuario del 2026-12-02 22:20 (storage/logs/pruebas-arq005.txt): 441 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes

### [HECHO] ARQ-006 — Composición única con los providers de Laravel

- **Capa:** SOLICITADO
- **Fuente:** informe INI-002, sección 1; autorizada por el usuario el 2026-12-02 21:39 (eligió «ARQ-006» entre las tareas pendientes)
- **Contexto propietario:** composición de la aplicación
- **Dependencias:** UI-002
- **Alcance:** trasladar por contexto los enlaces del Container propio y de las clases Registro* a providers de Laravel, a medida que se migre su UI
- **Fuera de alcance:** cambiar casos de uso
- **Invariantes:** cada interfaz resuelve la misma implementación que hoy
- **Contratos y archivos previstos:** app/Providers, src/*/Infrastructure/Registro*.php, src/Core/Infrastructure/Container/Container.php
- **Criterios de aceptación:** por contexto migrado, sin uso del Container propio y con la suite en verde
- **Responsable:** Claude — chat session_01P8yBwhZCTmS8VEuMa3NZrq
- **Fecha de inicio:** 2026-12-02
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno
- **Evidencia actual:** las 16 clases Registro* pasaron a providers de Laravel en app/Providers (Auth, ListasPrecios, Monedas, Clientes, Productos, Stock, Ventas, Configuracion, Presupuestos, CuentasCorrientes, Importacion, Exportaciones, Estadisticas, Impresoras, UnidadesMedida; Backups se sumó al BackupsServiceProvider existente), con los mismos enlaces (singleton/bind) y el mismo orden de carga en bootstrap/providers.php; un script comparó enlace por enlace los Registro* con los providers: iguales salvo ActualizarProducto, que en RegistroProductos apuntaba a una clase inexistente (Infrastructure\ActualizarProducto) y ahora apunta a Application\ActualizarProducto con el mismo repositorio que ya recibía por autoconstrucción. La conexión PDO compartida (DatabaseConfig, PdoConnectionFactory, PDO), antes repetida en 12 Registro*, quedó en SistemaVentasServiceProvider. CoreServiceProvider e InicioServiceProvider ya no delegan en el Container propio. Los 59 archivos de src, app/Jobs, routes y tests que lo usaban solo llamaban get() e instance(): ahora usan Illuminate\Contracts\Container\Container (mismos métodos); las dos pruebas que reejecutaban Registro* usan $this->app->register(XServiceProvider::class, true); /estado-modulos comprueba los providers. RegistroImpresoras y RegistroUnidadesMedida no se cargaban nunca: ahora tienen provider (solo agrega enlaces nuevos). El usuario borró con git rm Container.php, los 16 Registro* y src/Tools/check_backblaze_*_container.php. Resultado del usuario del 2026-12-02 22:00 (storage/logs/pruebas-arq006.txt): 438 pasadas, 0 fallas, 1 omitida y 1 deprecación ya existentes

### [HECHO] ARQ-007 — Sacar Contactos, Roles y Permisos de Core a contextos propios

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-09, pedido del usuario del 2026-11-26 21:22
- **Contexto propietario:** Contactos, Roles y Permisos
- **Dependencias:** UI-007
- **Alcance:** mover src/Core/Contactos, src/Core/Roles y src/Core/Permisos a src/Contactos, src/Roles y src/Permisos, cambiar el namespace Ventas\Core\<X> por Ventas\<X> en todo el proyecto, el prefijo de vistas de contactos y las pruebas que nombran esas rutas
- **Fuera de alcance:** cambiar comportamiento, tablas, permisos o la conexión sistema_core; Usuarios (ARQ-002)
- **Invariantes:** mismas URL, nombres de ruta, permisos y HTML; mismas tablas; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Contactos/**, src/Roles/**, src/Permisos/**, app/Providers/CoreServiceProvider.php, app/Providers/UiServiceProvider.php, routes/web.php, src/Auth, src/Configuracion, src/Core/Usuarios, tests que importan esas clases
- **Criterios de aceptación:** ningún import de Ventas\Core\Contactos, Ventas\Core\Roles ni Ventas\Core\Permisos; src/Core ya no contiene esas carpetas; php artisan test sin fallas
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno
- **Evidencia actual:** inventario del 2026-11-26: Contactos se usa desde 8 archivos fuera de su carpeta, Permisos desde 16 y Roles desde 11; no existen src/Contactos, src/Roles ni src/Permisos; las migraciones y la configuración no nombran estas clases. 2026-11-26 21:36: archivos copiados con respaldo en .respaldos-kit/2026-11-26-arq-007-008/; el usuario ejecutó git rm, composer dump-autoload y borró las carpetas vacías; php artisan test dio 318 pasadas y ninguna falla, incluida UbicacionUiTest «core no contiene contextos de negocio ni piezas sin uso»

### [HECHO] ARQ-008 — Eliminar de Core las piezas sin ningún uso

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-09 y pedido del usuario del 2026-11-26 («eliminar los archivos viejos que no se usan»)
- **Contexto propietario:** Core
- **Dependencias:** UI-007
- **Alcance:** eliminar src/Core/Auditoria, src/Core/Configuraciones, src/Core/Preferencias, src/Core/Sesiones, src/Core/Domain/Repositories/TransactionManager.php y src/Core/Infrastructure/Persistence/Mysql/PdoTransactionManager.php, con respaldo
- **Fuera de alcance:** cualquier archivo que tenga al menos un uso
- **Invariantes:** comportamiento sin cambios
- **Contratos y archivos previstos:** los 7 archivos listados
- **Criterios de aceptación:** ninguna referencia a esas clases en src, app, routes, tests, bootstrap ni config; php artisan test sin fallas
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno
- **Evidencia actual:** búsqueda del 2026-11-26: AuditoriaRepository, ConfiguracionGlobalRepository, PreferenciaRepository, SesionRepository, LaravelSessionAdapter y PdoTransactionManager no se nombran en ningún otro archivo; TransactionManager solo lo nombra PdoTransactionManager. 2026-11-26 21:36: los 7 archivos se eliminaron junto con ARQ-007 (respaldo en .respaldos-kit/2026-11-26-arq-007-008/); 318 pasadas y ninguna falla

### [HECHO] ARQ-009 — Mover los servicios de dominio de Core al contexto que los usa

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-09
- **Contexto propietario:** Productos y Configuración
- **Dependencias:** ARQ-007
- **Alcance:** mover NombreBaseProductoStock (lo usan Productos y Stock) a src/Productos/Domain/Servicios y FormatoImpresionComprobante (formato de impresión de comprobantes) a src/Configuracion/Domain/Servicios; actualizar sus usos
- **Fuera de alcance:** PresentacionVisual y OrdenamientoListado, que son ayudas técnicas sin reglas de negocio y quedan en Core
- **Invariantes:** comportamiento sin cambios
- **Contratos y archivos previstos:** src/Core/Domain/Servicios/*, src/Productos, src/Stock, src/Configuracion, src/Ventas, src/Presupuestos, src/CuentasCorrientes, src/Exportaciones, tests/Feature/Comprobantes
- **Criterios de aceptación:** src/Core/Domain/Servicios solo conserva PresentacionVisual; php artisan test sin fallas
- **Responsable:** Claude — chat session_01P8yBwf9UstV7mBHERn1Pzs
- **Fecha de inicio:** 2026-11-26
- **Última actualización:** 2026-11-26
- **Próximo paso:** ninguno
- **Evidencia actual:** inventario del 2026-11-26 (usos por carpeta). Dueño de FormatoImpresionComprobante confirmado: Configuración guarda formato_impresion (MySQLConfiguracionRepository). Copiados NombreBaseProductoStock en src/Productos/Domain/Servicios y FormatoImpresionComprobante en src/Configuracion/Domain/Servicios; 9 archivos de Ventas, Presupuestos, Cuentas corrientes, Exportaciones, Productos, Stock y Configuración, y 2 pruebas, actualizados; respaldo en .respaldos-kit/2026-11-26-arq-009/. 2026-11-26 21:39: el usuario ejecutó git rm; php artisan test dio 318 pasadas y ninguna falla; src/Core/Domain/Servicios solo conserva PresentacionVisual

### [HECHO] ARQ-010 — Ventas y Reparaciones como dos sistemas instalables por separado en una sola base

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-30-02 (pedido del usuario del 2026-11-30 09:07)
- **Contexto propietario:** Core (composición), Reparaciones, Instalación
- **Dependencias:** ARQ-007, UI-023, UI-026
- **Alcance:** una sola base para todas las conexiones; `SISTEMAS_INSTALADOS` y `config/sistemas.php` (contextos, tablas y migraciones por sistema); `SistemasInstalados` (valor de dominio) y middleware `VerificarSistemaInstalado` (404); menú, selector e Inicio según el sistema; Inicio propio de Reparaciones; Instalación con una base; quitar Reparaciones de las Funcionalidades de Ventas
- **Fuera de alcance:** renombrar tablas; unificar «Datos del negocio» de los dos sistemas; Backups (ya deduplica bases iguales)
- **Invariantes:** con los dos sistemas instalados todo funciona como antes; ningún dato se mueve ni se borra; Reparaciones no importa código de Ventas ni Ventas de Reparaciones
- **Contratos y archivos previstos:** config/sistemas.php, src/Core/Domain/Valores/SistemasInstalados.php, src/Core/UI/Http/Middleware/VerificarSistemaInstalado.php, app/Providers/{Core,Reparaciones,Ui}ServiceProvider.php, routes/web.php, src/Core/UI/Navegacion/*, src/Core/UI/Views/layouts/base.blade.php, src/Auth/Application/ResolverRutaInicial.php, src/Configuracion/Application/EstadoFuncionalidades.php, src/Instalacion/Application/VerificarInstalacion.php, src/Reparaciones/UI/{Livewire/Inicio.php,Views/livewire/inicio.blade.php,rutas.php}, src/Configuracion/UI/rutas.php
- **Criterios de aceptación:** SistemasInstaladosTest y SistemasSeparadosTest en verde; con `SISTEMAS_INSTALADOS=ventas` las rutas de Reparaciones dan 404 y al revés; suite completa sin regresiones; el usuario prueba en el navegador con un solo sistema
- **Responsable:** Claude — chat session_01P8yBwgVSTvhX96Z1gS7how
- **Fecha de inicio:** 2026-11-30
- **Última actualización:** 2026-12-02
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** el `.env` ya apuntaba CORE_DB_DATABASE y REPARACIONES_DB_DATABASE a sistema_ventas. Reparaciones y Contactos solo importan Core, Auth, Permisos, Contactos y Reparaciones. Backups ya agrupa conexiones que apuntan a la misma base física (un solo archivo). 2026-11-30 15:49: suite 398 pasadas y 2 fallas (pruebas-arq-010.txt): con un sistema sin instalar, el pedido de ingreso (302) corría antes que el 404; se corrigió con la prioridad de middleware en bootstrap/app.php (VerificarSistemaInstalado antes que VerificarAutenticacionSistema). 2026-12-02: el usuario puso `SISTEMAS_INSTALADOS=reparaciones` y se recorrió en el navegador: menú, Inicio y pantallas de Reparaciones, Usuarios, Acceso, Diagnóstico y Backups bien; las de Ventas 404. Se encontraron abiertas por dirección cuatro pantallas de Ventas (Monedas, Financiación `/configuracion`, Datos del negocio de Ventas `/configuracion/ventas` y Funcionalidades): Monedas pasa a los contextos de Ventas en config/sistemas.php y las otras tres llevan VerificarSistemaInstalado:ventas en src/Configuracion/UI/rutas.php; SistemasSeparadosTest ajustado (Monedas ya no figuraba como común: DEC-2026-11-30-02 la deja solo en Ventas). Vuelto a los dos sistemas: todo responde. Suite 431 pasadas, 0 fallas (pruebas-arq010.txt).

### [HECHO] ARQ-011 — La estructura de las tablas se arma con migraciones, no al cargar las pantallas

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-12-01-02; UI-039 (tarea aparte prevista)
- **Contexto propietario:** Stock, Ventas, ListasPrecios, Clientes, Configuracion
- **Dependencias:** UI-039
- **Alcance:** retirar las consultas de estructura en cada carga (inicializar esquema y alertas de Stock, Configuración, Listas de precios, Clientes, Ventas) y pasarlas a migraciones
- **Fuera de alcance:** cambiar nombres de tablas (registro en config/sistemas.php)
- **Invariantes:** mismas tablas y datos; ninguna pantalla consulta la estructura de la base
- **Contratos y archivos previstos:** src/Stock/Infrastructure/{MySQLStockRepository,RegistroStock}.php, src/Configuracion/Infrastructure/RegistroConfiguracion.php, src/ListasPrecios/Infrastructure/{MySQLListaPrecioRepository,RegistroListasPrecios}.php, src/Clientes/Infrastructure/{MySQLClienteRepository,RegistroClientes}.php, src/Ventas/Infrastructure/{MySQLVentaRepository,RegistroVentas}.php, database/migrations, tests/Feature/UI/SinConsultasDeEstructuraTest.php
- **Criterios de aceptación:** SinConsultasDeEstructuraTest en verde; suite sin regresiones
- **Responsable:** Claude — chat session_01P8yBwg9GWZ4YSZDgyVyDqz
- **Fecha de inicio:** 2026-12-01
- **Última actualización:** 2026-12-01
- **Próximo paso:** ninguno; tarea cerrada
- **Evidencia actual:** 2026-12-01: SinConsultasDeEstructuraTest comprueba que no existen los casos Inicializar* de Stock, Ventas y Listas de precios ni consultas de estructura en los repositorios. Productos baja a 165–216 ms por página. Suite 431 pasadas, 0 fallas (pruebas-ui042.txt).
