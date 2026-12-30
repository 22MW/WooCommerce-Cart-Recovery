---
title: Ajustes
slug: ajustes
description: Tiempos, exclusiones, los tres emails, sus textos y la limpieza de carritos y pedidos.
categoria: Cart Recovery
---

# Ajustes

Cuando cambias algo aparece abajo la barra **Hay cambios sin guardar**: pulsa **Guardar cambios**. Se guarda sin recargar la página y sale el aviso **Ajustes guardados**. Los plazos de limpieza de pedidos se guardan aparte, con su propio botón.

## Ajustes generales

| Opción | Qué hace | Valor inicial |
|---|---|---|
| Marcar carrito como abandonado tras minutos | Tiempo sin actividad para darlo por abandonado. | 60 |
| Limpiar datos después de días | Plazo para borrar carritos y registros antiguos del plugin. | 90 |
| Días de caducidad del cupón | Validez del cupón y del enlace de recuperación. | 7 |

Para calcular: 2 horas son 120 minutos, 1 día son 1440 y 10 días son 14400.

Mínimos: 1 minuto para el abandono y 1 día para el cupón; si dejas el campo vacío o pones menos, se guarda el mínimo. En la limpieza, vacío o 0 son **90 días**, y de 1 a 6 se guardan como **7**.

![Los ajustes generales](img/ajustes-general-noche.webp)

## Borrar carritos de WooCommerce sin actividad

WooCommerce guarda por su cuenta el carrito de cada cliente con cuenta y las sesiones de los invitados, y nunca borra el carrito guardado. Con esta opción, una vez al día (hacia las 03:30):

- se **vacía el carrito guardado** de los clientes con cuenta que no han estado activos en los últimos **X días**;
- se borran las **sesiones de invitado caducadas hace más de X días** (WooCommerce ya borra las caducadas, así que aquí casi nunca hay nada).

**No se toca nunca:** los carritos que sigue el plugin (en espera, abandonados o en la secuencia de emails), los pedidos ni los clientes. Los clientes sin fecha de última actividad se saltan.

| Opción | Valor inicial |
|---|---|
| Interruptor **Borrar carritos de WooCommerce sin actividad** | **Activado** en una instalación nueva; **desactivado** si actualizas desde una versión anterior (lo activas tú). |
| Borrar tras (días sin actividad) | 30 (mínimo 7; vacío o 0 son 30) |

No hay vista previa de cuántos se borrarían. En una red multisitio solo afecta a la web actual, y la última actividad de un cliente es común a toda la red.

## Exclusiones de recuperación

Si un carrito o pedido sin pagar contiene un producto excluido, no entra en la recuperación.

- **Productos excluidos:** escribe el nombre y elígelo de la lista. Por ahora la lista no se filtra con lo que escribes: búscalo en ella.
- **Términos taxonómicos excluidos:** lo mismo con categorías o etiquetas de producto.

Con WPML o Polylang se excluyen también las traducciones.

![Los buscadores de productos y términos excluidos](img/ajustes-exclusiones-dia.webp)

## Los tres emails

Cada email (**Email 1**, **Email 2**, **Email 3**) es un bloque plegable: ábrelo para cambiarlo. Se activa o desactiva con su interruptor, y la etiqueta de la cabecera dice si está **Activado** o **Desactivado**.

| Opción | Qué hace |
|---|---|
| Minutos de espera | Cuándo sale, contando desde el **abandono**, no desde el email anterior. Si un email sale tarde, el siguiente guarda la separación para que no lleguen seguidos. |
| Tipo de descuento | **Ninguno**, **Porcentaje** o **Importe fijo en carrito**. |
| Importe del descuento | El porcentaje o la cantidad. |
| Total mínimo del carrito | Solo con descuento: si el carrito vale menos, ese email no se envía y los recordatorios terminan. |

De inicio salen a los 60 minutos, a las 24 horas (1440) y a las 48 horas (2880).

La espera mínima es de 1 minuto y el porcentaje de descuento no pasa de 100.

Los cupones son de **un solo uso**. Si el cliente compra o el carrito se cierra, los que no se han usado van a la papelera; los usados en un pedido se quedan.

![El bloque de un email abierto, con su espera y su descuento](img/ajustes-email-noche.webp)

## Textos de los emails

Cada email tiene su pestaña, con **Asunto** y **Contenido**; si la tienda tiene varios idiomas, cada idioma tiene además la suya. El cliente lo recibe en el idioma en el que navegaba.

Puedes usar estas variables:

| Variable | Se cambia por |
|---|---|
| `{customer_name}` | Nombre del cliente |
| `{site_name}` | Nombre de la tienda |
| `{cart_total}` | Total del carrito |
| `{coupon_code}` | Código del cupón |
| `{coupon_label}` | Texto del descuento |
| `{recovery_link}` | Enlace que recupera el carrito |

El email añade solo la tabla de productos, el cupón (si lo hay), el botón para recuperar el carrito y el enlace para darse de baja.

**Restablecer valores predeterminados traducidos** pone en ese email los textos originales de ese idioma, después de preguntarte. Se quedan cuando pulsas **Guardar cambios**.

![El asunto y el contenido de cada email](img/ajustes-textos-dia.webp)

## Limpieza de pedidos antiguos (WooCommerce)

Es una limpieza de **WooCommerce**, no del plugin: una vez al día manda a la papelera los pedidos **pendientes**, **fallidos** y **cancelados** que superen el plazo. Los tres plazos se editan en la tarjeta **Plazos de limpieza de pedidos de WooCommerce**, cada uno con su número y su unidad (días, semanas, meses o años). Son **los mismos ajustes que en WooCommerce > Ajustes > Cuentas y privacidad**: cambiarlos aquí los cambia allí, y al revés. Un plazo vacío desactiva esa limpieza. **Se guardan aparte**: cambia los números y pulsa **Guardar plazos** en esa misma tarjeta (sin ventana de confirmación). **Guardar cambios** del resto de ajustes nunca toca estos plazos.

Si alguno está vacío aparece un aviso con el botón **Activar 30 días**, que rellena solo los vacíos. Nada se activa sin que tú lo confirmes.

Ten en cuenta:

- Afecta también a pedidos antiguos y a pedidos que nunca pasaron por el plugin. Si **bajas** un plazo, WooCommerce puede mandar a la papelera muchos pedidos existentes en su siguiente pasada.
- Un pedido cancelado a mano entra aunque antes se hubiera pagado.
- La papelera se vacía sola (normalmente a los 30 días) y entonces el borrado es definitivo. Si la papelera está desactivada en tu web (`EMPTY_TRASH_DAYS` a 0), la tarjeta te avisa de que WooCommerce borraría los pedidos definitivamente.
- El plugin nunca borra pedidos. Si WooCommerce manda a la papelera el pedido de un carrito que sigue el plugin, ese carrito no cambia.

![Los plazos de limpieza de pedidos, con su propio botón](img/ajustes-plazos-noche.webp)
