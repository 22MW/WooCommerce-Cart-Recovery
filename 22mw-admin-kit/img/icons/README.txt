Iconos del 22MW Design Kit (2.4.2)

Copiados de Lucide (https://lucide.dev), paquete lucide-static 1.94.0. Licencia ISC (y MIT para los que vienen de
Feather): LICENSE-lucide.txt, al lado. Se pueden copiar y usar conservando ese aviso.

Cambio al copiarlos: trazo de 1 px (stroke-width="1"; Lucide trae 2), sin las clases ni el ancho y alto de Lucide.
El color es el del texto (stroke="currentColor").

Se pintan dentro del HTML, nunca como <img>: con VF_Admin_Kit::glyph( 'house' ) en PHP o, sin PHP, copiando el
contenido del archivo dentro de <svg class="vf-glyph" ...>. Ver el README del kit, punto 5.

Los iconos de las pantallas son de cada proyecto (2.4.1): un icono que pide una pantalla se copia, con trazo 1 y su
licencia, en la carpeta de iconos del proyecto, que el proyecto apunta con VF_Admin_Kit::icons_dir( $carpeta ). Aquí
no se añaden, y el kit no cambia de versión por eso (excepción de la 2.4.2: `calendar`, pedido para el menú de la web, que sí va en el kit; 2.7.0: `eye`, el ojo de la contraseña, que es de una pieza del kit): la versión solo sube cuando cambia algo del kit.

house clock users wallet lightbulb circle-check settings file-text list panel-left-close panel-left-open menu
calendar chevron-down chevron-left chevron-right plus pencil trash-2 copy download upload external-link search refresh-cw
x check sun moon info triangle-alert circle-x eye
