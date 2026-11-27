# Decisiones de Sistema de Ventas y Reparaciones

Registrar decisiones confirmadas y preguntas pendientes con fuente y fecha usando [la plantilla](../plantillas/decision.md). Una pregunta no es una decisión adoptada. La arquitectura hexagonal con DDD es la base del arranque; el stack se consulta y se registra en la ficha.

No hay decisiones comerciales inferidas por la instalación. Las exclusiones explícitas reciben un ID `DEC-AAAA-MM-DD-NN`, referenciado desde las tareas afectadas. Al sustituir una decisión, conservar la anterior y explicar qué cambió.

Este registro conserva las decisiones materiales; enlazarlas desde las tareas sin duplicar allí el análisis. Una modificación rutinaria no crea una decisión por defecto: usar los criterios del [flujo](../../.agents/skills/plan-maestro-desarrollo-sistema/references/flujo-de-trabajo.md#ubicación-principal-de-la-información).

## Registro

| ID | Asunto | Estado |
| --- | --- | --- |
| [DEC-2026-11-26-01](DEC-2026-11-26-01.md) | Tailwind CSS reemplaza a AdminLTE 4 como base visual | confirmada |
| [DEC-2026-11-26-02](DEC-2026-11-26-02.md) | Un solo inicio y un solo final: un `return` por función, sin `exit`/`die`/`dd`/`abort`/`goto` | confirmada (punto 4 sustituido) |
| [DEC-2026-11-26-05](DEC-2026-11-26-05.md) | `throw` y `catch` permitidos | confirmada |
| [DEC-2026-11-26-06](DEC-2026-11-26-06.md) | UI compartida en `src/Core/UI/` | confirmada |
| [DEC-2026-11-26-07](DEC-2026-11-26-07.md) | Unificar usuarios en `Core/Usuarios` | sustituida por DEC-2026-11-26-09 |
| [DEC-2026-11-26-08](DEC-2026-11-26-08.md) | Renombrar `src/Cuentascorrientes` a `src/CuentasCorrientes` | confirmada |
| [DEC-2026-11-26-09](DEC-2026-11-26-09.md) | Cada área de negocio en su propio contexto; `Core` solo como núcleo técnico | confirmada |

Pregunta abierta: agrupar Productos, Stock, ListasPrecios y UnidadesMedida como un único contexto «Catálogo» (informe INI-002, secciones 5 y 6). Sin decisión.
| [DEC-2026-11-26-03](DEC-2026-11-26-03.md) | UI dentro de cada contexto en `src/<Contexto>/UI/` | confirmada |
| [DEC-2026-11-26-04](DEC-2026-11-26-04.md) | Livewire 4 en todo el sistema y sin JavaScript propio | confirmada |
| [DEC-2026-11-27-01](DEC-2026-11-27-01.md) | Navegación sin recarga: todo el sistema como aplicación Livewire de una sola página (`wire:navigate`) | confirmada |
| [DEC-2026-11-27-02](DEC-2026-11-27-02.md) | Pantallas livianas: estado mínimo, listados paginados en el servidor, componentes chicos y carga diferida | confirmada |

## Historial del kit

| Fecha | Versión | Commit del kit | Perfil y raíz | Nota |
| --- | --- | --- | --- | --- |
| 2026-11-26 | Kit-AI 1.8.0 (esquema de plan 1) | `cd0fe95` de https://github.com/wj-004/Kit-AI | `laravel`, `src/` (predeterminada, sin override) | Instalación nueva: no existían `AGENTS.md`, skills ni plan. Perfil elegido por el stack observado en `composer.json`; confirmación expresa pendiente en INI-001. Respaldo y hashes previos en `.respaldos-kit/2026-11-26-pre-kit-1.8.0/`. |
| 2026-11-26 | Kit-AI 1.8.0 personalizado | — | sin cambios | Se agregaron secciones «Reglas propias de este proyecto» a `arquitectura-hexagonal-ddd/SKILL.md`, `arquitectura-hexagonal-ddd/references/laravel.md` y `plan-maestro-desarrollo-sistema/SKILL.md` (DEC-2026-11-26-01 a 04). Los hashes de `.agents/project-kit.json` siguen siendo los de la instalación; conciliar estas secciones en futuras actualizaciones del kit. |
