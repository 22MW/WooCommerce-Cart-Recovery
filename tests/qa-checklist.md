# QA en Local · Carritos abandonados v2 (0.2.6, rama `wcrDev`)

Antes de empezar:
- En el plugin: `git fetch && git checkout wcrDev`.
- Activa **Query Monitor** y un capturador de emails (WP Mail Logging o Mailpit).
- Para no esperar: en Ajustes pon «abandonar tras» = 1-2 min y los delays de los emails en 1, 2 y 3 min.
- Las acciones se ven en *Herramientas > Acciones programadas* (filtra el grupo `wccr`). Puedes lanzarlas a mano con «Run».

Marca cada línea: ✅ va bien / ❌ falla (y apunta qué ves).

## 1. Base limpia
- [ ] Portada con Query Monitor: **ninguna consulta** de tablas `wccr_`.
- [ ] Al activar, se crean las tablas y en Acciones programadas aparecen solo 3 recurrentes: detectar (15 min), sincronizar pedidos (15 min) y limpieza (diaria).
- [ ] Las 4 empiezan escalonadas: detectar a +1 min, sincronizar a +8 min (7 min después), limpieza a las 03:00 y limpieza de carritos de WooCommerce a las 03:30 hora de la web.
- [ ] Al desactivar, desaparecen todas las acciones `wccr` (pendientes **y** terminadas; ninguna queda «Cancelada»).
- [ ] Al reactivar, los carritos que había siguen ahí.
- [ ] Con HPOS activo (*WooCommerce > Ajustes > Avanzado > Funciones*), el plugin no sale como incompatible.

## 2. Tareas exactas (adiós «clones»)
- [ ] Carrito abandonado → aparece **1 acción `wccr_send_step`** pendiente a la hora del email 1.
- [ ] Tras enviar el email 1, aparece la del email 2 **a su hora exacta** (no 1 h tarde) y nunca más de 1 pendiente por carrito.
- [ ] Tras una pasada del detector, no quedan acciones `wccr` «Completadas», «Fallidas» ni «Canceladas» salvo la ejecución del propio detector (las de envío también se borran ahí, no al terminar).
- [ ] En la ficha del carrito (admin) sale «Next email» con la hora correcta.
- [ ] Al borrar el carrito desde el admin no queda su acción pendiente (o, si queda, al ejecutarse no hace nada).
- [ ] Borrar desde el admin (uno y en bloque) un carrito que viene de un **pedido pendiente o fallido** → el pedido sigue en *WooCommerce > Pedidos* con el mismo estado (ni borrado ni en la papelera), con el dato `_wccr_import_blocked`. Tras «Run now» e «Import unpaid orders» no vuelve a la lista.
- [ ] «Run now» en Ajustes no envía el mismo email dos veces.
- [ ] Tras «Import unpaid orders», un pedido pendiente o fallido revisado tiene el dato `_wccr_reviewed` y conserva estado y **fecha de modificación** si no se importó (probar con HPOS y con almacenamiento clásico).
- [ ] Con más de 50 pedidos antiguos ya revisados, «Run now» importa un pedido pendiente nuevo.
- [ ] Tras actualizar, existe la opción `wccr_sync_orders_since`; «Run now» no importa un impagado anterior a esa fecha y sí uno posterior (cuando supera los minutos de abandono). Desactivar y reactivar no cambia la fecha.
- [ ] Cliente con una compra pagada y, más tarde el mismo día, un pedido impagado → el impagado se importa.
- [ ] Excluir un producto, importar, quitar la exclusión y volver a importar → el pedido entra.

## 3. Comprobar compra y compra parcial
- [ ] **Compra total** del mismo carrito (sin usar el enlace) → caso «Recovered», sin más emails; los cupones sin usar, en la papelera (el usado en el pedido se queda).
- [ ] En un caso «Recovered» la ficha no muestra «Next email» y su acción pendiente se ha borrado (no cancelado).
- [ ] **Compra parcial** (2 productos en el carrito, compra 1, el resto vale más de 10 €) → a las 24 h sale **1 email sin cupón** solo con lo que falta, y el caso pasa a «Closed / Bought part of the cart». Para probarlo rápido, ejecuta la acción a mano.
- [ ] Compra parcial con un resto de menos de 10 € → se cierra sin email.
- [ ] **Compra de otros productos** → los emails siguen.
- [ ] Pedido **pendiente o fallido** → no cuenta como compra.
- [ ] Cliente que da el email **solo al pulsar «Comprar»** (sin escribirlo antes) → su caso se cierra como «purchased» al momento y no recibe emails.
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
- [ ] **Checkout clásico fuera de la página configurada** (con la de WooCommerce en bloques): en `/checkout-clasic/` y `/checkout-elementor/`, como invitado, escribir el email y salir del campo → se crea el caso. En el carrito y la tienda no se carga ningún JS del plugin.
- [ ] **Avisos del admin:** al borrar un carrito, o tras «Run now» e «Import unpaid orders», el aviso sale bajo la cabecera del plugin (no dentro de la documentación); al recargar tras borrar, no vuelve.
- [ ] Rellenar todo el checkout no genera decenas de escrituras (Query Monitor: pocas `UPDATE wp_wccr_abandoned_carts`).
- [ ] Usuario logueado: se captura sin escribir nada.
- [ ] Email inválido → no crea caso.
- [ ] Producto excluido → no se captura.

## 6. Emails, baja y privacidad
- [ ] El email lleva al pie «Do not send me more reminders». Al pulsarlo **solo** sale la pregunta «¿Quieres dejar de recibir recordatorios…?» con botón: el caso sigue abierto.
- [ ] Al pulsar el botón: «Hecho…», caso «Closed / Customer unsubscribed» y no llegan más emails a esa dirección (ni aunque abandone otro carrito).
- [ ] «No, quiero seguir recibiéndolos» vuelve a la tienda sin dar de baja.
- [ ] Si la baja falla (en pruebas, provocando el error), sale la página «no se ha podido… inténtalo de nuevo» con estado 500, nunca «Hecho».
- [ ] La página de baja sale en el idioma del caso (castellano, catalán) aunque el enlace apunte a la portada en otro idioma.
- [ ] Enlace con el token manipulado → «This unsubscribe link is not valid» (también por POST).
- [ ] En las cabeceras del email (ver original) están `List-Unsubscribe` y `List-Unsubscribe-Post: List-Unsubscribe=One-Click`. En Gmail aparece «Cancelar suscripción» junto al remitente (puede tardar o no salir con remitentes nuevos).
- [ ] Forzar un fallo de `wp_mail` (por ejemplo con un SMTP mal configurado) → 3 reintentos (15 min, 1 h, 6 h), luego «Closed / Email could not be sent», y **ningún cupón huérfano** en *Marketing > Cupones*.
- [ ] *Herramientas > Exportar datos personales* incluye «Cart Recovery». *Borrar datos personales* borra sus carritos, pero no sus pedidos de WooCommerce.
- [ ] Multidioma (WPML o Polylang): el email sale en el idioma del cliente.

## 7. Actualización desde 0.1.48
- [ ] En una copia con carritos de la versión 0.1.48, al cambiar a `wcrV2` se ven igual en el admin.
- [ ] Los carritos abandonados hace más de 30 días **no** reciben emails de golpe.
- [ ] Desaparecen las acciones antiguas que corrían cada minuto.

## 8. Traducciones
- [ ] Con la web en castellano, catalán, alemán e inglés, el pie del email, la página de baja y los textos nuevos del admin salen traducidos.
- [ ] Al guardar ajustes, el aviso sale en el idioma del admin («Guardando…», «Desant…», «Wird gespeichert…», «Saving…»).

## 9. Limpieza de pedidos viejos (usar una copia: manda pedidos a la papelera)
- [ ] Con algún plazo vacío en *Cuentas y privacidad*, la pestaña Settings muestra el aviso con los estados vacíos; con los tres puestos no aparece.
- [ ] «Activate 30 days» pregunta antes; al cancelar no cambia nada.
- [ ] Al aceptar: aviso de éxito, los plazos vacíos quedan en 30 días en WooCommerce, los que ya tenían valor siguen igual y los ajustes del plugin no cambian.
- [ ] Tras la tarea diaria `woocommerce_cleanup_personal_data`, van a la papelera solo los pendientes, fallidos y cancelados de más de 30 días.
- [ ] Con `EMPTY_TRASH_DAYS` a 0 el aviso no tiene botón.
