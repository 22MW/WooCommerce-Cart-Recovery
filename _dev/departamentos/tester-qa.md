# Tester QA

## Última actualización

2026-06-24

## Resumen humano

Auditoría QA documental ejecutada. No se hicieron pruebas funcionales ni cambios de estado. Hay matriz clara de QA requerida antes de release.

## Descubierto

- Flujos críticos: captura clásica, Checkout Blocks, abandono, cola de emails, cupones, recuperación, pedidos pending/failed, exclusiones, multidioma, limpieza y admin.
- Riesgo prioritario: README documenta hooks de captura que no se confirmaron registrados en código.
- QA debe cubrir usuario invitado/logueado, email inválido, carrito vacío, tokens caducados/manipulados, cupones, recuperación classic/Blocks y permisos admin.

## Hecho

- Definida matriz QA documental sin alterar WordPress/WooCommerce.

## Pendiente

- Ejecutar QA funcional en local/staging.
- Validar Action Scheduler, emails reales con capturador, recuperación de carrito, pedidos y logs.
- Ejecutar `php -l` en todos los PHP si se prepara release.

## No volver a investigar

- No se ejecutaron pruebas que alteren WordPress o WooCommerce durante la auditoría.
- QA funcional sigue pendiente y no debe darse por superado.

## Riesgos o bloqueos

- Release bloqueada sin QA funcional.
- Posible captura incompleta en classic/Blocks requiere validación prioritaria.

## Próximo paso recomendado

- Ejecutar `QA1` en local/staging después de resolver o confirmar `F1` hooks de captura.
