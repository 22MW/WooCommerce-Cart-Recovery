# Guía de pruebas · Carritos abandonados 0.2.5

Unos 45-60 minutos. Hazlo en tu **Local**, nunca en una tienda real.

---

## 0. Preparar (10 min)

1. **Instala el ZIP:** *Plugins > Añadir nuevo > Subir plugin* → `woocommerce-cart-recovery-0.2.5-test.zip` → **Reemplazar el actual**.
2. **Instala 2 plugins de ayuda:**
   - **Query Monitor**, para ver las consultas a la base de datos.
   - **WP Mail Logging**, para ver los emails sin enviarlos de verdad. Si tu Local ya tiene Mailpit, usa ese.
3. **Ajustes del plugin** (*WooCommerce > Cart Recovery > Settings*), para no tener que esperar:
   - Abandonar tras: **2 minutos**
   - Email 1: **2 min**, Email 2: **4 min**, Email 3: **6 min**
   - Email 1 con descuento (por ejemplo 10 %), y los emails 2 y 3 sin descuento.
4. **Para lanzar las tareas sin esperar:** *Herramientas > Acciones programadas*, busca `wccr` y pulsa **Ejecutar** en la que quieras. También vale el botón **Run now** de los ajustes del plugin.
5. Usa una **ventana de incógnito** como cliente y la normal como admin.

---

## 1. Lo básico (5 min)

| Haz esto | Debe pasar |
|---|---|
| Abre la portada con Query Monitor → pestaña *Queries*, busca `wccr` | No sale **ninguna** consulta `wccr` |
| Mira *Acciones programadas*, filtro `wccr` | Solo 3 tareas repetidas: detectar, sincronizar pedidos y limpieza. **Ninguna cada minuto** |
| Desactiva el plugin y vuelve a mirar | No queda ninguna `wccr` |
| Reactívalo | Vuelven las 3, y tus carritos antiguos siguen en el admin |

---

## 2. Carrito abandonado y emails (10 min)

1. En incógnito, añade **2 productos** al carrito, entra en el checkout, escribe un email (por ejemplo `prueba1@test.com`) y **cierra la pestaña**.
2. Espera 2 minutos y ejecuta la acción **«detect abandoned carts»**.
3. **Debe pasar:**
   - En el admin del plugin, el carrito está como **Abandoned** y muestra «Next email» con una hora.
   - En *Acciones programadas* hay **solo 1** acción `wccr_send_step` para ese carrito.
4. Ejecuta esa acción → en WP Mail Logging aparece el **email 1** con el cupón y, al pie, el enlace **«Do not send me more reminders»**.
5. Aparece **1 sola** acción nueva, la del email 2. Nunca 3 a la vez.

---

## 3. Recuperar el carrito (10 min)

Prepara antes **un producto variable con talla y color**.

1. Repite el paso 2 con un email nuevo, añadiendo el **producto variable** (por ejemplo talla M, color rojo) y un producto simple.
2. Abre el email y pulsa **«Recover your cart»** en otra ventana de incógnito.
3. **Debe pasar:**
   - Te lleva al checkout con **los 2 productos**, y el variable **con talla M y rojo**.
   - El cupón está aplicado y el email ya viene relleno.
4. Vuelve a pulsar el enlace → **no se duplican** las cantidades.
5. **Producto agotado:** pon uno de los productos sin stock y pulsa el enlace en otra ventana → sale un **aviso con enlace** a ese producto y el otro sí se añade.
6. **Si usas bookings:** haz lo mismo con un producto reservable. Debe volver con la misma fecha. Si el hueco está ocupado, debe salir el aviso.

---

## 4. Si el cliente compra (10 min)

**A. Compra total**
1. Carrito abandonado con email (paso 2), y que haya salido el email 1.
2. Como ese cliente, **compra los mismos productos** sin usar el enlace y marca el pedido como *Procesando*.
3. **Debe pasar:** el carrito queda **Recovered**, su acción pendiente desaparece y el cupón del email 1 se borra (*Marketing > Cupones*).

**B. Compra parcial**
1. Carrito abandonado con 2 productos (uno de más de 10 €).
2. Compra **solo 1** de los 2.
3. **Debe pasar:** aparece una acción para dentro de **24 h**. Ejecútala a mano → llega **1 email sin cupón** solo con el producto que falta, y el carrito pasa a **Closed / Bought part of the cart**.

**C. Compra de otra cosa**
1. Carrito abandonado con el producto A, y el cliente compra **solo el producto B**.
2. **Debe pasar:** los emails **siguen** saliendo.

**D. Pedido hecho desde el admin**
1. Carrito abandonado. Crea tú un pedido en el admin con ese email y esos productos, en *Procesando*.
2. Ejecuta la acción del siguiente email → **no sale ningún email** y el carrito queda Recovered.

---

## 5. Checkout ligero (5 min)

**Si tu checkout es de bloques:**
1. En incógnito, abre el checkout con las herramientas del navegador (F12) → pestaña **Red** → filtra por `cart-recovery`.
2. **Debe pasar:** no se carga ningún `.js` del plugin.
3. Escribe el email, sal del campo y espera 2 minutos → el carrito **aparece igual** en el admin. ⚠️ **Es la prueba más importante.** Si no aparece, avísame.

**Si es el checkout clásico:**
1. Misma pestaña Red, filtrando por `admin-ajax`.
2. Escribe en nombre y dirección → **0 peticiones**. Escribe el email y sal del campo → **1 petición**.

---

## 6. Baja y privacidad (5 min)

1. En un email de prueba, pulsa **«Do not send me more reminders»** → sale una página de confirmación y el carrito pasa a **Closed / Customer unsubscribed**.
2. Con ese mismo email, abandona otro carrito → **no se guarda**.
3. *Herramientas > Exportar datos personales* con un email de prueba → el archivo incluye **Cart Recovery**.
4. *Herramientas > Borrar datos personales* → desaparecen sus carritos.

---

## 7. Si algo falla

Mándame:
- El **número del paso**, por ejemplo «4.B».
- **Qué esperabas** y **qué ha pasado**.
- Si sale un error: el final de `wp-content/debug.log` o una captura de pantalla.

Lo arreglo y te paso otro ZIP.
