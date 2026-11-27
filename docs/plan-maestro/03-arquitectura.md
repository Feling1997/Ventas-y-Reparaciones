# Arquitectura hexagonal: correcciones derivadas de INI-002

## Propósito y fuentes

Llevar el código existente a la arquitectura hexagonal acordada sin dejar de funcionar. Fuentes: [informe INI-002](informes/INI-002.md), DEC-2026-11-26-06, DEC-2026-11-26-07 y DEC-2026-11-26-08, y la [arquitectura](../arquitectura/README.md).

## Lenguaje y fronteras

Contextos, datos propios y contratos según las secciones 6 y 7 del informe INI-002. La agrupación de Productos, Stock, ListasPrecios y UnidadesMedida como «Catálogo» está pendiente de decisión del usuario.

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

### [PENDIENTE] ARQ-002 — Unificar usuarios en Core/Usuarios y retirar src/Usuarios

- **Capa:** SOLICITADO
- **Fuente:** DEC-2026-11-26-07, respuesta del usuario del 2026-11-26
- **Contexto propietario:** Identidad y acceso (Core/Usuarios)
- **Dependencias:** INI-002
- **Alcance:** redirigir login (AutenticarUsuario), administración de usuarios (UsuariosController) y la escritura de Ventas sobre usuarios a contratos de Core/Usuarios; luego retirar src/Usuarios
- **Fuera de alcance:** cambiar la tabla usuarios, contraseñas o permisos existentes
- **Invariantes:** todo usuario que hoy inicia sesión lo sigue haciendo con la misma clave y los mismos permisos; el comando usuarios:restablecer-acceso sigue funcionando
- **Contratos y archivos previstos:** src/Auth/Application, src/Core/Usuarios, app/Http/Controllers/Usuarios, src/Ventas/Infrastructure/MySQLVentaRepository.php, src/Usuarios (a retirar)
- **Criterios de aceptación:** ningún import de Ventas\Usuarios en src ni en app; pruebas de login (legacy y core), jerarquía de usuarios, acceso local y administrativo en verde; suite completa sin regresiones
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** inventariar los usos de Ventas\Usuarios y comparar las reglas del modelo legacy con Core/Usuarios
- **Evidencia actual:** dos modelos sobre la tabla usuarios (informe INI-002, sección 5)

### [PENDIENTE] ARQ-003 — Puertos para que Application de Reparaciones no dependa de Eloquent ni de Laravel

- **Capa:** PROPUESTO
- **Fuente:** informe INI-002, sección 3; requiere autorización del usuario
- **Contexto propietario:** Reparaciones
- **Dependencias:** INI-002
- **Alcance:** definir en Domain los repositorios y servicios (almacenamiento de adjuntos, caché de estados, reloj) que hoy usan 19 casos de uso, implementarlos en Infrastructure con los modelos existentes y adaptar los casos de uso
- **Fuera de alcance:** cambiar tablas, rutas o pantallas
- **Invariantes:** mismos resultados, tickets y auditoría; un solo inicio y un solo final
- **Contratos y archivos previstos:** src/Reparaciones/Domain/Repositorios, src/Reparaciones/Infrastructure, src/Reparaciones/Application, app/Providers/ReparacionesServiceProvider.php
- **Criterios de aceptación:** ningún import de Illuminate ni de Infrastructure en src/Reparaciones/Application; pruebas de Reparaciones nuevas y existentes en verde; suite completa sin regresiones
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** pedir autorización al usuario
- **Evidencia actual:** 19 de 24 casos de uso de Reparaciones con dependencias de Eloquent, Cache, Storage o DB

### [PENDIENTE] ARQ-004 — Puertos para Backups, Instalación, Sistema y Core/Usuarios en Application

- **Capa:** PROPUESTO
- **Fuente:** informe INI-002, sección 3; requiere autorización del usuario
- **Contexto propietario:** Operación del sistema, Configuración e Identidad
- **Dependencias:** INI-002
- **Alcance:** reemplazar en 8 casos de uso los usos directos de Artisan, File, DB, PDO, config(), now() y clases de Infrastructure por puertos con sus implementaciones
- **Fuera de alcance:** cambiar el formato o el destino de los backups
- **Invariantes:** backups, diagnóstico e instalación se comportan igual; HerramientasSistemaTest en verde
- **Contratos y archivos previstos:** src/Backups, src/Instalacion, src/Sistema, src/Core/Usuarios/Application/SincronizarUsuarioLegacy.php
- **Criterios de aceptación:** ningún import de Illuminate ni de Infrastructure en esos Application; suite completa sin regresiones
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** pedir autorización al usuario
- **Evidencia actual:** 8 casos de uso listados en el informe INI-002, sección 3

### [PENDIENTE] ARQ-005 — Contratos entre contextos en lugar de escribir tablas ajenas

- **Capa:** PROPUESTO
- **Fuente:** informe INI-002, secciones 5 y 7; requiere autorización y la decisión sobre «Catálogo»
- **Contexto propietario:** Ventas, Cuentas corrientes, Monedas, Importación y los contextos de catálogo
- **Dependencias:** INI-002
- **Alcance:** puertos Ventas→Stock/Catálogo, Ventas↔Cuentas corrientes, Monedas→recálculo de precios e Importación→casos de uso de catálogo, coordinados con TransactionManager
- **Fuera de alcance:** cambiar el modelo de datos o separar bases
- **Invariantes:** las operaciones que hoy se revierten juntas siguen haciéndolo; mismos importes y stock
- **Contratos y archivos previstos:** Domain/Repositorios de cada contexto involucrado y sus adaptadores
- **Criterios de aceptación:** ninguna escritura de la sección 5 del informe queda fuera de su contexto dueño (salvo las que se decidan expresamente); suite completa sin regresiones, incluidas las de reversión
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** que el usuario decida si Productos, Stock, ListasPrecios y UnidadesMedida forman un solo contexto
- **Evidencia actual:** 18 escrituras cruzadas listadas en el informe INI-002

### [PENDIENTE] ARQ-006 — Composición única con los providers de Laravel

- **Capa:** PROPUESTO
- **Fuente:** informe INI-002, sección 1; requiere autorización del usuario
- **Contexto propietario:** composición de la aplicación
- **Dependencias:** UI-002
- **Alcance:** trasladar por contexto los enlaces del Container propio y de las clases Registro* a providers de Laravel, a medida que se migre su UI
- **Fuera de alcance:** cambiar casos de uso
- **Invariantes:** cada interfaz resuelve la misma implementación que hoy
- **Contratos y archivos previstos:** app/Providers, src/*/Infrastructure/Registro*.php, src/Core/Infrastructure/Container/Container.php
- **Criterios de aceptación:** por contexto migrado, sin uso del Container propio y con la suite en verde
- **Responsable:** sin asignar
- **Fecha de inicio:** pendiente
- **Última actualización:** 2026-11-26
- **Próximo paso:** pedir autorización junto con UI-002
- **Evidencia actual:** Container propio usado en 20 archivos y 17 clases Registro*
