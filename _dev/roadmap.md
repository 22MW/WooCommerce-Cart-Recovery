# Roadmap

Plan vigente propuesto: [plan-replanteamiento.md](plan-replanteamiento.md). Las propuestas antiguas de este documento se conservan como contexto y quedan sujetas a ese plan y a las decisiones funcionales pendientes. El JS inspeccionado ya usa eventos y debounce de 700 ms; no se confirmó polling.

## 0.2.8 (publicada 2026-12-08)

- P22: el escritorio enseña también los carritos capturados en estado `active`, marcados «En espera». Estado: hecho en `wcrDev` (commit `8f60f69`, con P26 y P27), QA en Local correcto.
- P24: plazos de limpieza de pedidos de WooCommerce (pendientes, fallidos, cancelados) editables desde los ajustes, por separado, sobre los mismos ajustes de WooCommerce. Estado: hecho en `wcrDev` (con P28, P29 y P35: botón propio), QA en Local correcto.
- P25: borrar carritos de WooCommerce sin actividad tras X días (30 por defecto, desactivable): carritos guardados de clientes con cuenta y sesiones de invitado caducadas; nunca los que sigue el plugin, pedidos ni clientes. Estado: hecho en `wcrDev` (con P30 a P33), revisión sin bloqueantes y QA en Local correcto. Sin probar: tarea a su hora real y multisitio.

## Abiertos tras el kit 2.1.0 (0.2.8.1, 2026-12-14)

- A13: el buscador de productos excluidos (Ajustes) no filtra: enseña todos los productos, escriba lo que se escriba. Causa: `includes/admin/class-settings-page.php` (hacia la línea 668) pasa `'search' => '*término*'` a `wc_get_products()`, que no lo reconoce (WooCommerce usa `'s'`). Comprobado con `wp eval` en las pruebas T5 (A13 y A13b). Viene de la 0.1.27. El buscador de términos funciona. Estado: hecho el 2026-12-30 en `wcrDev` para la 1.1.0: pasa `'s'` con el término, con test (`ExcludedProductsSearchTest`).
- J13: con el admin cerrado, el aviso del plugin («Activate license») no se ve en el Escritorio ni en Plugins en Local; sí sale el enlace de la fila en Plugins y el panel dentro de la pantalla del plugin. El código lo pinta (comprobado con `wp eval-file`). Causa probable: el tema hijo de Local quita los avisos (ya visto en la licencia v2). Estado: confirmar en una web sin ese tema hijo.

## Abiertos tras la 0.2.7 (2026-12-08)

- Caso duplicado al crear cuenta en el checkout (visto en Bodegas Vi Rei con la 0.2.8, 2026-12-08, casos 3 y 4): el invitado escribe el email (caso con sesión `t_…`), crea la cuenta al pagar, WooCommerce cambia la sesión al ID del usuario y `find_open_cart_id()` (`includes/repositories/class-cart-repository.php`) solo busca por sesión, así que crea otro caso con el mismo email, carrito e importe. Efecto visto: dos tarjetas cerradas «Compró antes de abandonar». Sin comprobar: si abandona tras crear la cuenta, ¿emails dobles? Arreglo propuesto (desarrollador, Sonnet medio): reutilizar el caso abierto con el mismo email y carrito al pasar de invitado a cliente, con test. Venía de versiones anteriores. Estado: siguiente tarea.
- Avisos menores de la revisión de P25 (2026-12-08), sin arreglar: H3 la parte de invitados casi nunca borra (WooCommerce ya borra las sesiones caducadas cada 12 h); H5 solo usa `wc_last_active` como actividad (clientes solo por Store API/app); H6 rendimiento sin medir con muchas filas (filesort en sesiones); H7 el campo de días enseña lo escrito (p. ej. 3) hasta recargar aunque guarde 7; H8 en webs que actualizan la tarea se programa en el primer `admin_init`. Estado: pendiente de decisión.
- Framework: variables de tamaño de texto `--vfwoo-fs-*` (hoy 18px repetido a mano). Estado: cerrado, sin objeto desde la 0.2.8.1 (el admin usa los tamaños del 22MW Admin Kit).
- Plugin Check: 2 `OutputNotEscaped` (`includes/email/class-unsubscribe.php:121`, `templates/emails/base-email.php:12`) revisados como falsos positivos; `plugin_updater_detected` y `trademarked_term` por diseño. Estado: cerrado, no tocar.
- Plugin Check sobre el ZIP instalado y checks de runtime. Estado: pendiente.
- Enlace de recuperación de invitado: comprobar que el checkout rellena el email. Estado: sin probar.
- Envío en cadena si el cron se para (M8): el retraso cuenta desde el abandono. Estado: pendiente de decisión.
- Caso seguido con su pedido vinculado en la papelera de WooCommerce: el caso no cambia y sigue la secuencia; al vaciarse la papelera queda solo la copia del plugin. Enlace de recuperación con el pedido en la papelera sin probar. Estado: pendiente de decisión (visto 2026-12-08).
- Escritorio: tras borrar, la lista vuelve a la página 1; ordenar por email carga la lista entera en memoria. Estado: mejora menor.
- `admin.css`: `}` suelta y `--vfwoo-rojo` inexistente. Estado: cerrado, `admin.css` retirado en la 0.2.8.1 (el admin usa el 22MW Admin Kit).

## Pendientes 0.2.6 (2026-11-27)

- QA de la 0.2.6 con `tests/qa-checklist.md` (secciones 1, 2, 3, 6 y 8 cambian). Estado: pendiente.
- `de_DE` y `en_US` completos. Estado: hecho.
- Textos de guardado del admin en inglés como original y traducidos. Estado: hecho.
- Cabecera `List-Unsubscribe-Post: List-Unsubscribe=One-Click`. Estado: hecho.
- Estilo del email (botón negro fijo en `templates/emails/base-email.php`): se mantiene como está por decisión del responsable (2026-11-27). Estado: cerrado.
- Primera limpieza a las próximas 03:00 (hoy si aún no han pasado). Estado: hecho.
- Envío en cadena tras un parón del cron: si la cola corre muy tarde, el email siguiente se programa «ya» (su hora pasó) y salen seguidos (visto en QA: emails 2 y 3 en el mismo segundo). Estado: pendiente de decisión.
- QA pendiente: compra parcial con resto < 10 € (no hay productos baratos en Local), usuario logueado, cupones (los pasos están sin descuento), «Next email» en la ficha y borrar carrito desde el admin. Estado: pendiente.
- El plugin nunca borra ni cambia un pedido de WooCommerce (decisión 2026-12-07): al borrar su caso solo se marca con `_wccr_import_blocked` para no reimportarlo. Rutas: borrar en el admin (uno y en bloque), limpieza diaria (antiguos, sin email y duplicados) y borrado de datos personales. Tests en `tests/unit/OrdersNeverDeletedTest.php`. Estado: hecho; falta probarlo en Local (`tests/qa-checklist.md`, sección 2).
- Sincronización de pedidos impagados: con `limit 50` y orden ASC, los pedidos que siguen pendientes o fallidos pero se omiten (ya importados, marcados, excluidos…) ocupan siempre los 50 primeros puestos y los nuevos pueden no revisarse nunca. Propuesta: excluir en la consulta los que ya tienen `_wccr_managed_unpaid_order` o `_wccr_import_blocked` y ordenar del más nuevo al más antiguo. Estado: hecho en código y tests (2026-12-07): marca `_wccr_reviewed` y consulta solo de los no revisados; falta probarlo en Local.
- Sincronización automática sin resultados por el formato del rango de fechas: corregido con rango numérico. Decisión 2026-12-07: solo entran los impagados creados desde que se actualice (`wccr_sync_orders_since`); también corregida la comparación por día de la compra posterior. Estado: hecho en código y tests; falta probarlo en Local.
- En HPOS, `save()` al importar (`_wccr_managed_unpaid_order`) y al bloquear (`_wccr_import_blocked`) actualiza la fecha de modificación del pedido y retrasa su cancelación por «Mantener inventario». Valorar escribirlas como la marca de revisado. Estado: pendiente de decisión.
- Carrito excluido: `delete_open_carts_by_session_key()` puede borrar un caso de sesión fusionado con un pedido sin marcar el pedido, que podría importarse como caso nuevo. No se borra ningún pedido. Estado: pendiente de revisar.
- Escalonado detector/sincronización: se pierde si el cron va tarde (sin visitas, Action Scheduler programa la siguiente desde la hora real de ejecución y ambas acaban juntas). Con cron real se mantiene. Visto en QA 2026-11-27. Estado: anotado.

## Urgente

- Validar captura y recuperación alrededor de la sesión temporal de WooCommerce: usar el carrito vivo como fuente y guardar una copia persistente utilizable mientras la sesión existe. Medir carga antes de cambiar JS. Estado: pendiente.
- Replantear snapshot/restauración para productos complejos: variaciones, tallas, colores, bookings, addons y metadatos de terceros. Estado: pendiente.
- Comprobar antes de cada aviso si el cliente compró después: usar `user_id`/email como señales y comparar líneas por producto, variación y cantidad. La política de compras parciales queda pendiente de decisión. Estado: pendiente.
- Mantener soporte para visitantes no logueados usando el `customer_id` de sesión de WooCommerce más el email capturado. Estado: pendiente.
- Validar/corregir hooks de captura documentados pero no registrados en código: `woocommerce_cart_updated` y `woocommerce_store_api_cart_update_customer_from_request`. Estado: pendiente.
- Resolver desajuste de versión pública: plugin `0.1.48`, `readme.txt` `Stable tag: 0.1.34`, `DOCUMENTATION.md` `0.1.45`. Estado: pendiente.
- Revisar empaquetado release para excluir `_dev/`, `.env`, secretos y archivos locales. Estado: pendiente.
- Decidir corrección mínima de PII: `customer_name` en claro, `email_hash` sin HMAC y cifrado sin autenticación. Estado: pendiente.

## Recomendado

- Usar captura por eventos con debounce largo en lugar de inspección frecuente del checkout.
- Priorizar hooks WooCommerce/Store API y dejar JS como último recurso.
- Guardar snapshot completo de `WC()->cart->get_cart()` preservando `variation` y `cart_item_data`.
- Validar restauración antes de enviar email: producto, variación, stock, booking/slot si aplica.
- Añadir fallback si el carrito no puede reconstruirse exactamente.
- Añadir `register_deactivation_hook()` para desprogramar acciones si procede.
- Mover `create_tables()` fuera del `init` normal o limitarlo por versión/migración.
- Revisar updater GitHub para evitar slug fijo y añadir checksum/firma.
- Añadir rate limit al AJAX público de captura.
- Ejecutar QA funcional controlado en local/staging antes de release.
- Consolidar documentación pública antes de publicar.
- Revisar la limpieza ya existente de registros propios (90 días por defecto) y valorar una política tras el último aviso. Separar cualquier decisión sobre sesiones WooCommerce o pedidos; no borrarlos automáticamente como parte de esta opción. Estado: opción pendiente.

## Replanteamiento confirmado como dirección

### Flujo de datos

1. WooCommerce mantiene el carrito vivo en su sesión temporal, tanto para usuarios logueados como para invitados.
2. El plugin captura ese carrito cuando ya dispone de un email válido y guarda una copia persistente en su tabla para poder esperar, avisar y recuperar días después.
3. La copia persistente debe conservar los datos necesarios para reconstruir cada línea. El formato y los datos de terceros requieren validación; no se serializa indiscriminadamente el carrito completo.
4. Antes de cada email, el plugin debe revisar pedidos posteriores del mismo cliente. Para invitados se usa el email normalizado; para usuarios logueados se prioriza el usuario identificado.
5. La comparación debe distinguir producto, variación y cantidad. Si la compra cubre todo el carrito, se cancela la secuencia; si cubre una parte, se aplica la política que se apruebe.
6. El enlace de recuperación reconstruye el carrito con la API de WooCommerce usando todos los datos guardados, no solo producto y cantidad.

### Límites de la idea

- El carrito temporal de WooCommerce no contiene por sí mismo un pedido pagado ni garantiza conservación durante días; por eso sigue siendo necesaria la copia persistente del plugin.
- Un invitado puede cambiar de email o comprar con otro email; ese caso requiere una política explícita y no se puede resolver con seguridad solo por sesión.
- Un producto comprado puede haber cambiado de precio, stock, variación o disponibilidad de booking; la recuperación debe validar el estado actual antes de prometerla.

## Especificación funcional/técnica del replanteamiento

### Problema 1: carga JS en checkout

Hecho de contexto aportado por el usuario:

- El plugin carga demasiado JS observando el checkout de forma frecuente.
- Esto puede afectar rendimiento y compatibilidad en la página de cliente.

Objetivo:

- Reducir al mínimo el JS en checkout.
- Evitar polling o inspecciones periódicas.
- Capturar datos solo cuando hay eventos reales y cambios útiles.

Propuesta:

1. Captura server-side como vía principal:
   - Checkout clásico mediante hooks WooCommerce.
   - Checkout Blocks mediante hooks Store API.
2. JS solo como fallback:
   - Escuchar cambios reales de email/nombre.
   - Debounce de 800-1500 ms.
   - Enviar solo si email válido y payload distinto al último enviado.
   - Sin intervalos ni escaneo constante del DOM.
3. Persistencia ligera durante navegación:
   - Guardar email, nombre, session/customer id, locale, timestamp y hash del carrito.
   - Evitar snapshot pesado en cada microcambio.
4. Snapshot completo solo cuando haga falta:
   - Al pasar a `abandoned`.
   - Antes del primer email.
   - Cuando cambie el hash real del carrito.

### Problema 2: recuperación incompleta de productos complejos

Hecho de contexto aportado por el usuario:

- En productos tipo booking, variaciones, tallas, colores o propiedades complejas, el recovery puede devolver el producto sin sus propiedades originales.

Objetivo:

- Restaurar el carrito de forma fiel, no solo producto y cantidad.
- Preservar variaciones, atributos, bookings, addons y metadatos de terceros.
- Evitar enviar emails de recuperación si no se puede reconstruir un carrito fiable.

Propuesta:

1. Guardar snapshot completo por item:
   - `product_id`
   - `variation_id`
   - `quantity`
   - `variation`
   - `cart_item_data`
   - totales de referencia
   - claves desconocidas de terceros si son serializables y seguras.
2. Restaurar con API WooCommerce:
   - `WC()->cart->add_to_cart( product_id, quantity, variation_id, variation, cart_item_data )`.
3. No filtrar agresivamente `cart_item_data`:
   - Muchos plugins de bookings/addons guardan ahí sus propiedades.
4. Añadir validación antes del email:
   - Producto existe.
   - Variación existe.
   - Stock disponible.
   - Booking/slot sigue disponible si el plugin permite comprobarlo.
5. Fallback controlado:
   - Si no se puede restaurar exacto, no prometer carrito recuperado exacto.
   - Enviar a producto/tienda o registrar como no recuperable.
   - Mostrar motivo en admin.

### MVP recomendado

- Quitar polling JS.
- Activar captura por eventos + debounce.
- Confirmar hooks server-side de checkout clásico y Blocks.
- Guardar snapshot completo preservando `variation` y `cart_item_data`.
- Restaurar usando `add_to_cart()` con datos completos.
- Añadir validación básica de producto/variación/stock antes de email.

### Fuera del MVP

- Adaptadores avanzados específicos para cada plugin de bookings/addons.
- UI nueva de compatibilidad por plugin.
- Refactor completo de repositorios.
- Release pública.

### Casos límite obligatorios

- Producto simple.
- Producto variable con talla/color.
- Producto con atributos personalizados.
- WooCommerce Bookings.
- Producto con addons/metadatos de terceros.
- Producto eliminado.
- Variación eliminada.
- Sin stock.
- Booking/slot no disponible.
- Checkout clásico.
- Checkout Blocks.
- Usuario invitado.
- Usuario logueado.

## Planes operativos con códigos

Usar esta sección cuando exista un plan por bloques tipo `A1`, `B1`, `QA1`, `R1`, `F1` o similar.

### Plan inicial

| Código | Nombre | Estado | Prioridad | Qué contiene | Archivos probables o áreas | Validación prevista/realizada | Bloqueos/dependencias |
|---|---|---|---|---|---|---|---|
| M1 | Memoria operativa inicial | hecho | alta | Crear `_dev/` mínimo y registrar estado básico | `_dev/` | Archivos creados y `git diff --check` | Ninguno |
| G1 | Rama dev segura | hecho | alta | Crear/publicar rama de trabajo `wcrDev` | Git del plugin | Rama local/remota `wcrDev` confirmada | Ninguno |
| A1 | Auditoría completa | hecho | alta | Revisar arquitectura, seguridad, QA documental y release | `includes/`, `assets/`, docs, workflow | Informes de subagentes consolidados | Ninguno |
| RP1 | Replanteamiento ligero | hecho | alta | Especificar nuevo enfoque ligero de captura y restauración robusta | `_dev/roadmap.md`, `_dev/decisiones.md` | Memoria actualizada | No toca código |
| P1 | Plan producción | hecho | alta | Plan de ajustes, tests, release, ZIP y deploy seguro | `_dev/plan-produccion.md` | Plan creado | No toca código |
| F1 | Hooks de captura | pendiente | alta | Confirmar y corregir si faltan hooks de captura clásica/Blocks | `includes/checkout/`, `includes/class-plugin.php` | QA captura clásica/Blocks | Requiere permiso para código |
| F2 | Captura ligera sin polling | pendiente | alta | Reemplazar observación frecuente por eventos/debounce y server-side first | `assets/js/blocks-checkout-capture.js`, `includes/checkout/` | Medir peticiones y validar captura | Requiere F1 |
| F3 | Snapshot completo compatible | pendiente | alta | Preservar `variation`, `cart_item_data` y metadatos de terceros | repositorio/carrito/recovery | QA simple, variable, booking, addons | Requiere diseño técnico cerrado |
| F4 | Validación pre-email y fallback | pendiente | media | Validar restaurabilidad antes de enviar recovery | scheduler/email/recovery/admin | QA casos no recuperables | Requiere F3 |
| S1 | Endurecimiento PII/tokens | pendiente | alta | Cifrado/HMAC/token/rate limit/updater | repositorios, recovery, updater, AJAX | Revisión seguridad + QA | Requiere decisión técnica |
| QA1 | QA funcional inicial | pendiente | alta | Validar captura, abandono, emails, recovery y pedidos pendientes | WordPress/WooCommerce local o staging | Checklist QA sin alterar producción | Requiere entorno y permiso |
| R1 | Preparación release | pendiente | alta | Alinear versión/docs/workflow/ZIP | `readme.txt`, `DOCUMENTATION.md`, workflow | ZIP limpio + checklist | Requiere QA y seguridad |

## Futuro

- Crear adaptadores por plugin si hay demanda real: WooCommerce Bookings, Product Add-ons, Bundles/Composite.
- Evaluar mejora visual del backend en fase separada.
- Separar gradualmente `WCCR_Cart_Repository` si se toca esa zona por cambios funcionales.

## Bloqueado

- Release bloqueada hasta resolver versión, documentación, workflow, QA y seguridad.
- Cambios de código requieren permiso explícito y mantener rama `wcrDev`.
- Implementar replanteamiento requiere diseño técnico antes de desarrollo.

## Descartado

- No mantener polling JS como estrategia principal si se replantea el plugin.
- No prometer recuperación exacta si el carrito no puede reconstruirse con sus propiedades originales.
- No se harán cambios de código dentro de esta especificación.
- No se hará commit, push adicional, release ni deploy dentro de esta especificación.

## Hecho

- M1 completado: memoria operativa inicial creada.
- G1 completado: rama `wcrDev` creada y publicada.
- A1 completado: auditoría completa de lectura ejecutada y consolidada.
- RP1 completado: replanteamiento funcional/técnico documentado en `_dev/`.
