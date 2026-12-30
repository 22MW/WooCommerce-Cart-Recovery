# Estado del plugin

## Última actualización

2026-12-30

## Resumen humano

Auditoría completa de lectura ejecutada y replanteamiento funcional/técnico documentado. El nuevo enfoque recomendado es reducir JS en checkout y mejorar restauración de productos complejos preservando datos completos del carrito.

## Actualización 2026-12-30 · 1.1.0 preparada, sin publicar

- **Versión:** 1.1.0 en cabecera, constante, `Stable tag` y CHANGELOG. La 1.0.0 nunca se publicó; los clientes tienen la 0.2.8.
- **Documentación:** el primer clic se perdía porque el script cargaba al final de la página (hasta 0,6 s después de verse el botón). Ahora va en la cabecera y el panel abre siempre.
- **Guías:** al día en `docs/` y `docs/en_US/`, con Licencia y Novedades nuevas. La copia con capturas, para la web, en `_dev/help/`; la genera `_dev/tools/help.py`.
- **Publicar:** `_dev/deploy-release.sh` (primero con `--dry-run`). Firma el ZIP con la clave del autor. Se ha retirado `release.yml`, que no firmaba. La primera publicación deja `main` sin `_dev/`, `tests/` ni `.github/`.
- **Idiomas:** `.mo` compilados el 2026-12-30.
- **Queda:** OK del usuario a las capturas; publicar; subir la ayuda a 22mw.online. En `licencia-activa` y `licencia-desactivar` la licencia de Local sale «Not checked».

## Actualización 2026-12-30 · 22MW Admin Kit 2.7.0 y menú lateral (1.0.0, sin publicar)

- Rama `wcrDev`, con push (`8249d5a`); punto de vuelta `fe7624d`. La versión sigue en 1.0.0.
- Kit de 2.1.0 a 2.7.0 (`KIT-VERSION`, igual a su marca). `KIT_MIN = '2.7.0'`.
- Las secciones pasan de la cabecera a un menú lateral plegado con iconos (`nav_collapse`, `nav_hover`, `nav_remember`). Iconos propios en `assets/icons/`. Con la licencia cerrada, solo la licencia y sin menú (`layout => 'focus'`). Detalle: `DOCUMENTATION.md` 2.12.
- Probado en Local: menú con ratón, Tab, Escape, botón fijo y recordado en otra página; Carritos (lista y tarjetas), Ajustes y Licencia de día y de noche, y a 390 px de día, sin desplazamiento a lo ancho; guardar un ajuste y devolverlo. Licencia cerrada, con un test en memoria (`AdminMenuTest`).
- OK visual del usuario: 2026-12-30.

## Actualización 2026-12-14 · Admin con el 22MW Admin Kit 2.1.0 (0.2.8.1, desarrollo)

- **Rama `wcrDev`, con push.** Commits:
  - `09b1027`: licencia v2, kit y cabecera; versión 0.2.8.1.
  - `08b008e`: Licencia.
  - `f5447bb`: Ajustes.
  - `b8a4054`: Carritos.
  - `0f1fa6c`: limpieza de `admin.css`, `admin.js` y `WCCR_Stats_Page`, y botón Documentation.
  - `214001a`: arreglos de la revisión visual (logo de noche, cabecera `is-stacked`, tablas a fichas, `.po` completos).
  - El commit de documentación de este punto.
- **Versión 0.2.8.1 (desarrollo), sin publicar.** `Stable tag` sigue en 0.2.8.
- **Cómo es el admin ahora:** detalle en `DOCUMENTATION.md` 2.12 y en `CHANGELOG.md` 0.2.8.1. La licencia v2 de abajo ya está dentro de `09b1027`; su `admin.js` y sus clases `wccr-*` ya no existen.
- **Comprobado** (registros en el workspace):
  - Registro del plan: `temp/sin-parar-2026-12-14.md`.
  - Pruebas T5: `temp/pruebas-t5-cr.md`. 105 pruebas: 99 bien, 3 fallos (A13 y A13b, J13; ver roadmap) y 3 sin probar (pestañas de idioma sin WPML ni Polylang, estado vacío y tres nonces que no salen en pantalla).
  - phpunit: 242/242 en el árbol de cada commit.
  - Cabecera y lista comprobadas de 783 a 1280 px, con el menú de WordPress abierto y plegado, y a 390 px. Sin desplazamiento a lo ancho.
  - Sin JavaScript: las preguntas del kit no salen (ver `DOCUMENTATION.md` 3.7).
- **Queda:**
  - Compilar los `.mo` (los compila el usuario).
  - OK del usuario a los textos: los españoles y el catalán y el alemán escritos por el agente (`temp/textos-nuevos-cr.md` del workspace).
  - OK del usuario a las capturas (`temp/capturas-kit-cr/`).
  - Mejoras M1 a M8 y decisiones D1 a D4 de la revisión visual (`temp/revision-fidelidad-cr.md` del workspace).
  - A13 y J13 del roadmap.

## Actualización 2026-12-12 · Licencia 22MW v2 (núcleo 1.1.0), sin commit ni versión

- Sustituye a la integración v1 del 2026-12-08 (nunca publicada; borrada: `includes/license/`, su `LicenseTest` y el filtro `pre_update_option_wccr_settings`). Encargo: `license-22mw/_dev/cliente-sdk/PROMPT-integrar-licencia.md` (v2). Detalle técnico en `DOCUMENTATION.md` 2.11 y `CHANGELOG.md` (Unreleased).
- Núcleo 1.1.0 copiado en `includes/licencia-22mw/` (namespace `WCCR\Licencia22mw`); solo `wp/Textos.php` adaptado (inglés). Arranque `wccr_licencia()` en el archivo principal; `uninstall.php` llama a `borrarTodo()`. Sin migración.
- Perfil B: pestaña License en `wccr-cart-recovery`; cerrado = misma URL, solo licencia. Puertas: render, `protegerGrupoAjustes`, 6 handlers de `admin_init` + 2 borrados de carritos (capacidad + nonce + `abierto()`), 4 AJAX con `exigirAbiertoAjax()`. Sin puerta: captura del checkout (`nopriv`), emails, cron, web pública.
- `class-license-page.php` reescrita con `datosPantalla()`, `camposFormulario()`, `mensajePendiente()`; JS nuevo en `admin.js` con `datosScript()`. Framework: `.wccr-toast.warning` y regla `[hidden]` de la pestaña.
- Cadenas: `.pot` regenerado y 4 `.po` (62 nuevas traducidas en es_ES, ca, de_DE y en_US; las de la v1 que ya no se usan, retiradas). Los `.mo` los compila el usuario.
- Probado: `php -l` (8.4 y 8.1); PHPUnit 239/239 en 3 tandas (85, 88, 66), con `LicenseTest` nuevo (27); pruebas del núcleo 57/57 y 30/30. En Local (`plugins.local`, solo lectura, sin licencia): pantalla cerrada en todas las pestañas, guardados rechazados sin cambiar nada, `options.php` bloqueado, enlace en Plugins y aviso. Render de los 4 estados sin escribir en la base; JS probado en una vista previa (bloqueo de botones, error, actualización sin recargar y recarga al abrir).
- Sin probar en ese momento: activación real contra un Bridge, navegador en el admin real, actualizaciones e instalación firmada, sin JS en el admin real.

## Actualización 2026-12-12 · Pruebas §12 contra la tienda local (sin commit)

- Entorno: `plugins.local` (es la tienda: sin botón de instalar) + Licenser local (`license-22mw.local`). Clave pública local de pruebas (la del Licenser local) añadida solo durante las pruebas y ya quitada (solo queda `k73s0t5b`).
- Licenser local: producto `woocommerce-cart-recovery` (id 8, dominio sitio-test, tipo 1) y licencias de prueba 73 (VV6B0T-…), 74 (clave regenerada en la prueba 12, MG1W8P-…) y 75 (producto-test, A8H53H-…). Todas sin activaciones activas.
- Pasan en Chrome: 2, 3, 4, 5, 6, 7, 8, 9, 10, 11a, 12 (primer paso y tarea a 24 h 10 min, que no se mueve), 17, 19, 20, 23. Pasan por WP-CLI: 11b y 16 (`WP_HOME` de otro dominio), 15 (estado editado). Simuladas en memoria: 13 (tienda caída), 14 (tienda falsa), 21 (sin y con versión nueva). 18: crons registrados y última ejecución con el admin cerrado; web pública 200.
- No hechas: 21 real (el producto local no tiene repo ni token de GitHub; la tienda responde 400), 22 y 26 (requieren paquete firmado: cubiertas por las pruebas del núcleo).
- Arreglo: «Deactivate» preguntaba dos veces (primero «¿Borrar este elemento de recuperación?»), porque el formulario usa `.wccr-delete-form` para el color. `admin.js` ya no aplica esa confirmación a los formularios de licencia; el borrado de carritos sigue igual.
- Botones deshabilitados (aprobado por el usuario el 2026-12-12): nuevo estado en `admin.css`, `.wccr-admin .button:disabled` (y `-primary`, `-secondary`), mismo fondo `--vfwoo-azul` (rojo `--vfwoo-red` dentro de `.wccr-delete-form`), texto blanco, opacidad .5 y cursor `not-allowed`. Lleva `!important` solo para ganar a la regla de WordPress. Afecta a todos los `.button` del plugin; las pestañas de email no usan `.button` y conservan su estilo. Capturas: `real-11` (antes) y `real-17-*` (después). Aprobados también `.wccr-toast.warning` y la regla `[hidden]`.
- Estado en Local: licencia desactivada, sin clave, admin cerrado (pantalla «Inactive»).
- Capturas: `plugins/temp/capturas-licencia-v2/real-10` a `real-16`.

## Actualización 2026-12-08 · Versión 0.2.8 publicada (release `v0.2.8` en GitHub)

- Versión 0.2.8 en cabecera, `WCCR_VERSION`, `readme.txt` (Stable tag y changelog), `CHANGELOG.md`, `DOCUMENTATION.md` y `Project-Id-Version` de `.pot` y 4 `.po` (los `.mo` no cambian de contenido). Tests 218/218.
- Merge en `main` (`5b2e7db`) y etiqueta `v0.2.8`; el flujo de GitHub publicó la release con `woocommerce-cart-recovery.zip` (sin `_dev/`, `tests/` ni `vendor/`).

## Actualización 2026-12-08 · Arreglos de la revisión (H1, H2/P35, H4), sin commit

- **H1:** `get_tracked_cases()` devuelve `null` si `get_results()` da `null` o `$wpdb->last_error` no está vacío; `WCCR_WC_Cart_Cleanup_Service` hace `break` (no borra nada en esa pasada) en clientes y en sesiones. Las otras consultas del flujo ya fallaban cerradas (lista vacía / `get_last_active` 0).
- **H2 / P35:** los plazos de pedidos ya no se autoguardan ni viajan con el guardado general (`maybe_save()` y `ajax_save_settings()` no los escriben). Botón «Save periods» con formulario propio (`WCCR_Order_Cleanup_Settings::render_form()` tras el formulario general, `maybe_save_periods()` en `admin_init`, nonce `wccr_save_order_periods`); `admin.js` ignora cambios de campos con `form` distinto del general. Sin confirmación (P29).
- **H4:** los tests de P30 ejecutan la clase real en un proceso hijo (`tests/fixtures/installer-real-settings.php`); el stub de `WCCR_Settings_Repository` solo se define si la real no está cargada.
- Cadenas nuevas: «Save periods», «Order cleanup periods saved.» (.pot y 4 .po; `.mo` los compila el usuario). Tests 217/217.
- Probado en Local (navegador): cambiar un plazo no lanza guardado; un cambio de otro ajuste sí guarda y deja el plazo como estaba; el botón guarda y muestra el aviso; opciones restauradas (30 días ×3). Sin probar: envío sin JS en navegador, rol sin `manage_woocommerce`, caída real de la BD.

## Actualización 2026-12-08 · Plan 0.2.8, bloques 2 y 3 (P24 + P25) y ajuste visual, sin commit

- **P24:** nueva `WCCR_Order_Cleanup_Settings` (`includes/admin/class-order-cleanup-settings.php`): tarjeta con los tres plazos (número + unidad) que lee/escribe las mismas opciones de WooCommerce (`WCCR_Order_Cleanup_Notice::OPTIONS`, ahora pública), saneadas con `wc_parse_relative_date_option()` (vacío/0 = `''`), `autoload=false`, solo los estados presentes en la petición. Guardado en `maybe_save()` y `ajax_save_settings()`; `admin.js` no cambia (envía el formulario entero). Sustituye a la línea resumen (P28): `render_summary()` y `get_period_label()` eliminados. Con `EMPTY_TRASH_DAYS=0` solo avisa (P29). El aviso con «Activar 30 días» se mantiene.
- **P25:** `WCCR_WC_Carts_Repository` (SQL: usermeta, `woocommerce_sessions`, casos seguidos) y `WCCR_WC_Cart_Cleanup_Service`; tarea diaria `wccr_cleanup_wc_carts` (03:30) en `recurring_hooks()` y `uninstall.php`. Ajustes `wc_cart_cleanup_enabled` / `wc_cart_cleanup_days` en `wccr_settings` (`WCCR_Settings_Limits`: mínimo 7, vacío/0 = 30). Detalle en `DOCUMENTATION.md` 2.1.1.
- **P30:** por defecto apagado (clave ausente en los ajustes guardados) y encendido solo en primera instalación: `WCCR_Installer::store_initial_settings()` usa `add_option('wccr_settings', new_install_settings())`; `add_option` solo escribe si no existe y todas las versiones anteriores crean esa opción al activarse.
- **Ajuste visual:** `.wccr-pagination__info` pasa de `span` a `p` y hereda los 18px del framework (`.wccr-admin p`); medido en Local: 18px.
- Cadenas nuevas (.pot y 4 .po; `.mo` los compila el usuario): 16 nuevas, 10 obsoletas retiradas (resumen de plazos). Tests 211/211.
- Probado en Local (transacciones con rollback; opciones restauradas idénticas): guardado de los tres plazos por las dos vías, SQL real de P25 (clientes y sesiones, exclusiones, relectura), instalación nueva vs. actualización, programación de la tarea. Sin probar: red multisitio, volumen grande (EXPLAIN solo con las filas de Local), la tarea ejecutada por Action Scheduler a las 03:30 real, y los `.mo`.
- Si WooCommerce manda a la papelera el pedido vinculado a un caso: el caso no cambia (verificado en Local con rollback). Sin arreglar (fuera de estos bloques).

## Actualización 2026-12-08 · Plan 0.2.8, bloque 1 (P22 + P26 + P27), sin commit

- El escritorio lista también los carritos `active` con la etiqueta «Waiting» («En espera»); sin contador propio, no suman a estadísticas; al ordenar por estado van al final.
- La lista pagina (20 por página, `WCCR_Abandoned_Carts_Page::PER_PAGE`): `list_recovery_items($sort, $limit, $offset)` y `count_recovery_items()`. Orden por email: se lee toda la lista, se ordena en PHP y se corta.
- Framework (`assets/css/admin.css`): `.wccr-status-badge--active` y componente `.wccr-pagination`.
- Framework: componente `.wccr-field-pair` (label arriba; número de 88px y desplegable en la misma línea, se apilan si no caben), aprobado por el usuario el 2026-12-08 y usado en la tarjeta de plazos de pedidos (cada plazo es un `div`, no `p`). 218/218 tests.
- Cadenas nuevas (.pot y 4 .po): «Waiting» (sustituye a «Active», sin uso), «Pages», «Page %1$d of %2$d (%3$d items)», «Previous», «Next». Los `.mo` los compila el usuario.
- Tests 155/155 (`RecoveryListTest`). Probado en Local con filas `active` temporales (transacción con rollback): tarjeta y detalle de emails sin error, paginación y orden correctos. Versión sin cambiar.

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
