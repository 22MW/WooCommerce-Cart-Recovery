# Plan para dejar WooCommerce Cart Recovery listo para producción

## Estado actual

Resultado actual: **bloqueado para producción**.

Motivo: el plugin tiene auditoría de lectura y replanteamiento definidos, pero faltan ajustes técnicos, QA funcional, seguridad, versión/documentación y validación de paquete limpio.

## Objetivo

Dejar el plugin listo para producción sin cargar de más el checkout y recuperando carritos complejos con la mayor fidelidad posible.

## Principios

- No publicar desde una rama sin QA.
- No desplegar `_dev/`, secretos, logs ni archivos locales.
- No prometer recuperación exacta si el carrito no puede reconstruirse.
- Probar siempre en local/staging antes de producción.
- Deploy de archivos no debe tocar base de datos, pedidos reales, usuarios ni uploads.

---

## Fase 1 — Bloque técnico mínimo antes de QA

### F1. Hooks de captura

Objetivo:

- Confirmar y corregir si faltan hooks de captura clásica y Checkout Blocks.

Revisar:

- `includes/class-plugin.php`
- `includes/checkout/class-classic-checkout-capture-adapter.php`
- `includes/checkout/class-blocks-checkout-capture-adapter.php`
- `assets/js/blocks-checkout-capture.js`

Comprobar:

- `woocommerce_checkout_update_order_review`
- `woocommerce_cart_updated`
- `woocommerce_store_api_checkout_update_order_from_request`
- `woocommerce_store_api_cart_update_customer_from_request`
- AJAX `wccr_capture_checkout_contact`

Criterio de aceptación:

- Checkout clásico captura email/carrito sin depender de polling.
- Checkout Blocks captura email/carrito desde Store API o fallback JS.
- No hay capturas duplicadas por el mismo evento.

### F2. Captura ligera sin polling

Objetivo:

- Reducir carga JS en checkout.

Ajustes esperados:

- Quitar intervalos o inspección periódica del DOM.
- Usar eventos reales de cambio/input.
- Debounce recomendado: 800-1500 ms.
- Enviar AJAX solo si:
  - email válido,
  - payload distinto al último enviado,
  - carrito no vacío.
- Priorizar server-side hooks frente a JS.

Criterio de aceptación:

- No hay peticiones repetidas cada X segundos.
- El checkout no genera ruido AJAX estando el usuario quieto.
- Si cambia email/nombre, se captura una vez tras debounce.

### F3. Snapshot completo compatible

Objetivo:

- Recuperar carritos con variaciones, tallas, colores, bookings, addons y metadatos.

Ajustes esperados:

- Guardar por item:
  - `product_id`
  - `variation_id`
  - `quantity`
  - `variation`
  - `cart_item_data`
  - metadatos de terceros serializables y seguros.
- Restaurar con API WooCommerce:
  - `WC()->cart->add_to_cart( product_id, quantity, variation_id, variation, cart_item_data )`.
- Evitar filtrar agresivamente claves desconocidas.

Criterio de aceptación:

- Producto variable vuelve con talla/color correctos.
- Producto con addon vuelve con addon correcto.
- Booking vuelve con sus datos si sigue disponible.
- Si no se puede restaurar, se registra motivo y se usa fallback.

### F4. Validación pre-email y fallback

Objetivo:

- No enviar emails que prometan una recuperación que no funcionará.

Comprobar antes de enviar:

- Producto existe.
- Variación existe.
- Stock suficiente.
- Booking/slot disponible si se puede validar.
- Carrito reconstruible.

Fallbacks posibles:

- No enviar recovery para ese carrito.
- Enviar email a producto/tienda sin prometer restauración exacta.
- Mostrar motivo en admin.

Criterio de aceptación:

- Carritos no recuperables no generan una mala experiencia de checkout.

---

## Fase 2 — Seguridad mínima antes de producción

### S1. PII y cifrado

Ajustes recomendados:

- Cifrar `customer_name`.
- Cambiar `email_hash` a HMAC con secreto del sitio.
- Añadir autenticación al cifrado: AES-GCM o HMAC sobre `iv + ciphertext`.
- Evitar fallback silencioso a texto plano si OpenSSL falla.

### S2. Tokens de recuperación

Ajustes recomendados:

- Token por carrito/step guardado como hash.
- Revocación al recuperar.
- Posible rotación tras click.
- Expiración configurable y clara.

### S3. AJAX público

Ajustes recomendados:

- Rate limit por sesión/IP anonimizada.
- Rechazar capturas sin carrito válido.
- Mantener nonce y sanitización.

### S4. Updater GitHub

Ajustes recomendados:

- Verificar checksum o firma del ZIP.
- Evitar fallback automático al ZIP del tag si no existe asset esperado.
- Usar `plugin_basename()` real en lugar de slug fijo si aplica.

Criterio de aceptación de seguridad:

- Sin AJAX admin sin nonce/capability.
- Sin SQL con entrada sin preparar.
- Sin PII nueva en claro.
- Sin tokens reutilizables sin control.

---

## Fase 3 — QA funcional obligatorio

Entorno recomendado:

- Local/staging aislado.
- WordPress 6.7+ y 6.8 si se puede.
- WooCommerce 9.x.
- PHP 8.1 y 8.2 si se puede.
- Email catcher: Mailpit/Mailhog/log SMTP.
- WP_DEBUG_LOG activo.
- Action Scheduler visible.
- Checkout clásico y Checkout Blocks.

### Matriz de productos

Probar:

- Producto simple.
- Producto variable con talla/color.
- Producto con atributos personalizados.
- Producto con addon/metadatos de terceros.
- WooCommerce Bookings.
- Producto sin stock.
- Producto eliminado.
- Variación eliminada.
- Booking/slot no disponible.

### Matriz de flujos

#### Captura

- Invitado con email válido.
- Usuario logueado.
- Email inválido.
- Carrito vacío.
- Cambio de email.
- Cambio de cantidades.
- Cambio de producto.

#### Abandono

- Carrito pasa de `active` a `abandoned` después del tiempo configurado.
- Carrito reciente no se marca como abandonado.
- Action Scheduler ejecuta tareas sin errores.

#### Emails

- Step 1, 2 y 3.
- Step desactivado no envía.
- Email sin cupón.
- Email con cupón porcentual.
- Email con cupón fijo.
- No hay doble envío del mismo step.
- Step 2/3 se envían tras click sin compra.

#### Recuperación

- Link válido restaura carrito.
- Link caducado no restaura.
- Link manipulado no restaura.
- Carrito recuperado no se restaura de nuevo.
- Cupón se aplica si corresponde.
- Cupón se revoca al recuperar.
- `recovered_total` guarda total real pagado.

#### Pedidos impagados

- Importar `pending`.
- Importar `failed`.
- Evitar duplicados por email.
- No importar pedidos de cliente que ya compró después.
- No borrar pedidos ajenos en limpieza/delete.

#### Multidioma

- Sin plugin multidioma.
- WPML si se declara compatibilidad comprobada.
- Polylang si se mantiene compatibilidad esperada.
- Subject/body correcto por locale.
- Defaults traducidos correctos.

#### Admin/permisos

- Usuario con `manage_woocommerce` accede.
- Usuario sin permisos no accede ni ejecuta AJAX.
- Guardado AJAX de settings.
- Reset por idioma/step.
- Autocomplete productos/términos.
- Delete individual.
- Bulk delete.
- Estadísticas correctas.

Criterio de aceptación QA:

- Todos los flujos críticos pasan en staging.
- Errores documentados como bloqueantes o aceptados explícitamente.
- Logs PHP/JS sin fatals ni warnings relevantes.

---

## Fase 4 — Release y paquete limpio

### Versionado/documentación

Alinear:

- Cabecera del plugin.
- Constante `WCCR_VERSION`.
- `CHANGELOG.md`.
- `readme.txt` `Stable tag`.
- `DOCUMENTATION.md`.
- Release body de GitHub si aplica.

Estado actual a corregir:

- Plugin: `0.1.48`.
- `readme.txt`: `Stable tag: 0.1.34`.
- `DOCUMENTATION.md`: `0.1.45`.

### Workflow/ZIP

Exclusiones obligatorias:

- `_dev/`
- `.git/`
- `.github/` si no debe distribuirse
- `.kilo/`
- `.claude/`
- `.vscode/`
- `.env`, `.env.*`
- `*.key`, `*.pem`
- `node_modules/`
- logs
- caches
- backups
- dumps
- `.DS_Store`

Criterio de aceptación:

- ZIP contiene solo archivos públicos necesarios del plugin.
- No contiene memoria interna ni secretos.
- Instalación desde ZIP funciona en staging.

---

## Fase 5 — Deploy producción

Condiciones previas:

- QA funcional cerrado.
- Seguridad cerrada o riesgos aceptados explícitamente.
- ZIP limpio validado.
- Versión/documentación alineadas.
- Backup de producción recomendado.
- Staging probado.
- Rollback preparado.

Deploy permitido solo si:

- Origen confirmado: ZIP limpio o carpeta exacta del plugin.
- Destino confirmado: entorno producción exacto.
- Se publica solo el plugin.
- No se toca base de datos manualmente.
- No se pisan uploads, pedidos, usuarios ni settings vivos.

Rollback mínimo:

- Conservar ZIP/versión anterior.
- Saber restaurar carpeta anterior del plugin.
- Tener backup reciente antes del cambio.

---

## Resultado esperado antes de producción

Producción queda permitida solo cuando todas estas casillas estén completas:

- [ ] F1 hooks de captura validado/cerrado.
- [ ] F2 captura ligera sin polling implementada y probada.
- [ ] F3 snapshot completo compatible implementado y probado.
- [ ] F4 fallback para carritos no recuperables definido y probado.
- [ ] S1/S2/S3 seguridad cerrada o riesgo aceptado.
- [ ] QA funcional completo en staging.
- [ ] Versiones/documentación alineadas.
- [ ] ZIP limpio validado.
- [ ] Backup/rollback preparados.
- [ ] Permiso explícito de deploy.

## Estado final actual

- Producción: **bloqueada**.
- Siguiente paso técnico: `F1` hooks de captura.
- Después: `F2` captura ligera sin polling y `F3` snapshot completo compatible.
