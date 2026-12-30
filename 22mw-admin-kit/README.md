# 22MW Admin Kit

> **Vigente** · 2026-12-14 · Sustituye, como regla visual de VFWoo, a `DESIGN.md` y `design.html` (archivados en `_dev/archive/diseno-anterior/`), y a la guía de la versión 2.0.0. Versión del kit: 2.1.0 (suma los botones en la cabecera, la rejilla de tarjetas, los datos en una línea y el logo de 22MW de serie; la 2.0.0 sumó las piezas que pidió AI Knowledge, letra más grande y paneles hasta 1200 px). El violeta `--vf-accent` es el corporativo: no se cambia.
> Guía del kit de pantallas de administración para plugins de WordPress y WooCommerce. Viaja dentro de la carpeta del kit: al copiar la carpeta a otro plugin, la guía va con ella.

Un solo sistema para todas las pantallas: la misma cabecera, el mismo menú, los mismos bloques, campos, botones, ventana y mensajes. Si una pantalla no se parece al [catálogo](catalogo.html), la pantalla está mal.

## 1. Qué hay en la carpeta

| Fichero | Para qué |
|---|---|
| [`css/admin-kit.css`](css/admin-kit.css) | Todo el diseño, en tres partes: variables, estructura y componentes |
| [`js/admin-kit.js`](js/admin-kit.js) | Todo el comportamiento: ventana, mensaje, confirmación, AJAX, menú del móvil. Sin jQuery ni librerías |
| [`admin-kit.php`](admin-kit.php) | Ayudantes de PHP (`VF_Admin_Kit`): escriben el HTML correcto de cada pieza |
| [`fonts/`](fonts/README.txt) | Las letras Afacad y Fredoka, incluidas (no se cargan de Google) |
| [`img/logo-22mw.svg`](img/logo-22mw.svg), [`img/logo-22mw-night.svg`](img/logo-22mw-night.svg) | 2.1.0: el logo de 22MW que la cabecera lleva de serie, de día y de noche (punto 9) |
| [`example/example-page.php`](example/example-page.php) | Página de ejemplo: una pantalla de ajustes, una lista y todas las piezas |
| [`example/build-catalog.php`](example/build-catalog.php) | Genera el catálogo que se abre sin WordPress |
| [`catalogo.html`](catalogo.html), [`catalogo-ajustes.html`](catalogo-ajustes.html), [`catalogo-lista.html`](catalogo-lista.html), [`catalogo-foco.html`](catalogo-foco.html), [`catalogo-cabecera.html`](catalogo-cabecera.html) | El catálogo generado. No se edita a mano |
| [`example/example.css`](example/example.css), [`example/example.js`](example/example.js), [`example/logo-example.svg`](example/logo-example.svg), [`example/logo-example-night.svg`](example/logo-example-night.svg), [`example/icon-view-example.svg`](example/icon-view-example.svg), [`example/icon-file-example.svg`](example/icon-file-example.svg) | Solo para el ejemplo. No se copian a ningún plugin |

## 2. Reglas de diseño (2026-12-12)

1. **Ninguna pieza redondeada lleva borde.** Se distingue solo por su color de fondo. Única excepción: el bloque blanco con marco gris (`vf-card--outlined`).
2. **Ningún borde de 1 px.** Los campos van sin línea. El campo en el que se escribe y el campo con error se marcan con un contorno de 2 px.
3. **Los fondos son colores enteros de la paleta**, nunca medio transparentes, y elegidos para que el texto se lea con buen contraste. Única excepción: el velo que oscurece la pantalla detrás de la ventana emergente, que es medio transparente para que se siga viendo la pantalla.
4. **El campo siempre es del color contrario a su bloque:** blanco dentro de un bloque gris, gris dentro de un bloque blanco. Lo hace solo el kit (variable `--vf-field-bg`); no se escribe a mano.
5. **Botones planos y en píldora.** Un solo botón principal por pantalla. Al pasar el ratón, violeta.
6. **El texto dice el estado; el color solo acompaña.** Una insignia nunca es solo un color.

## 3. Qué sí y qué no

| Sí | No |
|---|---|
| Escribir cada pieza con su ayudante de `VF_Admin_Kit` | Escribir el HTML de una pieza a mano o copiarlo de otra pantalla |
| Usar solo las variables `--vf-*` | Colores, tamaños o `style=""` en PHP o en JS |
| Añadir una pieza nueva primero al kit y al catálogo | Inventar una pieza en una pantalla |
| Una variante de una pieza que ya existe (`--primary`, `--wide`…) | Una copia de la pieza con otro nombre |
| `vfKit.modal`, `vfKit.confirm` y `vfKit.toast` | `alert()`, `confirm()`, otra ventana u otro mensaje |
| `vfKit.ajax` o `data-vf-ajax` para llamar al servidor | `jQuery.ajax`, `fetch` suelto o recargar la página sin necesidad |
| Textos ya traducidos por el plugin | Textos fijos dentro del kit |
| Clases bajo `.vf-kit` | Ids, `!important` o estilos que toquen el resto de WordPress |

## 4. Estructura de la pantalla

- **Cabecera fija arriba.** A la izquierda, la píldora con el nombre del plugin (con su punto de estado) y, a su lado, la versión. A la derecha, el logo: de serie, el de 22MW (ver el punto 9). Se pasan en `page_start()` y se cambian sin tocar el kit: `brand`, `state`, `version`, `logo_url`. `header_extra` deja añadir algo propio en la cabecera. La cabecera es la misma con el menú lateral, con los botones en la cabecera y en la pantalla sin menú.
- **Menú izquierdo fijo.** Llega como mucho hasta casi abajo, con el mismo hueco que arriba (en el móvil, el 70 % del alto); si no cabe, el menú se desplaza por dentro. Otro tope: `--vf-shell-nav-max-h`. Debajo van los enlaces (documentación, soporte) y la firma.
- **Contenido.** Un panel blanco (`panel_start`) con bloques dentro. Todos los paneles llegan hasta 1200 px (`--vf-content-max` y, para `wide`, `--vf-content-wide-max`): el ancho no salta al cambiar de pantalla. El nombre de cada fila mide 300 px (`--vf-row-label-w`) y las listas de 4 casillas o más van en columnas.
- **Letra.** Texto 17 px (`--vf-size-sm`), títulos 20 y 24 px, y las celdas de una tabla 15 px (`--vf-size-table`), para que las listas quepan.
- **Tablet y móvil.** Los cortes son los de WordPress (782 y 600 px). Por debajo de 782 px el menú se abre con el botón «Menu» de la cabecera, los campos pasan debajo de su nombre y las tablas se convierten en fichas. Una tabla que no cabe en su sitio también pasa a fichas, a cualquier ancho (clase `is-cards`, la pone el kit). Nunca hay desplazamiento horizontal.
- **Los avisos de WordPress y de otros plugins** salen bajo la cabecera, con el diseño del kit.
- **Pantalla sin menú** (los pasos de un asistente): `page_start()` con `layout => 'focus'`. La misma cabecera, sin menú ni su botón, y el contenido centrado y más estrecho (`--vf-focus-max`). Ejemplo: [`catalogo-foco.html`](catalogo-foco.html).
- **Botones en la cabecera** (2.1.0, para pocas secciones; ver el paso 0 del punto 8): `page_start()` con `nav_style => 'header'`. Las mismas entradas de `nav` (`label`, `url`, `active`, `count`, `disabled`; `separator` no se usa) van como botones en píldora a la derecha: a la izquierda solo quedan el nombre y la versión, y a la derecha, por este orden, las secciones, `header_extra`, el día y noche y el logo; la sección abierta, en violeta (`aria-current`). Sin menú lateral ni botón «Menú». `links` y la firma (`credit` o `credit_html`) van en una línea al pie del contenido. Toda la pantalla mide como un panel (hasta 1200 px). `header_extra` sigue igual, a la derecha. Por debajo de 782 px los botones bajan a una segunda línea y se reparten el ancho (y, si no caben, a otra más: nunca desplazamiento a lo ancho). Por encima, si la píldora, los botones, el logo, el día y noche y `header_extra` no caben en una línea, los botones bajan solos a la segunda, alineados a la derecha; el logo y lo de la derecha se quedan siempre arriba. Ejemplo: [`catalogo-cabecera.html`](catalogo-cabecera.html).

## 5. Las piezas

| Pieza | Ayudante | Clase |
|---|---|---|
| Pantalla | `page_start()` / `page_end()`. `layout => 'focus'`: sin menú lateral. `nav_style => 'header'` (2.1.0): las secciones como botones en la cabecera, y los enlaces y la firma al pie. `credit_html`: la firma con enlaces (manda sobre `credit`) | `.vf-app`, `.vf-app--focus`, `.vf-app--header`, `.vf-app__pills`, `.vf-app__pill.is-active`, `.vf-app__foot` |
| Panel | `panel_start( $title, [ wide, intro, help, tabs ] )` / `panel_end()`. Con `help`, la explicación va en una «?» junto al título | `.vf-panel`, `.vf-panel--wide` |
| Pestañas de segundo nivel | `tabs( [ [ label, url, active ] ] )`. Con `panel` (el id de un grupo) en vez de `url`, cambian de panel sin recargar; con `disabled`, la pestaña sale apagada. Como los botones de la cabecera: la abierta en violeta y las demás en gris | `.vf-tabs`, `.vf-tabs__item.is-active`, `data-vf-tabs` |
| Bloque gris (el normal) | `card_start( $title, $subtitle, $variant, [ id, attrs, badge, hidden ] )` / `card_end()`. `badge`: una insignia junto al título (un texto, o `[ label, variant ]` para un estado con color) | `.vf-card--gray` |
| Bloque blanco con marco gris | `card_start( $title, $subtitle, 'outlined' )` | `.vf-card--outlined` |
| Tarjeta blanca dentro de un bloque | `subcard_start( [ id, attrs, show_if, hide_if ] )` / `subcard_end()`. Dentro de un plegable toma el color contrario al plegable | `.vf-subcard` |
| Bloque plegable | `fold_start( $title, [ open, badge, badges, info, id, attrs ] )` / `fold_end()`. `badges`: varias insignias, cada una con los argumentos de `badge()`. Con `id`, la dirección «…#id» lo trae abierto | `.vf-fold`, `.vf-fold__info` |
| Fila: nombre a la izquierda, campo a la derecha | `row_start( $for, $label, [ help, required, disabled, badge, show_if, hide_if ] )` / `row_end()`. `badge`: una insignia junto al nombre | `.vf-row`, `.is-disabled` |
| Campo apilado: nombre encima | `stack_start( $for, $label, [ required, help, badge, hidden, attrs ] )` / `stack_end()`. Con `help`, el «?» va en la línea del nombre | `.vf-stack`, `.vf-stack__head` |
| Color con su código | `color( [ id, name, value ] )` | `.vf-color` |
| Imagen de la biblioteca de medios (la pantalla llama a `wp_enqueue_media()`) | `media( [ id, name, value, url, select, clear, title, use ] )`. Desde un script: `vfKit.media.set( caja, id, url )` | `.vf-media`, `data-vf-media` |
| Formulario con barra de guardar que envía la propia pantalla | `form_start( [ id, class, action, savebar, attrs ] )` / `ajax_form_end()`. Con `action` (una dirección) y `savebar => false` es un formulario corriente, que envía su propio botón | `form[data-vf-savebar]` |
| Dos o tres columnas, o las que quepan | `cols_start( 2 o 3 )` / `cols_end()`. También `cols_start( [ 'columns' => 3 ] )` y `cols_start( [ 'auto' => true ] )`: tantas columnas como quepan (mínimo `--vf-group-min` cada una), para un número variable de grupos | `.vf-cols`, `.vf-cols--3`, `.vf-cols--auto` |
| Ayuda «?» | `help( $text )` o `help` en la fila | `.vf-help` |
| Texto, número, fecha, correo, buscar | `input( [ type, unit, hint, error, full ] )` | `.vf-input`, `.vf-affix`, `.vf-hint` |
| Contraseña o clave | `password()` | `.vf-pass` |
| Texto largo | `textarea()`. Con `code`: letra de ancho fijo y sin partir las líneas | `.vf-textarea`, `.vf-textarea--code` |
| Desplegable | `select()`. Una opción puede llevar sus datos: `valor => [ 'label' => …, 'attrs' => [ … ] ]`. Un grupo de opciones: `clave => [ 'label' => nombre del grupo, 'options' => [ … ] ]` | `.vf-select` |
| Interruptor | `toggle( [ off ] )`: con `off` envía siempre su estado, también apagado o desactivado | `.vf-switch` |
| Campo oculto | `hidden( $name, $value )` | — |
| Texto pequeño bajo un campo | `hint` en el campo, o `hint( $text, [ id, error, hidden, strong, help, attrs ] )` si cambia según lo elegido | `.vf-hint` |
| Buscador con etiquetas | `picker( [ label, chips, placeholder, remove, field, attrs ] )`. La búsqueda la pone cada plugin | `.vf-picker`, `.vf-chip` |
| Grupo (para el script, sin aspecto) | `group_start( [ id, attrs, show_if, hide_if ] )` / `group_end()` | `.vf-group` |
| Plantilla que el script copia | `template_start( $attrs )` / `template_end()` | — |
| Zona del kit dentro de una pantalla que no es suya (la caja de un pedido, la ficha de un producto, un perfil) | `embed_start( [ side, id, attrs ] )` / `embed_end()`. Antes se carga el kit en esa pantalla con `enqueue()`. Va siempre de día. `side`: caja estrecha de la columna lateral (todo apilado, botones a todo el ancho). Dentro mandan las piezas del kit aunque la pantalla dé forma a sus propios campos | `.vf-embed`, `.vf-embed--side` |
| Una pieza como texto, para meterla en otra (una insignia en una celda) | `capture( function () { … } )` | — |
| Casillas y opciones | `checks( [ type ] )` | `.vf-checks`, `.vf-check` |
| Opciones grandes con explicación | `options()` | `.vf-options`, `.vf-option` |
| Deslizador | `slider()` | `.vf-slider` |
| Botón | `button( $label, [ variant, small, type, url, disabled, attrs ] )` | `.vf-button`, `--primary`, `--danger`, `--small` |
| Botón que hace un envío normal (POST) sin ser un formulario: en una celda o dentro de otro formulario | `post_button( $label, [ url, fields, nonce, form, confirm, confirm_ok, confirm_title, confirm_danger, variant, small, disabled, attrs ] )`. El nonce va en `_wpnonce`. Con `form => true` escribe un formulario de verdad (vale sin JavaScript, pero no dentro de otro formulario) | `data-vf-post`, `data-vf-fields`, `.vf-inline-form` |
| Confirmación con su propio texto en el botón de aceptar | `confirm_attrs( [ confirm, confirm_title, confirm_ok, confirm_danger ] )`: los atributos, para `attrs` de `button()` | `data-vf-confirm`, `-title`, `-ok`, `-danger` |
| Fila de botones | `actions_start( $end, [ show_if, hide_if ] )` / `actions_end()` | `.vf-actions` |
| Insignia de estado | `badge( $label, $variant, [ title, hidden, toggle, attrs ] )`. Con `toggle` es un botón que abre y cierra el detalle de su fila (o la pieza con ese id) | `.vf-badge`, `--primary`, `--success`, `--warning`, `--danger`, `--soft`, `--button` |
| Icono de acción (redondo) | `icon( [ img, label, url, new_tab, line, small, disabled, attrs ] )`. Con `url` es un enlace; sin ella, un botón. `line`: icono de línea negra, que de noche se pone claro | `.vf-icon`, `--line`, `--small` |
| Miniatura que se pulsa (un QR, una vista previa) | `thumb( [ img, url, label, new_tab, attrs ] )`. `img` admite una dirección o una imagen incrustada («data:image/…»). En una fila de botones se queda a la izquierda | `.vf-thumb` |
| Aviso | `note( $html, $variant, [ id, hidden, attrs ] )` | `.vf-note`, `--success`, `--warning`, `--danger` |
| Párrafo de texto | `text( $html )` | `.vf-text` |
| Texto con formato que escribe el usuario (negrita, cursiva, enlaces, listas, párrafos) | `prose( $html )` | `.vf-prose` |
| Lista de puntos | `bullets( $items, [ id, hidden, attrs ] )` | `.vf-list` |
| Tabla | `table_start( $columns, [ id, attrs ] )` / `table_row( $columns, $cells, [ total, cont, same, detail, allowed, attrs ] )` / `table_end()`. Una columna con `sort => [ url, dir ]` lleva la cabecera para ordenar. `total`: la fila de los totales (en negrita; en el móvil su primera celda con texto es el título de la ficha y las vacías no salen); `cont`: la fila sigue a la anterior (sin línea encima); `same`: columnas que repiten el dato de la anterior (solo se ven en el móvil); `detail`: texto en una fila oculta que abre la insignia con `toggle` (respeta los saltos de línea); 2.1.0: o una función que escribe piezas del kit (`subcard()`, `facts()`, botones), como el detalle de una tarjeta | `.vf-table`, `.vf-table__sort`, `.vf-table__total`, `.vf-table__cont`, `.vf-table__same`, `.vf-table__detail`, `.vf-table__pieces` |
| Tabla con selección, orden común y controles | `table_start( $columns, [ select, select_label, select_all_label, sort, id, class, attrs ] )`. `select`: nombre del campo de las casillas (llega como `nombre[]`); cada fila da su valor con `select` en `table_row()`. `sort => [ by, order, url ]` (la dirección con `%1$s` para la clave y `%2$s` para el orden) y, en cada columna, `sort => true` o `sort => 'otra_clave'`. Una celda puede ser una función que escribe controles del kit (`select()`, `post_button()`…). `table_row()` admite además `class` | `.vf-table__select`, `.vf-table__ctrl`, `data-vf-select`, `data-vf-select-all` |
| Acción en lote (va con la tabla o la rejilla de tarjetas con selección, dentro del formulario del plugin) | `bulk_actions( [ options, name, label, button, select_all, confirm, id, form ] )`. `form` (2.1.0): el id del formulario del plugin, si la acción va fuera de él (en `listbar_start()`) | `.vf-bulk` |
| Fila de mandos de una lista (2.1.0): dos zonas en una línea, a la izquierda y a la derecha; por debajo de 782 px, una debajo de otra | `listbar_start()` / `listbar_side()` / `listbar_end()`. Ejemplo: la acción en lote a la izquierda y la barra de filtros a la derecha | `.vf-listbar`, `.vf-listbar__side` |
| Rejilla de tarjetas (2.1.0): una lista que se ve como tarjetas, tantas por línea como quepan (`--vf-cards-min`). Cada tarjeta, del color contrario a su bloque y sin borde | `cards_start( [ select, select_label, id, class, attrs ] )` / `cards_item( [ select, select_label, badges, title, subtitle, amount, facts, actions, detail, detail_label, id, class, attrs ] )` / `cards_end()`. `select`: como en la tabla (casilla `data-vf-select`, llega como `nombre[]`); la rejilla va dentro del formulario del plugin y la casilla «todas» la pone `bulk_actions( [ select_all ] )`. `badges`: como en `fold_start()`. `facts`: los datos, como en `facts()`. `actions`: una función que escribe botones del kit. `detail`: una función (o un texto) con lo que se abre con la insignia `detail_label` | `.vf-cards`, `.vf-cards__item`, `.vf-cards__head`, `.vf-cards__title`, `.vf-cards__amount`, `.vf-cards__actions`, `.vf-cards__detail` |
| Datos en una línea, «nombre: valor» (2.1.0): en una tarjeta, en un detalle o en una caja | `facts( $items, [ id, class, attrs ] )`. `$items`: `nombre => valor`, o una lista de `[ label, value, url, new_tab, badge ]` (`url`: el valor es un enlace; `badge`: el valor va en una insignia de ese tono). Los datos sin valor no salen | `.vf-facts`, `.vf-facts__item` |
| Tarjetas de cifras | `stats_start()` / `stat( $value, $label, [ delta, trend, hint ] )` / `stats_end()`. `trend`: `'up'` o `'down'`. El kit las reparte en filas iguales: con 6 caben 6 o 3 + 3, nunca 5 + 1 (sin JavaScript, tantas por fila como quepan) | `.vf-stats`, `.vf-stat` |
| Caja de un gráfico (el dibujo lo pone el plugin) | `chart( [ id, label, tall, attrs ] )`. Colores: `vfKit.chartColors()` | `.vf-chart`, `--tall` |
| Indicador de carga fuera de un botón | `spinner( $label, [ block ] )`. `block`: centrado y con el texto a la vista, para una zona vacía. Una zona con contenido: `vfKit.loading()` | `.vf-spinner`, `.vf-loading-block`, `.vf-loading` |
| Barra de filtros (formulario GET) | `toolbar_start( [ hidden, id, attrs, autosubmit ] )` / `toolbar_field_start( $for, $label, $grow )` / `toolbar_field_end()` / `toolbar_end()`. `autosubmit` (2.1.0): se envía sola al cambiar un desplegable o una casilla y su botón no se ve; sin JavaScript, el botón se ve y funciona | `.vf-toolbar`, `.vf-toolbar__grow`, `data-vf-autosubmit` |
| Totales de un documento | `totals( [ [ label, value, strong ] ] )` | `.vf-totals`, `.vf-totals__total` |
| Texto técnico (XML, registro) | `code( $text, [ id, hidden, attrs ] )` | `.vf-code` |
| Páginas | `pager( [ current, total, url, summary ] )`. Enseña la primera, la última y dos a cada lado de la actual; la dirección lleva `%d` donde va el número | `.vf-pager`, `.vf-pager__gap` |
| Pantalla vacía | `empty_state()` | `.vf-empty` |
| Progreso | `progress( $percent, $label, [ id, hidden, attrs ] )` | `.vf-progress` |
| Barra de guardar | `savebar()` | `.vf-savebar` |
| Formulario que se guarda sin recargar | `ajax_form_start()` / `ajax_form_end()` | `data-vf-ajax` |

## 6. Comportamiento (`vfKit`)

| Desde JavaScript | Qué hace |
|---|---|
| `vfKit.modal.open({ title, content, buttons, onClose, wide, side })` | La única ventana. Se cierra con el aspa, con Escape o pulsando fuera. `side`: panel lateral, pegado a la derecha y a todo el alto. El contenido sin clase (títulos, listas, código, tablas de una guía) toma los colores y letras del kit |
| `vfKit.confirm({ title, text, ok, cancel, danger })` | Pregunta. Devuelve una promesa: sí o no |
| `vfKit.toast( mensaje, 'success' / 'error' / 'warning' )` | El único mensaje rápido |
| `vfKit.ajax( accion, datos, { nonce, button, success, error, quiet, raw } )` | La única forma de llamar al servidor. Devuelve una promesa con los datos de la respuesta. `quiet`: sin el mensaje del kit. `raw`: la respuesta tal cual (`{ status, ok, body, text }`), para un servidor que no contesta con el formato de WordPress |
| `vfKit.loading( elemento, true / false )` | Pone una zona en espera (velo con el indicador); un botón, como en `vfKit.ajax` |
| `vfKit.chartColors( elemento )` | Los colores del kit ya resueltos (día o noche) para un gráfico: `text`, `muted`, `grid`, `accent`, `series`… |
| `vfKit.mount( elemento )` | Prepara un trozo de pantalla pintado después de cargar (por AJAX) |
| Aviso `vf:theme` en `document` | Al cambiar día o noche (`detail.theme`): quien pinta con colores leídos, repinta |
| `vfKit.copy( texto )` | Copia y avisa (también cuando el navegador no da permiso de portapapeles) |
| `vfKit.escape( texto )` | Texto seguro para meter en HTML |

| Desde el HTML, sin escribir JavaScript | Qué hace |
|---|---|
| `data-vf-confirm="…"` (+ `data-vf-confirm-title`, `data-vf-confirm-ok`, `data-vf-confirm-danger`) | Pregunta antes de seguir el enlace o el botón. Lo escribe `confirm_attrs()` |
| `data-vf-ajax="accion"` en un botón (+ `data-vf-nonce`, `data-vf-data`, `data-vf-quiet`, `data-vf-raw`) | Hace la acción sin recargar. `ajax_attrs( $action, $nonce, $data, [ quiet, raw ] )` |
| `data-vf-post="dirección"` (+ `data-vf-fields`) | Envío normal desde un botón. Lo escribe `post_button()` |
| `data-vf-select` y `data-vf-select-all` | Las casillas de una tabla o una rejilla de tarjetas con selección y la de «todas» |
| `data-vf-ajax="accion"` en un formulario (+ `data-vf-success`) | Guarda el formulario sin recargar |
| `data-vf-show-if="id"` y `data-vf-hide-if="id"` (o `"id=valor\|otro"`) | La pieza solo se ve si el interruptor está marcado (o el desplegable tiene ese valor). Lo escriben los ayudantes con `show_if` y `hide_if` |
| `data-vf-savebar` en un formulario | Enseña la barra de guardar cuando algo cambia |
| `data-vf-copy="texto"` | Copia el texto |
| `data-vf-tabs` y `data-vf-tab` | Pestañas que cambian sin recargar |
| `data-vf-toggle` (vacío, o con un id) | Abre y cierra el detalle de su fila, o la pieza con ese id. Lo escribe `badge()` con `toggle` |

La ayuda «?», el plegable, el ojo de la contraseña y el deslizador funcionan solos.

## 7. AJAX: todo lo que se pueda, sin recargar

**Regla:** guardar y actuar sin recargar la página siempre que se pueda, y siempre con `vfKit.ajax` (o `data-vf-ajax`). Así todas las pantallas hacen lo mismo: el botón se queda en espera, y al terminar sale el mensaje de «hecho» o el de error.

En el servidor, cada acción hace siempre estas tres cosas, en este orden:

```php
add_action( 'wp_ajax_mi_accion', function () {
	check_ajax_referer( 'mi_nonce' );                                   // 1. seguridad
	if ( ! current_user_can( 'manage_woocommerce' ) ) {                 // 2. permiso
		wp_send_json_error( array( 'message' => __( 'Not allowed.', 'mi-plugin' ) ), 403 );
	}
	// … sanear los datos y hacer el trabajo …
	wp_send_json_success( array( 'message' => __( 'Saved.', 'mi-plugin' ) ) ); // 3. respuesta
} );
```

En la pantalla:

```php
VF_Admin_Kit::ajax_form_start( 'mi_accion', 'mi_nonce' );   // formulario entero
// … bloques y campos …
VF_Admin_Kit::savebar( __( 'Unsaved changes.', 'mi-plugin' ), __( 'Save', 'mi-plugin' ) );
VF_Admin_Kit::ajax_form_end();

VF_Admin_Kit::button( __( 'Retry', 'mi-plugin' ), array(      // un botón suelto
	'attrs' => VF_Admin_Kit::ajax_attrs( 'mi_accion', 'mi_nonce', array( 'id' => 5 ) ),
) );
```

Si la pantalla tiene que cambiar algo al terminar (una fila, un contador), escucha los avisos `vf:ajax:done` y `vf:ajax:fail` del botón o del formulario.

Desde JavaScript:

```js
vfKit.ajax( 'mi_accion', { nonce: miNonce, id: 5, lineas: [ { nombre: 'A' } ] }, { button: boton, error: 'No se pudo guardar.' } )
	.then( function ( datos ) { /* hecho: datos es lo que mandó wp_send_json_success() */ }, function ( err ) { /* err.message, err.data */ } );
```

- `datos`: valores sueltos, listas u objetos con más datos dentro (llegan a PHP como en un formulario: `$_POST['lineas'][0]['nombre']`). También un `FormData`.
- `button`: el botón se queda en espera mientras dura la llamada.
- `success`: texto de «hecho» (si no se da, sale el `message` de la respuesta, cuando lo trae).
- `error`: texto de error cuando el servidor no manda el suyo o no contesta (si no se da, el texto general del kit).
- `quiet`: no enseña ningún mensaje; quien llama decide qué pinta con los datos o con el error.

## 8. Usarlo en otro plugin

0. **¿Menú lateral o botones en la cabecera?** Se decide antes de escribir la primera pantalla. **Botones en la cabecera** (`nav_style => 'header'`) si el plugin tiene **hasta 5 secciones sin contadores ni separadores**. **Menú lateral** (lo normal) si hay más secciones o si hacen falta contadores o separadores. Las entradas de `nav` son las mismas en los dos casos: cambiar de uno a otro es cambiar una línea.
1. Copiar la carpeta, sin `example/` ni los `catalogo*.html`.
2. Cargar [`admin-kit.php`](admin-kit.php) y registrar las pantallas:

```php
require_once __DIR__ . '/22mw-admin-kit/admin-kit.php';
VF_Admin_Kit::setup( array(
	'base_url' => plugins_url( '22mw-admin-kit/', __FILE__ ),
	'pages'    => array( 'mi-plugin' ),                 // valores de ?page=
	'labels'   => array( 'menu' => __( 'Menu', 'mi-plugin' ), 'close' => __( 'Close', 'mi-plugin' ) ),
) );
```

3. Los textos del kit (`labels`): `menu`, `help`, `close`, `ok`, `cancel`, `copied`, `show`, `hide`, `remove`, `error`, `theme`, `select_all`, `select`, `bulk`, `apply`, `loading` y `details` (2.1.0: la insignia que abre el detalle de una tarjeta, si no se da `detail_label`). El kit no traduce: los pasa el plugin.
4. Escribir cada pantalla entre `page_start()` y `page_end()`, como en [`example-page.php`](example/example-page.php).
5. Para usar piezas fuera de una pantalla propia (la ficha de un pedido): llamar a `VF_Admin_Kit::enqueue()` y envolver el HTML en un elemento con la clase `vf-kit`.
6. **El logo de 22MW va de serie** (2.1.0): si `page_start()` no recibe `logo_url`, la cabecera lleva el logo redondo de 22MW ([`img/logo-22mw.svg`](img/logo-22mw.svg) y, de noche, [`img/logo-22mw-night.svg`](img/logo-22mw-night.svg)), con enlace a https://22mw.online/ en una pestaña nueva. No hace falta copiar ni pasar nada: va en la carpeta `img/` del kit. Para otro logo, el punto 9.

**Varias copias del kit en la misma web: gana la de versión más alta** y las pantallas de todos los plugins se suman. Cargar [`admin-kit.php`](admin-kit.php) solo apunta la copia; la clase se declara la primera vez que se usa. Por eso cada plugin carga el archivo pronto (al cargarse el plugin) y usa la clase después (`admin_init`, `admin_menu`…). Una copia anterior a la 2.0.0 no sabe esperar: si se carga antes que las demás, se queda ella. Los estilos y el script son los de la copia que gana.

## 9. Otra marca: colores, nombre, versión y logo

- **Colores, letras y medidas:** repetir en el CSS del plugin, después del kit, el bloque de variables con solo las que cambian. No se toca [`admin-kit.css`](css/admin-kit.css).
- **Nombre, versión y logo:** se pasan en `page_start()`.
- **Logo** (2.1.0): de serie, el de 22MW, redondo, del tamaño del botón de día y noche (`--vf-logo-round`), con el texto alternativo «22MW» y enlace a https://22mw.online/ en una pestaña nueva. Otro logo: `logo_url` (y `logo_dark_url` para la noche, `logo_alt` para el texto alternativo); entonces manda el del plugin, a 34 px de alto, sin enlace. `logo_link` cambia el enlace (`''` lo quita; con un logo propio, se lo pone). `logo_url => false`: sin logo. Los SVG del logo se cargan siempre como imagen (`<img>`), nunca dentro del HTML: llevan estilos propios que chocarían con los de otros logos. Por debajo de 782 px no sale ningún logo.

## 10. Modo día y modo noche

- El botón redondo de la cabecera cambia entre día y noche. La elección se recuerda en ese navegador.
- Son las mismas variables con otros valores: el bloque «Modo noche» de [`admin-kit.css`](css/admin-kit.css). Una pieza nueva no necesita nada especial si solo usa variables.
- Parejas que se respetan siempre: sobre `primary`, `accent`, `danger` y `success` se escribe con `surface`; sobre `bg`, `surface` y los colores suaves, con `text`; sobre el naranja de aviso, con `--vf-on-warning`.
- Con qué modo se abre la primera vez: `theme` en `setup()`: `'light'` (de serie), `'dark'` o `'auto'` (el del sistema).
- Logo de noche: el de 22MW ya trae el suyo. Con un logo propio, `logo_dark_url` en `page_start()`; sin él se usa el mismo logo.
- Quitar el botón: `theme_switch => false`.
- Los PDF y los correos son siempre de día.
- Desde JavaScript: `vfKit.theme.get()`, `.set()` y `.toggle()`.

## 11. Añadir una pieza nueva

1. Comprobar en el [catálogo](catalogo.html) que no existe ya y que no sirve una variante.
2. Añadir sus estilos a la parte 3 de [`admin-kit.css`](css/admin-kit.css), solo con variables.
3. Añadir su ayudante a [`admin-kit.php`](admin-kit.php), con todo escapado.
4. Añadirla a [`example-page.php`](example/example-page.php) y volver a generar el catálogo: `php 22mw-admin-kit/example/build-catalog.php`.
5. Apuntarla en la tabla del punto 5 y subir la versión del kit.

## 12. Nombres del plugin de hoy y nombres del kit

Se mantienen: `vf-card`, `vf-card--gray`, `vf-card--outlined`, `vf-row`, `vf-stack`, `vf-input`, `vf-select`, `vf-textarea`, `vf-switch`, `vf-picker`, `vf-chip`, `vf-modal`, `vf-toast`, `vf-button`.

| Hoy | En el kit |
|---|---|
| `vf-diag-subnav` | `vf-tabs` |
| `vf-surface-panel` | `vf-panel` |
| `vf-settings-card` | `vf-subcard` |
| `vf-tax-block` | `vf-fold` |
| `vf-status-badge` + `vf-badge-auto`, `-manual`, `-pendiente`… | `vf-badge` + `--primary`, `--warning`, `--soft`… |
| `vf-checkbox-list`, `vf-checkbox-row`, `vf-radio-row` | `vf-checks`, `vf-check`, `vf-option` |
| `vf-pass-field`, `vf-eye-toggle` | `vf-pass`, `vf-pass__eye` |
| `vf-switch-slider` | `vf-switch__track` |
| `vf-help-trigger`, `vf-help-popup` | `vf-help__btn`, `vf-help__pop` |
| `vf-slider-field` | `vf-slider` |
| `vf-media-picker` | `vf-media` |
| `vf-doc-icon-link` | `vf-icon-btn` |
| `vfwoo.modal` (JavaScript) | `vfKit.modal` |
