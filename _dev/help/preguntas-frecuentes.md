---
title: Preguntas y problemas frecuentes
slug: preguntas-frecuentes
description: Qué mirar cuando no se guardan carritos, no llegan los emails o algo no cuadra.
categoria: Cart Recovery
---

# Preguntas y problemas frecuentes

## No se guarda ningún carrito

Comprueba que se ha escrito un email en la página de pago, que el producto no está en [las exclusiones](ajustes.md) y que ese email no se ha dado de baja. Prueba con otro email.

## El carrito no pasa a Abandonado

Falta tiempo (se comprueba cada 15 minutos) o las tareas programadas no se están ejecutando. Pulsa **Ejecutar ahora** en [Carritos](carritos.md).

## Los emails salen tarde o no salen

Las tareas programadas dependen de las visitas a la web. Pide un cron del servidor (ver [Instalación](instalacion-y-primeros-pasos.md)).

## El cliente no recibe el email

Mira en la ficha del carrito, en **Ver detalle de emails**, si hay un error. Si figura como enviado, el problema está en el correo de la web o en la carpeta de spam.

## Un recordatorio no se ha enviado

Puede que esté desactivado, o que lleve descuento y el carrito no llegue al **Total mínimo del carrito**.

## El enlace del email no hace nada

El enlace ha caducado (ver **Días de caducidad del cupón**) o el carrito ya está recuperado.

## Al recuperar, falta un producto

Se borró, se agotó o la fecha de la reserva ya está ocupada. El resto del carrito se recupera y el cliente ve un aviso con enlaces a lo que falta.

## ¿Se vacía el carrito que ya tenía el cliente?

No. Se añade lo que falte, sin duplicar.

## Ha llegado un recordatorio a alguien que ya compró

Comprueba el estado del pedido: pendiente y fallido no cuentan como compra. Si compró sin cuenta y con otro email, no se puede detectar.

## No salen emails de carritos antiguos

Los abandonados hace más de 30 días no reciben recordatorios.

## ¿El plugin borra pedidos?

No. Borrar un carrito solo borra el registro del plugin. La limpieza de pedidos antiguos es de WooCommerce y solo funciona si la activas (ver [Ajustes](ajustes.md)).

## ¿Qué ocurre si el cliente se da de baja?

El enlace le pregunta si quiere dejar de recibir recordatorios. Al confirmar, el carrito se cierra. Si la baja falla, ve una página de error que le pide intentarlo otra vez.

## Al mover la web, los datos ya no se leen

El cifrado depende de las claves de seguridad de `wp-config.php`. Si se cambian, los datos guardados no se pueden recuperar: conserva las originales al migrar.

## Solo veo la licencia

El panel está cerrado: falta activar la licencia, ha caducado o se ha desactivado. La captura de carritos y los emails siguen funcionando. Qué hacer en cada caso: [Licencia](licencia.md).

## Antes de pedir ayuda

Ten a mano las versiones del plugin, WooCommerce, WordPress y PHP, si usas la página de pago clásica o de bloques, y una captura de la ficha del carrito afectado. Nunca te pediremos contraseñas. Escríbenos desde [Soporte](https://22mw.online/soporte/#/create).
