# QA en Local · Carritos abandonados v2 (0.2.5, rama `wcrV2`)

Antes de empezar:
- En el plugin: `git fetch && git checkout wcrV2`.
- Activa **Query Monitor** y un capturador de emails (WP Mail Logging o Mailpit).
- Para no esperar: en Ajustes pon «abandonar tras» = 1-2 min y los delays de los emails en 1, 2 y 3 min.
- Las acciones se ven en *Herramientas > Acciones programadas* (filtra el grupo `wccr`). Puedes lanzarlas a mano con «Run».

Marca cada línea: ✅ va bien / ❌ falla (y apunta qué ves).

## 1. Base limpia
- [ ] Portada con Query Monitor: **ninguna consulta** de tablas `wccr_`.
- [ ] Al activar, se crean las tablas y en Acciones programadas aparecen solo 3 recurrentes: detectar (15 min), sincronizar pedidos (15 min) y limpieza (diaria).
- [ ] Al desactivar, desaparecen todas las acciones `wccr`.
- [ ] Al reactivar, los carritos que había siguen ahí.
- [ ] Con HPOS activo (*WooCommerce > Ajustes > Avanzado > Funciones*), el plugin no sale como incompatible.

## 2. Tareas exactas (adiós «clones»)
- [ ] Carrito abandonado → aparece **1 acción `wccr_send_step`** pendiente a la hora del email 1.
- [ ] Tras enviar el email 1, aparece la del email 2 (nunca más de 1 pendiente por carrito).
- [ ] En la ficha del carrito (admin) sale «Next email» con la hora correcta.
- [ ] Al borrar el carrito desde el admin no queda su acción pendiente (o, si queda, al ejecutarse no hace nada).
- [ ] «Run now» en Ajustes no envía el mismo email dos veces.

## 3. Comprobar compra y compra parcial
- [ ] **Compra total** del mismo carrito (sin usar el enlace) → caso «Recovered», sin más emails y cupones borrados.
- [ ] **Compra parcial** (2 productos en el carrito, compra 1, el resto vale más de 10 €) → a las 24 h sale **1 email sin cupón** solo con lo que falta, y el caso pasa a «Closed / Bought part of the cart». Para probarlo rápido, ejecuta la acción a mano.
- [ ] Compra parcial con un resto de menos de 10 € → se cierra sin email.
- [ ] **Compra de otros productos** → los emails siguen.
- [ ] Pedido **pendiente o fallido** → no cuenta como compra.
- [ ] Pedido creado **a mano desde el admin** (en procesando) → el siguiente email no sale.
- [ ] Invitado (por email) y usuario logueado.

## 4. Recuperación exacta
- [ ] Producto simple.
- [ ] **Variable con talla y color**, también variaciones «cualquier talla» → vuelve con la talla y el color elegidos.
- [ ] Producto con addons o campos personalizados → vuelven sus datos.
- [ ] **Booking** con el hueco libre → vuelve con la misma fecha.
- [ ] Booking con el hueco ocupado, producto borrado o sin stock → aviso con enlace a la ficha y el resto sí se recupera.
- [ ] Si ya tenías cosas en el carrito, **se suman** y no se borran.
- [ ] Pulsar el enlace dos veces **no duplica** las cantidades.
- [ ] Pedido fallido importado → se recupera con sus atributos.
- [ ] Enlace caducado o manipulado → no hace nada.

## 5. Captura ligera
- [ ] **Checkout de bloques:** en la pestaña Red no se carga ningún JS de `woocommerce-cart-recovery`, y aun así el carrito se captura al escribir el email. ⚠️ Es lo más importante: si no captura, avísame.
- [ ] **Checkout clásico:** solo 1 petición `wccr_capture_checkout_contact` al salir del campo email; escribir en otros campos no genera peticiones.
- [ ] Rellenar todo el checkout no genera decenas de escrituras (Query Monitor: pocas `UPDATE wp_wccr_abandoned_carts`).
- [ ] Usuario logueado: se captura sin escribir nada.
- [ ] Email inválido → no crea caso.
- [ ] Producto excluido → no se captura.

## 6. Emails, baja y privacidad
- [ ] El email lleva al pie «Do not send me more reminders». Al pulsarlo: página de confirmación, caso «Closed / Customer unsubscribed» y no llegan más emails a esa dirección (ni aunque abandone otro carrito).
- [ ] Forzar un fallo de `wp_mail` (por ejemplo con un SMTP mal configurado) → 3 reintentos (15 min, 1 h, 6 h), luego «Closed / Email could not be sent», y **ningún cupón huérfano** en *Marketing > Cupones*.
- [ ] *Herramientas > Exportar datos personales* incluye «Cart Recovery». *Borrar datos personales* borra sus carritos.
- [ ] Multidioma (WPML o Polylang): el email sale en el idioma del cliente.

## 7. Actualización desde 0.1.48
- [ ] En una copia con carritos de la versión 0.1.48, al cambiar a `wcrV2` se ven igual en el admin.
- [ ] Los carritos abandonados hace más de 30 días **no** reciben emails de golpe.
- [ ] Desaparecen las acciones antiguas que corrían cada minuto.
