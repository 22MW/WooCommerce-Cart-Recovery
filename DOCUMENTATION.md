# WooCommerce Cart Recovery · Documentación (v1.0.0)

Documento en tres partes: **funcionamiento**, **referencia de cada opción** y **soporte**. Al final va la lista de capturas de pantalla que hay que añadir (ver el anexo).

Versión documentada: 1.0.0 (ajustes probados en un staging sobre la 0.2.5). El admin usa el 22MW Admin Kit 2.7.0: ver 2.12.

---

## Parte 1 · Cómo funciona

### 1.1 En una frase

El plugin guarda el carrito de quien escribe su email en el checkout y no compra, le manda hasta 3 recordatorios con un enlace que le devuelve el carrito (con cupón opcional), y se detiene solo si el cliente compra.

### 1.2 El recorrido de un carrito

1. **Captura.** El cliente añade productos y escribe su email en el checkout (o ya está logueado). El plugin guarda una copia ligera: email, nombre, idioma, y por cada línea el producto, la variación elegida, la cantidad y los datos extra (reservas, addons).
2. **Abandono.** Si pasa el tiempo configurado sin actividad, el carrito pasa a **Abandoned**. Cada 15 minutos corre un detector que hace ese cambio.
3. **Programación.** Al quedar abandonado, el plugin programa **una sola tarea** de WooCommerce para el siguiente email, a su hora exacta. Tras enviarlo, programa el siguiente. Nunca hay más de una pendiente por carrito.
4. **Antes de cada envío**, el plugin comprueba si el cliente ya compró (ver 1.5).
5. **Email.** Se crea el cupón (si el paso lo tiene), se genera el enlace firmado y se envía. Al pie lleva siempre un enlace para no recibir más.
6. **Clic.** El enlace restaura el carrito (con talla, color y extras), aplica el cupón y lleva al checkout con el email ya relleno.
7. **Fin.** El carrito acaba **Recovered** (compró), **Closed** (otro motivo) o simplemente sin más emails que enviar.

### 1.3 Estados de un carrito

| Estado | Qué significa |
|---|---|
| Active (etiqueta «Waiting» / «En espera») | Carrito capturado, el cliente sigue activo. Aún no se envía nada. Se ve en la lista, no suma a las estadísticas y sale al final al ordenar por estado. |
| Abandoned | Pasó el tiempo de abandono. Recibe la secuencia de emails. |
| Clicked | El cliente pulsó un enlace de recuperación pero aún no ha comprado. Los siguientes emails siguen saliendo. |
| Recovered | Compró (con o sin el enlace). Sus cupones sin usar van a la papelera. |
| Closed | Cerrado sin recuperar. La ficha indica el motivo (ver tabla). |

**Motivos de cierre (Closed):**

| Motivo | Cuándo ocurre |
|---|---|
| Bought before abandoning | Compró antes de que el carrito se marcara como abandonado. |
| Bought part of the cart | Compró una parte y ya se mandó el recordatorio final, o lo que falta vale poco. |
| Customer unsubscribed | Pulsó el enlace de baja. |
| Email could not be sent | Falló el envío 3 veces seguidas. |
| Cart cannot be recovered | Reservado para carritos que no se pueden reconstruir. |

### 1.4 Los 3 emails

- Cada email tiene su **retraso, cupón, asunto y texto**, y se puede activar o desactivar por separado.
- El retraso se cuenta **desde el momento del abandono**, no desde el email anterior. Con los valores por defecto: email 1 a los 60 min, email 2 a las 24 h (1440 min) y email 3 a las 48 h (2880 min).
- Si un email sale **tarde** (por ejemplo, porque las tareas programadas estuvieron paradas), el siguiente respeta la separación entre los dos retrasos contada desde ese envío, para que no lleguen seguidos. Se considera tarde a partir de 15 minutos (o de la mitad de la separación, si es más corta).
- Si un email con descuento tiene un **importe mínimo** y el carrito no lo alcanza, **ese email no se envía** y la secuencia termina para ese carrito.
- Cada idioma tiene su propia versión del texto (WPML o Polylang). El cliente recibe el email en el idioma con el que navegaba.

### 1.5 Si el cliente compra

El plugin mira los pedidos pagados (**Processing, Completed y On hold**). Los pedidos Pending, Failed y Cancelled nunca cuentan. Se identifica al cliente por usuario si está logueado y por email si es invitado.

Hay dos controles: en cuanto un pedido pasa a pagado se cierran los carritos de ese cliente, y además se hace una consulta antes de cada email por si el pedido entró por otra vía (por ejemplo, creado a mano en el admin).

| Qué compró | Qué hace el plugin |
|---|---|
| **Todo** el carrito (mismo producto y variación, cantidad igual o mayor) | Carrito **Recovered**, sin más emails, cupones sin usar a la papelera. |
| **Una parte** | Se descarta lo comprado. Si lo que queda vale **10 o más**, a las **24 h** sale **1 email final sin cupón** con lo que falta y el carrito se cierra. Si vale menos, se cierra sin email. |
| **Otros productos** distintos | No cuenta: la secuencia sigue. |
| Algo comprado **antes** del carrito | No cuenta. |

Un invitado que compra con **otro email** no se puede detectar. Es un límite conocido.

### 1.6 La recuperación del carrito

- El enlace va **firmado y caduca** (mismo plazo que el cupón). Un enlace manipulado o caducado no hace nada.
- **No vacía** el carrito que el cliente ya tenga: suma lo que falta y no duplica si pulsa dos veces.
- Cada línea vuelve con su **variación** (talla, color…) y sus **datos extra** (fecha de reserva, addons).
- Si una línea no se puede añadir (producto borrado, sin stock, hueco de reserva ocupado), el resto se recupera y sale un **aviso con enlaces** a esos productos. El plugin nunca presenta como recuperado un carrito que no lo está.
- Las reservas se crean de nuevo con la misma fecha; si ya no está libre, se trata como no disponible.

### 1.7 Pedidos impagados (pending y failed)

- El plugin también trabaja con pedidos **Pending** y **Failed** de WooCommerce, a los que trata como carritos abandonados.
- **Automático:** cada 15 minutos importa los que se crearon **después de instalar o actualizar a esta versión** (fecha guardada una sola vez; desactivar y reactivar no la mueve) y tienen más tiempo que el configurado como «abandonado».
- **Manual:** el botón **Import unpaid orders** también revisa el histórico anterior (esos clientes pueden recibir emails: es una acción explícita). Un pedido que pasa a *Failed* se captura aunque sea antiguo.
- Cada pedido revisado queda marcado con el dato interno `_wccr_reviewed`. Ninguna marca del plugin en un pedido (`_wccr_*`: revisado, importado, bloqueado, enlazado o compra comprobada) guarda el pedido: no cambia su estado, sus datos ni su fecha de modificación, ni avisa a otros plugins de un «pedido actualizado». La sincronización automática solo pide los no marcados, 50 por ronda del más antiguo al más nuevo. Un pedido demasiado reciente, o cuyo caso no se pudo guardar, no se marca. Un pedido omitido (por ejemplo, porque ese email ya tiene un caso abierto) no se vuelve a mirar solo; si pasa a *Failed* se intenta capturar igualmente.
- **Import unpaid orders** (200 por pulsación, del más nuevo al más antiguo) deja fuera los ya importados y los bloqueados, empieza por los nunca revisados y, si le sobra cupo, repasa los revisados (útil tras cambiar las exclusiones).
- Reglas: como mucho **1 caso por email**, se saltan los clientes que ya tienen una compra posterior pagada y los que contienen productos excluidos.
- **El plugin nunca borra un pedido de WooCommerce**, ni lo manda a la papelera, ni lo cancela, ni le cambia el estado. Al borrar un carrito (botón **Delete**, acción en lote **Delete**, limpieza diaria o *Borrar datos personales*) se borra solo el caso del plugin; el pedido sigue en WooCommerce tal cual.
- Al pedido de ese caso se le añade el dato interno `_wccr_import_blocked` para que ni la sincronización automática ni **Import unpaid orders** lo vuelvan a traer.
- Para quitar los pedidos viejos sin pagar está la limpieza propia de WooCommerce; los ajustes del plugin permiten activarla (ver 2.5, **Activate 30 days**).

### 1.8 Qué se guarda y qué privacidad tiene

- Se guardan email, nombre, idioma, líneas del carrito y fechas. **Email y contenido del carrito van cifrados** en la base de datos.
- No hay seguimiento externo ni se envían datos a terceros.
- Se borran solos a los **90 días** (configurable).
- Los clientes pueden pedir **exportar o borrar** sus datos desde las herramientas de privacidad de WordPress, y el plugin sugiere un texto para la política de privacidad.
- La clave de cifrado deriva de las *salts* del `wp-config.php`. **Si se cambian las salts, los datos guardados dejan de poder leerse.**
- **Baja:** el enlace del pie no da de baja con solo abrirlo (los antivirus de correo abren enlaces solos). Muestra una pregunta con un botón, en el idioma del cliente; la baja se hace al pulsar el botón o con la baja de un clic estándar de los gestores de correo (`List-Unsubscribe=One-Click`). Si la baja falla, se muestra una página que pide intentarlo otra vez y se responde con estado 500 (también en la baja de un clic); el fallo queda en el registro `wccr`.

---

## Parte 2 · Referencia de opciones

Ruta: **WooCommerce > Cart Recovery**. Menú lateral con tres secciones: **Carts** (carritos y estadísticas), **Settings** (ajustes) y **License** (con el admin cerrado, solo License). En **Settings**, lo que se cambia se guarda con la barra **Save changes**, que aparece al cambiar algo; los plazos de pedidos tienen su propio botón (2.5.1).

### 2.1 Ajustes generales

| Opción | Qué hace | Por defecto | Notas |
|---|---|---|---|
| **Mark cart as abandoned after (minutes)** | Minutos sin actividad para considerar abandonado un carrito. | 60 | Equivalencias: 2 h = 120 · 10 h = 600 · 1 día = 1440 · 10 días = 14400 · 30 días = 43200. También se usa como antigüedad mínima para importar pedidos impagados. |
| **Delete data after (days)** | Días tras los que se borran carritos y registros antiguos. | 90 | Se ejecuta una vez al día, en tandas de 200 carritos y como mucho unos 20 segundos; lo que no quepa se borra al día siguiente. Los carritos con emails pendientes antiguos de más de este plazo se pierden. |
| **Coupon expiry (days)** | Días de validez del cupón **y** del enlace de recuperación. | 7 | Pasado ese plazo, el enlace deja de funcionar. |

| **WooCommerce order cleanup periods** | Plazo de cada limpieza de pedidos de WooCommerce: **pendientes**, **fallidos** y **cancelados**, cada uno con número y unidad (días, semanas, meses o años). | Los de WooCommerce | Se guarda **solo con su botón «Save periods»** (nunca con **Save changes**). Lee y guarda **las mismas opciones de WooCommerce** (`woocommerce_trash_pending_orders`, `woocommerce_trash_failed_orders`, `woocommerce_trash_cancelled_orders`), sin copia propia: cambiarlas aquí es cambiarlas en *WooCommerce > Ajustes > Cuentas y privacidad* y al revés. Vacío o 0 desactiva esa limpieza. Ver 2.5.1. |
| **Delete WooCommerce carts without activity** | Interruptor y días. Una vez al día vacía los carritos que WooCommerce guarda por su cuenta. | Nueva instalación: activado, 30 días. Actualización: **desactivado**, 30 días | Ver 2.1.1. |

**Mínimos:** 1 minuto para el abandono y para cada **Delay**, y 1 día para **Coupon expiry**: un campo vacío o por debajo se guarda con el mínimo. En **Delete data after**, vacío, no numérico o 0 son **90 días** y de 1 a 6 se guardan como **7**. Lo mismo se aplica a un valor así guardado por una versión anterior. **Discount amount** no baja de 0 y, en porcentaje, no pasa de 100.

#### 2.1.1 Borrar carritos de WooCommerce sin actividad (P25)

WooCommerce guarda por su cuenta dos tipos de carrito que no son los del plugin: el **carrito guardado** de cada cliente con cuenta (en `usermeta`, clave `_woocommerce_persistent_cart_{blog_id}`, que WooCommerce nunca borra) y las **sesiones** de `woocommerce_sessions`. Esta tarea (`wccr_cleanup_wc_carts`, Action Scheduler, una vez al día; primera ejecución a las 03:30 hora de la web, después de la limpieza de las 03:00) los limpia:

- **Clientes con cuenta:** se vacía el carrito guardado si su última actividad (`wc_last_active`, que escribe WooCommerce) es anterior a X días. Antes de borrar se vuelve a leer esa fecha en la base de datos, por si el cliente ha vuelto. Un cliente **sin** `wc_last_active` no se toca.
- **Sesiones:** solo se borran las caducadas **hace más de X días** (`session_expiry < ahora − X días`, condición repetida dentro del `DELETE`, para no borrar una sesión renovada entre la lectura y el borrado). Una clave numérica es la sesión de un cliente con cuenta y sigue la misma regla. WooCommerce ya borra las caducadas cada 12 horas, así que esta parte casi nunca encuentra nada; es una red de seguridad. El efecto real está en los carritos guardados.
- **Nunca se tocan:** los carritos que sigue el plugin (casos `active`, `abandoned` o `clicked`, por `user_id`, `email_hash` del email de la cuenta o `session_key`; los recuperados y cerrados ya no se siguen), pedidos, clientes, `wc_last_active` ni otros datos del usuario. El plugin restaura desde su propia copia, no desde el carrito de WooCommerce.
- **Mínimo 7 días**; vacío, 0 o texto son 30.
- Trabaja en tandas de 200 con el límite de tiempo de `wccr_cleanup_time_limit` (20 s); lo que no quepa va a la pasada siguiente. Si no borra nada, no escribe nada; si borra, deja una entrada `wc_carts_cleanup` en el registro de auditoría con los recuentos (`users`, `sessions`, `days`), sin contenido.
- Sin vista previa de «cuántos se borrarían».
- Multisitio: solo actúa en la web donde corre; `wc_last_active` es común a toda la red. Sin probar en red.
- **Por defecto (P30):** instalación nueva = activado (30); actualización = **desactivado**. Se distingue por la opción `wccr_settings`: todas las versiones anteriores la crean al activarse, así que solo una primera instalación no la tiene y `add_option()` escribe `wc_cart_cleanup_enabled = 1`. Una web que actualiza conserva sus ajustes guardados, que no traen esa clave, y lee el valor por defecto (0). Los ajustes son `wc_cart_cleanup_enabled` y `wc_cart_cleanup_days` en `wccr_settings`.
- La tarea siempre está programada (registro en `check_recurring_actions`, baja en desactivar y en `uninstall.php`); si el ajuste está apagado, sale al instante. «Run now» no la lanza. Filtro `wccr_wc_cart_cleanup_enabled` para apagarla desde código; acción `wccr_wc_carts_cleanup_completed( $dias, $clientes, $sesiones )`.

### 2.2 Exclusiones

Sirven para que ciertos productos nunca entren en el flujo.

| Opción | Qué hace |
|---|---|
| **Excluded products** | Si un carrito o pedido impagado contiene alguno de estos productos, no se captura, no se importa y no recibe emails. |
| **Excluded taxonomy terms** | Lo mismo, pero por categorías, etiquetas o cualquier término de producto. |

- Se eligen con un buscador que va completando; cada elección queda como una etiqueta que se puede quitar.
- Con **WPML o Polylang**, al elegir un producto o término se excluyen **también sus traducciones**.
- Al añadir o quitar una etiqueta aparece la barra de guardar: se guarda con **Save changes**.
- Fallo conocido: el buscador de **productos** no filtra por lo escrito y enseña todos los productos (A13 del roadmap). El de términos funciona.

### 2.3 Los tres emails (bloque «Recovery emails», un plegable por email)

| Opción | Qué hace | Por defecto |
|---|---|---|
| **Interruptor Enabled** | Activa o desactiva ese paso. Un paso desactivado no se envía y su plegable lleva la insignia «Disabled». | Activado |
| **Delay (minutes)** | Minutos tras el **abandono** en los que sale el email. | 60 · 1440 · 2880 |
| **Discount type** | **None** (sin cupón), **Percentage** (porcentaje) o **Fixed cart discount** (importe fijo sobre el carrito). | None |
| **Discount amount** | Importe del descuento (porcentaje o cantidad fija). Solo sale con un tipo de descuento. | 0 |
| **Minimum cart total** | Si el paso tiene descuento y el carrito vale menos, **no se envía ese email**. Sin descuento, no se aplica ni sale. | 0 |

**Cupones:** son de **un solo uso**, caducan según *Coupon expiry (days)*. Si el cliente compra, si se cierra el caso o si el envío falla, los que **no se han usado** van a la **papelera** (WordPress la vacía sola pasado un tiempo); un cupón ya usado en un pedido no se toca. El código tiene la forma `CartRecover-10P-XXXXXXXXXXXX` (P = porcentaje).

### 2.4 Textos de los emails (bloque «Email texts»)

Cada idioma tiene, para cada email, un **Subject** (asunto) y un **Body** (texto). Pestañas por idioma (solo con más de uno) y, dentro, por email.

**Variables disponibles:**

| Variable | Se sustituye por |
|---|---|
| `{customer_name}` | Nombre del cliente |
| `{site_name}` | Nombre de la tienda |
| `{recovery_link}` | Enlace que devuelve el carrito |
| `{coupon_code}` | Código del cupón |
| `{coupon_label}` | Texto del descuento, por ejemplo «10 % off» |
| `{cart_total}` | Total del carrito |
| `{unsubscribe_link}` | Enlace de baja (el pie con el enlace se añade siempre; esta variable es para colocarlo a mano en el texto) |

- El botón **Reset to translated defaults** pregunta antes y pone en el asunto y el texto de ese email, en ese idioma, los textos traducidos del plugin. No guarda: se guarda con **Save changes**.
- El email incluye **automáticamente** la tabla de productos (con imagen, variación, cantidad y total), el cupón si lo hay, el botón «Recover your cart» y el pie con el enlace de baja.
- Si el asunto o el texto quedan vacíos tras sustituir las variables, el email no se envía y se registra el error.

### 2.5 Botones del panel

| Botón | Dónde | Qué hace |
|---|---|---|
| **Run now** | Carts | Lanza a mano el detector, la sincronización de pedidos y los emails que ya tocan. Útil para pruebas. |
| **Import unpaid orders** | Carts | Importa pedidos Pending y Failed, también los anteriores a la instalación o actualización. Al terminar muestra cuántos revisó, importó, fusionó, actualizó y omitió. |
| **Activate 30 days** | Settings, en un aviso | Ver 2.5.1. |
| **Sort by / View** | Carts, a la derecha de la fila de mandos | Se aplican solos al cambiarlos (recargan la página; sin JavaScript sale el botón **Apply**). Ordenan la lista (reciente, antiguo, fecha de abandono, email, estado o comprados) y elige la vista: **Cards** (tarjetas) o **List** (tabla). La vista se recuerda para cada usuario. La lista se pagina de 20 en 20 (páginas bajo la lista), con los carritos en espera incluidos; por email se ordena toda la lista antes de paginar. |
| **Bulk actions › Delete + Apply** | Carts, a la izquierda de la fila de mandos | Borra los carritos marcados (casilla en cada tarjeta o fila, y **Select all**). Pregunta antes. No se les enviarán más emails. |
| **Delete** | Carts, en cada tarjeta o fila | Pregunta antes y borra ese carrito (nunca el pedido de WooCommerce; ver 1.7). |
| Orden, acción en lote, lista y páginas | Carts | Van juntos en un bloque gris, con las tarjetas blancas. **Run now** va en el bloque «Scheduled tasks» e **Import unpaid orders** en «Unpaid orders». |
| **View email details** | Carts, en cada tarjeta o fila | Despliega los datos y el detalle de cada paso (enviado, pendiente, fallido, clic). |
| **Copy URL** | Carts, en cada paso | Copia el enlace de recuperación de ese email, para probarlo o enviarlo a mano. |

#### 2.5.1 Limpieza de pedidos viejos (WooCommerce)

El aviso sale solo mientras esté vacío alguno de los plazos de *WooCommerce > Ajustes > Cuentas y privacidad* para pedidos **pendientes**, **fallidos** o **cancelados**. Con los tres puestos no aparece.

- **Activate 30 days** pregunta antes y pone 30 días **solo en los plazos vacíos**; los que ya tengan valor no se tocan. Nada se activa solo, ni al instalar ni al actualizar.
- La limpieza la hace WooCommerce, una vez al día: manda a la papelera los pedidos en esos estados **creados** hace más del plazo, también los antiguos y los que no pasaron por el plugin. Un pedido cancelado a mano entra aunque antes se hubiera pagado. No afecta a pedidos en proceso, en espera, completados ni reembolsados.
- La papelera se vacía sola pasados `EMPTY_TRASH_DAYS` días (30 por defecto): entonces el borrado es definitivo. Necesita que corran las tareas programadas (3.4).
- Si `EMPTY_TRASH_DAYS` es 0 no hay botón: el aviso lo explica (la limpieza podría borrar definitivamente).
- Para cambiar o quitar los plazos, el aviso enlaza a los ajustes de WooCommerce.

**Plazos editables (P24).** En *Settings* hay una tarjeta **WooCommerce order cleanup periods** con los tres plazos, cada uno con número y unidad. Sustituye a la antigua línea resumen. Se guarda solo con el botón **Save periods** de la tarjeta (P35), nunca con **Save changes**: los campos y el botón van en su propio formulario normal (`wccr-order-periods-form`), impreso después del formulario general y fuera de él (un formulario dentro de otro se descarta), con su nonce `wccr_save_order_periods` (campo `wccr_order_periods_nonce`) y la capacidad `manage_woocommerce`; funciona con y sin JS. Escribe en las mismas opciones de WooCommerce, en su formato (`array('number' => int|'', 'unit' => ...)`) y saneadas con `wc_parse_relative_date_option()`; solo se escriben los estados que llegan en la petición. Guardar no pide confirmación. Con `EMPTY_TRASH_DAYS` a 0 la tarjeta solo avisa de que WooCommerce borraría definitivamente; los campos siguen editables. Bajar un plazo puede mandar a la papelera, en la siguiente pasada diaria de WooCommerce, muchos pedidos existentes. El plugin sigue sin borrar ningún pedido. Si WooCommerce manda a la papelera el pedido vinculado a un caso, el caso no cambia: sigue con su estado, se lee del pedido en la papelera (que sigue existiendo) y, cuando WooCommerce vacía la papelera, queda solo con la copia del carrito que guarda el plugin.

### 2.6 La ficha de cada carrito

En tarjetas o en tabla (vista **List**), según la vista elegida. Las fechas salen con el formato de fecha y hora de la web (*Ajustes > Generales*) y en su zona horaria. La insignia de estado: Abandoned en naranja, Clicked en violeta, Recovered en verde; el rojo queda para los errores. Muestra email y nombre, estado, origen (carrito o pedido), total, fecha de abandono, última actualización, **Next email** (hora del siguiente envío), motivo de cierre, pedido vinculado y el último error de envío.

### 2.7 Estadísticas

Abandoned carts · Recovery clicks · Recovered carts · Recovery rate · Recovered revenue (lo realmente pagado, con descuentos) · Emails sent. Los números van con el formato de la web (la tasa, «9,09 %») y las cifras se reparten en filas iguales.

### 2.8 Roles y permisos

| Quién | Qué puede hacer |
|---|---|
| **Administrador / Gestor de la tienda** (permiso `manage_woocommerce`) | Ver carritos, cambiar ajustes, lanzar tareas, importar y borrar. |
| **Otros roles** (editor, cliente, suscriptor…) | No ven el menú ni pueden usar el panel. |
| **Cliente de la tienda** | Recibe los emails, usa el enlace de recuperación y el de baja, y puede pedir exportar o borrar sus datos. |
| **Desarrollador** | Ajusta el comportamiento con los filtros de la parte 3.5, sin tocar el plugin. |

### 2.9 Requisitos

WordPress 6.7 o superior, PHP 8.1 o superior y WooCommerce 9.0 o superior. Probado con WordPress 7.1 y WooCommerce 11.3. Compatible con HPOS y con el checkout de bloques. Multidioma con WPML o Polylang (opcional).

### 2.10 Documentación en el panel

El botón **Documentation** de la cabecera (en las tres pestañas; en License abre la guía general, `index.md`, porque no hay guía de la licencia) abre el panel lateral del kit con los Markdown de la carpeta `docs/` del plugin (`includes/admin/class-documentation.php`). Los documentos se imprimen en `<template data-wccr-doc-template>` y `assets/js/admin-screens.js` los enseña; un enlace a otro documento cambia el contenido del panel y **Back** vuelve al anterior.

- **Idioma** según el del usuario en el admin: español y catalán leen `docs/`; el resto, `docs/en_US/` (y `docs/` si falta el archivo inglés).
- **Archivos:** `index.md`, `instalacion.md`, `tab-carritos.md` (abre en *Carts*), `tab-ajustes.md` (abre en *Settings*) y `preguntas.md`. Un archivo con otro nombre no se carga. Si falta el de la pestaña, no sale el botón; un enlace a un documento que falta queda como texto.
- **Markdown admitido:** títulos `#` a `####`, párrafos, listas de un nivel (`-`, `*`, `1.`), tablas con fila `|---|`, `**negrita**`, `` `código` `` y enlaces (`otro.md`, `otro.md#titulo`, `#titulo`, `http(s)`). Lo demás, HTML incluido, se muestra como texto.

### 2.11 Licencia y actualizaciones (1.0.0)

Licencia 22MW con el **núcleo común 1.1.0** copiado en `includes/licencia-22mw/` (namespace `WCCR\Licencia22mw`, dominio `woocommerce-cart-recovery`). El núcleo no se edita salvo `wp/Textos.php` (textos en inglés, traducidos en los `.po`). Contrato completo: `license-22mw/_dev/cliente-sdk/nucleo/README.md`. El plugin habla solo con el **Bridge** de la tienda (`{tienda}/wp-json/mwlwb/v1/...`), nunca con el Licenser ni con GitHub.

- **Arranque** (archivo principal): `wccr_licencia()` (una instancia por petición) con prefijo `wccr`, `producto_slug` = `WCCR_PRODUCT_SLUG`, `version` = `WCCR_VERSION`, capacidad `manage_woocommerce` y la clave pública `k73s0t5b`. `registrar()` al cargar; `enlaceFilaPlugins()` a `admin.php?page=wccr-cart-recovery&tab=license`; al desactivar el plugin, `limpiarCron()`. Al desinstalar, `borrarTodo()` (no libera la web en la tienda).
- **Guardado:** una opción `wccr_lic22_estado` (clave, código de tienda y la última prueba firmada), candado `wccr_lic22_bloqueo`, caché de actualizaciones `wccr_lic22_act`, crons `wccr_lic22_diaria` y `wccr_lic22_reintento`. Sin migración: la integración anterior nunca se publicó.
- **Perfil B:** una pantalla (submenú de WooCommerce `wccr-cart-recovery`) con pestañas. La licencia es la pestaña **License** (`includes/admin/class-license-page.php`). Con el admin cerrado, la misma URL enseña solo esa pestaña, sea cual sea `tab`.
- **Pantalla:** tarjeta de estado del kit con datos de `datosPantalla()` (nunca la clave): estado, clave enmascarada y caducidad como datos de solo lectura (`facts()`), y solo los botones del estado actual. Cerrada sin clave: campo y **Activate**. Cerrada con clave: clave enmascarada, **Check** y **Change key**. Abierta: clave enmascarada, caducidad, **Check**, **Check for updates** y **Deactivate**. **Change key** y **Deactivate** preguntan antes con la confirmación del kit. Cada botón es un formulario normal a `admin-post.php` (sin JavaScript funciona así y el resultado sale con `mensajePendiente()`); con JavaScript, `admin-screens.js` lo envía con `vfKit.ajax` sin recargar, una acción cada vez, y el servidor devuelve la tarjeta ya construida (AJAX `wccr_license_card`); si cambia abierto/cerrado, recarga (cambian los botones de la cabecera) y el mensaje sale después. El tono del aviso sale del estado (verde activa, naranja abierta sin comprobar, rojo cerrada), no de `ok`.
- **Puertas** (todas en el servidor, repartidas a propósito):

| Superficie | Puerta |
|---|---|
| Pestañas y render (`WCCR_Admin_Menu`, `render_content` de ajustes y carritos) | `abierto()`; si está cerrado, panel de licencia |
| `register_setting('wccr_settings_group')` | `protegerGrupoAjustes('wccr_settings_group')` |
| `maybe_save`, `maybe_reset_step_locale_defaults`, `maybe_run_now`, `maybe_import_unpaid_orders`, `WCCR_Order_Cleanup_Notice::maybe_activate`, `WCCR_Order_Cleanup_Settings::maybe_save_periods` (`admin_init`) y borrado suelto y masivo de carritos (`load-` de la página) | capacidad + nonce + `abierto()`; cerrado = no cambia nada y `Textos::bloqueado()` |
| AJAX `wccr_save_settings`, `wccr_reset_step_locale`, `wccr_search_excluded_products`, `wccr_search_excluded_terms` | primera línea `exigirAbiertoAjax()` (403) |
| Consejo del cron real en la pantalla | solo con `abierto()` |

- **Sin puerta (a propósito):** `wccr_capture_checkout_contact` (también `nopriv`, visitantes en el checkout), emails, tareas programadas, baja, privacidad, `WCCR_Action_Scheduler::check_recurring_actions` y la web pública. No hay REST propia, tipos de contenido, bloques, shortcodes ni widgets.
- **Aviso:** con el admin cerrado o «Not checked», solo a quien tiene `manage_woocommerce`, en Escritorio, Plugins y la pantalla del plugin (no en la pestaña License): explicación del núcleo + «Activate license» (cerrado) o «License» (abierto sin comprobar). En Local no se ve en Escritorio ni Plugins (J13 del roadmap, por confirmar en una web sin el tema hijo que quita los avisos).
- **Actualizaciones:** las hace el núcleo (`wp/Actualizaciones.php`): `check-update` sin la clave (también con el admin cerrado), botón de instalar solo con el admin abierto y si la web no es la tienda, URL señuelo `https://licenser-update.local/woocommerce-cart-recovery` (cabecera `Update URI`) y la descarga real solo dentro de `upgrader_pre_download`, con la **firma del paquete** comprobada antes de instalar. Cada versión publicada necesita su `<ZIP>.sig` (comando de firma del autor).
- **Cuándo llama a la tienda:** solo en el cron (diario y reintentos) y en las acciones de la pestaña. Nunca al cargar el admin ni desde la web pública.

### 2.12 El admin por dentro (22MW Admin Kit 2.7.0)

Todo el admin se pinta con el **22MW Admin Kit 2.7.0**, copiado en `22mw-admin-kit/` (su guía: `22mw-admin-kit/README.md`). El kit no se edita en el plugin: se cambia en el kit y se vuelve a copiar. El plugin **no tiene CSS propio**; su único script de admin es `assets/js/admin-screens.js` (sin jQuery, depende del script del kit y solo se carga en esta pantalla). Ya no existen `assets/css/admin.css`, `assets/js/admin.js`, el cajón de documentación, el guardado automático, el modo «Bulk delete», las clases `wccr-*` del admin ni `WCCR_Stats_Page`.

- **Carga del kit** (`includes/admin/class-admin-menu.php`): `kit_ready()` carga `22mw-admin-kit/admin-kit.php`; la clase `VF_Admin_Kit` se declara con la versión más alta que haya registrado cualquier plugin. `KIT_MIN = '2.7.0'`: si otro plugin cargó antes un kit más viejo, la pantalla enseña la cabecera y el aviso «This screen cannot be shown in full», sin las secciones (la licencia sigue). Los textos del kit (Menu, Close, Cancel, Bulk actions…) se los pasa el plugin traducidos con `VF_Admin_Kit::setup( labels )`.
- **Cabecera:** a la izquierda, el nombre con el punto de estado (verde con el admin abierto; rojo solo con la licencia caducada, revocada o no válida) y la versión; a la derecha, **Documentation** (`header_extra`), el botón de día y noche y el logo. El plugin no pasa `logo_url`: sale el de 22MW que el kit lleva de serie, con enlace a https://22mw.online/ en una pestaña nueva. `assets/img/logo.svg` sigue en el plugin, pero no lo usa nada. Por debajo de 782 px el logo no sale, el nombre se corta con «…» si no cabe y Documentation baja a una segunda línea.
- **Menú lateral:** `page_start()` con `nav_collapse`, `nav_hover` y `nav_remember` (clave propia, `wccr-cart-recovery`; el navegador lo guarda en `localStorage`, `vfKitNav:wccr-cart-recovery`). Plegado enseña solo los iconos; se abre por encima de la página al pasar el ratón o al entrar con Tab, Escape lo pliega y el botón de arriba lo deja fijo (eso sí se recuerda). Por debajo de 782 px, el botón «Menu» de la cabecera. Debajo del menú: **Documentation** (`https://22mw.online/docs/woo-cart-recovery/`, la guía pública) y **Support** (`https://22mw.online/soporte/#/create`), en pestaña nueva, y la firma «© 22MW · año actual» (`credit_html`).
- **Iconos del menú:** Carts `shopping-cart`, Settings `settings` (del kit) y License `key-round`. Los dos que no trae el kit están en `assets/icons/` (Lucide, licencia al lado) y se registran con `VF_Admin_Kit::icons_dir()` en `kit_setup()`, solo en esta pantalla. El kit admite varias carpetas: mira primero las registradas, por orden, y al final la suya.
- **Con el admin cerrado:** `layout => 'focus'`: la misma URL, sin redirección, solo con la licencia. Sin menú, ni los enlaces ni la firma de debajo; la cabecera sigue igual, con Documentation.
- **Fechas y números:** `WCCR_Email_Eligibility_Service::format_gmt_for_display()` usa `wp_date()` con `date_format` y `time_format` de la web; las cifras, `number_format_i18n()`.
- **Del kit:** las cifras se reparten en filas iguales (`fitStats()`) y, dentro de la ventana y del panel lateral, el foco es el del kit.
- **Tablas a fichas:** la tabla de la vista **List** pasa a fichas cuando no cabe en su sitio, a cualquier ancho (clase `is-cards`, la pone el kit), y siempre por debajo de 782 px. Nunca hay desplazamiento a lo ancho.
- **`admin-screens.js`:** el panel de documentación; la licencia sin recargar (`data-wccr-license`); el buscador de exclusiones (búsqueda AJAX, etiquetas y campos ocultos, y avisa a la barra de guardar), y, tras **Reset to translated defaults**, pone los textos devueltos en los campos (evento `vf:ajax:done` de `wccr_reset_step_locale`).
- **Ajustes:** formulario del kit `ajax_form_start('wccr_save_settings', 'wccr_save_settings_ajax')` con su barra de guardar. El AJAX `wccr_save_settings` comprueba `exigirAbiertoAjax()`, el nonce `wccr_save_settings_ajax` (`check_ajax_referer`, campo `_ajax_nonce`) y `manage_woocommerce`. **Reset** usa el AJAX `wccr_reset_step_locale` (nonce del mismo nombre) con la confirmación del kit. Los plazos de pedidos van en su propio formulario normal, fuera del general (2.5.1).
- **Carritos:** fila de mandos del kit (`listbar_start()`): a la izquierda la acción en lote, a la derecha la barra GET de orden y vista con `autosubmit` (se envía sola al cambiar; sin JavaScript, con **Apply**). Un solo formulario `wccr-bulk-form` para la lista (nonce `wccr_bulk_delete`, campo `wccr_bulk_nonce`), con las casillas `wccr_cart_ids[]`; la acción en lote va fuera de él y unida con `bulk_actions( [ 'form' => 'wccr-bulk-form' ] )` (selector `wccr_bulk_action`: su única opción es `delete` y el servidor la exige). **Delete** de un carrito es un `post_button()` del kit: está dentro de ese formulario y no puede ser otro, así que el kit pregunta y envía un POST normal con `wccr_delete_cart_id` y `wccr_delete_nonce` (`wccr_delete_cart_{id}`); sin JavaScript no hace nada. Los dos borrados se atienden en el `load-` de la página (`handle_requests()`) con capacidad, nonce y `abierto()`, y vuelven con `wccr_deleted`. La vista (`view=grid|list`) se guarda por usuario en `wccr_admin_view`. **Run now** e **Import unpaid orders** son formularios normales.

---

## Parte 3 · Soporte

### 3.1 Antes de nada: ¿el plugin está funcionando?

En **WooCommerce > Estado > Acciones programadas** (o *Herramientas > Acciones programadas*), filtra por **`wccr`**:

- Debe haber **4 acciones repetidas** (detectar abandonos, sincronizar pedidos, limpieza y limpieza de carritos de WooCommerce `wccr_cleanup_wc_carts`) y, por cada carrito con emails pendientes, **una** `wccr_send_step`.
- Las repetidas no coinciden: el detector arranca al minuto de activar, la sincronización 7 minutos después, la limpieza a las 03:00 y la de carritos de WooCommerce a las 03:30 (hora de la web). Después Action Scheduler programa cada una a las 24 h de la anterior ejecución.
- Las acciones del plugin **no se acumulan**: lo que se anula se borra (no queda «cancelado») y el detector borra en cada pasada (cada 15 min) todas las terminadas. Como mucho verás las terminadas de los últimos 15 minutos. El historial de envíos está en la ficha del carrito.
- Si hay muchas acciones repetidas o ninguna, ver los casos de abajo.

### 3.2 Problemas frecuentes

| Síntoma | Causa probable | Qué hacer |
|---|---|---|
| **No se captura ningún carrito** | El cliente no escribió el email, el producto está excluido o el cliente se dio de baja. | Probar con otro email y un producto sin exclusiones. En el checkout de bloques, activar el script de respaldo con el filtro `wccr_blocks_js_fallback`. En un checkout clásico de terceros, el script de captura se carga con el hook `woocommerce_after_checkout_form`: si el maquetador no lo lanza, no se captura el email de un invitado. |
| **Los carritos no pasan a «Abandoned»** | Falta tiempo o el cron de WordPress no corre (poco tráfico). | Pulsar **Run now**. Configurar un cron real (3.4). |
| **Los emails salen tarde o no salen** | Las tareas de WooCommerce solo corren con visitas. | Cron real (3.4). Mirar en *Acciones programadas* si hay tareas **Pendientes** con fecha pasada. |
| **El email nunca llega al cliente** | Problema del correo de la web (SPF, DKIM, SMTP). | Mirar el registro de emails. Probar con un plugin SMTP. En la ficha, **View email details** indica el error del envío. |
| **Un paso no se envía** | Está desactivado, o tiene descuento y el carrito no llega al *Minimum cart total*. | Revisar la tarjeta de ese email. |
| **Al pulsar el enlace no pasa nada** | Enlace caducado o manipulado, o carrito ya recuperado. | Reenviar con **Copy URL** desde una ficha vigente. |
| **Vuelve el producto sin talla ni color** | Carrito guardado con una versión antigua (0.1.x). | Solo afecta a carritos viejos. Los nuevos guardan la variación. |
| **Sale un aviso de producto no disponible** | El producto se borró, se agotó o el hueco de la reserva está ocupado. | Es normal; el cliente puede volver a elegirlo con el enlace del aviso. |
| **Llegó un email a un cliente que ya había comprado** | Compró con otro email, o el pedido está en un estado que no cuenta (Pending, Failed). | Comprobar el estado del pedido. Con otro email, el plugin no lo puede detectar. |
| **No salen emails de carritos antiguos** | Tras actualizar, los carritos abandonados hace más de 30 días se ignoran a propósito. | Es lo esperado. Se puede cambiar con el filtro `wccr_max_case_age_days`. |
| **Muchas acciones `wccr` pendientes o repetidas** | Quedan restos de una versión anterior. | Actualizar a 0.2.x; al hacerlo se eliminan las tareas antiguas. |
| **Datos ilegibles tras mover la web** | Cambiaron las *salts* del `wp-config.php`. | Restaurar las salts originales. Los datos cifrados con otras salts no se pueden recuperar. |

### 3.3 Qué pedir al cliente cuando abre una incidencia

1. Versión del plugin, de WooCommerce, de WordPress y de PHP.
2. Si el checkout es **clásico o de bloques**.
3. Captura de **Acciones programadas** filtrando por `wccr`.
4. Captura de la **ficha del carrito** afectado (con *View email details* desplegado).
5. Si hay un error: las últimas líneas de `wp-content/debug.log` (con `WP_DEBUG_LOG` activado) y el registro `wccr` en *WooCommerce > Estado > Registros*. Un fallo del plugin en el carrito, el checkout, el pago, los enlaces de los emails o la retirada de cupones no corta la página: se anota ahí. La excepción es la baja de emails, que sí muestra un error para que el cliente lo intente de nuevo.
6. Si usa **WPML/Polylang**, **reservas** u otros plugins que cambien el carrito o el checkout.
7. ¿Se puede reproducir con un email y un producto nuevos?

Nunca se piden contraseñas ni claves. Para revisar una incidencia basta con acceso de lectura al panel.

### 3.4 Cron real del servidor (recomendado)

Por defecto, las tareas de WooCommerce corren cuando alguien visita la web. Para un horario exacto:

1. En `wp-config.php`: `define('DISABLE_WP_CRON', true);`
2. En el servidor, una tarea cada 5 minutos que lance las acciones programadas, por ejemplo con WP-CLI: `wp action-scheduler run`.

(Un cambio de servidor: se hace de uno en uno y comprobando que cada comando funciona antes de seguir.)

### 3.5 Para desarrolladores: filtros y acciones

**Filtros**

| Filtro | Qué cambia | Por defecto |
|---|---|---|
| `wccr_abandon_after_minutes` | Minutos para abandonar | Ajuste |
| `wccr_cleanup_days` | Días de retención | Ajuste |
| `wccr_cleanup_time_limit` | Segundos que dedica cada limpieza a borrar carritos antiguos (también la de carritos de WooCommerce) | 20 |
| `wccr_wc_cart_cleanup_enabled` | Apaga la limpieza de carritos de WooCommerce sin tocar el ajuste | Ajuste |
| `wccr_partial_min_remaining` | Importe mínimo restante para mandar el recordatorio final | 10 |
| `wccr_final_reminder_delay` | Espera del recordatorio final | 24 h |
| `wccr_max_case_age_days` | Antigüedad máxima para empezar a enviar | 30 |
| `wccr_action_retention_days` | Días que se conservan las acciones terminadas | 0 (se borran al momento) |
| `wccr_capture_rate_limit` | Peticiones de captura por minuto y sesión | 10 |
| `wccr_blocks_js_fallback` | `true` carga el script de captura en el checkout de bloques | `false` |
| `wccr_detect_interval` / `wccr_sync_unpaid_interval` | Segundos entre ejecuciones del detector y de la sincronización | 900 |
| `wccr_email_headers`, `wccr_email_subject`, `wccr_email_content` | Cabeceras, asunto y contenido del email | — |
| `wccr_email_eligibility` | Decide si un email puede salir | — |
| `wccr_coupon_args` | Propiedades del cupón antes de guardarlo | — |
| `wccr_recovery_url` | URL de recuperación | — |

**Acciones:** `wccr_cart_marked_abandoned`, `wccr_carts_abandoned`, `wccr_before_recovery_email_send`, `wccr_after_recovery_email_send`, `wccr_cart_recovery_clicked`, `wccr_cart_recovered`, `wccr_cart_partially_purchased`, `wccr_case_closed`, `wccr_email_unsubscribed`, `wccr_coupon_generated`, `wccr_cleanup_completed`, `wccr_wc_carts_cleanup_completed`.

### 3.6 Actualizar desde 0.1.48

- Los cambios en la base de datos se aplican en la primera visita al escritorio, en la primera tarea programada (cron) o con WP-CLI, nunca en una visita a la tienda y de una sola petición a la vez.
- Las tareas antiguas (la cola de cada minuto) se eliminan.
- Los carritos existentes siguen visibles; los que llevan más de 30 días abandonados no reciben emails.
- Se recomienda copia de seguridad de la base de datos antes de actualizar.

### 3.7 Límites conocidos

- Un invitado que compra con **otro email** no se detecta.
- Las reservas se reconstruyen con la misma fecha, pero **solo está probado con WooCommerce Bookings**; otros plugins de reservas necesitan pruebas.
- Solo se compara por producto y variación; los descuentos y precios de la compra no se comparan.
- Hasta 3 emails por carrito, más el recordatorio final tras una compra parcial.
- **Import unpaid orders** repasa como mucho 200 pedidos ya revisados: si hay más, los más antiguos no se repasan.
- **Sin JavaScript:** las preguntas antes de borrar o desactivar son del kit y necesitan JavaScript. Sin él, la acción en lote **Delete** y **Deactivate** se hacen sin preguntar, **Delete** de una tarjeta no hace nada, y los ajustes generales no se pueden usar (plegables cerrados y sin barra de guardar). Carritos, **Save periods** y la licencia funcionan.

---

## Anexo · Capturas de pantalla

**Nota importante:** este documento va **sin capturas reales**. El plugin necesita una tienda WordPress en marcha para fotografiarse, y no se pudo montar una desde donde se ha escrito esto. En lugar de insertar imágenes inventadas, esta es la lista exacta de las que hacen falta y dónde van. Se pueden hacer en 15 minutos en un Local con datos de prueba, o dar la dirección del Local para que se capturen desde allí.

Guardar en `docs/img/` con estos nombres:

| Archivo | Qué mostrar | Va en |
|---|---|---|
| `01-menu.png` | El menú *WooCommerce > Cart Recovery* | Parte 2 |
| `02-lista-carritos.png` | Pestaña Carts con estadísticas y varias fichas (Abandoned, Clicked, Recovered, Closed) | 2.6, 2.7 |
| `03-ficha-carrito.png` | Una ficha con «Next email» y los emails desplegados | 2.6 |
| `04-ajustes-generales.png` | Los 3 campos generales | 2.1 |
| `05-exclusiones.png` | Buscador de exclusiones con etiquetas | 2.2 |
| `06-emails.png` | Los 3 plegables de email | 2.3 |
| `07-textos-emails.png` | Bloque «Email texts» con asunto, texto y variables | 2.4 |
| `08-botones-run-import.png` | Botones Run now e Import unpaid orders y su aviso de resultado | 2.5 |
| `09-acciones-lote.png` | Casillas y acción en lote **Delete** | 2.5 |
| `10-email-recibido.png` | Un email real con tabla de productos, cupón, botón y pie de baja | 1.2 |
| `11-checkout-recuperado.png` | Checkout tras pulsar el enlace, con variaciones y cupón | 1.6 |
| `12-aviso-no-disponible.png` | Aviso de producto no disponible con enlaces | 1.6 |
| `13-acciones-wccr.png` | *Acciones programadas* filtrado por `wccr` | 3.1 |
| `14-pagina-baja.png` | La página de confirmación de baja | 1.2 |
| `15-privacidad.png` | *Exportar datos personales* con «Cart Recovery» | 1.8 |
