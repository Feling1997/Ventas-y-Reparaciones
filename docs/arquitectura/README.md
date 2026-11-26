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

Pendiente de INI-001 e INI-002: contexto propietario, lenguaje, agregados, datos, interfaces publicadas y relación con otros contextos. No crear módulos por nombres de pantallas.

## Decisiones tecnológicas

El stack y la configuración operativa viven en [la ficha](../proyecto.md). Aquí documentar fronteras, propiedad de datos y contratos, más autoload/imports/composición pertinentes a la raíz registrada. Conservar Domain/Application sin dependencias del framework. Actualizar esta arquitectura solo si cambia su contenido, sin replicar estados de las tareas.

## Verificación prevista

Precisar las invariantes y contratos a comprobar según el [flujo de pruebas](../../.agents/skills/plan-maestro-desarrollo-sistema/references/flujo-de-trabajo.md#pruebas-según-el-cambio). Un chequeo de estructura/imports no sustituye comportamiento o aceptación.

Procedimiento: [skill de arquitectura](../../.agents/skills/arquitectura-hexagonal-ddd/SKILL.md). Decisiones y sus fuentes: [registro](../decisiones/README.md).
