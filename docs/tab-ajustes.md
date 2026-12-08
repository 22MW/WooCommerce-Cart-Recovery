# Ajustes

[← Volver al índice](index.md)

Los cambios **se guardan solos**: no hay botón de guardar. Espera el aviso de **Guardado**.

## Ajustes generales

| Opción | Qué hace | Valor inicial |
|---|---|---|
| Marcar carrito como abandonado tras minutos | Tiempo sin actividad para darlo por abandonado. | 60 |
| Limpiar datos después de días | Plazo para borrar carritos y registros antiguos del plugin. | 90 |
| Días de caducidad del cupón | Validez del cupón y del enlace de recuperación. | 7 |

Para calcular: 2 horas son 120 minutos, 1 día son 1440 y 10 días son 14400.

Mínimos: 1 minuto para el abandono y 1 día para el cupón; si dejas el campo vacío o pones menos, se guarda el mínimo. En la limpieza, vacío o 0 son **90 días**, y de 1 a 6 se guardan como **7**.

## Exclusiones de recuperación

Si un carrito o pedido sin pagar contiene un producto excluido, no entra en la recuperación.

- **Productos excluidos:** escribe el nombre y elígelo de la lista.
- **Términos taxonómicos excluidos:** lo mismo con categorías o etiquetas de producto.

Con WPML o Polylang se excluyen también las traducciones.

## Los tres emails

Cada tarjeta (**Email 1**, **Email 2**, **Email 3**) se activa o desactiva con su interruptor.

| Opción | Qué hace |
|---|---|
| Minutos de espera | Cuándo sale, contando desde el **abandono**, no desde el email anterior. Si un email sale tarde, el siguiente guarda la separación para que no lleguen seguidos. |
| Tipo de descuento | **Ninguno**, **Porcentaje** o **Importe fijo en carrito**. |
| Importe del descuento | El porcentaje o la cantidad. |
| Total mínimo del carrito | Solo con descuento: si el carrito vale menos, ese email no se envía y los recordatorios terminan. |

De inicio salen a los 60 minutos, a las 24 horas (1440) y a las 48 horas (2880).

La espera mínima es de 1 minuto y el porcentaje de descuento no pasa de 100.

Los cupones son de **un solo uso**. Si el cliente compra o el carrito se cierra, los que no se han usado van a la papelera; los usados en un pedido se quedan.

## Textos de los emails

Cada idioma tiene su pestaña, con **Asunto** y **Contenido** para cada email. El cliente lo recibe en el idioma en el que navegaba.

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

**Restablecer valores predeterminados traducidos** recupera los textos originales de ese idioma.

## Limpieza de pedidos antiguos (WooCommerce)

Es una limpieza de **WooCommerce**, no del plugin: una vez al día manda a la papelera los pedidos **pendientes**, **fallidos** y **cancelados** que superen el plazo. Arriba de esta pestaña, la línea **Limpieza de pedidos de WooCommerce** enseña los plazos que tienes puestos («sin plazo» si no hay ninguno); con **Cambiar** vas a los ajustes de WooCommerce.

Si alguno está vacío aparece un aviso con el botón **Activar 30 días**, que rellena solo los vacíos. Nada se activa sin que tú lo confirmes.

Antes de activarlo, ten en cuenta:

- Afecta también a pedidos antiguos y a pedidos que nunca pasaron por el plugin.
- Un pedido cancelado a mano entra aunque antes se hubiera pagado.
- La papelera se vacía sola (normalmente a los 30 días) y entonces el borrado es definitivo.
