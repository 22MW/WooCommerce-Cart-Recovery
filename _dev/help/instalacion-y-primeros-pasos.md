---
title: Instalación y primeros pasos
slug: instalacion-y-primeros-pasos
description: Requisitos, instalación, activación y primera prueba de recuperación.
categoria: Cart Recovery
---

# Instalación y primeros pasos

## Requisitos

- WordPress 6.7 o superior.
- PHP 8.1 o superior.
- WooCommerce 9.0 o superior.

Funciona con la página de pago clásica y con la de bloques. Con WPML o Polylang puedes escribir los emails en cada idioma.

## Instalar

1. En **Plugins → Añadir nuevo → Subir plugin**, elige el archivo ZIP.
2. Pulsa **Instalar ahora** y después **Activar**.
3. Entra en **WooCommerce → Recuperar carritos**. La primera vez solo se ve la licencia.
4. Pega tu **Clave de activación** y pulsa **Activar** (ver [Licencia](licencia.md)). Se abren **Carritos** y **Ajustes**.

Pueden usarlo los administradores y los gestores de la tienda.

## Primeros pasos

1. En [Ajustes](ajustes.md), decide a los cuántos minutos un carrito se considera abandonado.
2. Abre los bloques **Email 1**, **Email 2** y **Email 3** y revísalos: cuándo salen y si llevan descuento.
3. Revisa el asunto y el texto de cada email, en cada idioma de tu tienda.
4. Excluye los productos que no quieras recordar.
5. Haz una prueba: añade un producto, escribe tu email en la página de pago y sal sin comprar.

## Que los emails salgan a su hora

Los recordatorios usan las tareas programadas de WooCommerce, que normalmente solo se ejecutan cuando alguien visita la web. Si tu tienda tiene pocas visitas, pide a tu proveedor de alojamiento un **cron del servidor** cada 5 minutos.

Comprueba también que tu web envía bien el correo. Un plugin SMTP ayuda a que los emails no acaben en spam.

## Actualizar

- Las actualizaciones aparecen en la pantalla de **Plugins**. Para instalarlas hace falta la licencia activa.
- Si vienes de la 0.2.8 o anterior, lee antes [las novedades](novedades-1-1-0.md): el panel pide una licencia.
- Haz una copia de seguridad de la base de datos antes de actualizar desde una versión 0.1.
- Al actualizar desde la 0.1, los carritos abandonados hace más de 30 días siguen visibles pero no reciben emails.
