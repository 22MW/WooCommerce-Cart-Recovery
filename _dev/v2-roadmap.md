# Carritos abandonados v2: roadmap, estructura y pruebas

Se basa en el rediseño `v2-rediseno.md` (opción B).
Rama `wcrDev`. Versiones: **0.2.x** mientras se construye, **0.9.0** como candidata y **1.0.0** estable.

---

## 1. Estructura del plugin nuevo

Se mantiene el nombre y la tabla actual (con migración). Los archivos nuevos o rehechos van marcados con ★.

```
woocommerce-cart-recovery/
├── woocommerce-cart-recovery.php        Cabecera, constantes, activación/desactivación ★
├── uninstall.php
├── includes/
│   ├── class-plugin.php                 Arranque: solo registra hooks, sin consultas ★
│   ├── class-installer.php              Tablas + migraciones solo por versión de BD ★
│   ├── class-requirements.php           + declaración HPOS ★
│   │
│   ├── capture/                         ★ CAPTURA LIGERA
│   │   ├── class-capture-service.php        Decide si guardar (hash: solo si algo cambia)
│   │   ├── class-store-api-capture.php      Checkout de bloques: hooks Store API, sin JS
│   │   ├── class-classic-capture.php        Checkout clásico: recibe el email del script mínimo
│   │   └── class-rate-limiter.php           10 peticiones/min por sesión
│   │
│   ├── snapshot/                        ★ «COPIA BORRADOR»
│   │   ├── class-line-snapshot.php          Una línea: producto, variación, atributos, cantidad, extra
│   │   ├── class-cart-snapshot-builder.php  Desde el carrito vivo de WooCommerce
│   │   ├── class-order-snapshot-builder.php Desde pedidos failed/pending/checkout-draft
│   │   └── class-extra-data-filter.php      Limpia cart_item_data (quita objetos y datos efímeros)
│   │
│   ├── restore/                         ★ RECUPERACIÓN EXACTA
│   │   ├── class-restore-service.php        Enlace → valida → añade líneas → checkout
│   │   ├── class-line-validator.php         Existe / variación / stock / hueco de reserva
│   │   └── adapters/
│   │       └── class-bookings-adapter.php   WooCommerce Bookings (más adaptadores en el futuro)
│   │
│   ├── purchase/                        ★ COMPROBAR COMPRA
│   │   ├── class-purchase-listener.php      Pedido pagado → cierra casos al momento
│   │   ├── class-purchase-checker.php       Consulta única antes de cada email (wc_get_orders)
│   │   └── class-partial-purchase-rule.php  Total / parcial / distinto (reglas del rediseño)
│   │
│   ├── scheduling/                      ★ TAREAS EXACTAS
│   │   ├── class-scheduler.php              Una acción por email (wccr_send_step) + cancelar
│   │   ├── class-abandon-detector.php       Recurrente cada 15 min
│   │   └── class-cleanup.php                Diaria + retención de acciones a 7 días
│   │
│   ├── email/
│   │   ├── class-email-sender.php           Cupón → envío → si falla, borra cupón y reintenta ★
│   │   ├── class-email-renderer.php         (se reutiliza)
│   │   ├── class-unsubscribe.php            Enlace de baja + lista de excluidos ★
│   │   └── class-coupon-service.php         (se reutiliza)
│   │
│   ├── repositories/
│   │   ├── class-case-repository.php        Antes cart-repository (1.148 líneas) → partido ★
│   │   ├── class-email-log-repository.php
│   │   └── class-settings-repository.php
│   │
│   ├── privacy/
│   │   └── class-privacy.php                Exportar/borrar datos (herramientas WP) ★
│   │
│   ├── locale/                          (se reutiliza: WPML, Polylang)
│   └── admin/                           (se reutiliza + estado de cada caso y sus acciones)
│
├── assets/js/
│   ├── classic-email-capture.js         ★ ~15 líneas: solo el campo email al salir
│   └── admin.js
├── templates/emails/base-email.php      + pie con enlace de baja ★
├── tests/                               ★ NUEVO
│   ├── unit/                            Reglas sin WordPress (parcial, hash, filtro extra)
│   ├── integration/                     Con WooCommerce de prueba (wp-env o Local)
│   └── qa-checklist.md                  Pruebas manuales por fase
└── _dev/                                Memoria del proyecto (fuera del ZIP)
```

**Estados de un caso:** `active` → `abandoned` → (`clicked`) → `recovered` | `partial_closed` | `finished` | `unsubscribed` | `not_recoverable`.
Así, un caso terminado **sale de la cola**.

---

## 2. Roadmap por fases (con pruebas de cada una)

> **Estado 27/11/2026:** 0.2.5 probada en un staging real; sus ajustes forman la 0.2.6 en `wcrDev` (ver `CHANGELOG.md`). QA de la 0.2.6 pendiente.
>
> **Estado 26/11/2026:** fases 1-6 hechas en código en la rama `wcrV2` (v0.2.5). Fase 7 (QA en Local) pendiente: checklist en `tests/qa-checklist.md`. Cambio respecto al plan: en la fase 2 cada carrito tiene **una sola acción pendiente** (su siguiente email), no las 3 a la vez.

Regla: **no se pasa a la siguiente fase sin que pasen las pruebas de la actual.** Cada fase acaba en una versión 0.2.x instalable en tu Local.

### Fase 1 · Base limpia (0.2.0) · 1-2 días
**Qué:** el instalador solo corre por versión de BD, se declara HPOS, hay hook de desactivación, migración de la tabla (estados nuevos y columna de líneas) y se pone la estructura de carpetas nueva.

**Pruebas:**
- [ ] Al visitar la portada **no hay consultas del plugin**. Se mide con Query Monitor antes y después.
- [ ] Al activar se crean las tablas; al reactivar no se duplica nada.
- [ ] Al desactivar desaparecen todas las acciones `wccr` de Action Scheduler.
- [ ] Con HPOS activado, WooCommerce no marca el plugin como incompatible.
- [ ] Los carritos que ya había siguen viéndose en el admin tras migrar.

### Fase 2 · Tareas exactas, adiós «clones» (0.2.1) · 1 día
**Qué:** una acción por email a su hora, cancelación al comprar, detector cada 15 minutos, limpieza diaria, retención de 7 días y aviso de cron real en el admin.

**Pruebas:**
- [ ] Un carrito abandonado crea **exactamente 3 acciones** (una por paso), con su hora correcta.
- [ ] Al filtrar por `wccr` en Acciones programadas se ven solo esas, sin repeticiones.
- [ ] Al borrar o cerrar un caso, sus acciones pendientes se cancelan.
- [ ] Tras 24 horas no hay cientos de acciones completadas.
- [ ] Con `DISABLE_WP_CRON` y el cron del servidor, los emails salen sin visitas.

### Fase 3 · Comprobar compra y compra parcial (0.2.2) · 2 días
**Qué:** cierre al momento con un pedido pagado, consulta de seguridad antes de cada email y regla de compra parcial.

**Pruebas:**
- [ ] **Compra total** (mismo producto y variación) → caso `recovered`, acciones canceladas y cupones revocados.
- [ ] **Compra parcial** → se quitan las líneas compradas. Si el resto vale más de 10 €, sale **1 email sin cupón** y se cierra; si vale menos, se cierra sin email.
- [ ] **Compra de otros productos** → la secuencia sigue.
- [ ] **Pedido anterior** al abandono → no cuenta.
- [ ] `pending`, `failed` o `cancelled` → no cuentan; `on-hold` (transferencia) sí.
- [ ] Invitado (por email) y logueado (por usuario).
- [ ] Pedido creado a mano desde el admin → lo detecta la consulta antes del email.
- [ ] Como mucho 1 consulta de pedidos por email enviado (Query Monitor o log).

### Fase 4 · Copia por línea y recuperación exacta (0.2.3) · 2-3 días
**Qué:** snapshot nuevo, validación de cada línea, carrito que suma y no borra, avisos de lo no disponible y adaptador de Bookings.

**Pruebas:**
- [ ] Producto **simple**.
- [ ] **Variable** con talla y color, incluidas variaciones «cualquier talla».
- [ ] Atributos personalizados y **addons**: vuelven con sus datos.
- [ ] **Booking** con hueco libre → se crea la reserva nueva con la misma fecha.
- [ ] Booking con hueco **ocupado** → se manda a la ficha con aviso.
- [ ] Producto o variación **borrados**, o **sin stock** → se recupera el resto con aviso.
- [ ] El cliente ya tenía cosas en el carrito → **se suman**.
- [ ] Pedido `failed` importado → se recupera con sus atributos.
- [ ] Enlace caducado, manipulado o de un caso ya cerrado → no hace nada.

### Fase 5 · Captura ligera (0.2.4) · 1-2 días
**Qué:** Store API sin JS, script mínimo en el clásico, guardado solo si cambia el hash y rate limit.

**Pruebas:**
- [ ] **Bloques:** el plugin no carga ningún JS en el checkout. Se comprueba en la pestaña Red.
- [ ] **Clásico:** solo 1 petición al salir del campo email; escribir en otros campos no genera peticiones.
- [ ] Rellenar el checkout completo genera **1-3 escrituras** como mucho, no decenas.
- [ ] Un email inválido no crea caso.
- [ ] Usuario logueado: se captura sin JS.
- [ ] Más de 10 peticiones por minuto → se rechazan.
- [ ] Los carritos con productos excluidos no se capturan.

### Fase 6 · Emails, baja y privacidad (0.2.5) · 1 día
**Qué:** enlace de baja, lista de excluidos, cupón seguro, reintentos 15 min / 1 h / 6 h, y exportar y borrar datos.

**Pruebas:**
- [ ] Cada email lleva el enlace de baja; al pulsarlo, ese email no recibe nada más.
- [ ] Con `wp_mail` forzado a fallar: 3 reintentos y después «fallido». **0 cupones huérfanos.**
- [ ] *Herramientas > Exportar/Borrar datos personales* incluyen los datos del plugin.
- [ ] Multidioma: el email sale en el idioma del cliente (WPML y Polylang).

### Fase 7 · QA completa y candidata (0.9.0) · 2 días
**Qué:** repetir todo junto en tu Local y en un staging, con checkout clásico y de bloques, HPOS activado y desactivado, y PHP 8.1 y 8.3.

**Pruebas:**
- [ ] Toda la `tests/qa-checklist.md` en verde.
- [ ] Tests automáticos pasando: unitarios de reglas e integración.
- [ ] Plugin Check (de WordPress.org) sin errores.
- [ ] Una semana en una tienda real tuya o de un cliente de confianza sin incidencias.

### Fase 8 · Lanzamiento (1.0.0)
**Qué:** alinear versiones en la cabecera, readme y documentación, generar un ZIP limpio sin `_dev/` y publicar el release en GitHub.

**Pruebas:**
- [ ] El ZIP se instala en un WordPress limpio y funciona.
- [ ] El ZIP no contiene `_dev/`, `tests/` ni archivos locales.
- [ ] La actualización desde la 0.1.48 migra bien los datos.

**Total hasta la 1.0:** unas **2-3 semanas** de trabajo.

---

## 3. Tests automáticos

| Tipo | Qué cubre | Herramienta |
|---|---|---|
| Unitarios | Regla de compra parcial, hash de cambios, filtro de datos extra, cálculo de horas de envío | PHPUnit (sin WordPress) |
| Integración | Captura, restauración y comprobación de compra con WooCommerce real | PHPUnit + WP test suite (o `wp-env`) |
| Manual | Bookings, multidioma, experiencia en el checkout | `tests/qa-checklist.md` |

Se añaden en la fase 1 y crecen en cada fase. Antes de cada versión: `php -l`, tests y `git diff --check`.

---

## 4. Futuro (después de la 1.0)

| Versión | Qué | Por qué |
|---|---|---|
| 1.1 | Panel de métricas: tasa de recuperación por paso, ingresos y tiempo medio | Saber qué email funciona |
| 1.2 | Adaptadores extra: Product Add-ons, Bundles, Composite y otros plugins de reservas | Más tiendas compatibles |
| 1.3 | Editor de emails con tu plantilla HTML (tarea 05, la misma de Womailer) | Imagen de marca coherente |
| 1.4 | Pruebas A/B de asunto y cupón | Mejorar la conversión |
| 1.5 | Recuperación por WhatsApp o SMS (opcional, con consentimiento) | Otro canal |
| 2.0 | Versión Pro con licencia (tarea 13): métricas avanzadas, A/B y canales extra; versión gratis en WordPress.org | Ingresos recurrentes |

---

## 5. Línea de roadmap

```
| 12 | Plugin carritos abandonados: v2 en 8 fases hasta 1.0 (2-3 semanas). Plan: _dev/v2-roadmap.md | En curso | Por definir | 12-plugin-carritos-abandonados.md |
```
