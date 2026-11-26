# Carritos abandonados v2: rediseño completo (opción B)

Propuesta cerrada y con mis decisiones. Es una versión nueva del mismo plugin (v0.2.0): se mantienen el admin, los emails, los cupones y el multidioma, y se rehacen la captura, el guardado, la recuperación, la comprobación de compra y las tareas programadas.

---

## 1. Por qué el sistema actual es pesado y malo (evidencia)

| Problema | Dónde |
|---|---|
| El JS escucha **cada tecla de cualquier campo** del checkout (`document.addEventListener('input')`) y además se carga también en el checkout clásico | `assets/js/blocks-checkout-capture.js:76-78` y `includes/checkout/class-blocks-checkout-capture-adapter.php:51` |
| En el checkout clásico guarda en BD (cifrando) **cada vez que el checkout se refresca** | `includes/checkout/class-classic-checkout-capture-adapter.php:18` |
| Guarda el `cart_item` entero de WooCommerce, objetos incluidos, en vez de los datos que hacen falta | `includes/domain/class-cart-capture-service.php:38-43` |
| Al recuperar pasa la **variación vacía** y mete el `cart_item` entero como datos extra, así que se pierden talla, color y atributos | `includes/domain/class-recovery-service.php:104-110` |
| No mira si el cliente ya compró antes de cada email | `includes/domain/class-email-scheduler.php:24-42` |
| 3 tareas cada minuto que acumulan miles de acciones (los «clones») | `includes/class-action-scheduler.php:20-22` |
| Instalador y consultas en **cada visita** de la web | `includes/class-plugin.php:25` y `:77` |

---

## 2. Qué sistemas de WooCommerce usamos (y cuál no)

**Sí:**
- **Store API** (checkout de bloques). WooCommerce ya manda el email al servidor cuando el cliente lo escribe, así que nos colgamos de su hook y **no hace falta JS propio**.
- **Sesión de WooCommerce.** Es el carrito vivo, con variaciones y datos de bookings incluidos.
- **`wc_get_orders()`**, compatible con HPOS, para comprobar compras.
- **Action Scheduler**, el sistema de tareas de WooCommerce, pero con **una acción por email programado**, no tareas cada minuto.
- **Hooks de pedido pagado** (`woocommerce_payment_complete` y cambios a processing, completed u on-hold) para cerrar casos al momento.

**No usamos como almacén los «pedidos borrador» (`checkout-draft`) ni pedidos «pendientes» falsos.** Decisión y motivo:
- El checkout clásico no crea borradores, así que la mitad de las tiendas quedaría fuera.
- WooCommerce **borra solo** los borradores antiguos, en torno a un día (lo verifico en la fase 1), y nosotros necesitamos días.
- Crear pedidos `pending` llena la lista de pedidos, puede retener stock, lo cancela el propio WooCommerce y **puede disparar facturas o avisos** (ojo con VeriFactu). Es mucho riesgo para poco beneficio.
- El borrador **sí lo aprovechamos como fuente**: si existe, de ahí leemos email, nombre y líneas.

Lo que funciona como «carrito borrador» es **nuestra copia ligera** (una fila por caso), hecha a partir de lo que WooCommerce ya tiene.

---

## 3. Cómo funciona la v2

### 3.1 Captura (no carga)
- **Checkout de bloques:** sin JS propio. Usa el hook de la Store API que WooCommerce dispara al actualizar el cliente (email o dirección).
- **Checkout clásico:** un script mínimo (unas 15 líneas) que escucha **solo el campo email** al salir de él (`change`) y manda una petición. No hay `input` ni recorridos del DOM.
- **Usuario logueado:** ya tenemos su email, así que se captura en el servidor al cambiar el carrito y no hace falta JS.
- **Escribir solo si algo cambia.** Se calcula un hash de email y líneas; si es igual al último, no se toca la BD. En una sesión normal se hacen 1-3 escrituras, no decenas.
- Rate limit en el endpoint público: 10 peticiones por minuto y sesión.

### 3.2 Guardado: la «copia borrador»
Una fila por caso con lo mínimo **por línea**:
`product_id`, `variation_id`, `variation` (atributos: talla, color…), `quantity` y `extra` (los `cart_item_data` que sean datos simples: bookings, addons, personalizaciones).
- Se descartan los objetos y los datos efímeros (`data`, `key`, totales, `_booking_id`…).
- Para los pedidos `failed`/`pending` reales, las líneas se leen de los ítems del pedido, con sus atributos de variación.
- Email y líneas van cifrados, como ahora.

### 3.3 Recuperación exacta
1. El cliente pulsa el enlace (firmado y con caducidad).
2. Por cada línea: `add_to_cart(product_id, qty, variation_id, variation, extra)`. Así vuelven talla, color y atributos.
3. **Se valida cada línea:** que el producto exista, que la variación exista, que haya stock y, en reservas, que el hueco siga libre.
4. **Si una línea falla**, se recupera el resto y se muestra el aviso «Estos productos ya no están disponibles: …», con enlace a la ficha del producto. Nunca se dice «carrito recuperado» si no es verdad.
5. **Si el cliente ya tenía cosas en el carrito**, se suman, no se borran. Decisión: no perder nunca lo que el cliente tiene.
6. Se aplica el cupón y se lleva al checkout con el email ya relleno.

**Bookings:** al recuperar se crea una reserva nueva con la misma fecha y recurso. Si ese hueco ya no está, se trata como línea no disponible y se manda a la ficha para elegir otra fecha. En la v2 se prueba con **WooCommerce Bookings**; otros plugins de reservas, solo si los pides.

### 3.4 Comprobar si ya compró (mínimas consultas)
Hay dos capas:
1. **Al momento (sin consultas extra):** cuando un pedido pasa a pagado, el plugin busca casos abiertos de ese email o usuario y aplica la regla de abajo. Así se cierra la gran mayoría.
2. **Red de seguridad antes de cada email:** una sola consulta `wc_get_orders` (email o `user_id`, creados después del abandono, estados pagados, como mucho 5 IDs). Cubre pagos manuales o pedidos creados desde el admin.

**Qué cuenta como compra:** pedidos `processing`, `completed` y `on-hold` (transferencia), creados **después** del abandono. `pending`, `failed` y `cancelled` no cuentan.
**Cómo se identifica al cliente:** por `user_id` si está logueado y si no por email (normalizado en minúsculas). Si un invitado compra con otro email no se puede saber, y se acepta como límite.

### 3.5 Compra parcial: mis decisiones

| Caso | Qué hace el plugin |
|---|---|
| Compró **todo** el carrito (mismos productos y variación, cantidad igual o mayor) | Cierra el caso como **recuperado**, cancela los emails pendientes y revoca los cupones |
| Compró **una parte** | Quita del caso lo comprado y resta cantidades. Si lo que queda vale **menos del mínimo** (ajuste, por defecto 10 €), cierra. Si vale más, manda **un único email final, sin cupón** («¿Te dejaste esto?»), y cierra |
| Compró **otros productos** distintos | No cuenta como compra de este carrito: la secuencia sigue igual |
| Compró **antes** del abandono | No cuenta |

Motivo: si ya te compró, insistir con descuentos te come margen y molesta, pero un recordatorio sin cupón de lo que se dejó tiene sentido.

### 3.6 Tareas programadas: exactas, visibles y sin montones
- **Nada de tareas cada minuto.** Cada email es **una acción única** de Action Scheduler, programada a su hora exacta (`wccr_send_step`, con el caso y el paso).
- Si el cliente compra, se **cancelan sus acciones** pendientes.
- Solo quedan 2 tareas recurrentes:
  - Detectar abandonos, cada 15 minutos.
  - Limpieza, una vez al día.
- En *Herramientas > Acciones programadas*, al filtrar por `wccr`, ves exactamente lo que va a salir y cuándo. Es fácil de buscar y de relanzar.
- Las acciones completadas se borran a los 7 días (filtro `action_scheduler_retention_period`).
- **Que no dependa de las visitas:** el plugin muestra un aviso en admin recomendando un **cron real del servidor** cada 5 minutos (`wp action-scheduler run`) con `DISABLE_WP_CRON`. Es un cambio de servidor, no de plugin; te paso el comando cuando toque.
- Hook de desactivación que limpia todas las acciones.

### 3.7 Emails
- **Enlace de baja** en todos los emails, con una lista de emails excluidos.
- El cupón se crea justo antes de enviar; si el envío falla, se borra el cupón.
- Como mucho **3 reintentos** con espera (15 minutos, 1 hora, 6 horas). Después queda marcado como fallido y no se insiste.

### 3.8 Rendimiento y limpieza
- Instalador y migraciones **solo al activar o al cambiar de versión de BD**.
- Cero consultas en páginas que no son el carrito o el checkout.
- Se declara compatibilidad HPOS.
- Los casos cerrados no vuelven a entrar en la cola (adiós al atasco de los 200).
- Exportar y borrar datos personales desde las herramientas de privacidad de WordPress.

---

## 4. Plan de trabajo

| Fase | Qué | Tiempo aprox. |
|---|---|---|
| 1 | Base: instalador por versión, HPOS, desactivación y nuevo modelo de tareas (una acción por email) | 1-2 días |
| 2 | Comprobación de compra (las dos capas) y regla de compra parcial | 2 días |
| 3 | Nueva copia por línea y recuperación exacta con validación y avisos | 2-3 días |
| 4 | Captura ligera: Store API sin JS y clásico solo con el campo email | 1-2 días |
| 5 | Emails: baja, reintentos y cupón seguro. Privacidad | 1 día |
| 6 | QA en Local: simple, variable, booking, clásico, bloques, invitado, logueado, compra total, parcial y distinta | 2 días |

Total: unas **2 semanas**. Todo en la rama `wcrDev`, versión 0.2.0. Los carritos guardados ahora se migran al formato nuevo; los que no tengan atributos de variación se marcan como «recuperación parcial».

---

## 5. Lo que te toca a ti

- Probar en tu Local con tu plugin de reservas real (la fase 6 te la dejo como checklist).
- Poner el cron del servidor en las tiendas donde se instale.

## Línea de roadmap

```
| 12 | Plugin carritos abandonados: v0.2.0 rediseño (opción B elegida 26/11; plan en _dev/v2-rediseno.md) | En curso | Por definir | 12-plugin-carritos-abandonados.md |
```
