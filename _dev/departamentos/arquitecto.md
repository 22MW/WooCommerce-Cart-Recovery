# Arquitecto

## Última actualización

2026-06-24

## Resumen humano

Auditoría técnica completa y replanteamiento arquitectónico inicial consolidados. La dirección técnica recomendada es server-side first, JS sin polling y snapshot completo compatible con productos complejos.

## Descubierto

- `WCCR_Plugin::init()` llama `WCCR_Installer::create_tables()` en cada inicialización.
- README documenta `woocommerce_cart_updated` y `woocommerce_store_api_cart_update_customer_from_request`, pero la auditoría no confirmó su registro en código.
- Existe updater GitHub con slug/ruta esperada fija.
- Existe `WCCR_Action_Scheduler::unschedule_all_actions()`, pero no se confirmó `register_deactivation_hook()`.
- Tablas propias confirmadas: `wccr_abandoned_carts`, `wccr_email_log`, `wccr_audit_log`.
- Replanteamiento técnico: persistencia ligera durante navegación y snapshot completo solo en abandono/primer email/cambio real.

## Hecho

- Revisadas capas principales, hooks, opciones, tablas, dependencias y riesgos de mantenibilidad.
- Definida estrategia técnica inicial para captura ligera y restauración robusta.

## Pendiente

- Validar/corregir hooks de captura clásica/Blocks.
- Diseñar snapshot completo preservando `variation` y `cart_item_data`.
- Diseñar validación pre-email de restaurabilidad.
- Revisar estrategia de migraciones/tablas para evitar trabajo en cada request.

## No volver a investigar

- Arquitectura principal confirmada: bootstrap manual con `require_once`, sin Composer/autoloader detectado.
- Dependencias confirmadas: WordPress, WooCommerce, Action Scheduler, WPML/Polylang opcionales y GitHub Releases updater.
- La nueva arquitectura debe evitar polling y conservar datos de terceros del carrito cuando sea seguro.

## Riesgos o bloqueos

- Alto: posible captura incompleta si hooks documentados no están registrados.
- Alto: `create_tables()` en cada `init` puede tener coste innecesario.
- Alto: restauración incompleta si se pierde `cart_item_data`.
- Medio: updater puede fallar si el basename real no coincide con slug fijo.

## Próximo paso recomendado

- Ejecutar `F1` y después diseñar `F2/F3` antes de tocar código amplio.
