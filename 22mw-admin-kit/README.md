# 22MW Admin Kit

> **Vigente** · 2026-12-29 · Sustituye a la guía de la 2.2.0 (y, como regla visual de VFWoo, a `DESIGN.md` y `design.html`, archivados en `_dev/archive/diseno-anterior/` de VFWoo). Versión del kit: 2.7.0 (dos piezas para formularios de acceso, dentro y fuera del admin: la contraseña admite autorrelleno y su ojo ya no usa los iconos de WordPress, y la casilla suelta, `checkbox()`; [punto 5](#5-las-piezas)). La 2.6.2 (en el móvil, las insignias de un plegable saltan de línea en vez de salirse). La 2.6.1 (solo textos: ejemplos genéricos en la guía y en los comentarios; se ve y funciona como la 2.6.0). La 2.6.0 (de noche los bloques de color conservan su color de día y se leen los avisos de otros plugins, la letra es un poco más grande, las opciones de menú llevan ángulo fijo, un campo de texto en una celda no se aplasta y llega la parte front, un extra para la cuenta del cliente y las piezas públicas: [punto 5 c](#5-c-la-parte-front-260); funciona también en una web cuyo `body` es la raíz `.vf-kit`: [Fuera del admin](#fuera-del-admin-el-kit-gana-al-tema-250); qué mirar al traerla: [CHANGELOG](CHANGELOG.md)). La 2.5.0 (fuera del admin, la tienda, «Mi cuenta» y la web, el kit gana al tema: peso fijo y escudo; el admin sigue como en la 2.4.9; ver [Fuera del admin](#fuera-del-admin-el-kit-gana-al-tema-250)). La 2.4.9 (arreglos: el interruptor en un campo apilado de la zona incrustada no se estira, y una tarjeta con un campo entre sus botones los pone en su propia línea). La 2.4.8 (dentro de un tema, los botones del kit que no son `vf-button` no toman los estilos de botón del tema). La 2.4.7 (dentro de un tema, el foco se ve aunque el tema quite el contorno y el texto no toma su grosor ni su espacio entre letras). La 2.4.6 (el menú plegable abierto con el ratón se ve entero, con los enlaces y la firma, y sus iconos no saltan). La 2.4.5 (el nombre de la cabecera con enlace no desaparece al pasar el ratón). La 2.4.4 (en el menú lateral, la página abierta en violeta claro y el ratón en el color principal; y los enlaces y la firma no asoman bajo el menú abierto con el ratón). La 2.4.3 (el menú plegable se abre al pasar el ratón: `nav_hover`). La 2.4.2 (opciones del menú lateral: título de grupo como insignia, nombres sin partir, menú que recuerda su estado, píldora junto al nombre, icono `calendar`). La 2.4.1 (los iconos de las pantallas son de cada proyecto: `icons_dir()`). La 2.4.0 (menú lateral plegable con segundo nivel y grupos, y el título de la píldora en blanco otra vez). La 2.3.0 (tamaños nuevos y menús en Afacad sin mayúsculas también en el admin, menús en una línea que se desliza, botón de contorno, insignias suaves, nunca texto blanco sobre violeta, iconos de Lucide y la capa aplicación con las piezas de la web y las aplicaciones). La 2.2.0 juntó las tres ramas que salieron de la 2.0.0 (VFWoo, Cart Recovery y un plugin a medida). Qué trae cada versión: [`CHANGELOG.md`](CHANGELOG.md). La copia maestra es el repositorio `22MW/22mw-design-kit`. El violeta `--vf-accent` es el corporativo: no se cambia.
> Guía del kit de pantallas de administración para plugins de WordPress y WooCommerce. Viaja dentro de la carpeta del kit: al copiar la carpeta a otro plugin, la guía va con ella.

Un solo sistema para todas las pantallas: la misma cabecera, el mismo menú, los mismos bloques, campos, botones, ventana y mensajes. Si una pantalla no se parece al [catálogo](catalogo.html), la pantalla está mal.

## Dónde vive el kit y cómo se usa

- **Este repositorio es la maestra:** `22MW/22mw-design-kit` (en local, la carpeta `22mw-design-kit`). Cada versión es una marca `vX.Y.Z`; lo que no está marcado no se lleva a ningún sitio. Qué trae cada versión: [`CHANGELOG.md`](CHANGELOG.md).
- **Los plugins y las aplicaciones llevan copias** (en un plugin, la carpeta `22mw-admin-kit/`). **Una copia no se cambia:** un cambio se hace aquí, con versión nueva, y se trae. Si es urgente tocar una copia, lleva un número propio (por ejemplo `2.2.0-vfwoo.1`) y una nota para traer el cambio aquí. Nunca dos contenidos con el mismo número.
- **`KIT-VERSION`:** cada copia lleva este archivo con la versión, la marca, el commit y las fechas. Lo escribe `llevar.sh`.
- **Llevar una versión a un plugin o una aplicación:** `herramientas/llevar.sh <carpeta del kit del destino> [versión]`. Sin versión, la última marca `vX.Y.Z`; una candidata (`vX.Y.Z-rc.N`) solo se lleva pidiéndola por su número. Sustituye la carpeta entera (2.6.0: con `front/`, que va siempre; lo opcional es cargarla), sin `example/`, catálogos, `CHANGELOG.md`, `candidatas.md`, `herramientas/` ni `skill/`. Se niega si la carpeta no es del kit (la primera vez, `--nuevo`). Dice de qué versión a qué versión pasa. No hace commit en el destino: lo hace quien trae, después de revisar sus pantallas.
- **Ver qué copias van atrás:** `herramientas/copias.sh [carpeta]` (por defecto, todo Local Sites). Solo lee. Lista cada copia: dónde está, qué versión dice, si es igual a esa marca o está tocada, y cuál es la última.
- **Piezas que aún no son del kit:** [`candidatas.md`](candidatas.md). **Borrador de skill** que usa los dos comandos al empezar a trabajar en un plugin: [`skill/SKILL.md`](skill/SKILL.md).

## 1. Qué hay en la carpeta

| Fichero | Para qué |
|---|---|
| [`css/admin-kit.css`](css/admin-kit.css) | Todo el diseño del núcleo y del admin, en tres partes: variables, estructura y componentes |
| [`css/app.css`](css/app.css) | 2.3.0: la capa aplicación (punto 5 b). Solo la cargan la web y las aplicaciones fuera de WordPress, después de `admin-kit.css`. Los plugins no la cargan |
| [`front/front-kit.php`](front/front-kit.php), [`front/css/front.css`](front/css/front.css), [`front/js/front.js`](front/js/front.js) | 2.6.0: la parte front (punto 5 c): la cuenta del cliente y las piezas públicas. Un extra: va en todas las copias, pero solo la carga quien la pide, después de `admin-kit.css` y `app.css` |
| [`img/icons/`](img/icons/README.txt) | 2.3.0: los iconos de línea, copiados de Lucide con trazo de 1 px, con su licencia ([`LICENSE-lucide.txt`](img/icons/LICENSE-lucide.txt), ISC). Sin paquetes ni enlaces a internet. **2.4.1: los iconos que pide una pantalla son del proyecto,** en su propia carpeta (`icons_dir()`); aquí no se añaden (salvo `calendar`, 2.4.2, pedido para el menú de la web, y `eye`, 2.7.0, el ojo de la contraseña) |
| [`js/admin-kit.js`](js/admin-kit.js) | Todo el comportamiento: ventana, mensaje, confirmación, AJAX, menú del móvil. Sin jQuery ni librerías |
| [`admin-kit.php`](admin-kit.php) | Ayudantes de PHP (`VF_Admin_Kit`): escriben el HTML correcto de cada pieza |
| [`fonts/`](fonts/README.txt) | Las letras Afacad y Fredoka, incluidas (no se cargan de Google) |
| [`img/logo-22mw.svg`](img/logo-22mw.svg), [`img/logo-22mw-night.svg`](img/logo-22mw-night.svg) | 2.1.0: el logo de 22MW que la cabecera lleva de serie, de día y de noche (punto 9) |
| [`example/example-page.php`](example/example-page.php) | Página de ejemplo: una pantalla de ajustes, una lista y todas las piezas |
| [`example/example-front.php`](example/example-front.php) | 2.6.0: el ejemplo de la parte front. De él salen `catalogo-front.html` y el sitio «front» del banco de temas |
| [`example/build-catalog.php`](example/build-catalog.php) | Genera el catálogo que se abre sin WordPress |
| [`CHANGELOG.md`](CHANGELOG.md) | Qué trae cada versión del kit y de dónde salió |
| [`herramientas/llevar.sh`](herramientas/llevar.sh), [`herramientas/copias.sh`](herramientas/copias.sh) | Llevar una versión a un plugin y ver qué copias van atrás (apartado de arriba). No se copian a ningún plugin |
| [`herramientas/banco-temas/`](herramientas/banco-temas/README.md) | 2.5.0: banco de temas. Mide si las piezas se ven igual con los temas de verdad y con un tema hostil, y comprueba las reglas del CSS (punto 11, paso 6). Sus resultados no se versionan. No se copia a ningún plugin |
| [`candidatas.md`](candidatas.md), [`skill/SKILL.md`](skill/SKILL.md) | Piezas candidatas y borrador de skill. No se copian a ningún plugin |
| `KIT-VERSION` | Solo en las copias: versión, marca y commit de la copia. Lo escribe `llevar.sh` |
| [`catalogo.html`](catalogo.html), [`catalogo-ajustes.html`](catalogo-ajustes.html), [`catalogo-lista.html`](catalogo-lista.html), [`catalogo-foco.html`](catalogo-foco.html), [`catalogo-cabecera.html`](catalogo-cabecera.html), [`catalogo-app.html`](catalogo-app.html), [`catalogo-menu.html`](catalogo-menu.html), [`catalogo-menu-violeta.html`](catalogo-menu-violeta.html), [`catalogo-front.html`](catalogo-front.html) | El catálogo generado. No se edita a mano. `catalogo-front.html` (2.6.0): la parte front, en una página pública, sin la pantalla de administración. `catalogo-app.html` (2.3.0): la capa aplicación. `catalogo-menu.html` y `catalogo-menu-violeta.html` (2.4.0): el menú lateral plegable con segundo nivel y grupos, con el menú sin fondo y con el de siempre |
| [`example/example.css`](example/example.css), [`example/example.js`](example/example.js), [`example/logo-example.svg`](example/logo-example.svg), [`example/logo-example-night.svg`](example/logo-example-night.svg), [`example/icon-view-example.svg`](example/icon-view-example.svg), [`example/icon-file-example.svg`](example/icon-file-example.svg), [`example/icon-bold-example.svg`](example/icon-bold-example.svg), [`example/icon-italic-example.svg`](example/icon-italic-example.svg), [`example/icon-list-example.svg`](example/icon-list-example.svg), [`example/icon-link-example.svg`](example/icon-link-example.svg) | Solo para el ejemplo. No se copian a ningún plugin |

## 2. Reglas de diseño (2026-12-12)

1. **Ninguna pieza redondeada lleva borde.** Se distingue solo por su color de fondo. Excepciones: el bloque blanco con marco gris (`vf-card--outlined`) y, desde la 2.3.0, el botón de contorno (`vf-button--outline`, borde de 2 px).
2. **Ningún borde de 1 px.** Los campos van sin línea. El campo en el que se escribe y el campo con error se marcan con un contorno de 2 px.
3. **Los fondos son colores enteros de la paleta**, nunca medio transparentes, y elegidos para que el texto se lea con buen contraste. Excepciones: el velo que oscurece la pantalla detrás de la ventana emergente, que es medio transparente para que se siga viendo la pantalla, y (2.3.0) el degradado del borde de una línea que se desliza, que dice «hay más».
4. **El campo siempre es del color contrario a su bloque:** blanco dentro de un bloque gris, gris dentro de un bloque blanco. Lo hace solo el kit (variable `--vf-field-bg`); no se escribe a mano.
5. **Botones planos y en píldora.** Un solo botón principal por pantalla. Al pasar el ratón, violeta con texto oscuro. **Dos botones juntos nunca iguales:** principal + contorno, o contorno + normal (2.3.0).
6. **El texto dice el estado; el color solo acompaña.** Una insignia nunca es solo un color.
7. **Nunca texto blanco sobre violeta** (2.3.0, A170). Sobre `--vf-accent` se escribe con `--vf-on-accent` (oscuro de día y de noche). **Una excepción (2.4.0):** el título de la píldora de la cabecera (`.vf-app__brand`) vuelve a ir en blanco de día, como en la 2.2.0 (`--vf-surface`; de noche, el oscuro de la superficie). El resto de la regla sigue.
8. **Los menús y las pestañas van en Afacad, sin mayúsculas** (2.3.0), y **siempre en una línea**: si no caben, se deslizan con una flecha de «hay más» (punto 4).
9. **Pastilla, solo en piezas de una línea** (2.6.0). Lo que puede ocupar dos o tres líneas (una opción del menú lateral o de su segundo nivel, una página del menú desplegable) lleva ángulo fijo, `--vf-radius-item` (22 px): una pastilla de tres líneas se deforma. Botones, insignias y pestañas, que van siempre en una línea, siguen en pastilla.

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
| Clases bajo `.vf-kit` | Ids en el HTML, `!important`, `@layer`, `rem` o estilos que toquen el resto de WordPress |
| Cada selector de las partes 2 y 3 del CSS, dos veces: tal cual y con el prefijo fijo (2.5.0, [abajo](#fuera-del-admin-el-kit-gana-al-tema-250)) | Un selector sin su gemelo, o el peso de un id fuera de ese prefijo |
| El CSS del plugin solo cambia variables (punto 9) | CSS del plugin que pisa piezas del kit: fuera del admin deja de ganar |

### Fuera del admin: el kit gana al tema (2.5.0)

En la tienda, «Mi cuenta» o la web, las piezas del kit viven dentro del tema: la **zona** (`embed_start()`, dentro de la caja del constructor de la página, por ejemplo Elementor) y la **ventana** y el **mensaje** (`vfKit.modal` y `vfKit.toast`, colgados del `body`). Desde la 2.5.0 se ven igual que en el [catálogo](catalogo.html) con cualquier tema que no use `!important` ni dos ids o más. En el admin de WordPress (`wp-admin`) no cambia nada: se ve como con la 2.4.9.

- **Peso fijo.** Cada selector de las partes 2 y 3 de [`admin-kit.css`](css/admin-kit.css), de [`app.css`](css/app.css) y de [`front.css`](front/css/front.css) va dos veces en su regla: tal cual y con `body:not(.wp-admin):not(#vf-k1):not(#vf-k2):where(:not(.vf-kit)) ` delante. Los dos «ids» no existen en ninguna página: el prefijo siempre se cumple fuera del admin y suma el peso de dos ids; en el admin (`body.wp-admin`) no se cumple y vale el selector de siempre. Todas las reglas suben lo mismo, así que entre ellas nada cambia. Si el selector empieza por `html[…]` (modo noche), el prefijo va detrás de `html`; si empieza por `body`, se junta con él. Las variables (parte 1) van sin prefijo, para que la marca de cada plugin siga mandando.
- **El `body` como raíz (2.6.0-rc.2).** Si la página lleva `.vf-kit` en el propio `body` (`<body class="vf-kit-page vf-kit">`, como la web de verifacwoo.com), el prefijo no se cumple en toda la página (su final, `:where(:not(.vf-kit))`, no suma peso): las piezas pesan como en el admin y **no actúan el peso fijo, el escudo ni el foco de fuera del admin**. Ahí el CSS de alrededor es cosa de esa web: es ella quien cuida que sus reglas no pisen las piezas (con capas, por ejemplo). En un plugin la raíz no va nunca en el `body`: va en la zona (`embed_start()`), la ventana y el mensaje. Lo mide el banco con los temas `raiz` y `raiz-front`.
- **Ningún id en el HTML** (D2): el peso de id solo existe en ese prefijo, escrito una vez en el CSS. Lo vigila `herramientas/banco-temas/comprobar-reglas.mjs`.
- **Escudo.** Al principio de la parte 2, fuera del admin, todo lo que hay dentro de `.vf-kit` (también el HTML libre del plugin: títulos, párrafos, enlaces y tablas) vuelve al valor del navegador en lo que el kit no dice (`revert`), y la raíz no hereda del tema lo que el kit no fija. Pesa solo el prefijo: cualquier pieza del kit le gana. No toca las piezas de fuera: dashicons, CodeMirror, el editor de WordPress, el selector de color, select2 ni el interior de los iconos SVG.
- **Foco.** Fuera del admin, el ojo de la contraseña, el botón de icono, los iconos del editor, la ayuda, el aspa de una etiqueta, la miniatura, los enlaces sueltos y el aspa del mensaje llevan el foco del kit (contorno y, debajo, sombra), como las demás piezas desde la 2.4.7.
- **CSS del plugin:** fuera del admin, una regla del plugin sobre una pieza del kit (o sobre HTML dentro de `.vf-kit`) pierde contra el kit. Por eso solo se cambian variables (punto 9). Si hace falta algo más, va al kit.

**Límites conocidos** (se aceptan; no se ganan sin `!important` y el kit no lo usa):

- La **selección de texto**: los temas la ponen con `!important`, y aunque no, el navegador la hereda del tema.
- El **foco con `!important` del tema** (`:focus { outline: 0 !important; border: none !important }`, como el tema hijo de `plugins.local`): quita el contorno y el borde con el foco; se ve la sombra del kit.
- El **grosor del subrayado** de los enlaces en Twenty Twenty-Five (`!important`).
- `.linkBlack a` del tema hijo de `plugins.local` (`!important`).
- Un tema con **dos ids o más**, o con `!important`, en una propiedad: gana en esa propiedad.
- Las **piezas de fuera** (dashicons, CodeMirror, el editor, el selector de color): el escudo no las toca, así que el tema puede cambiarlas, como antes.
- El **ancho** de la zona lo pone la página (la columna de «Mi cuenta», por ejemplo): las piezas a todo el ancho miden lo que mide su caja.

## 4. Estructura de la pantalla

- **Cabecera fija arriba.** A la izquierda, la píldora con el nombre del plugin (con su punto de estado) y, a su lado, la versión. A la derecha, el logo: de serie, el de 22MW (ver el punto 9). Se pasan en `page_start()` y se cambian sin tocar el kit: `brand`, `state`, `version`, `logo_url`. `header_extra` deja añadir algo propio en la cabecera. La cabecera es la misma con el menú lateral, con los botones en la cabecera y en la pantalla sin menú.
- **Menú izquierdo fijo.** Llega como mucho hasta casi abajo, con el mismo hueco que arriba (en el móvil, el 70 % del alto); si no cabe, el menú se desplaza por dentro. Otro tope: `--vf-shell-nav-max-h`. Debajo van los enlaces (documentación, soporte) y la firma.
- **Contenido.** Un panel blanco (`panel_start`) con bloques dentro. Todos los paneles llegan hasta 1200 px (`--vf-content-max` y, para `wide`, `--vf-content-wide-max`): el ancho no salta al cambiar de pantalla. El nombre de cada fila mide 300 px (`--vf-row-label-w`) y las listas de 4 casillas o más van en columnas.
- **Letra.** Texto 19 px (`--vf-size-sm`). El título de la pantalla a 28 px en negrita (`--vf-size-xl`) y su frase de debajo a 21 px en gris (`--vf-size-md`); el título de cada bloque a 26 px en negrita (`--vf-size-lg`); las insignias a 17 px (`--vf-size-badge`); la letra pequeña a 14 px (`--vf-size-xs`); los botones en Afacad seminegrita. Las celdas de una tabla, 16 px en el admin (`--vf-size-table`), para que las listas quepan; 19 px en la capa aplicación. 2.6.0: toda la letra subió uno o dos puntos (pequeña 12→14, tabla 15→16, insignia 16→17, texto 17→19, menú sin fondo 18→19, frase 20→21, título de bloque 24→26, título de pantalla 26→28). Si algo no cabe, se ajusta su medida (`--vf-control-height`, `--vf-shell-nav-w`, `--vf-row-label-w`), no la letra. La cabecera de la tabla, en Afacad negrita sin mayúsculas.
- **Una línea que se desliza** (2.3.0, A161). Las pestañas y los botones de la cabecera nunca se parten en dos filas: si no caben, se deslizan de lado (con la flecha, la rueda del ratón o el dedo) y en el borde donde hay más sale un degradado con una flecha redonda, blanca y fina. La pestaña o sección abierta queda siempre a la vista. Lo pone el script (`vf-scroll`); el marcado de antes de la 2.3.0 se pasa solo al nuevo. Sin script, bajan a otra fila como antes.
- **Tablet y móvil.** Los cortes son los de WordPress (782 y 600 px). Por debajo de 782 px el menú se abre con el botón «Menu» de la cabecera, los campos pasan debajo de su nombre y las tablas se convierten en fichas. Una tabla que no cabe en su sitio también pasa a fichas, a cualquier ancho (clase `is-cards`, la pone el kit). Un campo de texto en una celda no baja de unas 18 letras (`--vf-cell-field-min`, 2.6.0): la tabla pasa a fichas antes de aplastarlo; en una tabla con columna que crece (`grow`) vale para el campo de esa columna, y los de las demás (cantidades, precios) siguen con su mínimo corto. Nunca hay desplazamiento horizontal.
- **Los avisos de WordPress y de otros plugins** salen bajo la cabecera, con el diseño del kit. De noche son tarjetas claras, como de día (2.6.0): muchos traen sus propios colores, pensados para un fondo claro, y sobre el panel oscuro no se leían. El aviso de actualizar WordPress y los avisos que WordPress no mueve se quedan fuera de la pantalla, con su fondo claro y, de noche, con el texto de día. Solo en las pantallas del kit: el resto del admin no cambia.
- **Menú lateral sin fondo** (2.3.0, A160, para la web y las aplicaciones): `page_start()` con `nav_style => 'plain'`. Las entradas sueltas, en letra grande y sin el bloque violeta; la elegida, en píldora del color principal. Es una opción: quien no la usa no cambia. Ejemplo: [`catalogo-app.html`](catalogo-app.html).
- **Menú lateral plegable** (2.4.0, para la web y las aplicaciones y también para el admin): `page_start()` con `nav_collapse => true`. Al cargar la página el menú está plegado: solo se ven los iconos (`icon` de cada entrada de `nav`, que con esta opción es obligatorio) y un botón arriba, con los iconos `panel-left-open` y `panel-left-close`, lo abre y lo cierra. Plegado, cada icono conserva su nombre para los lectores de pantalla (el texto sigue en el HTML, oculto) y lo enseña al pasar el ratón (`title`); la entrada que contiene la página abierta se marca en el color principal. Vale con el menú de siempre y con `nav_style => 'plain'`; con `nav_style => 'header'` y con `layout => 'focus'` no se usa. **Por debajo de 782 px no cambia nada:** sigue el botón «Menu» de la cabecera y el menú sale con los nombres. Quien no usa la opción no cambia. Ejemplo: [`catalogo-menu.html`](catalogo-menu.html) (menú sin fondo) y [`catalogo-menu-violeta.html`](catalogo-menu-violeta.html) (el de siempre).
- **Segundo nivel en el menú lateral** (2.4.0): una entrada de `nav` puede llevar `children`, que se despliegan bajo ella. Cada hijo es `label`, `url`, `active`, `count` o `disabled`; una entrada con solo `group => 'Título'` abre un grupo con su título (y una línea de separación antes del segundo y los siguientes). La entrada con hijos es un botón con una flecha (`aria-expanded`), se abre sola si un hijo es el activo y con `open => true` empieza abierta. Con el menú plegado, pulsarla abre el menú y esa entrada. Se maneja con el teclado (Tab, Intro y espacio). Va con o sin `nav_collapse`, y con el menú sin fondo o el de siempre.
- **Opciones del menú lateral** (2.4.2, todas opcionales; quien no las usa no cambia): 
  - `group_badge` en una entrada de `children` que lleva `group`: el título del grupo sale como una insignia del kit en lugar de texto gris pequeño. Valores: `primary`, `success`, `warning`, `danger`, `attention`, `soft` o `true` (gris suave). Clase: `.vf-badge .vf-app__nav-subbadge` (más el tono, p. ej. `.vf-badge--primary`).
  - `nav_nowrap => true`: los nombres de los hijos no se parten en dos líneas; si no caben, puntos suspensivos y el nombre entero en `title`. Ensancha el menú a `--vf-nav-wide-w` (290 px, para que quepa «Marta (Panadería y Librería)»; un proyecto puede cambiar la variable). Clase del contenedor: `.vf-app--nav-nowrap`. Por debajo de 782 px el ancho no cambia.
  - `nav_remember => true` (o un texto, la clave, para dos aplicaciones en el mismo sitio): el menú recuerda en el navegador (`localStorage`, `vfKitNav:clave`) si está plegado y qué entradas con hijos están abiertas, y lo repone en la página siguiente; en escritorio no se cierra solo al pinchar ni al cambiar de página. Sin PHP: `data-vf-nav-remember="clave"` en el contenedor `.vf-app`. La primera vez manda el HTML (plegado). Las entradas se reconocen por su nombre. Por debajo de 782 px el menú sigue cerrándose al elegir, como siempre.
  - `header_pills => [ [ label, url, active, icon, count, disabled ] ]`: botones en píldora justo al lado del nombre, en la cabecera (`.vf-app__pillbar`). Con `nav_style => 'header'`, las secciones siguen yendo a la derecha, con `nav`.
  - `nav_hover => true` (2.4.3, solo con `nav_collapse`): con el menú plegado, al pasar el ratón se abre por encima de la página, sin moverla, tras unos 200 ms, y al sacar el ratón vuelve a plegarse. Con el teclado, al entrar el foco (foco visible) se abre y se pliega al salir; Escape lo pliega. Solo con ratón (`hover: hover`) y por encima de 782 px: en móvil y en pantallas táctiles no cambia nada. El botón de arriba lo deja fijo abierto, y eso sí lo recuerda `nav_remember`; lo abierto por el ratón no se guarda. 2.4.6: abierto con el ratón se ve entero (con los enlaces y la firma) y los iconos no se mueven. Sin PHP: clase `vf-app--nav-hover` en el contenedor, junto a `vf-app--collapsible`.
  - Icono nuevo `calendar` en [`img/icons/`](img/icons/README.txt).
  Ejemplo: [`catalogo-menu.html`](catalogo-menu.html) (las usa todas); [`catalogo-menu-violeta.html`](catalogo-menu-violeta.html) no usa ninguna.
- **El mismo menú plegable en HTML sin PHP** (la web y las aplicaciones que no usan `page_start()`). La clase del contenedor lleva `vf-app--collapsible is-nav-collapsed`; en la entrada activa de un segundo nivel, `is-active` y `aria-current="page"` (el script abre solo ese grupo). Los iconos se copian de [`img/icons/`](img/icons/README.txt) dentro del HTML:

  ```html
  <div class="wrap vf-kit vf-app vf-app--plain vf-app--collapsible is-nav-collapsed">
    <!-- cabecera como siempre -->
    <nav class="vf-app__nav" id="vf-app-nav" aria-label="Mi aplicación"><div class="vf-app__nav-menu">
      <button type="button" class="vf-app__nav-toggle" aria-expanded="false" aria-controls="vf-app-nav" aria-label="Menu" title="Menu">
        <svg class="vf-glyph vf-app__nav-toggle-open" aria-hidden="true" …><!-- panel-left-open --></svg>
        <svg class="vf-glyph vf-app__nav-toggle-close" aria-hidden="true" …><!-- panel-left-close --></svg>
      </button>
      <a class="vf-app__nav-item" href="#hoy" title="Hoy"><svg class="vf-glyph" aria-hidden="true" …/><span>Hoy</span></a>
      <div class="vf-app__nav-group">
        <button type="button" class="vf-app__nav-item vf-app__nav-parent" aria-expanded="false" aria-controls="sub-clientes" title="Clientes">
          <svg class="vf-glyph" aria-hidden="true" …/><span>Clientes</span>
          <svg class="vf-glyph vf-app__nav-chevron" aria-hidden="true" …><!-- chevron-right --></svg>
        </button>
        <div class="vf-app__nav-sub" id="sub-clientes" hidden>
          <div class="vf-app__nav-subgroup" role="group" aria-labelledby="sub-clientes-a">
            <span class="vf-app__nav-subtitle" id="sub-clientes-a">Grupo A</span>
            <a class="vf-app__nav-subitem" href="cliente-1.html">Cliente 1</a>
          </div>
          <span class="vf-app__nav-sep"></span>
          <div class="vf-app__nav-subgroup" role="group" aria-labelledby="sub-clientes-b">
            <span class="vf-app__nav-subtitle" id="sub-clientes-b">Grupo B</span>
            <a class="vf-app__nav-subitem is-active" href="cliente-7.html" aria-current="page">Cliente 7</a>
          </div>
        </div>
      </div>
    </div></nav>
    <!-- main como siempre -->
  </div>
  ```
- **Menú desplegable de páginas** (2.3.0, A165): `page_start()` con `pages => [ [ label, url, active ] ]`. Un botón tras el nombre con la página abierta y una flecha; al pulsarlo, la lista de páginas con la actual marcada. Se cierra al elegir, al pulsar fuera o con Escape. Para una aplicación con varias páginas y poco sitio en la cabecera; va con cualquier `nav_style`. En el admin no hace falta (WordPress ya tiene su menú).
- **Pantalla sin menú** (los pasos de un asistente): `page_start()` con `layout => 'focus'`. La misma cabecera, sin menú ni su botón, y el contenido centrado y más estrecho (`--vf-focus-max`). Ejemplo: [`catalogo-foco.html`](catalogo-foco.html).
- **Botones en la cabecera** (2.1.0, para pocas secciones; ver el paso 0 del punto 8): `page_start()` con `nav_style => 'header'`. Las mismas entradas de `nav` (`label`, `url`, `active`, `count`, `disabled`; `separator` no se usa) van como botones en píldora a la derecha: a la izquierda solo quedan el nombre y la versión, y a la derecha, por este orden, las secciones, `header_extra`, el día y noche y el logo; la sección abierta, en violeta (`aria-current`). Sin menú lateral ni botón «Menú». `links` y la firma (`credit` o `credit_html`) van en una línea al pie del contenido. Toda la pantalla mide como un panel (hasta 1200 px). `header_extra` sigue igual, a la derecha. 2.3.0: los botones van en Afacad al tamaño del texto (19 px), sin mayúsculas, la sección abierta en el color principal, y siempre en una línea que se desliza. Por debajo de 782 px bajan a una segunda línea, a todo el ancho, que también se desliza. Por encima, solo bajan a la segunda línea si lo de la derecha (`header_extra`, día y noche, logo) les deja muy poco sitio; el logo y lo de la derecha se quedan siempre arriba. Ejemplo: [`catalogo-cabecera.html`](catalogo-cabecera.html).

## 5. Las piezas

| Pieza | Ayudante | Clase |
|---|---|---|
| Pantalla | `page_start()` / `page_end()`. `layout => 'focus'`: sin menú lateral. `nav_style => 'header'` (2.1.0): las secciones como botones en la cabecera, y los enlaces y la firma al pie. 2.3.0: `nav_style => 'plain'` (menú lateral sin fondo), `pages` (menú desplegable de páginas) e `icon` en cada entrada de `nav` (un icono de `img/icons/` delante del nombre). 2.4.0: `nav_collapse => true` (menú lateral plegable) y `children` en una entrada de `nav` (segundo nivel, con `group => 'Título'` para los grupos). 2.4.2: `nav_nowrap`, `nav_remember`, `header_pills` y, en un grupo, `group_badge`. 2.4.3: `nav_hover`. `credit_html`: la firma con enlaces (manda sobre `credit`). `search => [ name, value, placeholder, label, button, hidden ]` (2.0.1): buscador en la cabecera, con el campo gris del kit | `.vf-app`, `.vf-app--focus`, `.vf-app--header`, `.vf-app--plain`, `.vf-app__pills`, `.vf-app__pill.is-active`, `.vf-app__foot`, `.vf-pages`, `.vf-pages__btn`, `.vf-pages__item.is-active`; 2.4.0: `.vf-app--collapsible`, `.is-nav-collapsed`, `.vf-app__nav-toggle`, `.vf-app__nav-group`, `.vf-app__nav-parent`, `.vf-app__nav-sub`, `.vf-app__nav-subgroup`, `.vf-app__nav-subtitle`, `.vf-app__nav-subitem`; 2.4.2: `.vf-app--nav-nowrap`, 2.4.3: `.vf-app--nav-hover`, `.is-nav-peek`; `.vf-app--nav-nowrap`, `.vf-app__nav-subbadge`, `.vf-app__pillbar`, `data-vf-nav-remember` |
| Panel | `panel_start( $title, [ wide, intro, help, tabs ] )` / `panel_end()`. Con `help`, la explicación va en una «?» junto al título | `.vf-panel`, `.vf-panel--wide` |
| Pestañas de segundo nivel | `tabs( [ [ label, url, active ] ] )`. Con `panel` (el id de un grupo) en vez de `url`, cambian de panel sin recargar; con `disabled`, la pestaña sale apagada. 2.3.0: en Afacad sin mayúsculas, la abierta en el color principal, la del ratón en violeta suave y las demás en gris; siempre en una línea que se desliza (`vf-scroll`); `num` (un número delante) e `icon` en cada pestaña. 2.6.0: `tabs( $items, [ 'variant' => 'line' ] )` las pone como texto con una raya debajo de la elegida, a la izquierda, para que no se confundan con los botones que tengan cerca (`.vf-tabs--line`; viene de la copia de VFWoo). 2.0.1: `tabs( $items, [ 'sticky' => true ] )` o `panel_start( [ 'tabs_sticky' => true ] )` las deja fijas bajo la cabecera (por encima del contenido y por debajo del menú: `--vf-z-tabs`) y, al pulsar una, la pantalla va a su parte; `group_start( [ 'title' => 'Estás en …' ] )` pone esa línea al empezar cada grupo | `.vf-tabs`, `.vf-tabs__list`, `.vf-tabs--sticky`, `.vf-tabs__item.is-active`, `.vf-tabs__num`, `.vf-tabs__now`, `data-vf-tabs`, `.vf-scroll`, `.vf-scroll__track`, `.vf-scroll__arrow` |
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
| Contraseña o clave | `password( [ id, name, value, autocomplete, required, placeholder, hint, error, full, disabled, attrs ] )`. `autocomplete` (2.7.0): `off` (de serie), `current-password` para entrar o `new-password` para crearla o cambiarla; así los gestores de contraseñas la rellenan y la guardan. El ojo es un icono del kit (2.7.0): la web no tiene que cargar los dashicons | `.vf-pass`, `.vf-pass__eye` |
| Texto largo | `textarea()`. Con `code`: letra de ancho fijo y sin partir las líneas | `.vf-textarea`, `.vf-textarea--code` |
| Texto con formato (2.1.0) | `rich_text( [ name, value, label, tools, link_title, placeholder, full, attrs ] )`: se escribe y se ve la negrita, la cursiva, la lista y el enlace como quedarán, sin etiquetas. `tools`: los botones (`cmd` bold, italic, list o link, con su `img` y `label`). Se guarda en un texto largo escondido (lleva `name` y `attrs`) con `strong`, `em`, `ul`/`li`, `a` y saltos de línea; lo pegado se limpia | `.vf-rich`, `.vf-rich__tools`, `.vf-rich__box`, `data-vf-rich` |
| Desplegable | `select()`. Una opción puede llevar sus datos: `valor => [ 'label' => …, 'attrs' => [ … ] ]`. Un grupo de opciones: `clave => [ 'label' => nombre del grupo, 'options' => [ … ] ]` | `.vf-select` |
| Interruptor | `toggle( [ off ] )`: con `off` envía siempre su estado, también apagado o desactivado | `.vf-switch` |
| Campo oculto | `hidden( $name, $value )` | — |
| Texto pequeño bajo un campo | `hint` en el campo, o `hint( $text, [ id, error, hidden, strong, help, attrs ] )` si cambia según lo elegido | `.vf-hint` |
| Buscador con etiquetas | `picker( [ label, chips, placeholder, remove, field, attrs ] )`. La búsqueda la pone cada plugin | `.vf-picker`, `.vf-chip` |
| Grupo (para el script, sin aspecto) | `group_start( [ id, attrs, show_if, hide_if ] )` / `group_end()` | `.vf-group` |
| Plantilla que el script copia | `template_start( $attrs )` / `template_end()` | — |
| Zona del kit dentro de una pantalla que no es suya (la caja de un pedido, la ficha de un producto, un perfil) | `embed_start( [ side, id, attrs, class ] )` / `embed_end()`. `class` (2.6.0): clases propias del plugin, detrás de las del kit. Antes se carga el kit en esa pantalla con `enqueue()`. Va siempre de día (2.6.0: en front, con el modo que diga `VF_Front_Kit::enqueue()`, punto 5 c). `side`: caja estrecha de la columna lateral (todo apilado, botones a todo el ancho). Dentro mandan las piezas del kit aunque la pantalla dé forma a sus propios campos. 2.4.7: dentro de un tema (la parte pública de la web), el foco se ve aunque el tema quite el contorno (también en la ventana y el mensaje rápido) y el texto no toma el grosor ni el espacio entre letras del tema. 2.4.8: los botones del kit que no son `vf-button` (la insignia que abre un detalle, el ojo, el icono, las aspas…) no toman los estilos de botón del tema | `.vf-embed`, `.vf-embed--side` |
| Una pieza como texto, para meterla en otra (una insignia en una celda) | `capture( function () { … } )` | — |
| Casillas y opciones | `checks( [ type ] )` | `.vf-checks`, `.vf-check` |
| Casilla suelta (2.7.0): una sola, para «Recordarme», aceptar la privacidad o un boletín | `checkbox( [ id, name, value, checked, label, required, disabled, hint, error, attrs ] )`. El nombre del campo va tal cual (`checks()` le añade `[]`); `value`, de serie `yes`. `label` admite enlaces y negrita (`a`, `strong`, `b`, `em`; lo demás se quita). `required` pone el asterisco. El error y la ayuda van unidos a la casilla para los lectores de pantalla. Se pulsa toda la línea, de 44 px de alto como mínimo (`--vf-tap`). No lleva `row_start()` ni `stack_start()`: su nombre es su texto | `.vf-check-one`, `.vf-check`, `.vf-check__text` |
| Opciones grandes con explicación | `options()` | `.vf-options`, `.vf-option` |
| Deslizador | `slider()` | `.vf-slider` |
| Botón | `button( $label, [ variant, small, type, url, disabled, attrs, icon ] )`. `variant => 'outline'` (2.3.0): contorno, el contrario del principal. Dos botones juntos nunca iguales. `icon` (2.3.0): un icono de `img/icons/` delante del texto | `.vf-button`, `--primary`, `--outline`, `--danger`, `--small` |
| Botón que hace un envío normal (POST) sin ser un formulario: en una celda o dentro de otro formulario | `post_button( $label, [ url, fields, nonce, form, confirm, confirm_ok, confirm_title, confirm_danger, variant, small, disabled, attrs ] )`. El nonce va en `_wpnonce`. Con `form => true` escribe un formulario de verdad (vale sin JavaScript, pero no dentro de otro formulario) | `data-vf-post`, `data-vf-fields`, `.vf-inline-form` |
| Confirmación con su propio texto en el botón de aceptar | `confirm_attrs( [ confirm, confirm_title, confirm_ok, confirm_danger ] )`: los atributos, para `attrs` de `button()` | `data-vf-confirm`, `-title`, `-ok`, `-danger` |
| Fila de botones | `actions_start( $end, [ show_if, hide_if ] )` / `actions_end()` | `.vf-actions` |
| Insignia de estado | `badge( $label, $variant, [ title, hidden, toggle, attrs ] )`. Con `toggle` es un botón que abre y cierra el detalle de su fila (o la pieza con ese id). 2.3.0: en negrita (17 px desde la 2.6.0), con fondo suave y texto oscuro; `attention`: lo que pide atención ahora (naranja) | `.vf-badge`, `--primary`, `--success`, `--warning`, `--danger`, `--soft`, `--attention`, `--button` |
| Icono de línea (2.3.0, A164) | `glyph( $name, [ label, class ] )`: un SVG de la carpeta de iconos del proyecto (`icons_dir( $carpeta )`, 2.4.1, se mira primero) o de [`img/icons/`](img/icons/README.txt) (Lucide, trazo de 1 px). **Los iconos son de cada proyecto:** un icono nuevo se copia en la carpeta del proyecto, no en el kit, y el kit no cambia de versión por eso, dentro del HTML para que tome el color del texto. Siempre con su texto al lado; solo, con `label`. Sin PHP: se copia el contenido del archivo en `<svg class="vf-glyph" aria-hidden="true" …>` | `.vf-glyph` |
| Icono de acción (redondo) | `icon( [ img, label, url, new_tab, line, small, disabled, attrs ] )`. Con `url` es un enlace; sin ella, un botón. `line`: icono de línea negra, que de noche se pone claro | `.vf-icon`, `--line`, `--small` |
| Miniatura que se pulsa (un QR, una vista previa) | `thumb( [ img, url, label, new_tab, attrs ] )`. `img` admite una dirección o una imagen incrustada («data:image/…»). En una fila de botones se queda a la izquierda | `.vf-thumb` |
| Aviso | `note( $html, $variant, [ id, hidden, attrs ] )` | `.vf-note`, `--success`, `--warning`, `--danger` |
| Párrafo de texto | `text( $html )` | `.vf-text` |
| Texto con formato que escribe el usuario (negrita, cursiva, enlaces, listas, párrafos) | `prose( $html )` | `.vf-prose` |
| Lista de puntos | `bullets( $items, [ id, hidden, attrs ] )` | `.vf-list` |
| Tabla | `table_start( $columns, [ id, attrs ] )` / `table_row( $columns, $cells, [ total, cont, same, detail, allowed, attrs ] )` / `table_end()`. Una columna con `sort => [ url, dir ]` lleva la cabecera para ordenar. `total`: la fila de los totales (en negrita; en el móvil su primera celda con texto es el título de la ficha y las vacías no salen); `cont`: la fila sigue a la anterior (sin línea encima); `same`: columnas que repiten el dato de la anterior (solo se ven en el móvil); `detail`: texto en una fila oculta que abre la insignia con `toggle` (respeta los saltos de línea); 2.1.0: o una función que escribe piezas del kit (`subcard()`, `facts()`, botones), como el detalle de una tarjeta; `wide` (2.2.0): una segunda fila a todo el ancho, debajo y del mismo grupo (texto o función con controles, como una celda; por ejemplo, una caja grande para la descripción). Con `groups` en `table_start()` (o `group` en la fila, para la fila de una plantilla), cada fila va con su fila ancha en su propio grupo (`<tbody>`), que lleva la clase y los atributos de la fila: el script la copia o la quita entera, y en el móvil es una sola ficha | `.vf-table`, `.vf-table__sort`, `.vf-table__total`, `.vf-table__cont`, `.vf-table__same`, `.vf-table__detail`, `.vf-table__pieces`, `.vf-table__wide`, `.vf-table__group` |
| Tabla con selección, orden común y controles | `table_start( $columns, [ select, select_label, select_all_label, sort, id, class, attrs ] )`. `select`: nombre del campo de las casillas (llega como `nombre[]`); cada fila da su valor con `select` en `table_row()`. `sort => [ by, order, url ]` (la dirección con `%1$s` para la clave y `%2$s` para el orden) y, en cada columna, `sort => true` o `sort => 'otra_clave'`. Una celda puede ser una función que escribe controles del kit (`select()`, `post_button()`…). `table_row()` admite además `class` | `.vf-table__select`, `.vf-table__ctrl`, `data-vf-select`, `data-vf-select-all` |
| Acción en lote (va con la tabla o la rejilla de tarjetas con selección, dentro del formulario del plugin) | `bulk_actions( [ options, name, label, button, select_all, confirm, id, form ] )`. `form` (2.1.0): el id del formulario del plugin, si la acción va fuera de él (en `listbar_start()`) | `.vf-bulk` |
| Fila de mandos de una lista (2.1.0): dos zonas en una línea, a la izquierda y a la derecha; por debajo de 782 px, una debajo de otra | `listbar_start()` / `listbar_side()` / `listbar_end()`. Ejemplo: la acción en lote a la izquierda y la barra de filtros a la derecha | `.vf-listbar`, `.vf-listbar__side` |
| Rejilla de tarjetas (2.1.0): una lista que se ve como tarjetas, tantas por línea como quepan (`--vf-cards-min`). Cada tarjeta, del color contrario a su bloque y sin borde | `cards_start( [ select, select_label, id, class, attrs ] )` / `cards_item( [ select, select_label, badges, title, subtitle, amount, facts, actions, detail, detail_label, id, class, attrs ] )` / `cards_end()`. `select`: como en la tabla (casilla `data-vf-select`, llega como `nombre[]`); la rejilla va dentro del formulario del plugin y la casilla «todas» la pone `bulk_actions( [ select_all ] )`. `badges`: como en `fold_start()`. `facts`: los datos, como en `facts()`. `actions`: una función que escribe botones del kit (a la derecha; 2.4.9: si lleva un campo, como la clave de `password()`, van en su propia línea, a todo el ancho). `detail`: una función (o un texto) con lo que se abre con la insignia `detail_label` | `.vf-cards`, `.vf-cards__item`, `.vf-cards__head`, `.vf-cards__title`, `.vf-cards__amount`, `.vf-cards__actions`, `.vf-cards__detail` |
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

## 5 b. La capa aplicación (2.3.0)

`css/app.css`, después de `admin-kit.css`, solo en la web y las aplicaciones fuera de WordPress (A112). Los plugins no la cargan: su admin no cambia. Trae las celdas de tabla al tamaño del texto (19 px) y las piezas de abajo. Todavía no tienen ayudante de PHP: el marcado es el de la tabla y el de [`catalogo-app.html`](catalogo-app.html). Solo variables `--vf-*`; de día y de noche sin hacer nada.

| Pieza | Marcado |
|---|---|
| Línea de detalle para frases, bajo el título de un plegable (19 px, gris) | `span.vf-fold__info.vf-fold__info--text` |
| Pasos con número | `ol.vf-steps > li.vf-steps__item` (el primero puede llevar `--first`) `> span.vf-steps__n + div > b.vf-steps__title + span.vf-steps__text` |
| Línea de etapas | `ol.vf-stages > li.vf-stages__stop` (la actual, `.is-current` y `aria-current="step"`) `> span.vf-stages__dot + b` |
| Flujo con flechas | `div.vf-flow > span.vf-flow__box` (la última, `--last`) `+ span.vf-flow__arrow[aria-hidden]` («→») |
| Zonas sí / idea / no | `div.vf-zones > div.vf-zone.vf-zone--yes \| --idea \| --no > b + texto`. Usa `--vf-danger-soft` |
| Comparativa en columnas | `div.vf-compare` (`--3` para tres opciones) `>` una celda vacía, `div.vf-compare__h` por opción y, por fila, `div.vf-compare__l` y sus celdas |
| Fila con título y botones (o con una insignia) | `div.vf-line > b.vf-line__title + span.vf-line__actions` (o `+ span.vf-badge`). En el móvil los botones bajan. Los dos botones, distintos |
| Texto para copiar | `div.vf-copy > b.vf-copy__text + button.vf-button.vf-button--primary[data-vf-copy]` |
| Frase destacada | `div.vf-note.vf-note--quote` |
| Aviso con etiqueta | `div.vf-note.vf-note--tagged > span.vf-note__tag + texto` |
| Selector de dos o tres opciones | `div.vf-segment[role=radiogroup] > label.vf-segment__opt > input[type=radio] + span`. Sin script |
| Lista de tareas (A162, «Suave 1») | `label.vf-todo > input[type=checkbox] + span.vf-todo__text` (+ una insignia). Marcada: casilla lila claro sin icono y texto tachado suave. El guardado lo pone cada aplicación. Las casillas del admin (`vf-check`) no cambian |
| Tablero | `div.vf-board > div.vf-board__col > b.vf-board__title + div.vf-board__card…` |

El menú lateral sin fondo y el menú desplegable de páginas son opciones de `page_start()` (punto 4) y viven en `admin-kit.css`: valen también fuera de la capa aplicación.

## 5 c. La parte front (2.6.0)

La cuenta del cliente y las piezas públicas de una web o de un plugin. Es un **extra**: va en todas las copias (carpeta `front/`), pero solo la carga quien la pide. El admin de los plugins no la carga y no cambia. Cómo se ve: [`catalogo-front.html`](catalogo-front.html).

- **Qué se carga, y en qué orden:** `css/admin-kit.css`, `css/app.css` y `front/css/front.css` (de `app.css` salen el texto para copiar, la fila con botones, los pasos con número y las tablas al tamaño del texto); `js/admin-kit.js` en la cabecera y `front/js/front.js` al final.
- **Con PHP:** `VF_Admin_Kit::front();` trae `VF_Front_Kit` de **la copia que gana** (backend y front, siempre de la misma versión; devuelve `false` si esa copia no trae `front/`). Después, en la página, `VF_Front_Kit::enqueue( [ 'theme' => 'light' | 'dark', 'switch' => bool ] )`. Identificadores: `vf-admin-kit` (el de siempre), `vf-kit-app` y `vf-kit-front`. Antes hay que haber llamado a `setup()` (o tener la copia dentro de `plugins/`): de ahí sale la dirección de los archivos (`VF_Admin_Kit::base_url()`).
- **Sin PHP** (una web, una aplicación): las tres hojas y los dos scripts. Con capas: `@import url("kit/front/css/front.css") layer(kit);` después de las otras dos. Si la web pone `.vf-kit` en el `body`, el escudo y el peso fijo no actúan y el CSS de alrededor es cosa suya ([Fuera del admin](#fuera-del-admin-el-kit-gana-al-tema-250), 2.6.0-rc.2).
- **Modo día y noche.** Lo dice quien carga: `theme` fija el modo de la página. Con `switch => true` el cliente lo cambia con el botón de día y noche (el del kit, `.vf-app__theme`; en el menú de la cuenta sale con `theme` en `acct_nav()`) y el navegador lo recuerda en `vfKitFrontTheme`, aparte del admin (`vfKitTheme`). Sin `theme`, `enqueue()` no fija ningún modo y las zonas del kit siguen de día, como hasta la 2.5.0. Sin PHP es `window.vfKitFront = { theme, switch, key }` antes de `admin-kit.js`. **Si el modo lo lleva la web** con su propio botón (en Mi portal, el modo «sitio»: el plugin no pone modo ni botón), quien monta la web tiene que definir `window.vfKitFront` antes de `admin-kit.js`, con su `theme` y, si guarda la elección, su `key`: el script del kit escribe siempre `data-vf-theme` al cargar, y si la web solo pone `data-vf-theme="dark"` en `<html>`, se lo cambia a claro. El atributo va en `<html>`, pero los colores solo existen dentro de `.vf-kit` y `.vf-vars`: se oscurecen la caja de la cuenta, las zonas del kit, la ventana y el mensaje, no la página.
- **`.vf-vars`** (clase de `admin-kit.css`): da las variables del kit, de día y de noche, **sin escudo ni estilos**. Es para vestir con ellas HTML que no es del kit (el de WooCommerce): la caja de la cuenta la lleva de serie. Una marca escribe sus colores en `.vf-kit, .vf-vars` (punto 9): una zona `.vf-kit` de dentro vuelve a declarar todas las variables.
- **Mismas reglas que el resto del kit** (punto 3): cada selector con su gemelo, solo variables, sin ids, `!important`, `@layer` ni `rem`. Lo vigila `comprobar-reglas.mjs`; el banco de temas mide la caja de la cuenta con Hello, Twenty Twenty-Five y el tema hostil (temas `…-front`).

| Pieza | Ayudante de `VF_Front_Kit` | Clases |
|---|---|---|
| Caja de la cuenta: el menú a un lado y el contenido al otro cuando la caja mide por dentro 960 px o más; por debajo, el menú es un desplegable («Tu cuenta»). 2.6.0: manda el ancho de la caja, no el de la ventana (antes, la ventana desde 1100 px) | `acct_start( [ kit, class, attrs ] )` / `acct_end()`. De serie lleva `vf-vars` (dentro cabe HTML de fuera y cada bloque de piezas es su zona, `embed_start()`); con `kit => true` la caja entera es una zona del kit. Pinta su fondo (`--vf-acct-bg`; sin él, `--vf-bg`). Es un contenedor (`@container vf-acct`) y mide el 100 % de donde está: no toma su ancho de lo que lleva dentro. El menú va siempre dentro de la caja | `.vf-acct` |
| Menú de la cuenta: la marca con el nombre y el correo (si son largos parten la línea y se leen enteros, 2.6.0), grupos con título y enlaces con icono; la pestaña abierta, en lila | `acct_nav( [ label, toggle, brand => [ name, mail, mark \| icon ], groups => [ [ label, class, items => [ [ label, url, icon, current, class, attrs ] ] ] ], theme, class, attrs ] )`. `theme` (un texto) pone el botón de día y noche | `.vf-acct__nav[data-vf-acct]`, `__box`, `__toggle`, `__in`, `__brand`, `__mark`, `__who`, `__name`, `__mail`, `__group`, `__label`, `__list`, `__link`, `__theme` |
| Columna del contenido | `acct_main_start( [ class, attrs ] )` / `acct_main_end()` | `.vf-acct__main` |
| Cabecera de una pantalla: migas, título y su frase; con `row`, algo a la derecha (un botón) | `acct_head( [ crumbs, crumbs_label, title, strong, tag, lead, row, side, id, class ] )`. El título es `h2` de serie (el `h1` suele ponerlo el tema); `strong`, lo que va en negrita detrás («Hola, » + el nombre). En una caja `vf-vars` abre su propia zona | `.vf-acct__head`, `--row`, `.vf-acct__title`, `__strong`, `__lead` |
| Título de un apartado | `subtitle( $text, [ tag, id ] )` | `.vf-acct__subtitle` |
| Migas | `crumbs( $items, $label )`: `label`, `url`; la última, sin enlace | `.vf-crumbs` |
| Tarjeta blanca neutra; dentro, los campos van en gris | `tile_start( [ title, tag, badge, large, id, class, attrs ] )` / `tile_text( $html )` / `tile_end()` | `.vf-tile`, `--lg`, `__head`, `__title`, `__text` |
| Lista de enlaces: filas con icono y, a la derecha, un dato o una insignia | `links( [ [ label, url, icon, count, badge, attrs ] ] )` | `.vf-links`, `__count` |
| Enlace de texto, o botón con aspecto de enlace («Cambiar») | `link( $label, [ url, modal, icon, attrs ] )`. Sin `url` es un botón; `modal` abre la pieza con ese id en la ventana | `.vf-link` |
| Aviso con su botón a la derecha (en el móvil, debajo). Varios seguidos se separan solos | `note_action( $html, $variant, [ button => [ label, url, primary, attrs ], id, attrs ] )` | `.vf-note.vf-note--action > p + a.vf-button.vf-button--small` |
| Pasos que se pliegan (la ficha de un emisor): los hechos, plegados y con marca; el de ahora, abierto y en lila; el que falta, en gris | `stepper_start( [ label, attrs ] )` / `step_start( [ state, num, title, badge, open, name, done_label, id ] )` / `step_end()` / `stepper_end()`. Con el mismo `name`, al abrir un paso se cierra el otro | `.vf-stepper`, `__step` (`is-done`, `is-now`, `is-todo`), `__box`, `__head`, `__title`, `__check`, `__body` |
| Ventana sin escribir script | `modal_start( $id, [ title, wide ] )` / `modal_end()`: el contenido no se ve en la página; lo abre cualquier botón o enlace con `data-vf-modal="id"`. Dentro, `data-vf-modal-close` la cierra | `template[data-vf-modal-title][data-vf-modal-wide]` |
| Retoques de piezas que ya existen | Sin ayudante: las tarjetas (`vf-cards`) de una fila, igual de altas, con el texto para copiar y los botones abajo; y el campo de archivo, `input.vf-input[type="file"]`, con el botón de elegir como los del kit (solo el aspecto) | — |

- **Variables de front** (en `.vf-kit`, `.vf-vars` y `body.vf-kit-page`): `--vf-size-title` (el título de la pantalla, de 34 a 52 px según el ancho), `--vf-size-lead` (su frase), `--vf-tap` (44 px: alto mínimo de lo que se pulsa con el dedo; 2.7.0: está en `admin-kit.css`, también vale en el admin), `--vf-measure` (760 px: ancho máximo de un título con su frase), `--vf-acct-top` (0: alto de lo que la web deja fijo arriba), `--vf-acct-nav-w` (280 px: ancho del menú) y `--vf-acct-pad` (el relleno de la caja). `--vf-hover-bg` y `--vf-hover-ink` (fondo y texto de una fila con el ratón) no tienen valor de serie: salen de `--vf-accent-soft` y `--vf-text`; una web puede fijarlos. Igual `--vf-acct-bg` y `--vf-acct-radius` (2.6.0: el fondo y el radio de la caja de la cuenta): sin valor de serie, salen de `--vf-bg` y `--vf-radius-lg`.
- **Una zona del kit dentro del contenido** (la de otro plugin, con `embed_start()`) sigue el color del bloque en el que está: sobre el gris de la caja, sus tarjetas y campos van en blanco.
- **De noche**, la marca y la pestaña abierta del menú y el paso de ahora conservan su color de día (punto 10).
- **Se queda en cada web:** su rejilla general, las bandas y tonos, los precios y la compra, la cabecera y el pie, y el movimiento. La piel de las pantallas de WooCommerce (tablas de pedidos, direcciones, formularios) la pone el plugin que las viste, con las variables de `.vf-vars`; es candidata ([`candidatas.md`](candidatas.md)).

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
| `vfKit.rich.set( campo, valor )` | Cambia el valor de un texto con formato desde otro script y vuelve a pintar su caja (también vale lanzar `change` sobre el campo escondido) |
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

La ayuda «?», el plegable, el ojo de la contraseña y el deslizador funcionan solos. También (2.3.0) la línea que se desliza (`.vf-tabs`, `.vf-app__pills` y cualquier `.vf-scroll`: flechas, rueda y la abierta a la vista; `vfKit.mount()` la prepara en lo pintado después) y el menú desplegable de páginas (`.vf-pages`). También (2.4.0) el menú lateral plegable (el botón `.vf-app__nav-toggle` pone y quita `is-nav-collapsed`) y el segundo nivel del menú (`.vf-app__nav-parent` abre y cierra sus hijos; se abre solo si contiene `.is-active`).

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
1. Traer la copia con `herramientas/llevar.sh <plugin>/22mw-admin-kit --nuevo` (apartado «Dónde vive el kit y cómo se usa»). Lleva la carpeta sin `example/` ni los `catalogo*.html`, y con `KIT-VERSION`. Para poner al día una copia que ya existe, lo mismo sin `--nuevo`: sustituye la carpeta entera y dice de qué versión a qué versión pasa. Después, `herramientas/copias.sh <carpeta del proyecto>` tiene que decir «igual a» su marca.
2. Cargar [`admin-kit.php`](admin-kit.php) y registrar las pantallas:

```php
require_once __DIR__ . '/22mw-admin-kit/admin-kit.php';
VF_Admin_Kit::setup( array(
	'base_url' => plugins_url( '22mw-admin-kit/', __FILE__ ),
	'pages'    => array( 'mi-plugin' ),                 // valores de ?page=
	'labels'   => array( 'menu' => __( 'Menu', 'mi-plugin' ), 'close' => __( 'Close', 'mi-plugin' ) ),
) );
```

3. Los textos del kit (`labels`): `menu`, `help`, `close`, `ok`, `cancel`, `copied`, `show`, `hide`, `remove`, `error`, `theme`, `select_all`, `select`, `bulk`, `apply`, `loading`, `details` (2.1.0: la insignia que abre el detalle de una tarjeta, si no se da `detail_label`), `previous` y `next` (2.3.0: las flechas de una línea que se desliza). Fuera de WordPress, los mismos en `window.vfKitLabels`. El kit no traduce: los pasa el plugin.
4. Escribir cada pantalla entre `page_start()` y `page_end()`, como en [`example-page.php`](example/example-page.php).
5. Para usar piezas fuera de una pantalla propia (la ficha de un pedido): llamar a `VF_Admin_Kit::enqueue()` y envolver el HTML en un elemento con la clase `vf-kit`.
6. **El logo de 22MW va de serie** (2.1.0): si `page_start()` no recibe `logo_url`, la cabecera lleva el logo redondo de 22MW ([`img/logo-22mw.svg`](img/logo-22mw.svg) y, de noche, [`img/logo-22mw-night.svg`](img/logo-22mw-night.svg)), con enlace a https://22mw.online/ en una pestaña nueva. No hace falta copiar ni pasar nada: va en la carpeta `img/` del kit. Para otro logo, el punto 9.
7. **Si el plugin o la web tiene parte pública** (la cuenta del cliente, páginas de venta), además de lo anterior (2.6.0, [punto 5 c](#5-c-la-parte-front-260)). La carpeta `front/` ya viene en la copia; no se trae nada más.
   - En un plugin: `VF_Admin_Kit::front();` y, en la página pública, `VF_Front_Kit::enqueue( [ 'theme' => 'light', 'switch' => true ] )`. Carga las tres hojas y los dos scripts en su orden. El HTML sale de los ayudantes de `VF_Front_Kit`: la caja de la cuenta (`acct_start()`) ya es una zona del kit; una pieza suelta va dentro de un elemento con la clase `vf-kit`.
   - En una web sin PHP: `css/admin-kit.css`, `css/app.css` y `front/css/front.css`, en ese orden; `window.vfKitFront = { theme, switch, key }` y `js/admin-kit.js` en la cabecera, y `front/js/front.js` al final.
   - El admin del plugin no carga la parte front y no cambia.

**Varias copias del kit en la misma web: gana la de versión más alta** y las pantallas de todos los plugins se suman. Cargar [`admin-kit.php`](admin-kit.php) solo apunta la copia; la clase se declara la primera vez que se usa. Por eso cada plugin carga el archivo pronto (al cargarse el plugin) y usa la clase después (`admin_init`, `admin_menu`…). Una copia anterior a la 2.0.0 no sabe esperar: si se carga antes que las demás, se queda ella. Los estilos y el script son los de la copia que gana.

## 9. Otra marca: colores, nombre, versión y logo

- **Colores, letras y medidas:** repetir en el CSS del plugin, después del kit, el bloque de variables con solo las que cambian. No se toca [`admin-kit.css`](css/admin-kit.css).
- **Cada color de día, con su copia** (2.6.0). De noche, los bloques de color leen las copias `--vf-day-*` (18: `bg`, `surface`, `text`, `text-muted`, `primary`, `primary-soft`, `accent`, `accent-soft`, `on-accent` (2.6.0: el texto sobre el violeta), `danger`, `danger-soft`, `warning`, `warning-soft`, `success`, `success-soft`, `shadow`, `shadow-sm` y `select-arrow`). Una marca que cambia un color de día escribe también su copia: `--vf-accent-soft: X; --vf-day-accent-soft: X;`. Sin la copia, de noche ese bloque sale con el color del kit. Una marca con su propio violeta y su propio texto encima escribe los dos: `--vf-day-accent` y `--vf-day-on-accent`.
- **En front** (punto 5 c), los colores de la marca se escriben en `.vf-kit, .vf-vars`.
- **Nombre, versión y logo:** se pasan en `page_start()`.
- **Logo** (2.1.0): de serie, el de 22MW, redondo, del tamaño del botón de día y noche (`--vf-logo-round`), con el texto alternativo «22MW» y enlace a https://22mw.online/ en una pestaña nueva. Otro logo: `logo_url` (y `logo_dark_url` para la noche, `logo_alt` para el texto alternativo); entonces manda el del plugin, a 34 px de alto, sin enlace. `logo_link` cambia el enlace (`''` lo quita; con un logo propio, se lo pone). `logo_url => false`: sin logo. Los SVG del logo se cargan siempre como imagen (`<img>`), nunca dentro del HTML: llevan estilos propios que chocarían con los de otros logos. Por debajo de 782 px no sale ningún logo.

## 10. Modo día y modo noche

- El botón redondo de la cabecera cambia entre día y noche. La elección se recuerda en ese navegador.
- Son las mismas variables con otros valores: el bloque «Modo noche» de [`admin-kit.css`](css/admin-kit.css). Una pieza nueva no necesita nada especial si solo usa variables.
- **Los bloques de color conservan de noche su color de día, con el texto oscuro** (2.6.0): los avisos (`vf-note`: normal, `--success`, `--warning` y `--tagged`), la opción elegida (`vf-option`), la entrada abierta del menú lateral y de su segundo nivel, el primer paso (`vf-steps__item--first`), las zonas sí, idea y no, los avisos de WordPress y de otros plugins de una pantalla del kit (2.6.0) y, en front, la marca y la pestaña abierta del menú de la cuenta y el paso de ahora. El aviso rojo (`vf-note--danger`) va en su rojo de día con el texto blanco. Es **una sola regla con una sola lista** («Bloques de color, también de noche», al final de la parte 2 de `admin-kit.css`), que vuelve a poner dentro de cada bloque los colores de día (`--vf-day-*`): una pieza nueva que sea un bloque de color se añade a esa lista, no se le escribe una regla de noche. Siguen oscuros, como antes: la cabecera de las tablas, las insignias, los campos, el interruptor, las casillas, la frase destacada, los mensajes, el progreso y el lila del ratón.
- El violeta (`--vf-accent`) es el mismo de día y de noche desde la 2.6.0 (`#7f8bec`).
- **En front** (2.6.0, punto 5 c) no manda el botón del admin: el modo lo dice quien carga el kit (`window.vfKitFront`), con su propia clave en el navegador. Sin él, una zona del kit fuera de sus pantallas sigue siempre de día.
- Parejas que se respetan siempre: sobre `primary`, `danger` y `success` se escribe con `surface`; sobre `accent` (el violeta), con `--vf-on-accent` (2.3.0: nunca blanco; 2.4.0: salvo el título de la píldora de la cabecera, que va en `--vf-surface`); sobre `bg`, `surface` y los colores suaves (`accent-soft`, `success-soft`, `warning-soft`, `danger-soft`, `primary-soft`), con `text`; sobre el naranja de aviso, con `--vf-on-warning`.
- Con qué modo se abre la primera vez: `theme` en `setup()`: `'light'` (de serie), `'dark'` o `'auto'` (el del sistema).
- Logo de noche: el de 22MW ya trae el suyo. Con un logo propio, `logo_dark_url` en `page_start()`; sin él se usa el mismo logo.
- Quitar el botón: `theme_switch => false`.
- Los PDF y los correos son siempre de día.
- Desde JavaScript: `vfKit.theme.get()`, `.set()` y `.toggle()`.

## 11. Añadir una pieza nueva

1. Comprobar en el [catálogo](catalogo.html) que no existe ya y que no sirve una variante.
2. Añadir sus estilos a la parte 3 de [`admin-kit.css`](css/admin-kit.css), solo con variables. Una pieza solo para la web y las aplicaciones, a [`app.css`](css/app.css); una pieza pública o de la cuenta del cliente, a [`front.css`](front/css/front.css) (con su ayudante en [`front-kit.php`](front/front-kit.php) y su ejemplo en [`example-front.php`](example/example-front.php)). Si es un bloque de color, a la lista de noche (punto 10). Cada selector, dos veces en la misma regla: tal cual y con su gemelo `body:not(.wp-admin):not(#vf-k1):not(#vf-k2):where(:not(.vf-kit)) …` ([Fuera del admin](#fuera-del-admin-el-kit-gana-al-tema-250)).
3. Añadir su ayudante a [`admin-kit.php`](admin-kit.php), con todo escapado.
4. Añadirla a [`example-page.php`](example/example-page.php) y volver a generar el catálogo: `php 22mw-admin-kit/example/build-catalog.php`.
5. Apuntarla en la tabla del punto 5 y subir la versión del kit: `VF_Admin_Kit::VERSION`, `$GLOBALS['vf_admin_kit_copies']` y la cabecera de [`admin-kit.php`](admin-kit.php) (también la línea «gana la de versión más alta»), la primera línea de [`admin-kit.css`](css/admin-kit.css), de [`app.css`](css/app.css), de [`admin-kit.js`](js/admin-kit.js) y de los tres archivos de `front/`, la línea de vigencia de esta guía y una entrada nueva en [`CHANGELOG.md`](CHANGELOG.md). Después, volver a generar el catálogo (paso 4): el `<title>` lleva la versión.
6. **Antes de cada versión, el banco de temas** ([`herramientas/banco-temas/`](herramientas/banco-temas/README.md)): `node herramientas/banco-temas/comprobar-reglas.mjs` sin avisos, y `node herramientas/banco-temas/comparar.mjs --contra herramientas/banco-temas/resultados/referencia-<versión anterior>.json.gz` sin diferencias en la zona, la ventana y el mensaje con ningún tema (salvo los límites conocidos), y con el admin y el catálogo sin tema iguales que la versión anterior (o con los cambios que la versión quiere). 2.6.0: los temas `hello-front`, `tt5-front` y `hostil-front` miden igual la caja de la cuenta de la parte front, y `raiz` y `raiz-front` (2.6.0-rc.2), el `body` como raíz `.vf-kit`: contra la base solo pueden quedar el foco de fuera del admin y lo que la prueba cambia en las cajas (lista en el [README del banco](herramientas/banco-temas/README.md)). Después se guarda la referencia nueva con `--guardar`.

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
