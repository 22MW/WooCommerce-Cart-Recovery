---
title: Recuperar carritos
slug: que-es-cart-recovery
description: Qué hace Cart Recovery, cómo recupera un carrito abandonado y qué datos guarda.
categoria: Cart Recovery
---

# Recuperar carritos

Guarda el carrito de quien escribe su email en la página de pago y no compra, le manda hasta 3 recordatorios con un enlace que le devuelve el carrito (con cupón, si quieres) y para en cuanto compra.

Lo tienes en **WooCommerce → Recuperar carritos**. El menú de la izquierda lleva a sus tres secciones: **Carritos**, **Ajustes** y **Licencia**. Está plegado y solo se ven los iconos: se abre al pasar el ratón, y el botón de arriba lo deja fijo.

![El menú del plugin abierto, con sus tres secciones](img/general-menu-dia.webp)

## Guías

| Guía | Para qué |
|---|---|
| [Instalación y primeros pasos](instalacion-y-primeros-pasos.md) | Instalar, activar la licencia y hacer la primera prueba |
| [Carritos](carritos.md) | Las cifras, la lista y qué puedes hacer con cada carrito |
| [Ajustes](ajustes.md) | Tiempos, exclusiones, los tres emails y la limpieza |
| [Licencia](licencia.md) | Activar la clave, actualizar y cambiar de web |
| [Preguntas y problemas frecuentes](preguntas-frecuentes.md) | Qué mirar cuando algo no sale como esperas |
| [Novedades de la 1.1.0](novedades-1-1-0.md) | Qué cambia si vienes de una versión anterior |

## Cómo funciona

1. **Captura.** El cliente añade productos y escribe su email en la página de pago (o ya ha iniciado sesión). Se guarda el carrito con sus tallas, colores y extras.
2. **Abandono.** Si pasa el tiempo que hayas fijado sin actividad, el carrito queda **Abandonado**. La comprobación se hace cada 15 minutos.
3. **Recordatorios.** Se envían los emails que tengas activados, cada uno a su hora.
4. **Recuperación.** El enlace del email le devuelve el carrito, aplica el cupón y le lleva a la página de pago.
5. **Fin.** Si compra, no recibe más emails.

## Qué pasa si el cliente compra

Cuentan los pedidos **En proceso**, **Completado** y **En espera**. Los pendientes, fallidos y cancelados no cuentan.

| Qué compró | Qué ocurre |
|---|---|
| Todo el carrito | Carrito **Recuperado**. No hay más emails y sus cupones sin usar van a la papelera. |
| Una parte, y lo que falta vale 10 o más | A las 24 horas recibe un último email, sin cupón, con lo que falta. |
| Una parte, y lo que falta vale menos de 10 | El carrito se cierra sin más emails. |
| Otros productos distintos | No cuenta: los recordatorios siguen. |

Un cliente sin cuenta que compra con **otro email** no se puede detectar.

## Pedidos sin pagar

Los pedidos **Pendientes** y **Fallidos** también entran en la recuperación:

- **Solos:** cada 15 minutos se incorporan los creados después de instalar o actualizar el plugin.
- **A mano:** con **Importar pedidos impagados** se incorporan también los anteriores.

El plugin **nunca borra un pedido** ni le cambia el estado.

## Privacidad

- Se guardan email, nombre, idioma, contenido del carrito y fechas. El email y el carrito se guardan cifrados.
- Todo se borra solo pasados 90 días (puedes cambiar el plazo).
- Cada email lleva un enlace para no recibir más.
- El cliente puede pedir sus datos o su borrado con las herramientas de privacidad de WordPress.
