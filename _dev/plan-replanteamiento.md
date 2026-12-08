# Plan de replanteamiento por fases

Estado: propuesta basada en lectura del código local. Sin pruebas funcionales ni comprobación del entorno del cliente. Cada fase requiere implementación, pruebas y validación antes de avanzar. Este plan no autoriza cambios de código ni publicación.

## Objetivo y punto de partida

Evitar avisos después de comprar y restaurar carritos con variaciones y datos adicionales fiables. La sesión WooCommerce es el carrito vivo; el plugin ya guarda una copia persistente para poder avisar y recuperar cuando esa sesión caduque.

El JS inspeccionado ya escucha eventos `input`/`change` y aplica debounce de 700 ms; no se ha encontrado polling en ese archivo. La cola de emails no comprueba compras posteriores antes de enviar. La restauración pasa atributos de variación vacíos, y los pedidos pendientes/fallidos se convierten a un snapshot sin datos adicionales. Además, el enlace vacía el carrito existente antes de verificar que pudo añadir todos los artículos.

## Fase 0 — Cerrar reglas funcionales y preparar QA

Definir estados de pedido que cuentan como compra, ventana temporal, identificación de invitados por email y de registrados por usuario, política de compra parcial y qué hacer si ya existe un carrito al abrir el enlace. Elegir plugins concretos de bookings/addons que se quieran soportar.

**Pruebas/salida:** matriz aprobada con compra total, parcial, pedido distinto y pedido anterior; staging con pedidos ficticios, checkout clásico y Blocks, email catcher y Action Scheduler. Sin estas decisiones no se avanza a código.

## Fase 1 — Cortar avisos tras compra

Antes de **cada** email, consultar pedidos mediante APIs WooCommerce compatibles con HPOS. Relacionar cliente por `user_id` o email normalizado y comparar producto, variación y cantidad en la ventana acordada. Un pedido distinto del mismo cliente no cancela el aviso. Incluir carritos y pedidos pendientes/fallidos; impedir dobles envíos de la cola.

**Pruebas/salida:** compra normal posterior cancela pasos 1–3; producto distinto o pedido anterior no los cancela; `pending`/`failed` no cuentan como compra; invitado y registrado siguen la matriz; doble ejecución no duplica emails. Compra parcial sigue la política aprobada.

## Fase 2 — Captura y persistencia

Medir peticiones y escrituras reales antes de cambiar JS. Verificar hooks y captura en checkout clásico y Blocks. Mantener WooCommerce como fuente del carrito vivo y persistir un snapshot utilizable mientras la sesión existe: el cron de abandono puede ejecutarse cuando ya no existe sesión.

**Pruebas/salida:** email válido de invitado/registrado produce una fila coherente; cambios de email, cantidad o producto la actualizan; email inválido y carrito vacío no generan avisos; checkout quieto no hace peticiones periódicas; sesión caducada permite recuperar desde la copia. Registrar medidas antes/después.

## Fase 3 — Snapshot y restauración

Definir datos portables por línea: producto, variación, atributos, cantidad y datos adicionales necesarios. No serializar sin criterio objetos, PII o estado efímero de `get_cart()`. Tratar por separado pedidos pendientes/fallidos, que hoy carecen de `cart_item_data`. Restaurar con API WooCommerce, comprobar cada resultado y respetar la política aprobada para el carrito existente.

**Pruebas/salida:** producto simple, variable con talla/color, atributos personalizados, producto/variación eliminados y sin stock. Bookings/addons solo se declaran compatibles tras probar sus plugins reales. Un fallo parcial no se presenta como restauración completa ni pierde silenciosamente el carrito previo.

## Fase 4 — Avisos, enlaces y fallback

Comprobar recuperabilidad razonable antes del envío. Si hay compra parcial, sincronizar productos pendientes, contenido del email, cupón y enlace; hoy un pedido vinculado puede aportar las líneas mostradas. Definir mensaje/destino alternativo para productos no recuperables y política de caducidad/revocación de tokens.

**Pruebas/salida:** email y carrito corresponden a los mismos artículos; enlaces válidos, caducados, manipulados y repetidos; cupón no se entrega tras compra completa; un clic sin compra permite siguientes pasos según la regla acordada; no se promete recuperación exacta si falla.

## Fase 5 — Seguridad y migración

Planificar cifrado autenticado, hash de email con secreto, tratamiento de fallos, rate limit de AJAX público y tokens. Revisar PII en logs y compatibilidad de registros antiguos. Preparar backup y rollback antes de migrar datos.

**Pruebas/salida:** registros antiguos y nuevos se leen; fallo/rollback no pierde datos; peticiones AJAX inválidas o excesivas se rechazan; tokens revocados/caducados fallan; no aparece PII en errores. Migración ensayada en staging.

## Fase 6 — QA integral

Repetir flujos de captura, abandono, compra, email y restauración en clásico/Blocks, invitado/registrado, HPOS, idiomas y administración. Revisar Action Scheduler, concurrencia, estadísticas y logs. Probar las versiones de WordPress, WooCommerce y PHP que se declaren soportadas.

**Pruebas/salida:** matriz crítica sin fallos; riesgos residuales documentados y rollback ensayado.

## Fase 7 — Release y deploy

Alinear versión, `readme.txt`, documentación y changelog. Construir ZIP limpio sin `_dev/`, secretos ni archivos locales. Instalarlo en staging y repetir pruebas críticas. Validar backup, destino y rollback antes de publicar.

**Pruebas/salida:** ZIP inspeccionado e instalable, QA vigente y permiso específico para release/deploy. Producción sigue bloqueada hasta cerrar las fases previas.

## Opción futura — Limpieza

Ya existe limpieza diaria de registros propios, con `cleanup_days` de 90 días por defecto. Evaluar un plazo tras el último aviso y qué conservar para estadísticas. Revisar por separado la eliminación actual de pedidos WooCommerce `pending`/`failed` marcados por el plugin. No incluir borrado de sesiones WooCommerce en este plan: son datos compartidos que requieren análisis independiente.

**Pruebas si se aprueba:** registros activos o con avisos pendientes se conservan; los vencidos siguen la política; estadísticas permanecen coherentes; no se borra ningún pedido o sesión por error.

## Decisiones pendientes

1. Estados y ventana temporal que cuentan como compra.
2. Compra parcial: cancelar avisos o enviar solo por lo pendiente, incluidas cantidades y descuentos.
3. Carrito existente al abrir el enlace: conservar, sustituir o fusionar.
4. Fallback para producto o reserva no recuperable.
5. Integraciones concretas de bookings/addons que se probarán.
