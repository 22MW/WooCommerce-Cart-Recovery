# Jefe de Proyecto

## Última actualización

2026-06-24

## Resumen humano

Auditoría completa coordinada y replanteamiento funcional/técnico consolidado. El foco pasa de release a rediseño controlado: captura ligera sin polling y restauración robusta de carritos complejos.

## Descubierto

- Rama de trabajo activa: `wcrDev`.
- `_dev/` sigue sin trackear.
- La release no está lista por bloqueos de versión/documentación, QA, seguridad y workflow.
- El usuario quiere replantear el plugin por carga JS en checkout y recuperación incompleta de propiedades en productos complejos.

## Hecho

- Auditoría completa de lectura ejecutada.
- Memoria `_dev/` consolidada con hallazgos.
- Roadmap actualizado con bloques `F1`, `F2`, `F3`, `F4`, `S1`, `QA1` y `R1`.
- Replanteamiento documentado en `roadmap.md` y `decisiones.md`.

## Pendiente

- Elegir siguiente bloque de trabajo.
- Decidir si se commitea `_dev/` en `wcrDev`.
- Resolver bloqueos antes de release.

## No volver a investigar

- No hacer release sin QA funcional y seguridad cerrada.
- No incluir `_dev/` en ZIP/deploy.
- No mezclar este plugin con otros repos.
- Dirección de replanteamiento: server-side first, JS sin polling, snapshot completo y fallback si no se puede restaurar exacto.

## Riesgos o bloqueos

- Alto: posible falta de hooks de captura registrados.
- Alto: recuperación incompleta en productos complejos si no se preserva `cart_item_data`.
- Alto: carga JS excesiva si se mantiene polling.
- Medio: PII/tokens/updater requieren endurecimiento.
- QA funcional no ejecutado.

## Próximo paso recomendado

- Ejecutar `F1` como primer bloque técnico: revisar y corregir hooks de captura documentados/no registrados, luego `F2` captura ligera sin polling.
