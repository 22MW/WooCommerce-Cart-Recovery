# WooCommerce Cart Recovery

WooCommerce Cart Recovery ayuda a recuperar carritos abandonados y pedidos impagados con un flujo propio integrado con WooCommerce.

## Qué hace el plugin

- Captura carritos cuando existe un email válido.
- Soporta checkout clásico y WooCommerce Checkout Blocks.
- Detecta carritos abandonados según el tiempo configurado.
- Importa y reutiliza pedidos `pending` y `failed` de WooCommerce.
- Envía hasta 3 emails de recuperación con delays independientes.
- Genera cupones nativos de WooCommerce por email.
- Crea enlaces firmados de recuperación.
- Restaura el carrito al hacer click en el email.
- Registra en qué email hicieron click.
- Marca como recuperado cuando el pedido termina correctamente.
- Invalida todos los enlaces de recuperación una vez el carrito está recuperado.
- Manda a la papelera los cupones sin usar al recuperar o cerrar el carrito.
- Guarda el total real pagado (`recovered_total`) con descuentos aplicados.
- Permite excluir productos y términos taxonómicos completos del flujo de recovery.
- Expande exclusiones automáticamente a traducciones WPML/Polylang.
- Mantiene estadísticas de:
  - carritos abandonados
  - clicks de recuperación
  - carritos recuperados
  - ingresos recuperados
  - emails enviados
- Borra los datos antiguos del propio plugin (90 días por defecto). Nunca borra, cancela ni cambia de estado un pedido de WooCommerce.
- Licencia 22MW: abre el panel y las actualizaciones firmadas. La tienda, la captura y los emails funcionan igual sin ella.

## Requisitos

WordPress 6.7, PHP 8.1 y WooCommerce 9.0 o superiores. Probado con WordPress 7.1 y WooCommerce 11.3. WPML y Polylang son opcionales.

## Documentación

| Qué | Dónde |
|---|---|
| Guías para quien usa el plugin (las enseña el botón Documentación) | [docs/](docs/index.md) y [docs/en_US/](docs/en_US/index.md) |
| Las mismas guías con capturas, para la web | [_dev/help/](_dev/help/00-LEEME.md) |
| Referencia completa y soporte | [DOCUMENTATION.md](DOCUMENTATION.md) |
| Historial de versiones | [CHANGELOG.md](CHANGELOG.md) |

## Cómo captura correctamente

El plugin no guarda carritos “a ciegas”. Solo crea un caso cuando hay contexto suficiente.

### Carrito

- Usa la sesión de WooCommerce como identidad principal del carrito vivo.
- Mientras el carrito siga siendo un intento activo y limpio, actualiza la misma fila.
- Si ese intento ya tuvo abandono, click o recovery, un nuevo intento crea un caso nuevo.
- No reutiliza una fila vieja solo por coincidir el email.

### Checkout clásico

Captura desde hooks nativos de WooCommerce:

- `woocommerce_cart_updated`
- `woocommerce_checkout_update_order_review`
- `woocommerce_after_checkout_form`: carga un script mínimo (`classic-email-capture.js`) que envía el email una vez, cuando cambia el campo `billing_email`.

El script se carga cuando el formulario clásico se imprime, esté en la página de checkout configurada en WooCommerce o no (shortcode, widget de Elementor u otro maquetador). Un checkout de terceros que no lance `woocommerce_after_checkout_form` no cargaría el script.

El envío va por AJAX (`wccr_capture_checkout_contact`), con nonce y un límite de 10 peticiones por minuto y sesión (filtro `wccr_capture_rate_limit`).

Con esto el plugin puede guardar email, nombre, contenido y total cuando el cliente ya interactúa con el checkout o el carrito.

### Checkout Blocks

Sin JavaScript propio. WooCommerce ya envía el email al Store API, y el plugin lo recoge en el servidor con:

- `woocommerce_store_api_cart_update_customer_from_request`
- `woocommerce_store_api_checkout_update_order_from_request`

Si un tema rompe ese flujo, el filtro `wccr_blocks_js_fallback` activa un script de respaldo (`blocks-checkout-capture.js`) en el checkout de bloques.

Además enlaza pedidos creados desde Blocks usando:

- `woocommerce_store_api_checkout_order_processed`

## Cómo detecta el abandono

- Primero el caso queda como `active`.
- Cuando supera el tiempo configurado sin actividad, pasa a `abandoned`.
- La cola de emails solo trabaja sobre casos `abandoned`.
- Las tareas recurrentes del plugin se ejecutan con `WooCommerce Action Scheduler`.

## Cómo gestiona pedidos impagados

El plugin puede trabajar también sobre pedidos reales de WooCommerce:

- detecta `pending`
- detecta `failed`
- puede importarlos a mano desde **Carts**, con **Import unpaid orders**
- si hay coincidencia clara con un carrito capturado, hace merge
- cuando existe pedido, el caso pasa a apoyarse en ese pedido como fuente principal

## Exclusiones de recovery

El plugin permite excluir casos completos antes de entrar en el flujo.

- Puedes excluir productos concretos.
- Puedes excluir términos de taxonomías de producto.
- Si un carrito contiene al menos una exclusión:
  - no se captura
  - no entra en `abandoned`
  - no envía emails
  - no aparece en admin
- Si un pedido `pending` o `failed` contiene una exclusión:
  - no se importa

### Cómo se configuran

En `WooCommerce > Cart Recovery > Settings`:

- `Excluded products`
- `Excluded taxonomy terms`

Los selectores funcionan con búsqueda/autocomplete y guardan la selección en forma de tokens.

### Multidioma en exclusiones

Si la tienda usa WPML o Polylang:

- al seleccionar un producto, el plugin expande y guarda también sus traducciones
- al seleccionar un término, el plugin expande y guarda también sus traducciones

Con eso no hace falta excluir manualmente el mismo producto o término en cada idioma.

## Cómo funciona la recuperación

- Cada email puede llevar su propio cupón y enlace.
- El enlace va firmado con token.
- Al abrirlo:
  - restaura el carrito
  - aplica el cupón si existe
  - registra el step clicado
  - redirige a checkout
- Si el cliente clica sin pagar, los siguientes pasos de email siguen enviándose en su delay.
- Una vez el carrito pasa a `recovered`, todos los enlaces dejan de funcionar y los cupones sin usar van a la papelera.

Mientras ese recovery está activo:

- el plugin no debe crear un carrito abandonado nuevo del mismo checkout restaurado

## Multidioma y locale

El plugin está preparado para trabajar con tiendas multidioma y guardar el idioma real del caso de recovery.

### Qué detecta

- idioma y locale del carrito capturado
- idioma y locale del pedido importado
- idioma activo en instalaciones con:
  - WPML
  - Polylang
  - fallback WordPress si no hay plugin multidioma

### Qué guarda

Cada caso de recovery guarda su `locale` para poder reutilizarlo después en:

- resolución del asunto del email
- resolución del cuerpo del email
- render del email
- logs de envío

### Ajustes por idioma

En `Cart Recovery > Settings`:

- cada idioma activo aparece en su propia tab
- cada step de email tiene `Subject` y `Body` independientes por idioma
- lo guardado por idioma tiene prioridad sobre cualquier valor por defecto

### Defaults traducidos

Si una tab todavía no tiene contenido guardado:

- el plugin intenta cargar los defaults traducidos del propio plugin para ese idioma
- si no existe traducción exacta, usa fallback al idioma equivalente soportado
- si tampoco existe, usa inglés `en_US`
- después, locale por defecto del sitio

Además, cada bloque tiene un botón:

- `Reset to translated defaults`

Ese botón:

- restaura solo el `step + idioma` actual
- no toca otros idiomas
- no toca otros steps

### Envío según idioma del carrito

Cuando el plugin envía un email:

- usa el `locale` guardado en el caso
- resuelve el `subject/body` de ese idioma
- cambia el idioma del plugin para cargar sus cadenas traducidas
- y renderiza el email con ese contexto

Esto permite que:

- un carrito en español reciba email en español
- un carrito en inglés reciba email en inglés
- un carrito en alemán reciba email en alemán

### Compatibilidad comprobada

Este flujo multidioma ha sido comprobado con:

- WPML

Y mantiene compatibilidad de diseño con:

- Polylang
- fallback WordPress estándar cuando no hay plugin multidioma

Además, el plugin incluye catálogos para:

- `es_ES`
- `en_US`
- `de_DE`
- `ca`

## Cómo marca una compra recuperada

El plugin marca `recovered` cuando puede enlazar el pedido al caso de recovery y el pedido pasa por estados válidos de compra:

- `on-hold`
- `processing`
- `completed`
- `payment_complete`

También soporta:

- `woocommerce_checkout_order_processed`
- `woocommerce_store_api_checkout_order_processed`

para enlazar correctamente pedidos de checkout clásico y Blocks.

## Qué guarda en cada caso

Cada caso de recovery tiene su propia identidad y puede guardar:

- email
- nombre del cliente
- sesión
- locale
- snapshot del carrito
- total y moneda
- origen del caso (`cart` o `order`)
- pedido enlazado si existe
- step clicado
- pedido recuperado final
- total real pagado (`recovered_total`) cuando hay descuento aplicado

## Seguridad y buenas prácticas

El plugin sigue un enfoque WordPress/WooCommerce:

- nonces en acciones de admin
- capability checks
- sanitización y escaping
- acceso directo bloqueado
- cupones nativos de WooCommerce
- hooks nativos de WooCommerce y Store API
- text domain listo para traducción
- catálogos `.po/.mo` por idioma para interfaz y defaults del plugin

## Qué no hace

- no usa un sistema nativo de “abandoned carts” de WooCommerce, porque WooCommerce no trae un módulo completo de recovery
- no hace tracking remoto
- no carga código remoto ejecutable

## Pantallas de admin

Una sola pantalla, en `WooCommerce > Cart Recovery`, con el 22MW Admin Kit y un menú lateral de tres secciones:

- **Carts:** cifras, `Run now`, `Import unpaid orders` y la lista de carritos en tarjetas o en tabla, con el detalle de cada email y el borrado suelto o en lote.
- **Settings:** tiempos, limpieza de carritos, exclusiones, los tres emails con su descuento, sus textos por idioma y los plazos de limpieza de pedidos de WooCommerce.
- **License:** clave de activación, estado y actualizaciones. Sin licencia activa es la única sección que se ve.
