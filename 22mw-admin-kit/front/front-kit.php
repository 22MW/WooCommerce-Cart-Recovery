<?php
/**
 * 22MW Design Kit 2.7.0 — parte front: ayudantes para la cuenta del cliente y las piezas públicas.
 *
 * Guía: ../README.md (punto 5 c). Catálogo: ../catalogo-front.html.
 *
 * Es un extra del kit: solo lo carga quien lo pide. Este archivo no se carga con require: lo trae
 * VF_Admin_Kit::front(), que usa el de la copia del kit que ha ganado (backend y front, siempre de la misma versión).
 *
 *     VF_Admin_Kit::front();
 *     add_action( 'wp_enqueue_scripts', function () {
 *         VF_Front_Kit::enqueue( array( 'theme' => 'light', 'switch' => false ) );
 *     } );
 *
 * Como en VF_Admin_Kit: el kit no traduce nada (los textos los pasa quien llama, ya traducidos) y todos los métodos
 * escriben HTML ya escapado.
 *
 * @package VF_Admin_Kit
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'VF_Front_Kit', false ) && class_exists( 'VF_Admin_Kit' ) ) :

	/**
	 * La parte front del kit.
	 */
	final class VF_Front_Kit { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Nombre del kit compartido entre plugins (22MW): no cambia nunca entre versiones.

		const HANDLE     = 'vf-kit-front';
		const HANDLE_APP = 'vf-kit-app';
		const THEME_KEY  = 'vfKitFrontTheme'; // Donde el navegador recuerda el modo: distinta de la del admin (vfKitTheme).

		/**
		 * ¿La caja de la cuenta abierta lleva solo las variables (vf-vars), sin el escudo del kit?
		 *
		 * @var bool
		 */
		private static $vars_box = false;

		/*
		 * ------------------------------------------------------------------
		 * Arranque
		 * ------------------------------------------------------------------
		 */

		/**
		 * Carga el kit con su parte front en la página actual: las tres hojas (admin-kit.css, app.css y front.css, en
		 * ese orden) y los dos scripts (admin-kit.js, en la cabecera, y front.js, al final).
		 * Identificadores: vf-admin-kit (el de siempre), vf-kit-app y vf-kit-front.
		 *
		 * @param array $args theme ('light' | 'dark': el modo de la página; sin él, no se fija ninguno y las zonas del kit
		 *                    siguen de día, como hasta la 2.5.0, salvo que la web defina window.vfKitFront por su cuenta),
		 *                    switch (true: el cliente puede cambiarlo con el botón de día y noche, y el navegador lo
		 *                    recuerda en vfKitFrontTheme).
		 */
		public static function enqueue( array $args = array() ): void {
			$base = VF_Admin_Kit::base_url();
			VF_Admin_Kit::enqueue();
			wp_enqueue_style( self::HANDLE_APP, $base . 'css/app.css', array( VF_Admin_Kit::HANDLE ), VF_Admin_Kit::VERSION );
			wp_enqueue_style( self::HANDLE, $base . 'front/css/front.css', array( self::HANDLE_APP ), VF_Admin_Kit::VERSION );
			wp_enqueue_script( self::HANDLE, $base . 'front/js/front.js', array( VF_Admin_Kit::HANDLE ), VF_Admin_Kit::VERSION, true );
			if ( isset( $args['theme'] ) && in_array( $args['theme'], array( 'light', 'dark' ), true ) ) {
				$front = array(
					'theme'  => $args['theme'],
					'switch' => ! empty( $args['switch'] ),
					'key'    => self::THEME_KEY,
				);
				wp_add_inline_script( VF_Admin_Kit::HANDLE, 'window.vfKitFront = ' . wp_json_encode( $front ) . ';', 'before' );
			}
		}

		/*
		 * ------------------------------------------------------------------
		 * Caja de la cuenta
		 * ------------------------------------------------------------------
		 */

		/**
		 * Abre la caja de la cuenta: el menú a un lado y el contenido al otro (desde 1100 px).
		 *
		 * @param array $args kit (true: la caja entera es una zona del kit, con su escudo; sin él lleva solo las variables,
		 *                    vf-vars, para que dentro quepa HTML que no es del kit, como el de WooCommerce), class, attrs.
		 */
		public static function acct_start( array $args = array() ): void {
			self::$vars_box = empty( $args['kit'] );
			echo '<div class="' . esc_attr( trim( ( self::$vars_box ? 'vf-vars' : 'vf-kit' ) . ' vf-acct ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
		}

		/**
		 * Cierra la caja de la cuenta.
		 */
		public static function acct_end(): void {
			self::$vars_box = false;
			echo '</div>';
		}

		/**
		 * El menú de la cuenta: la marca con el nombre del cliente, y los grupos de enlaces con su icono. Por debajo de
		 * 1100 px es un desplegable.
		 *
		 * @param array $args {
		 *     @type string  $label  Nombre del menú para los lectores de pantalla.
		 *     @type string  $toggle Texto del desplegable en pantallas estrechas («Tu cuenta»).
		 *     @type array   $brand  name, mail, mark (dirección de la imagen de la marca) o icon (nombre de un icono).
		 *     @type array[] $groups Cada grupo: label, class, items. Cada entrada: label, url, icon (nombre de un icono
		 *                           de img/icons/ o de icons_dir()), current, class (del <li>), attrs (del enlace).
		 *     @type string  $theme  Texto del botón de día y noche. Si viene, el botón sale (con enqueue( switch )).
		 *     @type string  $class  Clases de más del <nav> (woocommerce-MyAccount-navigation…).
		 *     @type array   $attrs  Atributos de más del <nav>.
		 * }
		 */
		public static function acct_nav( array $args ): void {
			$brand = (array) ( $args['brand'] ?? array() );
			echo '<nav class="' . esc_attr( trim( 'vf-kit vf-acct__nav ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'aria-label', $args['label'] ?? '' ) . ' data-vf-acct' . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			if ( ! empty( $args['theme'] ) ) {
				echo '<button type="button" class="vf-app__theme vf-acct__theme" aria-pressed="false" aria-label="' . esc_attr( (string) $args['theme'] ) . '" title="' . esc_attr( (string) $args['theme'] ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path fill="currentColor" d="M12 3a9 9 0 0 1 0 18z"/></svg></button>';
			}
			echo '<details class="vf-acct__box" open><summary class="vf-acct__toggle">' . esc_html( (string) ( $args['toggle'] ?? '' ) ) . '</summary><div class="vf-acct__in">';
			if ( ! empty( $brand ) ) {
				echo '<div class="vf-acct__brand">';
				if ( ! empty( $brand['mark'] ) ) {
					echo '<img class="vf-acct__mark" src="' . esc_url( (string) $brand['mark'] ) . '" alt="">';
				} elseif ( ! empty( $brand['icon'] ) ) {
					VF_Admin_Kit::glyph( (string) $brand['icon'], array( 'class' => 'vf-acct__mark' ) );
				}
				echo '<span class="vf-acct__who"><b class="vf-acct__name">' . esc_html( (string) ( $brand['name'] ?? '' ) ) . '</b>';
				if ( '' !== (string) ( $brand['mail'] ?? '' ) ) {
					echo '<span class="vf-acct__mail">' . esc_html( (string) $brand['mail'] ) . '</span>';
				}
				echo '</span></div>';
			}
			foreach ( (array) ( $args['groups'] ?? array() ) as $group ) {
				$items = (array) ( $group['items'] ?? array() );
				if ( empty( $items ) ) {
					continue;
				}
				echo '<div class="' . esc_attr( trim( 'vf-acct__group ' . (string) ( $group['class'] ?? '' ) ) ) . '">';
				if ( '' !== (string) ( $group['label'] ?? '' ) ) {
					echo '<p class="vf-acct__label">' . esc_html( (string) $group['label'] ) . '</p>';
				}
				echo '<ul class="vf-acct__list">';
				foreach ( $items as $item ) {
					echo '<li' . self::attr( 'class', $item['class'] ?? '' ) . '><a class="vf-acct__link" href="' . esc_url( (string) ( $item['url'] ?? '' ) ) . '"' . ( ! empty( $item['current'] ) ? ' aria-current="page"' : '' ) . self::attrs( (array) ( $item['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
					VF_Admin_Kit::glyph( (string) ( $item['icon'] ?? '' ) );
					echo esc_html( (string) ( $item['label'] ?? '' ) ) . '</a></li>';
				}
				echo '</ul></div>';
			}
			echo '</div></details></nav>';
		}

		/**
		 * Abre la columna del contenido de la cuenta.
		 *
		 * @param array $args class, attrs.
		 */
		public static function acct_main_start( array $args = array() ): void {
			echo '<div class="' . esc_attr( trim( 'vf-acct__main ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
		}

		/**
		 * Cierra la columna del contenido.
		 */
		public static function acct_main_end(): void {
			echo '</div>';
		}

		/**
		 * Cabecera de una pantalla de la cuenta: las migas, el título y su frase. En una caja sin escudo (vf-vars) abre
		 * su propia zona del kit.
		 *
		 * @param array $args {
		 *     @type array[] $crumbs       Migas: label, url. La última, sin enlace.
		 *     @type string  $crumbs_label Nombre de las migas para los lectores de pantalla.
		 *     @type string  $title        Título.
		 *     @type string  $strong       Lo que va en negrita detrás del título («Hola, » + el nombre).
		 *     @type string  $tag          'h1' | 'h2' (de serie, h2: el h1 suele ponerlo el tema).
		 *     @type string  $lead         La frase de debajo (admite negrita y enlaces).
		 *     @type bool    $row          El título a la izquierda y, a la derecha, lo que escriba $side.
		 *     @type callable $side        Función que escribe lo de la derecha (un botón), con row.
		 *     @type string  $id           id del título.
		 *     @type string  $class        Clases de más de la zona (solo en una caja vf-vars).
		 * }
		 */
		public static function acct_head( array $args ): void {
			$tag = 'h1' === ( $args['tag'] ?? '' ) ? 'h1' : 'h2';
			$row = ! empty( $args['row'] );
			if ( self::$vars_box ) {
				echo '<div class="' . esc_attr( trim( 'vf-kit vf-embed ' . (string) ( $args['class'] ?? '' ) ) ) . '">';
			}
			if ( ! empty( $args['crumbs'] ) ) {
				self::crumbs( (array) $args['crumbs'], (string) ( $args['crumbs_label'] ?? '' ) );
			}
			echo '<div class="vf-acct__head' . ( $row ? ' vf-acct__head--row' : '' ) . '">' . ( $row ? '<div>' : '' );
			echo '<' . $tag . ' class="vf-acct__title"' . self::attr( 'id', $args['id'] ?? '' ) . '>' . esc_html( (string) ( $args['title'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag es h1 o h2; attr() escapa.
			if ( '' !== (string) ( $args['strong'] ?? '' ) ) {
				echo '<span class="vf-acct__strong">' . esc_html( (string) $args['strong'] ) . '</span>';
			}
			echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h1 o h2.
			if ( '' !== (string) ( $args['lead'] ?? '' ) ) {
				echo '<p class="vf-acct__lead">' . wp_kses_post( (string) $args['lead'] ) . '</p>';
			}
			if ( $row ) {
				echo '</div>';
				if ( isset( $args['side'] ) && is_callable( $args['side'] ) ) {
					call_user_func( $args['side'] );
				}
			}
			echo '</div>';
			if ( self::$vars_box ) {
				echo '</div>';
			}
		}

		/**
		 * Título de un apartado dentro de la pantalla.
		 *
		 * @param string $text Texto.
		 * @param array  $args tag ('h2' | 'h3'; de serie, h2), id.
		 */
		public static function subtitle( string $text, array $args = array() ): void {
			$tag = 'h3' === ( $args['tag'] ?? '' ) ? 'h3' : 'h2';
			echo '<' . $tag . ' class="vf-acct__subtitle"' . self::attr( 'id', $args['id'] ?? '' ) . '>' . esc_html( $text ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag es h2 o h3; attr() escapa.
		}

		/*
		 * ------------------------------------------------------------------
		 * Piezas
		 * ------------------------------------------------------------------
		 */

		/**
		 * Migas: dónde se está. La última (o la que no tiene url) va sin enlace.
		 *
		 * @param array[] $items label, url.
		 * @param string  $label Nombre para los lectores de pantalla.
		 */
		public static function crumbs( array $items, string $label = '' ): void {
			$items = array_values( $items );
			$last  = count( $items ) - 1;
			echo '<ol class="vf-crumbs"' . self::attr( 'aria-label', $label ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			foreach ( $items as $i => $item ) {
				if ( $i === $last || empty( $item['url'] ) ) {
					echo '<li><span' . ( $i === $last ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) ( $item['label'] ?? '' ) ) . '</span></li>';
					continue;
				}
				echo '<li><a href="' . esc_url( (string) $item['url'] ) . '">' . esc_html( (string) ( $item['label'] ?? '' ) ) . '</a></li>';
			}
			echo '</ol>';
		}

		/**
		 * Abre una tarjeta blanca.
		 *
		 * @param array $args title, tag ('h2' | 'h3'; de serie, h2), badge (label, variant: insignia junto al título),
		 *                    large (más relleno: un formulario), id (del título), class, attrs.
		 */
		public static function tile_start( array $args = array() ): void {
			$tag   = 'h3' === ( $args['tag'] ?? '' ) ? 'h3' : 'h2';
			$badge = (array) ( $args['badge'] ?? array() );
			echo '<div class="' . esc_attr( trim( 'vf-tile' . ( ! empty( $args['large'] ) ? ' vf-tile--lg' : '' ) . ' ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'aria-labelledby', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			if ( '' === (string) ( $args['title'] ?? '' ) ) {
				return;
			}
			$title = '<' . $tag . ' class="vf-tile__title"' . self::attr( 'id', $args['id'] ?? '' ) . '>' . esc_html( (string) $args['title'] ) . '</' . $tag . '>';
			if ( empty( $badge['label'] ) ) {
				echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado arriba.
				return;
			}
			echo '<div class="vf-tile__head">' . $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado arriba.
			VF_Admin_Kit::badge( (string) $badge['label'], (string) ( $badge['variant'] ?? '' ) );
			echo '</div>';
		}

		/**
		 * Texto de una tarjeta blanca.
		 *
		 * @param string $html Texto (admite negrita y enlaces).
		 */
		public static function tile_text( string $html ): void {
			echo '<p class="vf-tile__text">' . wp_kses_post( $html ) . '</p>';
		}

		/**
		 * Cierra la tarjeta blanca.
		 */
		public static function tile_end(): void {
			echo '</div>';
		}

		/**
		 * Lista de enlaces: filas con icono y, a la derecha, un dato o una insignia.
		 *
		 * @param array[] $items label, url, icon, count (el dato de la derecha), badge (label, variant), attrs.
		 */
		public static function links( array $items ): void {
			echo '<div class="vf-links">';
			foreach ( $items as $item ) {
				$badge = (array) ( $item['badge'] ?? array() );
				echo '<a href="' . esc_url( (string) ( $item['url'] ?? '' ) ) . '"' . self::attrs( (array) ( $item['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
				VF_Admin_Kit::glyph( (string) ( $item['icon'] ?? '' ) );
				echo '<span>' . esc_html( (string) ( $item['label'] ?? '' ) ) . '</span>';
				if ( '' !== (string) ( $item['count'] ?? '' ) ) {
					echo '<span class="vf-links__count">' . esc_html( (string) $item['count'] ) . '</span>';
				}
				if ( ! empty( $badge['label'] ) ) {
					VF_Admin_Kit::badge( (string) $badge['label'], (string) ( $badge['variant'] ?? '' ) );
				}
				echo '</a>';
			}
			echo '</div>';
		}

		/**
		 * Enlace de texto, o un botón con aspecto de enlace.
		 *
		 * @param string $label Texto.
		 * @param array  $args  url (un enlace); sin ella es un botón. modal (id de la pieza que abre en la ventana del
		 *                      kit: ver modal_start()), icon, attrs.
		 */
		public static function link( string $label, array $args = array() ): void {
			$attrs = (array) ( $args['attrs'] ?? array() );
			if ( '' !== (string) ( $args['modal'] ?? '' ) ) {
				$attrs['data-vf-modal'] = (string) $args['modal'];
			}
			$rest = self::attrs( $attrs );
			if ( ! empty( $args['url'] ) ) {
				echo '<a class="vf-link" href="' . esc_url( (string) $args['url'] ) . '"' . $rest . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
				VF_Admin_Kit::glyph( (string) ( $args['icon'] ?? '' ) );
				echo esc_html( $label ) . '</a>';
				return;
			}
			echo '<button type="button" class="vf-link"' . $rest . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
			VF_Admin_Kit::glyph( (string) ( $args['icon'] ?? '' ) );
			echo esc_html( $label ) . '</button>';
		}

		/**
		 * Aviso con su botón a la derecha.
		 *
		 * @param string $html    Texto (admite negrita y enlaces).
		 * @param string $variant '' (información) | 'success' | 'warning' | 'danger'.
		 * @param array  $args    button (label, url, primary), id, attrs.
		 */
		public static function note_action( string $html, string $variant = '', array $args = array() ): void {
			$button = (array) ( $args['button'] ?? array() );
			echo '<div class="vf-note vf-note--action' . ( in_array( $variant, array( 'success', 'warning', 'danger' ), true ) ? ' vf-note--' . esc_attr( $variant ) : '' ) . '"' . ( 'danger' === $variant ? ' role="alert"' : '' ) . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '><p>' . wp_kses_post( $html ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			if ( ! empty( $button['label'] ) ) {
				VF_Admin_Kit::button(
					(string) $button['label'],
					array(
						'url'     => (string) ( $button['url'] ?? '' ),
						'small'   => true,
						'variant' => ! empty( $button['primary'] ) ? 'primary' : '',
						'attrs'   => (array) ( $button['attrs'] ?? array() ),
					)
				);
			}
			echo '</div>';
		}

		/**
		 * Abre los pasos que se pliegan.
		 *
		 * @param array $args label (nombre para los lectores de pantalla), attrs.
		 */
		public static function stepper_start( array $args = array() ): void {
			echo '<ol class="vf-stepper"' . self::attr( 'aria-label', $args['label'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Abre un paso. Después va su contenido y step_end().
		 *
		 * @param array $args {
		 *     @type string $state 'done' (hecho: marca en vez de número) | 'now' (el de ahora: abierto y en color) | 'todo'.
		 *     @type string $num   El número del paso.
		 *     @type string $title Título.
		 *     @type array  $badge label, variant.
		 *     @type bool   $open  Abierto. De serie, solo el de ahora.
		 *     @type string $name  Nombre del grupo: con el mismo, al abrir un paso se cierra el otro.
		 *     @type string $done_label Lo que oyen los lectores de pantalla en vez de la marca («Hecho»).
		 *     @type string $id    id del paso (para enlazarlo).
		 * }
		 */
		public static function step_start( array $args ): void {
			$state = in_array( $args['state'] ?? '', array( 'done', 'now', 'todo' ), true ) ? (string) $args['state'] : 'todo';
			$open  = isset( $args['open'] ) ? ! empty( $args['open'] ) : 'now' === $state;
			$badge = (array) ( $args['badge'] ?? array() );
			echo '<li class="vf-stepper__step is-' . esc_attr( $state ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . '><details class="vf-stepper__box"' . self::attr( 'name', $args['name'] ?? '' ) . ( $open ? ' open' : '' ) . '><summary class="vf-stepper__head"><span class="vf-steps__n">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			if ( 'done' === $state ) {
				VF_Admin_Kit::glyph(
					'check',
					array(
						'class' => 'vf-stepper__check',
						'label' => (string) ( $args['done_label'] ?? '' ),
					)
				);
			} else {
				echo esc_html( (string) ( $args['num'] ?? '' ) );
			}
			echo '</span><span class="vf-stepper__title">' . esc_html( (string) ( $args['title'] ?? '' ) ) . '</span>';
			if ( ! empty( $badge['label'] ) ) {
				VF_Admin_Kit::badge( (string) $badge['label'], (string) ( $badge['variant'] ?? '' ) );
			}
			echo '</summary><div class="vf-stepper__body">';
		}

		/**
		 * Cierra un paso.
		 */
		public static function step_end(): void {
			echo '</div></details></li>';
		}

		/**
		 * Cierra los pasos.
		 */
		public static function stepper_end(): void {
			echo '</ol>';
		}

		/**
		 * Abre el contenido de una ventana: no se ve en la página y lo abre en la ventana del kit cualquier botón o
		 * enlace con data-vf-modal="id" (link( …, [ 'modal' => id ] ) o button( …, [ 'attrs' => … ] )). Dentro, un botón
		 * con data-vf-modal-close la cierra.
		 *
		 * @param string $id   id de la pieza.
		 * @param array  $args title (título de la ventana), wide (ventana ancha).
		 */
		public static function modal_start( string $id, array $args = array() ): void {
			echo '<template id="' . esc_attr( $id ) . '"' . self::attr( 'data-vf-modal-title', $args['title'] ?? '' ) . ( ! empty( $args['wide'] ) ? ' data-vf-modal-wide' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
		}

		/**
		 * Cierra el contenido de la ventana.
		 */
		public static function modal_end(): void {
			echo '</template>';
		}

		/*
		 * ------------------------------------------------------------------
		 * Interno
		 * ------------------------------------------------------------------
		 */

		/**
		 * Un atributo, escapado; nada si viene vacío.
		 *
		 * @param string $name  Nombre.
		 * @param mixed  $value Valor.
		 */
		private static function attr( string $name, $value ): string {
			$value = (string) $value;
			return '' === $value ? '' : ' ' . $name . '="' . esc_attr( $value ) . '"';
		}

		/**
		 * Atributos extra (data-*, aria-*…), escapados. Los nombres solo admiten letras, números, guion y guion bajo.
		 *
		 * @param array $attrs nombre => valor.
		 */
		private static function attrs( array $attrs ): string {
			$out = '';
			foreach ( $attrs as $name => $value ) {
				$name = preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $name );
				if ( '' !== $name ) {
					$out .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
				}
			}
			return $out;
		}
	}

endif;
