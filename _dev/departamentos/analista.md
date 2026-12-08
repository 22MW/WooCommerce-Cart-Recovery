# Analista

## Última actualización

2026-06-24

## Resumen humano

El replanteamiento funcional queda definido: el plugin debe ser más ligero en checkout y recuperar carritos complejos con propiedades completas.

## Descubierto

- Problema funcional principal: JS pesado observando checkout con frecuencia.
- Problema funcional crítico: productos con bookings, variaciones, tallas, colores o addons pueden recuperarse sin sus propiedades originales.
- El usuario quiere priorizar experiencia de cliente y fiabilidad del carrito recuperado.

## Hecho

- Convertida la idea en alcance funcional inicial: captura ligera, snapshot completo, validación previa al email y fallback para carritos no recuperables.

## Pendiente

- Definir criterios de aceptación detallados para F2/F3 antes de desarrollo.
- Definir qué plugins complejos se soportarán en MVP: Bookings, Add-ons, Bundles, Composite u otros.

## No volver a investigar

- El objetivo funcional no es solo capturar más: es capturar con menos carga y restaurar con fidelidad.
- No se debe prometer recuperación exacta si no se puede reconstruir el carrito.

## Riesgos o bloqueos

- Si no se define fallback, el email puede generar mala experiencia cuando el producto ya no es recuperable.

## Próximo paso recomendado

- Cerrar criterios de aceptación de `F2` y `F3` antes de implementar.
