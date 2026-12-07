# Decisiones

## Última actualización

2026-11-27

## Decisiones confirmadas

- La memoria operativa del plugin vive en `app/public/wp-content/plugins/WooCommerce-Cart-Recovery/_dev/`.
- No se guarda ningún token ni credencial en `_dev/`.
- No se modifica código del plugin durante la auditoría completa ni durante la especificación del replanteamiento.
- No se hace release, commit, push adicional ni deploy en esta fase.
- La rama de trabajo para el plugin es `wcrDev`.
- `_dev/` queda fuera de cualquier ZIP, release o deploy público.
- El replanteamiento debe priorizar captura ligera: server-side primero, JS solo como fallback, sin polling.
- La restauración debe preservar propiedades completas del carrito: variaciones, atributos, `cart_item_data`, bookings, addons y metadatos de terceros cuando sea seguro.
- No se debe prometer recuperación exacta si el carrito no puede reconstruirse de forma fiable.
- La nueva dirección de diseño es usar el carrito temporal de WooCommerce como fuente viva y una copia persistente del plugin como histórico de abandono; no se sustituye la copia persistente por la sesión temporal.
- La comprobación de compra posterior debe ejecutarse antes de cada aviso y admitir usuarios logueados e invitados.
- (2026-11-27) `wccr_send_step` se programa con `unique=false`: se crea desde dentro de la acción en curso y Action Scheduler la rechazaría como duplicada. La unicidad por caso la garantiza `cancel_send()` antes de programar.
- (2026-11-27) Cola mínima: lo pendiente que sobra se borra (no se cancela); todas las terminadas (envíos y recurrentes) se purgan al empezar cada detector. No se borran al completarse: las recurrentes porque Action Scheduler lee su estado después, y los envíos porque en QA (opción B) un «Run» manual simultáneo acababa en fatal de Action Scheduler. Retención por defecto 0 días. El historial vive en `wccr_email_log` y `wccr_audit_log`.
- (2026-11-27) Tareas recurrentes escalonadas: detector +1 min, sincronización +8 min, limpieza a las 03:00 hora de la web. Sin cron real obligatorio.
- (2026-11-27) El estilo del email no se cambia: botón negro fijo en `templates/emails/base-email.php`.
- (2026-11-27) `Stable tag` = 0.2.6 por decisión del responsable.
- (2026-11-27) La baja exige confirmación: GET solo pregunta; POST con `wccr_confirm` o one-click estándar da de baja. Sin nonce: la autorización es el token firmado del enlace (los clientes no están logueados y la página puede estar cacheada).

## Pendientes de decisión

- Decidir si se corrige el desajuste entre versión del plugin `0.1.48`, `Stable tag: 0.1.34` y `DOCUMENTATION.md` `0.1.45`.
- Decidir si el siguiente bloque será `F1` hooks de captura, `F2` captura ligera sin polling, `F3` snapshot completo compatible, `S1` seguridad PII/tokens, `QA1` QA funcional o `R1` release.
- Decidir si `_dev/` se commitea o permanece solo local.
- Decidir política de tokens de recuperación: reutilizables hasta expiración o rotación/revocación por fila/step.
- Decidir si el updater GitHub debe exigir checksum/firma y eliminar fallback al ZIP del tag.
- Decidir nivel de soporte específico para WooCommerce Bookings, Product Add-ons, Bundles o Composite Products.
- Decidir fallback exacto cuando un carrito no sea recuperable: email a producto, email a tienda, cupón sin restauración o no enviar.
- Decidir política de limpieza de sesiones/copias antiguas: plazo, ejecución tras el último aviso, exclusiones por compra vinculada y conservación estadística.

## No reabrir sin motivo

- No mezclar este plugin con otros repositorios o plugins del workspace.
- No incluir `_dev/` en ZIP, release o deploy público.
- No guardar secretos en documentación interna.
- No publicar release sin QA funcional y revisión de seguridad cerrada.
- No volver a una estrategia de JS con polling frecuente salvo evidencia de que no hay alternativa fiable.
- No filtrar agresivamente `cart_item_data` si se quiere compatibilidad con bookings/addons.
