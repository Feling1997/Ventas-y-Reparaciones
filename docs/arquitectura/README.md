# Arquitectura de Sistema de Ventas y Reparaciones

Base acordada: arquitectura hexagonal y DDD. Perfil de adaptación: `laravel`. Los contextos de negocio y sus contratos se completan a partir de requisitos; instalar este documento no los define por inferencia.

## Organización del código por stack

Raíz registrada para esta instalación: `src/`; raíz predeterminada del perfil `laravel`: `src/`. `src/<Contexto>/{Domain,Application,Infrastructure,UI}`; configurar un prefijo PSR-4 propio hacia esta raíz.

Laravel usa `src/<Contexto>/{Domain,Application,Infrastructure,UI}`. Los servicios Go usan `internal/<contexto>/{domain,application,adapters}` y `cmd/<aplicacion>/main.go`. Flutter usa `lib/contexts/<contexto>/{domain,application,infrastructure,presentation}`, con composición en `lib/app/`; los paquetes Dart separados se justifican por aislamiento de dependencias o reutilización. En el perfil base, `src/` es provisional hasta confirmar el stack. En sistemas combinados, registrar aquí las rutas y fronteras de cada componente.

El instalador prepara la raíz con `.gitkeep` y, en Go, también `cmd/.gitkeep`; los contextos se crean al definirlos y autorizar su trabajo. Registrar solicitud, fecha y alcance de una elección distinta del perfil. Conservar las rutas heredadas y conciliar sus diferencias sin mover código automáticamente ni atribuirles una elección expresa inexistente. La composición conecta dependencias sin reglas de negocio.

## Dependencias y responsabilidades

Domain contiene invariantes y conceptos del negocio. Application coordina casos de uso con contratos del núcleo. Infrastructure implementa adaptadores externos. UI/Presentation traduce entrada y salida y delega las escrituras. La composición del proyecto conecta puertos con implementaciones.

No introducir imports del framework, ORM o SDKs dentro de Domain/Application. En Flutter con un solo paquete, verificar esta regla mediante análisis y revisión de imports; para aislar también el manifiesto del núcleo, extraerlo a un paquete Dart sin dependencia de Flutter. En Go, `internal/` en la raíz no aísla los contextos hermanos: comprobar sus imports y contratos. Elegir las fronteras transaccionales y mecanismos de entrega según invariantes. La separación por contextos no implica microservicios.

## Mapa de contextos y datos

Relevado en INI-002 el 2026-11-26. El detalle, con los datos medidos, está en el [informe INI-002](../plan-maestro/informes/INI-002.md).

- **Estado actual:** 22 carpetas de contexto en `src/` con el namespace `Ventas\<Contexto>`. Domain no tiene dependencias de framework. Hay 27 casos de uso de Application con dependencias de Laravel o de su propia infraestructura, sobre todo en Reparaciones. La UI está en `app/Http` y `resources/views`.
- **Contextos y propiedad de datos:** tabla de la sección 6 del informe. Cada tabla tiene un único contexto dueño. Un contexto escribe datos de otro solo por un contrato del dueño (interfaz en su `Domain/Repositorios`, implementada en su `Infrastructure`), en la misma transacción ([DEC-2026-12-02-02](../decisiones/DEC-2026-12-02-02.md), ARQ-005).
- **Núcleo compartido:** `Core`, solo técnico y sin reglas de negocio: contenedor, conexión a la base, ayudas de presentación y listados, y UI compartida en `src/Core/UI/` ([DEC-2026-11-26-06](../decisiones/DEC-2026-11-26-06.md) y [DEC-2026-11-26-09](../decisiones/DEC-2026-11-26-09.md)). `Monedas\Domain\Valores\ContextoMonetario` se usa como lenguaje publicado monetario.
- **Identidad y acceso:** contextos propios `Usuarios` (única fuente de usuarios), `Roles`, `Permisos` y `Auth`; `Contactos` también es un contexto propio ([DEC-2026-11-26-09](../decisiones/DEC-2026-11-26-09.md)).
- **Consultas de solo lectura:** Estadísticas, Exportaciones e Inicio pueden leer tablas de varios contextos, pero no escriben en ninguna.
- **Transacciones entre contextos:** se coordinan con `Core\Domain\Repositories\TransactionManager`, porque todas las conexiones usan la base física `sistema_ventas`.
- **UI:** `src/<Contexto>/UI/{Livewire,Views}` y `src/Core/UI/`, registradas por provider (UI-002); convención en la sección siguiente.
- **Catálogo:** Productos, Stock, ListasPrecios y UnidadesMedida forman un solo contexto, «Catálogo» ([DEC-2026-12-02-01](../decisiones/DEC-2026-12-02-01.md)); los demás lo usan por contratos. Sus carpetas y espacios de nombres no se mueven; las cuatro pueden escribir sus tablas entre sí ([DEC-2026-12-02-02](../decisiones/DEC-2026-12-02-02.md)).

## Convención de UI por contexto (UI-002)

La composición vive en `app/Providers/UiServiceProvider.php`. Su lista `CONTEXTOS` asocia un prefijo con la carpeta de `src/`; por cada uno registra:

| Carpeta | Contenido | Uso |
|---|---|---|
| `src/<Contexto>/UI/Livewire/` | Componentes Livewire, namespace `Ventas\<Contexto>\UI\Livewire` | `<livewire:<prefijo>::nombre-en-kebab />` o `Livewire::test('<prefijo>::nombre')` |
| `src/<Contexto>/UI/Views/` | Vistas Blade; las de componentes en `Views/livewire/` | `view('<prefijo>::vista')` |
| `src/<Contexto>/UI/rutas.php` | Rutas del contexto (opcional), cargadas dentro del grupo `web` | `Route::livewire('/uri', '<prefijo>::pagina')->middleware([...])->name('...')` |
| `src/<Contexto>/UI/Http/` | Solo si hace falta: controladores, middleware y requests HTTP que no son Livewire | Rutas en `routes/web.php` hasta su migración |

- Un contexto nuevo se agrega a `CONTEXTOS`; no hacen falta registros sueltos con `Livewire::component()`.
- Las páginas completas extienden `core::layouts.base` con `->extends('core::layouts.base', ['title' => '...'])->section('contenido')`.
- La UI usa los casos de uso de Application de su contexto (por el contenedor de Laravel: `app(Caso::class)`; cada contexto enlaza sus interfaces en su provider de `app/Providers`, ARQ-006). Domain y Application no importan Livewire ni Laravel.
- Componentes visuales comunes: `<x-ui.*>` de `src/Core/UI/Views/components/ui`; aviso global `<livewire:core::aviso-global />` y trait `Ventas\Core\UI\Livewire\ConAvisos` para las mutaciones.
- Conservar las URIs y los nombres de ruta existentes al migrar una pantalla. Piloto: `monedas::nombres` en `/configuracion/monedas/nombres` (`monedas.nombres`).

## Decisiones tecnológicas

El stack y la configuración operativa viven en [la ficha](../proyecto.md). Aquí documentar fronteras, propiedad de datos y contratos, más autoload/imports/composición pertinentes a la raíz registrada. Conservar Domain/Application sin dependencias del framework. Actualizar esta arquitectura solo si cambia su contenido, sin replicar estados de las tareas.

## Verificación prevista

Precisar las invariantes y contratos a comprobar según el [flujo de pruebas](../../.agents/skills/plan-maestro-desarrollo-sistema/references/flujo-de-trabajo.md#pruebas-según-el-cambio). Un chequeo de estructura/imports no sustituye comportamiento o aceptación.

Procedimiento: [skill de arquitectura](../../.agents/skills/arquitectura-hexagonal-ddd/SKILL.md). Decisiones y sus fuentes: [registro](../decisiones/README.md).
