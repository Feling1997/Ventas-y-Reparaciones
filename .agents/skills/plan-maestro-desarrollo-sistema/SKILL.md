---
name: plan-maestro-desarrollo-sistema
description: Crear o reorganizar requisitos, tareas y dependencias al solicitar planificación, priorización o reanudación con información insuficiente. Implementar una tarea ya definida usa su contexto y AGENTS.md.
---

# Planificación del proyecto

Trabajar con solicitudes, fuentes y decisiones confirmadas. Conservar IDs, criterios, dependencias y evidencia; las propuestas requieren autorización para ejecutarse.

Leer las fuentes y requerimientos originales durante el relevamiento e incorporar sus reglas y criterios al plan. Después, usar el plan como referencia de ejecución; releer los originales solo por pedido expreso del usuario. Consultar las dudas que el plan no resuelva.

- Preparar un proyecto: consultar [preparación inicial](references/flujo-de-trabajo.md#preparación-inicial), incluidas fuentes y stack pendientes.
- Crear o reorganizar el plan: usar las plantillas y el [esquema](references/plan-schema.md); sus catorce campos siguen siendo obligatorios.
- Retomar con información insuficiente: consultar [reanudación](references/flujo-de-trabajo.md#reanudación) y contrastar solo los cambios pertinentes.

Al tomar una tarea autorizada, antes de investigar o trabajar, ejecutar `roadmap.py claim ID --owner "identificador único del chat"`. El comando reserva entre worktrees del mismo repositorio Git, registra EN_CURSO con responsable y fechas y devuelve el contexto. Si no existe, crearla primero; si ya está reservada o EN_CURSO, no tomarla. Al finalizar o interrumpir, actualizar y validar el plan y ejecutar `roadmap.py release ID --owner "el mismo identificador"` desde el mismo worktree. Al retomar una tarea PARCIAL, conservar el inicio original. La reserva es local y cooperativa; no cubre clones o máquinas independientes. Para una tarea existente, el contexto de `roadmap.py task ID` y las instrucciones del proyecto son suficientes si no aparecen contradicciones. Actualizar los campos que cambiaron y guardar evidencia breve. Las decisiones materiales y los informes extensos se enlazan desde su ubicación, sin duplicarlos en la tarea.

## Reglas propias de este proyecto

Personalización del Sistema de Ventas y Reparaciones (2026-11-26); conservarla al actualizar el kit. Al crear o reorganizar tareas de interfaz o código:

- Las tareas de pantalla indican el contexto, el componente Livewire en `src/<Contexto>/UI/Livewire/`, el caso de uso que invoca y la ausencia de JavaScript propio ([DEC-2026-11-26-04](../../../docs/decisiones/DEC-2026-11-26-04.md)). La apariencia es solo Tailwind CSS ([DEC-2026-11-26-01](../../../docs/decisiones/DEC-2026-11-26-01.md)).
- Los criterios de aceptación de toda tarea que toque PHP incluyen el cumplimiento de un solo inicio y un solo final ([DEC-2026-11-26-02](../../../docs/decisiones/DEC-2026-11-26-02.md)): un `return` por función y sin `exit`/`die`/`dd`/`abort`/`goto`; `throw` y `catch` están permitidos ([DEC-2026-11-26-05](../../../docs/decisiones/DEC-2026-11-26-05.md)).
- La migración de pantallas se divide por contexto y conserva rutas y permisos.
