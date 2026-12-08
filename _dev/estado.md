# Estado del plugin

## Última actualización

2026-12-08

## Resumen humano

Auditoría completa de lectura ejecutada y replanteamiento funcional/técnico documentado. El nuevo enfoque recomendado es reducir JS en checkout y mejorar restauración de productos complejos preservando datos completos del carrito.

## Actualización 2026-12-08 · Versión 0.2.7 publicada (release `v0.2.7` en GitHub)

- Compatibilidad comprobada en el Local con WordPress 7.1.5 y WooCommerce 11.3.1: BD de Woo al día (`woocommerce_db_version` 11.3.1, sin candado `wc_installing`), tests 146/146, Plugin Check estático sin hallazgos nuevos propios de estas versiones, escritorio del plugin carga sin errores y `debug.log` sin avisos del plugin.
- Versión 0.2.7 en cabecera, `WCCR_VERSION`, `readme.txt` (Stable tag, Tested up to 7.1, changelog), `CHANGELOG.md`, `DOCUMENTATION.md`. Cabecera con `WC tested up to: 11.3`. README.md puesto al día (checkout clásico, bloques, avisos del escritorio).
- Sin cambios en cadenas: los `.po`/`.pot` y `.mo` no se tocan (siguen con `Project-Id-Version` 0.2.6).
- Pendiente: OK del usuario a los dos arreglos, commit, push y ZIP 0.2.7.

## Actualización 2026-12-07 · Documentación de usuario (sin commit)

- Línea fija en Ajustes con los plazos de limpieza de WooCommerce (vista en Local).
- Visor «Leer documentación» (`includes/admin/class-documentation.php`): `es` y `ca` leen `docs/`, el resto `docs/en_US/`. Probado en Local en las dos pestañas; móvil sin probar.
- `Vista`, `Tarjetas`, `Lista` pasan a fuente en inglés. Tests 86/86.
- Guías en `docs/` (español, aprobadas) y `docs/en_US/`. Siete etiquetas en inglés mejoradas. Sin probar con el admin en inglés. Sin ZIP (el próximo será 0.2.6.1).
- Catalán: los archivos pasan de `ca_ES` a `ca` (el locale de WordPress); siete textos corregidos en los `.po`.
- Revisión del arquitecto hecha; plan de arreglos aprobado entero (`temp/plan-arreglos-wccr.md` del workspace).
- Etapa 1 hecha (sin commit): mínimos de ajustes, red de seguridad en tienda y pago (`WCCR_Safe_Hooks`, registros `wccr`), marcas en pedidos sin guardar el pedido y «recuperado» una sola vez. Tests 110/110. Sin probar con compras reales.
- Etapa 2 hecha (sin commit): actualizador con memoria de fallos, limpieza por lotes con índice (DB 0.2.2), migraciones fuera de la tienda, borrado desde la lista corregido, separación entre emails, cupones a la papelera, limpieza vacía = 90 y página de error en la baja. Tests 138/138.
- Etapa 3 hecha: dominio `woocommerce-cart-recovery` (archivos de idioma renombrados) y menores. En commit `1506ef4` (2026-12-08), sin push. Pendiente: compilar `.mo` y QA manual del usuario.
- Pruebas del usuario (2026-12-08), dos fallos corregidos (sin commit): (1) avisos del admin dentro del panel de documentación (`wp-header-end` y `removable_query_args`); (2) `/checkout-clasic/` y `/checkout-elementor/` sin script de captura (ahora va en `woocommerce_after_checkout_form`). Tests 146/146, probado en Local. Falta el OK del usuario.
- Visto sin tocar: el catalán de WordPress es `ca` y solo hay `ca_ES.mo`; llave `}` suelta en `admin.css` (hacia la línea 347); `--vfwoo-rojo` no existe en el aviso de error.

## Actualización 2026-12-07 · 0.2.6: pedidos y limpieza

- El plugin nunca borra ni cambia el estado de un pedido de WooCommerce.
- Corregida la revisión automática de pedidos sin pagar (no encontraba ninguno). Cada pedido se revisa una vez; solo entran los creados desde la actualización (`wccr_sync_orders_since`). Probado en Local (HPOS).
- Aviso y botón «Activar 30 días» para la limpieza nativa de WooCommerce. Aplicado por el usuario en el Local (tres plazos a 30 días); falta su OK expreso de cómo se ve.
- Tests 69/69. ZIP en `dist/woocommerce-cart-recovery-0.2.6.zip` (raíz del workspace, 66 archivos).
- QA en Local (2026-11-27): partes 1, 2 y 3 hechas. Faltan 4 a 8, almacenamiento clásico, la tarea lanzada por el cron y el ZIP en una web limpia.
- El Local sigue con FluentSMTP en modo simular (antes: desactivado).
- Siguiente: documentación de usuario visible en el plugin (plan sin aprobar, en `temp/siguiente-tarea.md` del workspace). Revisión del arquitecto, en pausa.
- Pendientes de decisión en `roadmap.md`.

## Actualización 2026-11-27 · 0.2.6 (ajustes del staging de Técnica Forestal)

- `wcrV2` integrada en `wcrDev` (fast-forward). Se trabaja en `wcrDev`.
- 0.2.5 probada en un staging real: captura, emails 1 y 2, recuperación (también variaciones), compra total y parcial, baja, desactivación/reactivación. Informe: `tecnica forestal/informes/2026-11-27/` (fuera de este repo).
- 0.2.6 aplica sus ajustes: email 2 que no se programaba (`unique=false`), borrar en vez de cancelar, terminadas borradas al momento, tareas escalonadas, recuperados sin próxima hora, baja con confirmación e idioma del caso, es_ES y ca_ES completos.
- Tests unitarios: 33/33 (nuevos: `ActionSchedulerTest`, `UnsubscribeTest`). Stubs de WP en `tests/stubs/wordpress.php`.
- Pendiente: QA de la 0.2.6 en Local/staging con `tests/qa-checklist.md`; decisiones abiertas en `roadmap.md`.

## Actualización 2026-11-26 · v2 fases 1-6 en código

- Elegida la opción B (rediseño v2). Plan: `_dev/v2-rediseno.md` y `_dev/v2-roadmap.md`.
- Rama `wcrV2` (desde `wcrDev`). `wcrDev` queda intacta hasta validar.
- v0.2.0: fase 1 (base limpia). v0.2.5: fases 2-6 (tareas exactas, compra y compra parcial, copia por línea y recuperación exacta, captura ligera, baja/reintentos/privacidad).
- Tests unitarios: 16/16. No probado aún en WordPress real.
- Pendiente: QA en Local con `tests/qa-checklist.md` (fase 7). Después, fase 8: .pot/.mo, readme.txt, DOCUMENTATION.md, merge y release 1.0.
- Riesgo a vigilar en QA: captura en checkout de bloques sin JS (si falla, filtro `wccr_blocks_js_fallback`). Bookings: probar con el plugin real.

## Estado general

Auditado con replanteamiento definido. No listo para release hasta resolver captura ligera, snapshot/restauración robusta, QA funcional, seguridad y documentación/versionado.

## Hecho

- Plugin objetivo identificado: `WooCommerce-Cart-Recovery`.
- Ruta confirmada: `app/public/wp-content/plugins/WooCommerce-Cart-Recovery`.
- Repo Git propio confirmado dentro del plugin.
- Rama actual confirmada: `wcrDev`.
- Archivo principal confirmado: `woocommerce-cart-recovery.php`.
- Versión del plugin confirmada en cabecera y constante: `0.1.48`.
- Text domain confirmado: `vfwoo_woocommerce-cart-recovery`.
- Requisitos declarados: WordPress `6.7+`, PHP `8.1+`, WooCommerce `9.0+`.
- Memoria operativa `_dev/` creada desde templates base.
- Auditoría completa de arquitectura, seguridad, QA documental y release ejecutada en solo lectura.
- Replanteamiento documentado: server-side first, JS sin polling, snapshot completo y fallback para carritos no recuperables.
- Plan interno de producción creado: `_dev/plan-produccion.md`.
- Plan de replanteamiento por fases y pruebas preparado en `_dev/plan-replanteamiento.md`; pendiente de validar decisiones funcionales.

## En curso

- Definición del siguiente bloque de implementación, pendiente de permiso.

## Bloqueado

- Release bloqueada por desalineación documental: plugin `0.1.48`, `Stable tag: 0.1.34`, `DOCUMENTATION.md` versión `0.1.45`.
- QA funcional no ejecutado.
- Seguridad PII/updater requiere correcciones o decisión antes de publicar.
- Posible desajuste entre hooks documentados y hooks registrados para captura clásica/Blocks pendiente de validar.
- Replanteamiento requiere diseño técnico y permisos antes de tocar código.
- El replanteamiento se ha ampliado: sesión temporal WooCommerce como fuente viva, copia persistente mientras la sesión existe, comprobación de compras posteriores y restauración fiel de líneas variables. Compra parcial y compatibilidad concreta quedan pendientes de decisión.
- La limpieza periódica de sesiones/copias antiguas queda registrada como opción de roadmap, pendiente de definir retención.

## Próximo paso recomendado

- Ejecutar `F1`: confirmar/corregir hooks de captura.
- Después ejecutar `F2`: captura ligera sin polling.
- Después ejecutar `F3`: snapshot completo compatible con variaciones, bookings y addons.
- Usar `_dev/plan-produccion.md` como checklist antes de publicar.

## No volver a investigar

- El plugin vive en `app/public/wp-content/plugins/WooCommerce-Cart-Recovery`.
- El repo remoto confirmado es `https://github.com/22MW/WooCommerce-Cart-Recovery.git`.
- La rama de trabajo creada y activa es `wcrDev`.
- El archivo principal confirmado es `woocommerce-cart-recovery.php`.
- La versión actual confirmada en cabecera y constante es `0.1.48`.
- No guardar tokens, credenciales ni secretos en `_dev/`.
- `_dev/` no debe entrar en ZIP, release ni deploy público.
- El replanteamiento aprobado como dirección: reducir JS/polling y restaurar carritos con datos completos, no solo producto/cantidad.
