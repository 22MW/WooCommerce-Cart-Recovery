<?php
/**
 * 22MW Admin Kit 2.1.0 — ayudantes para montar pantallas de administración.
 *
 * Guía completa: README.md (en esta carpeta). Ejemplo de uso: example/example-page.php.
 *
 * Uso mínimo, desde el plugin:
 *
 *     require_once __DIR__ . '/22mw-admin-kit/admin-kit.php';
 *     VF_Admin_Kit::setup( array(
 *         'base_url' => plugins_url( '22mw-admin-kit/', __FILE__ ),
 *         'pages'    => array( 'my-plugin' ), // valores de ?page= donde se carga el kit.
 *     ) );
 *
 * El kit no traduce nada: los textos visibles los pasa el plugin, ya traducidos con su propio dominio.
 * Todos los métodos escriben HTML ya escapado.
 *
 * @package VF_Admin_Kit
 */

defined( 'ABSPATH' ) || exit;

/*
 * ------------------------------------------------------------------
 * Varias copias del kit: gana la de versión más alta (2.0.0)
 * ------------------------------------------------------------------
 * Cargar este archivo solo apunta la copia y su versión. La clase se declara la primera vez que
 * alguien la usa (autoload), con la copia de versión más alta de las apuntadas hasta ese momento.
 * Por eso conviene que cada plugin cargue este archivo pronto (al cargarse el plugin) y use la
 * clase después (admin_init, admin_menu…). Los nombres de abajo no cambian nunca entre versiones.
 */
$GLOBALS['vf_admin_kit_copies'][ __FILE__ ] = '2.1.0'; // La misma que VF_Admin_Kit::VERSION.

if ( ! function_exists( 'vf_admin_kit_autoload' ) ) {
	/**
	 * Declara VF_Admin_Kit con la copia de versión más alta.
	 *
	 * @param string $class Clase pedida.
	 */
	function vf_admin_kit_autoload( $class ) {
		if ( 'VF_Admin_Kit' !== $class || empty( $GLOBALS['vf_admin_kit_copies'] ) ) {
			return;
		}
		$best    = '';
		$version = '';
		foreach ( (array) $GLOBALS['vf_admin_kit_copies'] as $file => $copy_version ) {
			if ( '' === $best || version_compare( (string) $copy_version, $version, '>' ) ) {
				$best    = (string) $file;
				$version = (string) $copy_version;
			}
		}
		$GLOBALS['vf_admin_kit_loading'] = $best;
		require $best; // Otra vez el mismo archivo: ahora sí declara la clase (ver la condición de abajo).
		unset( $GLOBALS['vf_admin_kit_loading'] );
	}
	spl_autoload_register( 'vf_admin_kit_autoload' );
}

if ( ! class_exists( 'VF_Admin_Kit', false ) && isset( $GLOBALS['vf_admin_kit_loading'] ) && __FILE__ === $GLOBALS['vf_admin_kit_loading'] ) :

	/**
	 * Estructura y componentes del kit.
	 */
	final class VF_Admin_Kit {

		const VERSION = '2.1.0';
		const HANDLE  = 'vf-admin-kit';

		/**
		 * Dirección de la carpeta del kit (con barra final).
		 *
		 * @var string
		 */
		private static $base_url = '';

		/**
		 * Valores de ?page= en los que se carga el kit.
		 *
		 * @var string[]
		 */
		private static $pages = array();

		/**
		 * Textos de las piezas propias del kit (botón del menú, cerrar…).
		 *
		 * @var array<string,string>
		 */
		private static $labels = array(
			'menu'   => 'Menu',
			'help'   => 'Help',
			'close'  => 'Close',
			'ok'     => 'OK',
			'cancel' => 'Cancel',
			'copied' => 'Copied.',
			'show'   => 'Show',
			'hide'   => 'Hide',
			'remove' => 'Remove',
			'error'  => 'Something went wrong. Please try again.',
			'theme'  => 'Day or night mode',
			// 2.0.0
			'select_all' => 'Select all',
			'select'     => 'Select',
			'bulk'       => 'Bulk actions',
			'apply'      => 'Apply',
			'loading'    => 'Loading…',
			// 2.1.0
			'details'    => 'Details',
		);

		/**
		 * Modo con el que se abre si el usuario no ha elegido: 'light', 'dark' o 'auto' (el del sistema).
		 *
		 * @var string
		 */
		private static $theme = 'light';

		/**
		 * Contador para dar un id a cada ayuda.
		 *
		 * @var int
		 */
		private static $uid = 0;

		/**
		 * Tabla abierta con table_start(): casillas de selección (2.0.0).
		 *
		 * @var array{select:string,select_label:string}
		 */
		private static $table = array(
			'select'       => '',
			'select_label' => '',
		);

		/**
		 * Rejilla de tarjetas abierta con cards_start(): casillas de selección (2.1.0).
		 *
		 * @var array{select:string,select_label:string}
		 */
		private static $cards = array(
			'select'       => '',
			'select_label' => '',
		);

		/**
		 * Pie de la pantalla con botones en la cabecera (enlaces y firma), ya escapado: lo escribe page_end() (2.1.0).
		 *
		 * @var string
		 */
		private static $page_foot = '';

		/**
		 * Contador para dar un id al detalle de cada tarjeta (2.1.0). Aparte del de las ayudas, para no cambiar sus ids.
		 *
		 * @var int
		 */
		private static $cards_uid = 0;

		/*
		 * ------------------------------------------------------------------
		 * Arranque
		 * ------------------------------------------------------------------
		 */

		/**
		 * Registra el kit. Lo puede llamar más de un plugin: las páginas se suman.
		 *
		 * @param array $args base_url (obligatorio), pages (valores de ?page=), labels (textos ya traducidos), theme ('light', 'dark' o 'auto').
		 */
		public static function setup( array $args ): void {
			if ( '' === self::$base_url ) {
				// 2.0.0: con varias copias, los estilos y el script son los de la copia que ha ganado.
				$own            = self::own_url();
				self::$base_url = '' !== $own ? $own : ( empty( $args['base_url'] ) ? '' : trailingslashit( (string) $args['base_url'] ) );
			}
			self::$pages  = array_values( array_unique( array_merge( self::$pages, array_map( 'strval', (array) ( $args['pages'] ?? array() ) ) ) ) );
			self::$labels = array_merge( self::$labels, array_map( 'strval', (array) ( $args['labels'] ?? array() ) ) );
			if ( isset( $args['theme'] ) && in_array( $args['theme'], array( 'light', 'dark', 'auto' ), true ) ) {
				self::$theme = $args['theme'];
			}

			if ( ! has_action( 'admin_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) ) ) {
				add_action( 'admin_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
				add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
			}
		}

		/**
		 * ¿La pantalla actual es una de las del kit?
		 */
		public static function is_kit_page(): bool {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo se lee qué pantalla es; no se guarda nada.
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			return '' !== $page && in_array( $page, self::$pages, true );
		}

		/**
		 * Carga la hoja de estilos y el script solo en las pantallas del kit.
		 */
		public static function maybe_enqueue(): void {
			if ( self::is_kit_page() ) {
				self::enqueue();
			}
		}

		/**
		 * Carga el kit en la pantalla actual (para usar sus piezas fuera de una página propia: la ficha de un pedido…).
		 */
		public static function enqueue(): void {
			wp_enqueue_style( self::HANDLE, self::$base_url . 'css/admin-kit.css', array(), self::VERSION );
			wp_enqueue_script( self::HANDLE, self::$base_url . 'js/admin-kit.js', array(), self::VERSION );
			wp_add_inline_script( self::HANDLE, 'window.vfKitLabels = ' . wp_json_encode( self::$labels ) . '; window.vfKitAjax = ' . wp_json_encode( array( 'url' => admin_url( 'admin-ajax.php' ) ) ) . '; window.vfKitTheme = ' . wp_json_encode( self::$theme ) . '; window.vfKitEmbedded = ' . ( self::is_kit_page() ? 'false' : 'true' ) . ';', 'before' );
		}

		/**
		 * Marca el <body> de las pantallas del kit: fondo y variables.
		 *
		 * @param string $classes Clases actuales.
		 */
		public static function body_class( $classes ) {
			return self::is_kit_page() ? $classes . ' vf-kit-page' : $classes;
		}

		/*
		 * ------------------------------------------------------------------
		 * Estructura: cabecera + menú + contenido
		 * ------------------------------------------------------------------
		 */

		/**
		 * Abre la pantalla: cabecera fija, menú izquierdo y zona de contenido.
		 *
		 * @param array $args {
		 *     @type string   $title    Título de la pantalla (no se ve: lo leen los lectores de pantalla).
		 *     @type string   $brand    Nombre del plugin, en la píldora de la izquierda.
		 *     @type string   $brand_url Enlace de la píldora (opcional).
		 *     @type string   $state    '' | 'ok' | 'error': punto de estado en la píldora.
		 *     @type string   $version  Versión, a la derecha del nombre.
		 *     @type callable $header_extra Función que escribe piezas propias en la cabecera (opcional).
		 *     @type string   $logo_url Imagen de la derecha. 2.1.0 (C10): sin ella sale el logo redondo de 22MW
		 *                              (img/logo-22mw.svg y, de noche, img/logo-22mw-night.svg), con el texto
		 *                              alternativo «22MW» y enlace a https://22mw.online/. false = sin logo.
		 *     @type string   $logo_dark_url Imagen de la derecha en modo noche (opcional; sin ella se usa la misma).
		 *     @type string   $logo_alt Texto alternativo del logo.
		 *     @type string   $logo_link 2.1.0 (C10): enlace del logo, en una pestaña nueva. Con el logo de 22MW, de
		 *                              serie https://22mw.online/; '' = sin enlace. Con un logo propio, sin enlace
		 *                              salvo que se pase.
		 *     @type bool     $theme_switch false para no enseñar el botón de día y noche.
		 *     @type array[]  $nav      Entradas del menú: label, url, active, count, disabled, separator.
		 *     @type array[]  $links    Enlaces bajo el menú: label, url, new_tab, attrs (id, data-*…).
		 *     @type string   $credit   Texto pequeño bajo los enlaces (admite enlaces y negrita).
		 *     @type string   $credit_html El mismo texto solo con enlaces (<a href target rel>). Si está, manda sobre credit.
		 *     @type string   $layout   'focus' = pantalla sin menú lateral (los pasos de un asistente), con el ancho de
		 *                              --vf-focus-max. Sin nav, links ni credit.
		 *     @type string   $nav_style 2.1.0: 'header' = las entradas de nav (label, url, active, count, disabled; sin
		 *                              separator) van como botones en la cabecera, tras la versión. Sin menú lateral ni
		 *                              botón «Menú»; links y credit van en una línea al pie del contenido. Con layout
		 *                              'focus' no se usa.
		 * }
		 */
		public static function page_start( array $args ): void {
			$state  = (string) ( $args['state'] ?? '' );
			$brand  = (string) ( $args['brand'] ?? '' );
			$tag    = empty( $args['brand_url'] ) ? 'span' : 'a';
			$focus  = 'focus' === ( $args['layout'] ?? '' );
			$header = ! $focus && 'header' === ( $args['nav_style'] ?? '' );

			self::$page_foot = '';
			echo '<div class="wrap vf-kit vf-app' . ( $focus ? ' vf-app--focus' : '' ) . ( $header ? ' vf-app--header' : '' ) . '">';
			if ( ! empty( $args['title'] ) ) {
				echo '<h1 class="vf-app__sr">' . esc_html( (string) $args['title'] ) . '</h1>';
			}

			echo '<header class="vf-app__header">';
			echo '<' . $tag . ' class="vf-app__brand' . ( in_array( $state, array( 'ok', 'error' ), true ) ? ' vf-app__brand--' . esc_attr( $state ) : '' ) . '"'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag es 'span' o 'a'.
			if ( 'a' === $tag ) {
				echo ' href="' . esc_url( (string) $args['brand_url'] ) . '"';
			}
			echo '>' . esc_html( $brand ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag es 'span' o 'a'.
			if ( ! empty( $args['version'] ) ) {
				echo '<span class="vf-app__version">' . esc_html( (string) $args['version'] ) . '</span>';
			}
			if ( $header ) {
				self::header_nav( (array) ( $args['nav'] ?? array() ), $brand );
			}
			if ( isset( $args['header_extra'] ) && is_callable( $args['header_extra'] ) ) {
				echo '<span class="vf-app__extra">';
				call_user_func( $args['header_extra'] );
				echo '</span>';
			}
			echo '<span class="vf-app__spacer"></span>';
			if ( false !== ( $args['theme_switch'] ?? true ) ) {
				echo '<button type="button" class="vf-app__theme" aria-pressed="false" aria-label="' . esc_attr( self::$labels['theme'] ) . '" title="' . esc_attr( self::$labels['theme'] ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path fill="currentColor" d="M12 3a9 9 0 0 1 0 18z"/></svg></button>';
			}
			if ( ! $focus && ! $header ) {
				echo '<button type="button" class="vf-app__menu-btn" aria-expanded="false" aria-controls="vf-app-nav">' . esc_html( self::$labels['menu'] ) . ' <span aria-hidden="true">&#9776;</span></button>';
			}
			self::logo( $args );
			echo '</header>';

			// WordPress coloca aquí los avisos propios y los de otros plugins.
			echo '<hr class="wp-header-end">';

			echo '<div class="vf-app__body">';
			if ( $focus ) {
				echo '<main class="vf-app__main">';
				return;
			}
			if ( $header ) {
				// 2.1.0: sin menú lateral. Los enlaces y la firma van al pie del contenido (los escribe page_end()).
				if ( ! empty( $args['links'] ) || ! empty( $args['credit'] ) || ! empty( $args['credit_html'] ) ) {
					self::$page_foot = '<div class="vf-app__foot">' . self::capture(
						static function () use ( $args ): void {
							self::page_links( $args, 'vf-app__foot-credit' );
						}
					) . '</div>';
				}
				echo '<main class="vf-app__main">';
				return;
			}
			echo '<nav class="vf-app__nav" id="vf-app-nav" aria-label="' . esc_attr( $brand ) . '">';
			echo '<div class="vf-app__nav-menu">';
			foreach ( (array) ( $args['nav'] ?? array() ) as $item ) {
				if ( ! empty( $item['separator'] ) ) {
					echo '<span class="vf-app__nav-sep"></span>';
				}
				$classes = 'vf-app__nav-item' . ( ! empty( $item['active'] ) ? ' is-active' : '' ) . ( ! empty( $item['disabled'] ) ? ' is-disabled' : '' );
				$count   = empty( $item['count'] ) ? '' : '<span class="vf-app__nav-count">' . esc_html( (string) $item['count'] ) . '</span>';
				if ( ! empty( $item['disabled'] ) ) {
					echo '<span class="' . esc_attr( $classes ) . '">' . esc_html( (string) $item['label'] ) . $count . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $count ya va escapado.
				} else {
					echo '<a class="' . esc_attr( $classes ) . '" href="' . esc_url( (string) $item['url'] ) . '"' . ( ! empty( $item['active'] ) ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) $item['label'] ) . $count . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $count ya va escapado.
				}
			}
			echo '</div>';
			if ( ! empty( $args['links'] ) || ! empty( $args['credit'] ) || ! empty( $args['credit_html'] ) ) {
				echo '<div class="vf-app__nav-extra">';
				self::page_links( $args, 'vf-app__nav-credit' );
				echo '</div>';
			}
			echo '</nav>';
			echo '<main class="vf-app__main">';
		}

		/**
		 * Cierra la pantalla. Con nav_style 'header', antes escribe el pie con los enlaces y la firma (2.1.0).
		 */
		public static function page_end(): void {
			echo self::$page_foot; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Montado en page_start() con page_links(), que escapa.
			self::$page_foot = '';
			echo '</main></div></div>';
		}

		/**
		 * Enlaces (documentación, soporte) y firma de la pantalla: bajo el menú lateral o, con nav_style 'header', al pie.
		 *
		 * @param array  $args         Los de page_start(): links, credit, credit_html.
		 * @param string $credit_class Clase del párrafo de la firma.
		 */
		private static function page_links( array $args, string $credit_class ): void {
			foreach ( (array) ( $args['links'] ?? array() ) as $link ) {
				echo '<a href="' . esc_url( (string) $link['url'] ) . '"' . ( ! empty( $link['new_tab'] ) ? ' target="_blank" rel="noopener"' : '' ) . self::attrs( (array) ( $link['attrs'] ?? array() ) ) . '>' . esc_html( (string) $link['label'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
			}
			if ( ! empty( $args['credit_html'] ) ) {
				// El crédito con enlaces (solo <a href target rel>). Si está, manda sobre credit.
				echo '<p class="' . esc_attr( $credit_class ) . '">' . wp_kses( (string) $args['credit_html'], array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ) . '</p>';
			} elseif ( ! empty( $args['credit'] ) ) {
				echo '<p class="' . esc_attr( $credit_class ) . '">' . wp_kses( (string) $args['credit'], array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'b' => array(), 'strong' => array() ) ) . '</p>';
			}
		}

		/**
		 * Botones de las secciones en la cabecera (page_start con nav_style 'header', 2.1.0).
		 *
		 * @param array[] $items Entradas de nav: label, url, active, count, disabled. separator no se usa aquí.
		 * @param string  $label Nombre del grupo para los lectores de pantalla (el del plugin).
		 */
		private static function header_nav( array $items, string $label ): void {
			if ( empty( $items ) ) {
				return;
			}
			echo '<nav class="vf-app__pills" aria-label="' . esc_attr( $label ) . '">';
			foreach ( $items as $item ) {
				$active   = ! empty( $item['active'] );
				$disabled = ! empty( $item['disabled'] );
				$classes  = 'vf-app__pill' . ( $active ? ' is-active' : '' ) . ( $disabled ? ' is-disabled' : '' );
				$count    = empty( $item['count'] ) ? '' : '<span class="vf-app__pill-count">' . esc_html( (string) $item['count'] ) . '</span>';
				if ( $disabled ) {
					echo '<span class="' . esc_attr( $classes ) . '" aria-disabled="true">' . esc_html( (string) ( $item['label'] ?? '' ) ) . $count . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $count ya va escapado.
					continue;
				}
				echo '<a class="' . esc_attr( $classes ) . '" href="' . esc_url( (string) ( $item['url'] ?? '' ) ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) ( $item['label'] ?? '' ) ) . $count . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $count ya va escapado.
			}
			echo '</nav>';
		}

		/*
		 * ------------------------------------------------------------------
		 * Panel, pestañas y bloques
		 * ------------------------------------------------------------------
		 */

		/**
		 * Abre un panel (la caja blanca de una pantalla).
		 *
		 * @param string $title Título de la pantalla.
		 * @param array  $args  wide (sin ancho máximo), help (texto de la ayuda «?» junto al título), intro (texto bajo el título), tabs (ver tabs()), id.
		 */
		public static function panel_start( string $title = '', array $args = array() ): void {
			echo '<div class="vf-panel' . ( ! empty( $args['wide'] ) ? ' vf-panel--wide' : '' ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			if ( '' !== $title ) {
				echo '<h2 class="vf-panel__title">' . esc_html( $title );
				if ( ! empty( $args['help'] ) ) {
					self::help( (string) $args['help'] );
				}
				echo '</h2>';
			}
			if ( ! empty( $args['intro'] ) ) {
				echo '<p class="vf-panel__intro">' . wp_kses_post( (string) $args['intro'] ) . '</p>';
			}
			if ( ! empty( $args['tabs'] ) ) {
				self::tabs( (array) $args['tabs'] );
			}
		}

		/**
		 * Cierra el panel.
		 */
		public static function panel_end(): void {
			echo '</div>';
		}

		/**
		 * Pestañas de segundo nivel: enlaces a otra pantalla o, con `panel`, botones que enseñan una parte de la misma
		 * pantalla sin recargar (el panel es cualquier pieza con ese id; las demás del grupo se esconden).
		 *
		 * @param array[] $items label, url, active; o label, panel (id de lo que enseña), active, disabled, attrs.
		 */
		public static function tabs( array $items ): void {
			$inpage = false;
			foreach ( $items as $item ) {
				$inpage = $inpage || isset( $item['panel'] ) || ! isset( $item['url'] );
			}
			echo '<div class="vf-tabs"' . ( $inpage ? ' data-vf-tabs role="tablist"' : '' ) . '>';
			foreach ( $items as $item ) {
				$active = ! empty( $item['active'] );
				if ( $inpage ) {
					echo '<button type="button" role="tab" class="vf-tabs__item' . ( $active ? ' is-active' : '' ) . '" aria-selected="' . ( $active ? 'true' : 'false' ) . '"' . self::attr( 'data-vf-tab', $item['panel'] ?? '' ) . ( ! empty( $item['disabled'] ) ? ' disabled' : '' ) . self::attrs( (array) ( $item['attrs'] ?? array() ) ) . '>' . esc_html( (string) $item['label'] ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
					continue;
				}
				echo '<a class="vf-tabs__item' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( (string) $item['url'] ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) $item['label'] ) . '</a>';
			}
			echo '</div>';
		}

		/**
		 * Abre un bloque.
		 *
		 * @param string $title    Título.
		 * @param string $subtitle Texto bajo el título.
		 * @param string $variant  'gray' (normal) u 'outlined' (blanco con borde).
		 * @param array  $args     help (texto de la ayuda «?»), badge (insignia junto al título: un texto, «Pro»…, o [label, variant] para
		 *                         un estado con color), id, class, attrs, hidden (oculto al cargar; se enseña quitando el atributo hidden).
		 */
		public static function card_start( string $title = '', string $subtitle = '', string $variant = 'gray', array $args = array() ): void {
			$variant = 'outlined' === $variant ? 'outlined' : 'gray';
			echo '<div class="vf-card vf-card--' . esc_attr( $variant ) . ( ! empty( $args['class'] ) ? ' ' . esc_attr( (string) $args['class'] ) : '' ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			if ( '' !== $title ) {
				echo '<h3 class="vf-card__title' . ( '' !== $subtitle ? ' vf-card__title--with-subtitle' : '' ) . '">' . esc_html( $title );
				if ( ! empty( $args['badge'] ) ) {
					$badge = is_array( $args['badge'] ) ? $args['badge'] : array( 'label' => $args['badge'], 'variant' => 'soft' );
					echo ' ';
					self::badge( (string) ( $badge['label'] ?? '' ), (string) ( $badge['variant'] ?? 'soft' ) );
				}
				if ( ! empty( $args['help'] ) ) {
					self::help( (string) $args['help'] );
				}
				echo '</h3>';
			}
			if ( '' !== $subtitle ) {
				echo '<p class="vf-card__subtitle">' . esc_html( $subtitle ) . '</p>';
			}
		}

		/**
		 * Cierra el bloque.
		 */
		public static function card_end(): void {
			echo '</div>';
		}

		/**
		 * Abre una tarjeta blanca dentro de un bloque gris (ajustes que dependen de otro).
		 *
		 * @param array $args id, attrs, show_if, hide_if, hidden (ver conditions()).
		 */
		public static function subcard_start( array $args = array() ): void {
			echo '<div class="vf-subcard"' . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . self::conditions( $args ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr(), attrs() y conditions() escapan.
		}

		/**
		 * Cierra la tarjeta.
		 */
		public static function subcard_end(): void {
			echo '</div>';
		}

		/**
		 * Abre un bloque plegable.
		 *
		 * @param string $title Título.
		 * @param array  $args  open (abierto al cargar), badge (texto), badge_variant, badges (varias insignias: cada una label, variant y
		 *                      los argumentos de badge()), info (textos cortos junto al título; admiten negrita),
		 *                      id (con él, la dirección «…#id» lo trae abierto), attrs.
		 */
		public static function fold_start( string $title, array $args = array() ): void {
			$open = ! empty( $args['open'] );
			echo '<div class="vf-fold"' . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			echo '<button type="button" class="vf-fold__head" aria-expanded="' . ( $open ? 'true' : 'false' ) . '"><span class="vf-fold__title"><span>' . esc_html( $title ) . '</span>';
			foreach ( (array) ( $args['info'] ?? array() ) as $info ) {
				echo '<span class="vf-fold__info">' . wp_kses( (string) $info, array( 'strong' => array(), 'b' => array() ) ) . '</span>';
			}
			echo '</span><span class="vf-fold__meta">';
			if ( ! empty( $args['badge'] ) ) {
				self::badge( (string) $args['badge'], (string) ( $args['badge_variant'] ?? '' ) );
			}
			foreach ( (array) ( $args['badges'] ?? array() ) as $badge ) {
				self::badge( (string) ( $badge['label'] ?? '' ), (string) ( $badge['variant'] ?? '' ), (array) $badge );
			}
			echo '<span class="vf-fold__arrow" aria-hidden="true"></span></span></button>';
			echo '<div class="vf-fold__body"' . ( $open ? '' : ' hidden' ) . '>';
		}

		/**
		 * Cierra el bloque plegable.
		 */
		public static function fold_end(): void {
			echo '</div></div>';
		}

		/*
		 * ------------------------------------------------------------------
		 * Filas
		 * ------------------------------------------------------------------
		 */

		/**
		 * Abre una fila: nombre a la izquierda, campo a la derecha.
		 *
		 * @param string $for   id del campo.
		 * @param string $label Nombre del ajuste.
		 * @param array  $args  help (texto de la ayuda), required, badge (insignia junto al nombre), id, disabled (el ajuste no se puede cambiar ahora: el nombre sale apagado), show_if, hide_if, hidden (ver conditions()).
		 */
		public static function row_start( string $for, string $label, array $args = array() ): void {
			echo '<div class="vf-row' . ( ! empty( $args['disabled'] ) ? ' is-disabled' : '' ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . self::conditions( $args ) . '><div class="vf-row__label">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y conditions() escapan.
			self::label( $for, $label, $args );
			echo '</div><div class="vf-row__field">';
		}

		/**
		 * Cierra la fila.
		 */
		public static function row_end(): void {
			echo '</div></div>';
		}

		/**
		 * Abre un campo apilado: el nombre va encima del campo.
		 *
		 * @param string $for   id del campo.
		 * @param string $label Nombre del ajuste.
		 * @param array  $args  help, required, badge (insignia junto al nombre), hidden (llega escondido; lo enseña el script de la pantalla), attrs.
		 */
		public static function stack_start( string $for, string $label, array $args = array() ): void {
			echo '<div class="vf-stack"' . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
			if ( ! empty( $args['help'] ) ) {
				// Con ayuda, el nombre y su «?» van en la misma línea.
				echo '<div class="vf-stack__head">';
				self::label( $for, $label, $args );
				echo '</div>';
				return;
			}
			self::label( $for, $label, $args );
		}

		/**
		 * Cierra el campo apilado.
		 */
		public static function stack_end(): void {
			echo '</div>';
		}

		/**
		 * Abre dos columnas, o tres (campos apilados en una línea), o tantas como quepan.
		 *
		 * @param int|array $args 2 o 3; o una lista de opciones: columns (2 o 3) y auto (true: tantas columnas como quepan,
		 *                        mínimo --vf-group-min cada una, para un número variable de grupos con su título y su lista).
		 *                        Por debajo de 782 px, una columna, como siempre.
		 */
		public static function cols_start( $args = 2 ): void {
			$auto    = is_array( $args ) && ! empty( $args['auto'] );
			$columns = is_array( $args ) ? (int) ( $args['columns'] ?? 2 ) : (int) $args;
			echo '<div class="vf-cols' . ( $auto ? ' vf-cols--auto' : ( 3 === $columns ? ' vf-cols--3' : '' ) ) . '">';
		}

		/**
		 * Cierra las columnas.
		 */
		public static function cols_end(): void {
			echo '</div>';
		}

		/**
		 * Ayuda «?».
		 *
		 * @param string $text Texto de la ayuda (admite negrita y enlaces).
		 */
		public static function help( string $text ): void {
			if ( '' === $text ) {
				return;
			}
			$id = 'vf-help-' . ( ++self::$uid );
			echo '<span class="vf-help"><button type="button" class="vf-help__btn" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr( self::$labels['help'] ) . '">?</button>';
			echo '<span class="vf-help__pop" id="' . esc_attr( $id ) . '" role="tooltip" hidden>' . wp_kses_post( $text ) . '</span></span>';
		}

		/*
		 * ------------------------------------------------------------------
		 * Campos
		 * ------------------------------------------------------------------
		 */

		/**
		 * Campo de una línea: texto, número, fecha, correo, buscar…
		 *
		 * @param array $args id, name, value, type, placeholder, unit (€, %, días), hint, error, full, disabled, attrs.
		 */
		public static function input( array $args ): void {
			$type  = (string) ( $args['type'] ?? 'text' );
			$class = 'vf-input' . ( ! empty( $args['error'] ) ? ' is-invalid' : '' ) . ( ! empty( $args['full'] ) ? ' vf-w-full' : '' );
			$field = '<input type="' . esc_attr( $type ) . '" class="' . esc_attr( $class ) . '"' . self::common( $args ) . self::attr( 'value', $args['value'] ?? '' ) . self::attr( 'placeholder', $args['placeholder'] ?? '' ) . '>';
			if ( ! empty( $args['unit'] ) ) {
				$field = '<span class="vf-affix">' . $field . '<span class="vf-affix__unit">' . esc_html( (string) $args['unit'] ) . '</span></span>';
			}
			echo $field; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Montado arriba con esc_attr() y esc_html().
			self::hints( $args );
		}

		/**
		 * Contraseña o clave, con el botón del ojo.
		 *
		 * @param array $args Los de input().
		 */
		public static function password( array $args ): void {
			echo '<span class="vf-pass"><input type="password" class="vf-input' . ( ! empty( $args['error'] ) ? ' is-invalid' : '' ) . '" autocomplete="off"' . self::common( $args ) . self::attr( 'value', $args['value'] ?? '' ) . self::attr( 'placeholder', $args['placeholder'] ?? '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- common() y attr() escapan.
			echo '<button type="button" class="vf-pass__eye" aria-pressed="false" aria-label="' . esc_attr( self::$labels['show'] ) . '"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button></span>';
			self::hints( $args );
		}

		/**
		 * Texto largo.
		 *
		 * @param array $args id, name, value, rows, placeholder, hint, error, full, disabled, attrs,
		 *                    code (2.0.0: letra de ancho fijo y sin partir líneas, para código o archivos de texto).
		 */
		public static function textarea( array $args ): void {
			$class = 'vf-textarea' . ( ! empty( $args['error'] ) ? ' is-invalid' : '' ) . ( ! empty( $args['full'] ) ? ' vf-w-full' : '' ) . ( ! empty( $args['code'] ) ? ' vf-textarea--code' : '' );
			echo '<textarea class="' . esc_attr( $class ) . '" rows="' . esc_attr( (string) (int) ( $args['rows'] ?? 3 ) ) . '"' . self::common( $args ) . self::attr( 'placeholder', $args['placeholder'] ?? '' ) . '>' . esc_textarea( (string) ( $args['value'] ?? '' ) ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- common() y attr() escapan.
			self::hints( $args );
		}

		/**
		 * Desplegable.
		 *
		 * @param array $args id, name, options (valor => texto, o valor => array( 'label' => texto, 'attrs' => datos de esa opción ),
		 *                    o un grupo: array( 'label' => nombre del grupo, 'options' => sus opciones )), value, hint, error, full,
		 *                    disabled, attrs.
		 */
		public static function select( array $args ): void {
			$class = 'vf-select' . ( ! empty( $args['error'] ) ? ' is-invalid' : '' ) . ( ! empty( $args['full'] ) ? ' vf-w-full' : '' );
			echo '<select class="' . esc_attr( $class ) . '"' . self::common( $args ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- common() escapa.
			foreach ( (array) ( $args['options'] ?? array() ) as $value => $text ) {
				if ( is_array( $text ) && isset( $text['options'] ) ) {
					// Un grupo: su nombre y sus opciones.
					echo '<optgroup label="' . esc_attr( (string) ( $text['label'] ?? '' ) ) . '">';
					foreach ( (array) $text['options'] as $group_value => $group_text ) {
						self::option( $group_value, $group_text, (string) ( $args['value'] ?? '' ) );
					}
					echo '</optgroup>';
					continue;
				}
				self::option( $value, $text, (string) ( $args['value'] ?? '' ) );
			}
			echo '</select>';
			self::hints( $args );
		}

		/**
		 * Una opción de un desplegable.
		 *
		 * @param mixed  $value    Valor.
		 * @param mixed  $text     Texto, o array( 'label' => texto, 'attrs' => datos de la opción ).
		 * @param string $selected Valor elegido.
		 */
		private static function option( $value, $text, string $selected ): void {
			$extra = '';
			if ( is_array( $text ) ) {
				$extra = self::attrs( (array) ( $text['attrs'] ?? array() ) );
				$text  = (string) ( $text['label'] ?? '' );
			}
			echo '<option value="' . esc_attr( (string) $value ) . '"' . ( (string) $value === $selected ? ' selected' : '' ) . $extra . '>' . esc_html( (string) $text ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
		}

		/**
		 * Interruptor (sí / no).
		 *
		 * @param array $args id, name, value (lo que se envía marcado; por defecto 'yes'), off (lo que se envía sin marcar; sin él, apagado no envía nada), checked, disabled, hint, attrs.
		 */
		public static function toggle( array $args ): void {
			if ( isset( $args['off'] ) && ! empty( $args['name'] ) ) {
				// Con «off» el interruptor siempre envía su estado: apagado, y también desactivado (el navegador no envía un campo desactivado).
				$sent = ( ! empty( $args['disabled'] ) && ! empty( $args['checked'] ) ) ? (string) ( $args['value'] ?? 'yes' ) : (string) $args['off'];
				self::hidden( (string) $args['name'], $sent );
			}
			echo '<label class="vf-switch"><input type="checkbox"' . self::common( $args ) . self::attr( 'value', $args['value'] ?? 'yes' ) . ( ! empty( $args['checked'] ) ? ' checked' : '' ) . '><span class="vf-switch__track"></span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- common() y attr() escapan.
			self::hints( $args );
		}

		/**
		 * Casillas (varias a la vez) u opciones (solo una).
		 *
		 * @param array $args name, options (valor => texto), value (valor o lista de valores marcados), type ('checkbox' | 'radio'), disabled, hint.
		 */
		public static function checks( array $args ): void {
			$type    = 'radio' === ( $args['type'] ?? '' ) ? 'radio' : 'checkbox';
			$checked = array_map( 'strval', (array) ( $args['value'] ?? array() ) );
			$name    = (string) ( $args['name'] ?? '' ) . ( 'checkbox' === $type && '' !== (string) ( $args['name'] ?? '' ) ? '[]' : '' );
			echo '<div class="vf-checks"' . ( 'radio' === $type ? ' role="radiogroup"' : '' ) . '>';
			foreach ( (array) ( $args['options'] ?? array() ) as $value => $text ) {
				echo '<label class="vf-check"><input type="' . esc_attr( $type ) . '"' . self::attr( 'name', $name ) . ' value="' . esc_attr( (string) $value ) . '"' . ( in_array( (string) $value, $checked, true ) ? ' checked' : '' ) . ( ! empty( $args['disabled'] ) ? ' disabled' : '' ) . '> ' . esc_html( (string) $text ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			}
			echo '</div>';
			self::hints( $args );
		}

		/**
		 * Opciones grandes con explicación (solo una).
		 *
		 * @param array $args name, value, options (valor => array( 'label' => …, 'text' => …, 'disabled' => bool )).
		 */
		public static function options( array $args ): void {
			echo '<div class="vf-options" role="radiogroup">';
			foreach ( (array) ( $args['options'] ?? array() ) as $value => $option ) {
				echo '<label class="vf-option"><input type="radio"' . self::attr( 'name', $args['name'] ?? '' ) . ' value="' . esc_attr( (string) $value ) . '"' . ( (string) $value === (string) ( $args['value'] ?? '' ) ? ' checked' : '' ) . ( ! empty( $option['disabled'] ) ? ' disabled' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
				echo '<strong>' . esc_html( (string) ( $option['label'] ?? '' ) ) . '</strong>';
				if ( ! empty( $option['text'] ) ) {
					echo ' &mdash; <span>' . esc_html( (string) $option['text'] ) . '</span>';
				}
				echo '</label>';
			}
			echo '</div>';
		}

		/**
		 * Deslizador con su valor al lado.
		 *
		 * @param array $args id, name, value, min, max, step, unit (px, %…), disabled.
		 */
		public static function slider( array $args ): void {
			$unit = (string) ( $args['unit'] ?? '' );
			echo '<span class="vf-slider"><input type="range"' . self::common( $args ) . self::attr( 'value', $args['value'] ?? '' ) . self::attr( 'min', $args['min'] ?? '' ) . self::attr( 'max', $args['max'] ?? '' ) . self::attr( 'step', $args['step'] ?? '' ) . self::attr( 'data-vf-unit', $unit ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- common() y attr() escapan.
			echo '<output class="vf-slider__value">' . esc_html( (string) ( $args['value'] ?? '' ) . $unit ) . '</output></span>';
		}

		/**
		 * Color: el selector del navegador con su código al lado.
		 *
		 * @param array $args id, name, value (#rrggbb), disabled, attrs.
		 */
		public static function color( array $args ): void {
			$value = (string) ( $args['value'] ?? '' );
			echo '<span class="vf-color"><input type="color"' . self::common( $args ) . self::attr( 'value', $value ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- common() y attr() escapan.
			echo '<output class="vf-color__value">' . esc_html( $value ) . '</output></span>';
		}

		/**
		 * Imagen de la biblioteca de medios de WordPress: la vista previa, el id (oculto) y los botones de elegir y quitar.
		 * La pantalla que la usa llama antes a wp_enqueue_media().
		 *
		 * @param array $args id, name, value (id del adjunto), url (la imagen actual), select y clear (textos de los botones),
		 *                    title y use (título y botón de la ventana de medios).
		 */
		public static function media( array $args ): void {
			$url = (string) ( $args['url'] ?? '' );
			echo '<div class="vf-media" data-vf-media' . self::attr( 'data-vf-media-title', $args['title'] ?? '' ) . self::attr( 'data-vf-media-use', $args['use'] ?? '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			echo '<span class="vf-media__preview"' . ( '' === $url ? ' hidden' : '' ) . '>' . ( '' === $url ? '' : '<img src="' . esc_url( $url ) . '" alt="">' ) . '</span>';
			echo '<input type="hidden"' . self::attr( 'id', $args['id'] ?? '' ) . self::attr( 'name', $args['name'] ?? '' ) . ' value="' . esc_attr( (string) ( $args['value'] ?? '' ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			echo '<span class="vf-media__buttons">';
			self::button( (string) ( $args['select'] ?? '' ), array( 'small' => true, 'attrs' => array( 'data-vf-media-select' => '' ) ) );
			self::button( (string) ( $args['clear'] ?? self::$labels['remove'] ), array( 'small' => true, 'attrs' => array( 'data-vf-media-clear' => '' ) ) );
			echo '</span></div>';
		}

		/*
		 * ------------------------------------------------------------------
		 * Botones, insignias y avisos
		 * ------------------------------------------------------------------
		 */

		/**
		 * Botón.
		 *
		 * @param string $label Texto.
		 * @param array  $args  variant ('' | 'primary' | 'danger'), small, type ('button' | 'submit'), url (lo convierte en enlace), disabled, attrs.
		 */
		public static function button( string $label, array $args = array() ): void {
			$variant = (string) ( $args['variant'] ?? '' );
			$class   = 'vf-button' . ( in_array( $variant, array( 'primary', 'danger' ), true ) ? ' vf-button--' . $variant : '' ) . ( ! empty( $args['small'] ) ? ' vf-button--small' : '' );
			$attrs   = self::attrs( (array) ( $args['attrs'] ?? array() ) );
			if ( ! empty( $args['url'] ) ) {
				echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( (string) $args['url'] ) . '"' . $attrs . '>' . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
				return;
			}
			echo '<button type="' . ( 'submit' === ( $args['type'] ?? '' ) ? 'submit' : 'button' ) . '" class="' . esc_attr( $class ) . '"' . ( ! empty( $args['disabled'] ) ? ' disabled' : '' ) . $attrs . '>' . esc_html( $label ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
		}

		/**
		 * Botón que hace un envío normal (POST) a otra dirección, sin estar dentro de un formulario (2.0.0).
		 * Sirve en una celda de tabla, en una fila de botones o dentro de otro formulario: el kit monta el
		 * formulario al pulsarlo (necesita JavaScript). Con 'form' => true escribe un <form> de verdad,
		 * que funciona sin JavaScript pero no puede ir dentro de otro formulario.
		 *
		 * @param string $label Texto.
		 * @param array  $args  url (destino, p. ej. admin_url( 'admin-post.php' )), fields (nombre => valor),
		 *                      nonce (acción del nonce; va en el campo _wpnonce), form (bool),
		 *                      confirm (pregunta antes), confirm_ok (texto del botón de aceptar),
		 *                      confirm_title, confirm_danger (aceptar en rojo),
		 *                      y los de button(): variant, small, disabled, attrs.
		 */
		public static function post_button( string $label, array $args ): void {
			$fields = array_map( 'strval', (array) ( $args['fields'] ?? array() ) );
			if ( ! empty( $args['nonce'] ) ) {
				$fields['_wpnonce'] = wp_create_nonce( (string) $args['nonce'] );
			}
			$attrs = self::confirm_attrs( $args ) + (array) ( $args['attrs'] ?? array() );
			$btn   = array(
				'variant'  => (string) ( $args['variant'] ?? '' ),
				'small'    => ! empty( $args['small'] ),
				'disabled' => ! empty( $args['disabled'] ),
			);
			if ( ! empty( $args['form'] ) ) {
				echo '<form method="post" class="vf-inline-form" action="' . esc_url( (string) ( $args['url'] ?? '' ) ) . '">';
				foreach ( $fields as $name => $value ) {
					echo '<input type="hidden" name="' . esc_attr( (string) $name ) . '" value="' . esc_attr( $value ) . '">';
				}
				self::button( $label, $btn + array( 'type' => 'submit', 'attrs' => $attrs ) );
				echo '</form>';
				return;
			}
			$attrs['data-vf-post']   = esc_url_raw( (string) ( $args['url'] ?? '' ) );
			$attrs['data-vf-fields'] = (string) wp_json_encode( (object) $fields );
			self::button( $label, $btn + array( 'attrs' => $attrs ) );
		}

		/**
		 * Atributos de la confirmación del kit (data-vf-confirm…) a partir de confirm, confirm_ok,
		 * confirm_title y confirm_danger (2.0.0). Se pueden pasar en 'attrs' a button().
		 *
		 * @param array $args confirm, confirm_ok, confirm_title, confirm_danger.
		 * @return array<string,string>
		 */
		public static function confirm_attrs( array $args ): array {
			if ( empty( $args['confirm'] ) ) {
				return array();
			}
			$attrs = array( 'data-vf-confirm' => (string) $args['confirm'] );
			if ( ! empty( $args['confirm_title'] ) ) {
				$attrs['data-vf-confirm-title'] = (string) $args['confirm_title'];
			}
			if ( ! empty( $args['confirm_ok'] ) ) {
				$attrs['data-vf-confirm-ok'] = (string) $args['confirm_ok'];
			}
			if ( ! empty( $args['confirm_danger'] ) ) {
				$attrs['data-vf-confirm-danger'] = '1';
			}
			return $attrs;
		}

		/**
		 * Abre una fila de botones.
		 *
		 * @param bool  $end  Alineados a la derecha.
		 * @param array $args id, show_if, hide_if, hidden (ver conditions()).
		 */
		public static function actions_start( bool $end = false, array $args = array() ): void {
			echo '<div class="vf-actions' . ( $end ? ' vf-actions--end' : '' ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . self::conditions( $args ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y conditions() escapan.
		}

		/**
		 * Cierra la fila de botones.
		 */
		public static function actions_end(): void {
			echo '</div>';
		}

		/**
		 * Insignia de estado.
		 *
		 * @param string $label   Texto.
		 * @param string $variant '' (violeta) | 'primary' | 'success' | 'warning' | 'danger' | 'soft'.
		 * @param array  $args    title (explicación al pasar el ratón), hidden, attrs; toggle: la insignia es un botón que enseña y
		 *                        esconde un detalle (true: el de su fila de la tabla; o el id de otra pieza).
		 */
		public static function badge( string $label, string $variant = '', array $args = array() ): void {
			$class = 'vf-badge' . ( in_array( $variant, array( 'primary', 'success', 'warning', 'danger', 'soft' ), true ) ? ' vf-badge--' . $variant : '' );
			$rest  = self::attr( 'title', $args['title'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) );
			if ( ! empty( $args['toggle'] ) ) {
				$target = true === $args['toggle'] ? '' : (string) $args['toggle'];
				echo '<button type="button" class="' . esc_attr( $class ) . ' vf-badge--button" data-vf-toggle="' . esc_attr( $target ) . '" aria-expanded="false"' . self::attr( 'aria-controls', $target ) . $rest . '>' . esc_html( $label ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
				return;
			}
			echo '<span class="' . esc_attr( $class ) . '"' . $rest . '>' . esc_html( $label ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Icono que se pulsa: un enlace (con url) o un botón.
		 *
		 * @param array $args img (dirección de la imagen), label (nombre: se lee y sale al pasar el ratón), url, new_tab,
		 *                    line (icono de una sola tinta oscura: de noche se aclara), small, disabled, attrs.
		 */
		public static function icon( array $args ): void {
			$label = (string) ( $args['label'] ?? '' );
			$class = 'vf-icon' . ( ! empty( $args['line'] ) ? ' vf-icon--line' : '' ) . ( ! empty( $args['small'] ) ? ' vf-icon--small' : '' );
			$rest  = self::attr( 'title', $label ) . self::attr( 'aria-label', $label ) . self::attrs( (array) ( $args['attrs'] ?? array() ) );
			$img   = '<img src="' . esc_url( (string) ( $args['img'] ?? '' ) ) . '" alt="">';
			if ( ! empty( $args['url'] ) ) {
				echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( (string) $args['url'] ) . '"' . ( ! empty( $args['new_tab'] ) ? ' target="_blank" rel="noopener"' : '' ) . $rest . '>' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan; $img va escapada.
				return;
			}
			echo '<button type="button" class="' . esc_attr( $class ) . '"' . ( ! empty( $args['disabled'] ) ? ' disabled' : '' ) . $rest . '>' . $img . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan; $img va escapada.
		}

		/**
		 * Miniatura que se pulsa: una imagen pequeña (un código QR, una vista previa) que abre un enlace.
		 *
		 * @param array $args img (dirección de la imagen, o la propia imagen en «data:image/…»), url, label (nombre: se lee y sale
		 *                    al pasar el ratón), new_tab, attrs.
		 */
		public static function thumb( array $args ): void {
			$label = (string) ( $args['label'] ?? '' );
			$img   = (string) ( $args['img'] ?? '' );
			// Una imagen incrustada no es una dirección: esc_url() la borraría.
			$src  = 0 === strpos( $img, 'data:image/' ) ? esc_attr( $img ) : esc_url( $img );
			$rest = self::attr( 'title', $label ) . self::attr( 'aria-label', $label ) . self::attrs( (array) ( $args['attrs'] ?? array() ) );
			echo '<a class="vf-thumb" href="' . esc_url( (string) ( $args['url'] ?? '' ) ) . '"' . ( ! empty( $args['new_tab'] ) ? ' target="_blank" rel="noopener"' : '' ) . $rest . '><img src="' . $src . '" alt=""></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan; $src va escapada arriba.
		}

		/**
		 * Devuelve como texto lo que escribe una pieza, para meterla en la celda de una tabla.
		 *
		 * @param callable $render Función que escribe piezas del kit.
		 */
		public static function capture( callable $render ): string {
			ob_start();
			call_user_func( $render );
			return (string) ob_get_clean();
		}

		/**
		 * Aviso dentro de la pantalla.
		 *
		 * @param string $html    Texto (admite negrita y enlaces).
		 * @param string $variant '' (información) | 'success' | 'warning' | 'danger'.
		 * @param array  $args    id, hidden (llega escondido; lo enseña el script de la pantalla), attrs.
		 */
		public static function note( string $html, string $variant = '', array $args = array() ): void {
			echo '<div class="vf-note' . ( in_array( $variant, array( 'success', 'warning', 'danger' ), true ) ? ' vf-note--' . esc_attr( $variant ) : '' ) . '"' . ( 'danger' === $variant ? ' role="alert"' : '' ) . self::attr( 'id', $args['id'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '><div>' . wp_kses_post( $html ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Párrafo de texto dentro de un bloque.
		 *
		 * @param string $html Texto (admite negrita, salto de línea y enlaces).
		 */
		public static function text( string $html ): void {
			echo '<p class="vf-text">' . wp_kses(
				$html,
				array(
					'a'      => array(
						'href'   => true,
						'target' => true,
						'rel'    => true,
					),
					'b'      => array(),
					'strong' => array(),
					'em'     => array(),
					'code'   => array(),
					'br'     => array(),
				)
			) . '</p>';
		}

		/**
		 * Texto con formato que escribe el usuario (notas, condiciones…): títulos en negrita, párrafos, listas y enlaces.
		 *
		 * @param string $html Texto. Solo pasan: b, strong, em, a, br, p, div, ul, ol y li, sin clases ni estilos.
		 */
		public static function prose( string $html ): void {
			$plain = array();
			echo '<div class="vf-prose">' . wp_kses(
				$html,
				array(
					'a'      => array(
						'href'   => true,
						'target' => true,
						'rel'    => true,
					),
					'b'      => $plain,
					'strong' => $plain,
					'em'     => $plain,
					'br'     => $plain,
					'p'      => $plain,
					'div'    => $plain,
					'ul'     => $plain,
					'ol'     => $plain,
					'li'     => $plain,
				)
			) . '</div>';
		}

		/**
		 * Lista de puntos: avisos o resultados, uno por línea.
		 *
		 * @param string[] $items Textos.
		 * @param array    $args  id, hidden (llega escondida; la rellena y la enseña el script de la pantalla), attrs.
		 */
		public static function bullets( array $items, array $args = array() ): void {
			echo '<ul class="vf-list"' . self::attr( 'id', $args['id'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			foreach ( $items as $item ) {
				echo '<li>' . esc_html( (string) $item ) . '</li>';
			}
			echo '</ul>';
		}

		/**
		 * Campo oculto: un dato que viaja con el formulario sin verse.
		 *
		 * @param string $name  Nombre.
		 * @param string $value Valor.
		 */
		public static function hidden( string $name, string $value ): void {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}

		/**
		 * Texto pequeño bajo un campo, cuando no basta el `hint` del propio campo (un aviso que cambia según lo elegido).
		 *
		 * @param string $text Texto.
		 * @param array  $args id, error (en rojo), hidden, strong (un dato en negrita detrás del texto, por ejemplo «Ejemplo: FAC-2026/0001»),
		 *                     help (texto de una ayuda «?» detrás del texto), attrs.
		 */
		public static function hint( string $text, array $args = array() ): void {
			echo '<span class="vf-hint' . ( ! empty( $args['error'] ) ? ' vf-hint--error' : '' ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>' . esc_html( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			if ( isset( $args['strong'] ) ) {
				echo ' <strong>' . esc_html( (string) $args['strong'] ) . '</strong>';
			}
			if ( ! empty( $args['help'] ) ) {
				self::help( (string) $args['help'] );
			}
			echo '</span>';
		}

		/**
		 * Buscador con etiquetas: se escribe, se elige de la lista y lo elegido queda como etiqueta. La búsqueda la pone cada plugin.
		 *
		 * @param array $args label, chips (clave => texto de lo ya elegido), placeholder, remove (texto del aspa, para lectores de pantalla),
		 *                    field (nombre del buscador, va en data-vf-picker), attrs.
		 */
		public static function picker( array $args ): void {
			echo '<div class="vf-picker"' . self::attr( 'data-vf-picker', $args['field'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			if ( ! empty( $args['label'] ) ) {
				echo '<span class="vf-label">' . esc_html( (string) $args['label'] ) . '</span>';
			}
			echo '<div class="vf-picker__box">';
			foreach ( (array) ( $args['chips'] ?? array() ) as $key => $text ) {
				echo '<span class="vf-chip" data-vf-chip="' . esc_attr( (string) $key ) . '">' . esc_html( (string) $text ) . '<button type="button" class="vf-chip__x" data-vf-chip-remove' . self::attr( 'aria-label', $args['remove'] ?? '' ) . '>&times;</button></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			}
			echo '<input type="text" class="vf-picker__input" autocomplete="off"' . self::attr( 'placeholder', $args['placeholder'] ?? '' ) . self::attr( 'aria-label', $args['label'] ?? '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			echo '</div><ul class="vf-picker__list" hidden></ul></div>';
		}

		/**
		 * Abre una zona del kit dentro de una pantalla que no es suya: la caja de un pedido, la ficha de un producto,
		 * el perfil de un usuario. Va siempre de día, como el resto de WordPress. Antes hay que cargar el kit en esa
		 * pantalla con enqueue().
		 *
		 * @param array $args side (caja estrecha de la columna lateral: todo apilado y los botones a todo el ancho), id, attrs.
		 */
		public static function embed_start( array $args = array() ): void {
			echo '<div class="vf-kit vf-embed' . ( ! empty( $args['side'] ) ? ' vf-embed--side' : '' ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Cierra la zona del kit.
		 */
		public static function embed_end(): void {
			echo '</div>';
		}

		/**
		 * Abre un grupo: junta varias piezas para que el script las encuentre. No tiene aspecto propio.
		 *
		 * @param array $args id, attrs, show_if, hide_if, hidden (ver conditions()).
		 */
		public static function group_start( array $args = array() ): void {
			echo '<div class="vf-group"' . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . self::conditions( $args ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr(), attrs() y conditions() escapan.
		}

		/**
		 * Cierra el grupo.
		 */
		public static function group_end(): void {
			echo '</div>';
		}

		/**
		 * Abre una plantilla: piezas que no se ven y que el script copia al añadir un elemento a una lista.
		 *
		 * @param array $attrs Atributos (data-*) para que el script la encuentre.
		 */
		public static function template_start( array $attrs = array() ): void {
			echo '<template' . self::attrs( $attrs ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
		}

		/**
		 * Cierra la plantilla.
		 */
		public static function template_end(): void {
			echo '</template>';
		}

		/*
		 * ------------------------------------------------------------------
		 * Listas
		 * ------------------------------------------------------------------
		 */

		/**
		 * Abre la barra de filtros de una lista: un formulario que busca recargando la página.
		 *
		 * @param array $args hidden (nombre => valor de los datos que viajan con la búsqueda), id, attrs,
		 *                    autosubmit (2.1.0: al cambiar un desplegable o una casilla, el formulario se envía solo y su
		 *                    botón de enviar se esconde; sin JavaScript el botón se ve y funciona).
		 */
		public static function toolbar_start( array $args = array() ): void {
			echo '<form class="vf-toolbar" method="get"' . self::attr( 'id', $args['id'] ?? '' ) . ( ! empty( $args['autosubmit'] ) ? ' data-vf-autosubmit' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			foreach ( (array) ( $args['hidden'] ?? array() ) as $name => $value ) {
				self::hidden( (string) $name, (string) $value );
			}
		}

		/**
		 * Abre un campo de la barra de filtros, con su nombre encima.
		 *
		 * @param string $for   id del campo.
		 * @param string $label Nombre.
		 * @param bool   $grow  Ocupa el sitio que sobre (el buscador).
		 */
		public static function toolbar_field_start( string $for, string $label, bool $grow = false ): void {
			echo '<div' . ( $grow ? ' class="vf-toolbar__grow"' : '' ) . '><label' . self::attr( 'for', $for ) . '>' . esc_html( $label ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
		}

		/**
		 * Cierra el campo de la barra de filtros.
		 */
		public static function toolbar_field_end(): void {
			echo '</div>';
		}

		/**
		 * Cierra la barra de filtros.
		 */
		public static function toolbar_end(): void {
			echo '</form>';
		}

		/**
		 * Fila de mandos de una lista con dos zonas (2.1.0): a la izquierda y a la derecha, en una línea; por debajo
		 * de 782 px, una debajo de otra. Para poner juntos dos formularios distintos, por ejemplo la acción en lote
		 * (bulk_actions() con 'form') y la barra de filtros (toolbar_start()). Se cierra con listbar_end(); entre las
		 * dos zonas va listbar_side().
		 */
		public static function listbar_start(): void {
			echo '<div class="vf-listbar"><div class="vf-listbar__side">';
		}

		/**
		 * Pasa a la zona de la derecha de la fila de mandos.
		 */
		public static function listbar_side(): void {
			echo '</div><div class="vf-listbar__side vf-listbar__side--end">';
		}

		/**
		 * Cierra la fila de mandos.
		 */
		public static function listbar_end(): void {
			echo '</div></div>';
		}

		/**
		 * Abre una tabla.
		 *
		 * @param array $columns clave => texto, o clave => array( 'label' => …, 'num' => true (a la derecha), 'sort' => … ).
		 *                       La cabecera ordena la lista de dos formas: 'sort' => array( 'url' => …, 'dir' => '' | 'asc' | 'desc' )
		 *                       (el plugin da la dirección de cada columna), o 'sort' => true (ordena por la clave de la columna) o
		 *                       'sort' => 'otra_clave', con la dirección común de $args['sort'].
		 * @param array $args    Todo opcional:
		 *                       select       nombre del campo de las casillas de cada fila (se envía como nombre[]); añade una
		 *                                    primera columna con la casilla «todas».
		 *                       select_label texto de la casilla de cada fila (lectores de pantalla y ficha del móvil).
		 *                       select_all_label texto (para lectores de pantalla) de la casilla «todas».
		 *                       sort         array( 'by' => clave ordenada, 'order' => 'asc' | 'desc',
		 *                                    'url' => dirección con %1$s (clave) y %2$s (orden) ).
		 *                       id, class, attrs.
		 */
		public static function table_start( array $columns, array $args = array() ): void {
			self::$table = array(
				'select'       => (string) ( $args['select'] ?? '' ),
				'select_label' => (string) ( $args['select_label'] ?? self::$labels['select'] ),
			);
			$common = (array) ( $args['sort'] ?? array() );
			$by     = (string) ( $common['by'] ?? '' );
			$order  = 'desc' === ( $common['order'] ?? '' ) ? 'desc' : 'asc';
			$url    = (string) ( $common['url'] ?? '' );

			echo '<table class="' . esc_attr( trim( 'vf-table ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '><thead><tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			if ( '' !== self::$table['select'] ) {
				echo '<th scope="col" class="vf-table__select"><label class="vf-check"><input type="checkbox" data-vf-select-all> <span class="vf-sr">' . esc_html( (string) ( $args['select_all_label'] ?? self::$labels['select_all'] ) ) . '</span></label></th>';
			}
			foreach ( $columns as $key => $column ) {
				$num   = is_array( $column ) && ! empty( $column['num'] );
				$label = (string) ( is_array( $column ) ? ( $column['label'] ?? '' ) : $column );
				$sort  = is_array( $column ) ? ( $column['sort'] ?? array() ) : array();
				$dir   = '';
				$href  = '';
				if ( is_array( $sort ) ) {
					// La columna trae su propia dirección.
					$dir  = in_array( $sort['dir'] ?? '', array( 'asc', 'desc' ), true ) ? (string) $sort['dir'] : '';
					$href = (string) ( $sort['url'] ?? '' );
				} elseif ( ! empty( $sort ) && '' !== $url ) {
					// La dirección común de la tabla, con la clave de la columna y el orden que toca al pulsar.
					$sort_key = true === $sort ? (string) $key : (string) $sort;
					$dir      = $sort_key === $by ? $order : '';
					$href     = sprintf( $url, rawurlencode( $sort_key ), 'asc' === $dir ? 'desc' : 'asc' );
				}
				echo '<th scope="col"' . ( $num ? ' class="vf-table__num"' : '' ) . ( '' !== $dir ? ' aria-sort="' . ( 'asc' === $dir ? 'ascending' : 'descending' ) . '"' : '' ) . '>';
				if ( '' !== $href ) {
					echo '<a class="vf-table__sort' . ( '' !== $dir ? ' is-' . esc_attr( $dir ) : '' ) . '" href="' . esc_url( $href ) . '">' . esc_html( $label ) . '</a>';
				} else {
					echo esc_html( $label );
				}
				echo '</th>';
			}
			echo '</tr></thead><tbody>';
		}

		/**
		 * Escribe una fila. Las celdas admiten HTML sencillo (negrita, enlaces, insignias, iconos).
		 *
		 * Una celda puede ser una función (Closure) que escribe controles del kit (select(), button(), post_button()…).
		 * Su salida no pasa por wp_kses: la escapan los ayudantes del kit.
		 *
		 * @param array $columns Las mismas columnas de table_start().
		 * @param array $cells   clave => contenido (texto con HTML sencillo, o Closure).
		 * @param array $args    total (la fila de los totales: en negrita y, en el móvil, su primera celda con texto es el título de la
		 *                       ficha, sin el nombre de la columna, y las celdas vacías no salen), cont (la fila sigue a la de arriba:
		 *                       mismo grupo, sin línea entre ellas), same (claves de las celdas que repiten la de arriba: solo se ven en
		 *                       el móvil, donde cada fila es una ficha), detail (texto de una fila de detalle escondida, que abre una
		 *                       insignia con toggle; 2.1.0: o una función (Closure) que escribe piezas del kit), allowed (etiquetas admitidas, formato de wp_kses(); sin él, las de una entrada),
		 *                       select (valor de la casilla de la fila, si la tabla la lleva), select_label (texto de esa casilla),
		 *                       class, attrs (atributos de la fila: data-*…).
		 */
		public static function table_row( array $columns, array $cells, array $args = array() ): void {
			$same   = (array) ( $args['same'] ?? array() );
			$total  = ! empty( $args['total'] );
			$titled = false;
			$select = (string) ( self::$table['select'] ?? '' );
			$row    = trim( ( ! empty( $args['cont'] ) ? 'vf-table__cont' : '' ) . ( $total ? ' vf-table__total' : '' ) . ( ! empty( $args['class'] ) ? ' ' . (string) $args['class'] : '' ) );
			echo '<tr' . ( '' !== $row ? ' class="' . esc_attr( $row ) . '"' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapa.
			if ( '' !== $select ) {
				$select_label = (string) ( $args['select_label'] ?? self::$table['select_label'] );
				echo '<td class="vf-table__select" data-label="' . esc_attr( $select_label ) . '">';
				if ( isset( $args['select'] ) && '' !== (string) $args['select'] ) {
					echo '<label class="vf-check"><input type="checkbox" name="' . esc_attr( $select ) . '[]" value="' . esc_attr( (string) $args['select'] ) . '" data-vf-select> <span class="vf-sr">' . esc_html( $select_label ) . '</span></label>';
				}
				echo '</td>';
			}
			foreach ( $columns as $key => $column ) {
				$num     = is_array( $column ) && ! empty( $column['num'] );
				$label   = (string) ( is_array( $column ) ? ( $column['label'] ?? '' ) : $column );
				$classes = trim( ( $num ? 'vf-table__num' : '' ) . ( in_array( $key, $same, true ) ? ' vf-table__same' : '' ) );
				$cell    = $cells[ $key ] ?? '';
				if ( $cell instanceof \Closure ) {
					// Celda con controles: lleva su clase (el campo toma su fondo y el desplegable el ancho de su texto).
					$html    = self::capture( $cell );
					$classes = trim( $classes . ' vf-table__ctrl' );
				} else {
					$content = (string) $cell;
					$html    = isset( $args['allowed'] ) ? wp_kses( $content, (array) $args['allowed'] ) : wp_kses_post( $content );
				}
				if ( $total && '' === trim( $html ) ) {
					$classes = trim( $classes . ' vf-table__empty' );
				} elseif ( $total && ! $titled ) {
					$classes = trim( $classes . ' vf-table__title' );
					$titled  = true;
				}
				// El nombre de la columna va en data-label: en el móvil cada fila es una ficha y lo enseña.
				echo '<td data-label="' . esc_attr( $label ) . '"' . ( '' !== $classes ? ' class="' . esc_attr( $classes ) . '"' : '' ) . '><span>' . $html . '</span></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses() o los ayudantes del kit.
			}
			echo '</tr>';
			$colspan = count( $columns ) + ( '' !== $select ? 1 : 0 );
			if ( ( $args['detail'] ?? null ) instanceof \Closure ) {
				// 2.1.0: un detalle con piezas del kit (subcard(), facts(), botones…), como el de una tarjeta.
				echo '<tr class="vf-table__detail" hidden><td class="vf-table__pieces" colspan="' . (int) $colspan . '">' . self::capture( $args['detail'] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Lo escriben los ayudantes del kit.
			} elseif ( isset( $args['detail'] ) && '' !== trim( (string) $args['detail'] ) ) {
				echo '<tr class="vf-table__detail" hidden><td colspan="' . (int) $colspan . '">' . esc_html( (string) $args['detail'] ) . '</td></tr>';
			}
		}

		/**
		 * Cierra la tabla.
		 */
		public static function table_end(): void {
			self::$table = array(
				'select'       => '',
				'select_label' => '',
			);
			echo '</tbody></table>';
		}

		/**
		 * Acción en lote: desplegable de acciones y su botón, dentro de un <form> normal que abre
		 * el plugin (con su nonce) y que contiene la tabla con 'select'. El servidor recibe el valor
		 * elegido en 'name' y las casillas marcadas en el nombre de 'select' de table_start().
		 *
		 * @param array $args options (valor => texto; la primera opción vacía la pone el kit), name (por defecto
		 *                    'bulk_action'), label (texto de la opción vacía y del desplegable), button (texto del
		 *                    botón), select_all (texto: añade una casilla «todas», útil en el móvil), confirm, id,
		 *                    form (2.1.0: id del formulario del plugin cuando la acción va fuera de él, por ejemplo en
		 *                    listbar_start(); el desplegable, el botón y la casilla «todas» van con ese formulario).
		 */
		public static function bulk_actions( array $args ): void {
			$id    = (string) ( $args['id'] ?? 'vf-bulk-' . ( ++self::$uid ) );
			$label = (string) ( $args['label'] ?? self::$labels['bulk'] );
			$form  = (string) ( $args['form'] ?? '' );
			$owner = '' !== $form ? array( 'form' => $form ) : array();
			echo '<div class="vf-bulk">';
			if ( ! empty( $args['select_all'] ) ) {
				echo '<label class="vf-check"><input type="checkbox" data-vf-select-all' . self::attr( 'form', $form ) . '> ' . esc_html( (string) $args['select_all'] ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			}
			echo '<label class="vf-sr" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			self::select(
				array(
					'id'      => $id,
					'name'    => (string) ( $args['name'] ?? 'bulk_action' ),
					'options' => array( '' => $label ) + (array) ( $args['options'] ?? array() ),
					'attrs'   => $owner,
				)
			);
			$attrs = $owner;
			if ( ! empty( $args['confirm'] ) ) {
				$attrs['data-vf-confirm'] = (string) $args['confirm'];
			}
			self::button(
				(string) ( $args['button'] ?? self::$labels['apply'] ),
				array(
					'type'  => 'submit',
					'attrs' => $attrs,
				)
			);
			echo '</div>';
		}

		/**
		 * Abre una rejilla de tarjetas (2.1.0): una lista que se ve como tarjetas, tantas por línea como quepan
		 * (mínimo --vf-cards-min cada una). Se rellena con cards_item(). Con 'select', cada tarjeta lleva la casilla
		 * de selección de la tabla (data-vf-select): la rejilla va dentro del formulario del plugin, con
		 * bulk_actions( [ 'select_all' => … ] ) para la casilla «todas».
		 *
		 * @param array $args select (nombre del campo de las casillas; llega como nombre[]), select_label (texto de la
		 *                    casilla, para lectores de pantalla), id, class, attrs.
		 */
		public static function cards_start( array $args = array() ): void {
			self::$cards = array(
				'select'       => (string) ( $args['select'] ?? '' ),
				'select_label' => (string) ( $args['select_label'] ?? self::$labels['select'] ),
			);
			echo '<div class="' . esc_attr( trim( 'vf-cards ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Una tarjeta de la rejilla (2.1.0): casilla e insignias arriba, título, subtítulo e importe, una línea de datos
		 * «nombre: valor», las acciones y un detalle escondido que abre una insignia (badge() con toggle).
		 * Del color contrario a su bloque, sin borde; marcada, lleva el contorno violeta.
		 *
		 * @param array $args select (valor de la casilla, si la rejilla la lleva), select_label (texto de esa casilla),
		 *                    badges (insignias: cada una label, variant y los argumentos de badge()), title, subtitle,
		 *                    amount (importe ya formateado por el plugin), facts (los datos, como en facts()),
		 *                    actions (Closure que escribe botones del kit: button(), post_button(), icon()…),
		 *                    detail (Closure que escribe piezas del kit, o un texto), detail_label (texto de la insignia que
		 *                    abre el detalle; por defecto el del kit, «Details»), id, class, attrs.
		 */
		public static function cards_item( array $args ): void {
			$id     = (string) ( $args['id'] ?? '' );
			$select = (string) self::$cards['select'];
			$detail = $args['detail'] ?? '';
			$has    = $detail instanceof \Closure || '' !== trim( (string) ( is_string( $detail ) ? $detail : '' ) );
			echo '<article class="' . esc_attr( trim( 'vf-cards__item ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'id', $id ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.

			$badges = (array) ( $args['badges'] ?? array() );
			$check  = '' !== $select && isset( $args['select'] ) && '' !== (string) $args['select'];
			if ( $check || $badges ) {
				echo '<div class="vf-cards__head">';
				if ( $check ) {
					$label = (string) ( $args['select_label'] ?? self::$cards['select_label'] );
					echo '<label class="vf-check vf-cards__select"><input type="checkbox" name="' . esc_attr( $select ) . '[]" value="' . esc_attr( (string) $args['select'] ) . '" data-vf-select> <span class="vf-sr">' . esc_html( $label ) . '</span></label>';
				}
				foreach ( $badges as $badge ) {
					self::badge( (string) ( $badge['label'] ?? '' ), (string) ( $badge['variant'] ?? '' ), (array) $badge );
				}
				echo '</div>';
			}

			echo '<div class="vf-cards__main"><div class="vf-cards__name">';
			if ( ! empty( $args['title'] ) ) {
				echo '<h3 class="vf-cards__title">' . esc_html( (string) $args['title'] ) . '</h3>';
			}
			if ( ! empty( $args['subtitle'] ) ) {
				echo '<p class="vf-cards__sub">' . esc_html( (string) $args['subtitle'] ) . '</p>';
			}
			echo '</div>';
			if ( isset( $args['amount'] ) && '' !== (string) $args['amount'] ) {
				echo '<span class="vf-cards__amount">' . esc_html( (string) $args['amount'] ) . '</span>';
			}
			echo '</div>';

			if ( ! empty( $args['facts'] ) ) {
				self::facts( (array) $args['facts'] );
			}

			$detail_id = '' !== $id ? $id . '-detail' : 'vf-cards-detail-' . ( ++self::$cards_uid );
			$actions   = ( $args['actions'] ?? null ) instanceof \Closure ? self::capture( $args['actions'] ) : '';
			if ( $has || '' !== $actions ) {
				echo '<div class="vf-cards__actions">';
				if ( $has ) {
					self::badge( (string) ( $args['detail_label'] ?? self::$labels['details'] ), 'soft', array( 'toggle' => $detail_id ) );
				}
				if ( '' !== $actions ) {
					echo '<span class="vf-cards__buttons">' . $actions . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Lo escriben los ayudantes del kit.
				}
				echo '</div>';
			}
			if ( $has ) {
				echo '<div class="vf-cards__detail" id="' . esc_attr( $detail_id ) . '" hidden>';
				if ( $detail instanceof \Closure ) {
					call_user_func( $detail );
				} else {
					echo '<p class="vf-cards__note">' . esc_html( (string) $detail ) . '</p>';
				}
				echo '</div>';
			}
			echo '</article>';
		}

		/**
		 * Cierra la rejilla de tarjetas.
		 */
		public static function cards_end(): void {
			self::$cards = array(
				'select'       => '',
				'select_label' => '',
			);
			echo '</div>';
		}

		/**
		 * Datos en una línea, «nombre: valor», que bajan de línea si no caben (2.1.0). Para una tarjeta, el detalle de
		 * una fila o una caja. Los datos sin valor no salen.
		 *
		 * @param array $items nombre => valor, o una lista de array( label, value, url (el valor es un enlace), new_tab,
		 *                     badge (el valor va en una insignia de ese tono: 'success', 'warning'…; '' = violeta) ).
		 * @param array $args  id, class, attrs.
		 */
		public static function facts( array $items, array $args = array() ): void {
			$rows = array();
			foreach ( $items as $key => $item ) {
				$item  = is_array( $item ) ? $item : array( 'label' => (string) $key, 'value' => (string) $item );
				$value = trim( (string) ( $item['value'] ?? '' ) );
				if ( '' !== $value ) {
					$rows[] = array_merge( $item, array( 'value' => $value ) );
				}
			}
			if ( empty( $rows ) ) {
				return;
			}
			echo '<dl class="' . esc_attr( trim( 'vf-facts ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'id', $args['id'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			foreach ( $rows as $row ) {
				$value = (string) $row['value'];
				echo '<div class="vf-facts__item"><dt>' . esc_html( (string) ( $row['label'] ?? '' ) ) . '</dt><dd>';
				if ( isset( $row['badge'] ) ) {
					self::badge( $value, (string) $row['badge'] );
				} elseif ( ! empty( $row['url'] ) ) {
					echo '<a href="' . esc_url( (string) $row['url'] ) . '"' . ( ! empty( $row['new_tab'] ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $value ) . '</a>';
				} else {
					echo esc_html( $value );
				}
				echo '</dd></div>';
			}
			echo '</dl>';
		}

		/**
		 * Páginas de una lista: la primera, la última y las de alrededor de la actual.
		 *
		 * @param array $args current, total (número de páginas), url (con %d donde va el número), summary (texto de la izquierda).
		 */
		public static function pager( array $args ): void {
			$current = max( 1, (int) ( $args['current'] ?? 1 ) );
			$total   = max( 1, (int) ( $args['total'] ?? 1 ) );
			$url     = (string) ( $args['url'] ?? '' );
			echo '<div class="vf-pager"><span>' . esc_html( (string) ( $args['summary'] ?? '' ) ) . '</span>';
			if ( $total > 1 ) {
				$pages = array_unique( array_merge( array( 1 ), range( max( 1, $current - 2 ), min( $total, $current + 2 ) ), array( $total ) ) );
				$last  = 0;
				echo '<span class="vf-pager__pages">';
				foreach ( $pages as $i ) {
					if ( $i > $last + 1 ) {
						echo '<span class="vf-pager__gap" aria-hidden="true">&hellip;</span>';
					}
					$last = $i;
					if ( $i === $current ) {
						echo '<span class="vf-pager__page is-current" aria-current="page">' . (int) $i . '</span>';
					} else {
						// Sin sprintf(): la dirección puede llevar otros «%» (una búsqueda con espacios).
						echo '<a class="vf-pager__page" href="' . esc_url( str_replace( '%d', (string) $i, $url ) ) . '">' . (int) $i . '</a>';
					}
				}
				echo '</span>';
			}
			echo '</div>';
		}

		/**
		 * Totales: nombre a la izquierda e importe a la derecha, una línea por cada uno.
		 *
		 * @param array[] $rows label, value, strong (la línea del total).
		 */
		public static function totals( array $rows ): void {
			echo '<dl class="vf-totals">';
			foreach ( $rows as $row ) {
				echo '<div' . ( ! empty( $row['strong'] ) ? ' class="vf-totals__total"' : '' ) . '><dt>' . esc_html( (string) ( $row['label'] ?? '' ) ) . '</dt><dd>' . esc_html( (string) ( $row['value'] ?? '' ) ) . '</dd></div>';
			}
			echo '</dl>';
		}

		/**
		 * Texto tal cual, con letra de máquina y su propia barra de desplazamiento (un XML, un registro).
		 *
		 * @param string $text Texto.
		 * @param array  $args id, hidden, attrs.
		 */
		public static function code( string $text, array $args = array() ): void {
			echo '<pre class="vf-code"' . self::attr( 'id', $args['id'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>' . esc_html( $text ) . '</pre>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Pantalla vacía: cuando una lista no tiene nada todavía.
		 *
		 * @param string $title  Título.
		 * @param string $text   Explicación.
		 * @param array  $button label y los argumentos de button() (opcional).
		 */
		public static function empty_state( string $title, string $text = '', array $button = array() ): void {
			echo '<div class="vf-empty"><strong class="vf-empty__title">' . esc_html( $title ) . '</strong>' . esc_html( $text );
			if ( ! empty( $button['label'] ) ) {
				self::actions_start();
				self::button( (string) $button['label'], $button );
				self::actions_end();
			}
			echo '</div>';
		}

		/**
		 * Barra de progreso.
		 *
		 * @param int    $percent De 0 a 100.
		 * @param string $label   Texto para lectores de pantalla.
		 * @param array  $args    id, hidden (llega escondida; la enseña el script de la pantalla), attrs.
		 */
		public static function progress( int $percent, string $label = '', array $args = array() ): void {
			$percent = max( 0, min( 100, $percent ) );
			echo '<progress class="vf-progress" max="100" value="' . (int) $percent . '"' . self::attr( 'aria-label', $label ) . self::attr( 'id', $args['id'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>' . (int) $percent . '%</progress>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
		}

		/**
		 * Abre una fila de tarjetas de cifras (2.0.0). Se rellenan con stat().
		 */
		public static function stats_start(): void {
			echo '<div class="vf-stats">';
		}

		/**
		 * Cierra la fila de tarjetas de cifras.
		 */
		public static function stats_end(): void {
			echo '</div>';
		}

		/**
		 * Tarjeta de cifra (2.0.0): la cifra, su nombre y, si se quiere, la variación.
		 *
		 * @param string $value Cifra ya formateada por el plugin (number_format_i18n…).
		 * @param string $label Qué cuenta.
		 * @param array  $args  delta (texto de la variación, con su signo: «+12 %»), trend ('up' | 'down' | ''),
		 *                      hint (texto pequeño bajo la cifra).
		 */
		public static function stat( string $value, string $label, array $args = array() ): void {
			$trend = in_array( $args['trend'] ?? '', array( 'up', 'down' ), true ) ? (string) $args['trend'] : '';
			echo '<div class="vf-stat"><span class="vf-stat__value">' . esc_html( $value ) . '</span><span class="vf-stat__label">' . esc_html( $label ) . '</span>';
			if ( isset( $args['delta'] ) && '' !== (string) $args['delta'] ) {
				echo '<span class="vf-stat__delta' . ( '' !== $trend ? ' vf-stat__delta--' . esc_attr( $trend ) : '' ) . '">' . ( '' !== $trend ? '<span aria-hidden="true">' . ( 'up' === $trend ? '&#9650;' : '&#9660;' ) . '</span> ' : '' ) . esc_html( (string) $args['delta'] ) . '</span>';
			}
			if ( ! empty( $args['hint'] ) ) {
				echo '<span class="vf-hint">' . esc_html( (string) $args['hint'] ) . '</span>';
			}
			echo '</div>';
		}

		/**
		 * Caja para un gráfico que pinta el plugin (Chart.js u otro) en su <canvas> (2.0.0).
		 * Colores: vfKit.chartColors() (variables --vf-*). Al cambiar día o noche, el kit lanza el aviso
		 * vf:theme en document: el plugin vuelve a pedir los colores y repinta.
		 *
		 * @param array $args id (del canvas; obligatorio), label (qué enseña, para lectores de pantalla),
		 *                    tall (más alto), attrs (atributos del canvas).
		 */
		public static function chart( array $args ): void {
			echo '<div class="vf-chart' . ( ! empty( $args['tall'] ) ? ' vf-chart--tall' : '' ) . '"><canvas role="img"' . self::attr( 'id', $args['id'] ?? '' ) . self::attr( 'aria-label', $args['label'] ?? '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '></canvas></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Indicador de carga fuera de un botón (2.0.0). Para una zona entera que carga desde JavaScript:
		 * vfKit.loading( elemento, true | false ).
		 *
		 * @param string $label Texto (por defecto el del kit, «Loading…»).
		 * @param array  $args  block (true: centrado y con el texto visible, para una tabla o una zona vacía).
		 */
		public static function spinner( string $label = '', array $args = array() ): void {
			$label = '' !== $label ? $label : self::$labels['loading'];
			if ( ! empty( $args['block'] ) ) {
				echo '<div class="vf-loading-block" role="status"><span class="vf-spinner" aria-hidden="true"></span><span>' . esc_html( $label ) . '</span></div>';
				return;
			}
			echo '<span class="vf-spinner" role="status"><span class="vf-sr">' . esc_html( $label ) . '</span></span>';
		}

		/**
		 * Barra «hay cambios sin guardar». Va dentro de un <form data-vf-savebar>: aparece sola cuando algo cambia.
		 *
		 * @param string $text   Texto de la barra.
		 * @param string $button Texto del botón de guardar.
		 * @param bool   $hidden Oculta hasta que cambie algo (lo normal).
		 */
		public static function savebar( string $text, string $button, bool $hidden = true ): void {
			echo '<div class="vf-savebar"' . ( $hidden ? ' hidden' : '' ) . '><span>' . esc_html( $text ) . '</span>';
			self::button( $button, array( 'type' => 'submit' ) );
			echo '</div>';
		}

		/**
		 * Abre un formulario que se guarda sin recargar la página (lo envía vfKit.ajax).
		 *
		 * En el servidor: check_ajax_referer( $nonce_action ), la capacidad del usuario y
		 * wp_send_json_success( array( 'message' => … ) ) o wp_send_json_error( array( 'message' => … ) ).
		 *
		 * @param string $action       Acción de admin-ajax.php (wp_ajax_{$action}).
		 * @param string $nonce_action Nombre del nonce que comprueba el servidor.
		 * @param array  $args         id, class, attrs, savebar (false para no usar la barra de guardar), success (mensaje de «hecho»; sin él, el que conteste el servidor),
		 *                             quiet y raw (ver ajax_attrs()).
		 */
		public static function ajax_form_start( string $action, string $nonce_action, array $args = array() ): void {
			echo '<form method="post" class="' . esc_attr( trim( 'vf-form ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'id', (string) ( $args['id'] ?? '' ) ) . ' data-vf-ajax="' . esc_attr( $action ) . '"' . self::attr( 'data-vf-success', (string) ( $args['success'] ?? '' ) ) . ( false === ( $args['savebar'] ?? true ) ? '' : ' data-vf-savebar' ) . ( ! empty( $args['quiet'] ) ? ' data-vf-quiet' : '' ) . ( ! empty( $args['raw'] ) ? ' data-vf-raw' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
			wp_nonce_field( $nonce_action, '_ajax_nonce', false );
		}

		/**
		 * Abre un formulario con la barra de guardar que envía la propia pantalla con su script (no vfKit.ajax),
		 * o un formulario normal que se envía a una dirección (una descarga). Se cierra con ajax_form_end().
		 *
		 * @param array $args id, class, attrs; action (dirección a la que se envía) y savebar (false: sin barra de guardar).
		 */
		public static function form_start( array $args = array() ): void {
			echo '<form method="post" class="' . esc_attr( trim( 'vf-form ' . (string) ( $args['class'] ?? '' ) ) ) . '"' . self::attr( 'id', (string) ( $args['id'] ?? '' ) ) . ( empty( $args['action'] ) ? '' : ' action="' . esc_url( (string) $args['action'] ) . '"' ) . ( false === ( $args['savebar'] ?? true ) ? '' : ' data-vf-savebar' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() y attrs() escapan.
		}

		/**
		 * Cierra el formulario.
		 */
		public static function ajax_form_end(): void {
			echo '</form>';
		}

		/**
		 * Atributos de un botón que hace una acción sin recargar. Se pasan en 'attrs' a button().
		 *
		 * @param string $action       Acción de admin-ajax.php.
		 * @param string $nonce_action Nombre del nonce que comprueba el servidor.
		 * @param array  $data         Datos que se envían con la acción.
		 * @param array  $args         2.0.0: quiet (sin mensaje rápido: la pantalla enseña el resultado),
		 *                             raw (la respuesta tal cual, sin mirar success: ver vfKit.ajax).
		 * @return array<string,string>
		 */
		public static function ajax_attrs( string $action, string $nonce_action, array $data = array(), array $args = array() ): array {
			$attrs = array(
				'data-vf-ajax'  => $action,
				'data-vf-nonce' => wp_create_nonce( $nonce_action ),
			);
			if ( $data ) {
				$attrs['data-vf-data'] = (string) wp_json_encode( $data );
			}
			if ( ! empty( $args['quiet'] ) ) {
				$attrs['data-vf-quiet'] = '1';
			}
			if ( ! empty( $args['raw'] ) ) {
				$attrs['data-vf-raw'] = '1';
			}
			return $attrs;
		}

		/*
		 * ------------------------------------------------------------------
		 * Uso interno
		 * ------------------------------------------------------------------
		 */

		/**
		 * Escribe el logo de la cabecera (page_start). 2.1.0 (C10): sin logo_url, el redondo de 22MW con su versión de
		 * noche, el texto «22MW» y enlace a https://22mw.online/. Los SVG se cargan siempre como <img>: llevan clases
		 * propias en su <style> y no se meten en el HTML.
		 *
		 * @param array $args Los de page_start(): logo_url, logo_dark_url, logo_alt, logo_link.
		 */
		private static function logo( array $args ): void {
			if ( false === ( $args['logo_url'] ?? null ) ) {
				return;
			}
			$own = ! empty( $args['logo_url'] );
			if ( $own ) {
				$day   = (string) $args['logo_url'];
				$night = (string) ( $args['logo_dark_url'] ?? '' );
				$alt   = (string) ( $args['logo_alt'] ?? '' );
				$link  = (string) ( $args['logo_link'] ?? '' );
				$class = 'vf-app__logo';
			} else {
				$day   = self::$base_url . 'img/logo-22mw.svg';
				$night = self::$base_url . 'img/logo-22mw-night.svg';
				$alt   = (string) ( $args['logo_alt'] ?? '22MW' );
				$link  = (string) ( $args['logo_link'] ?? 'https://22mw.online/' );
				$class = 'vf-app__logo vf-app__logo--round';
			}
			if ( '' !== $link ) {
				echo '<a class="vf-app__logo-link" href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">';
			}
			echo '<img class="' . esc_attr( $class . ( '' === $night ? '' : ' vf-app__logo--day' ) ) . '" src="' . esc_url( $day ) . '" alt="' . esc_attr( $alt ) . '">';
			if ( '' !== $night ) {
				echo '<img class="' . esc_attr( $class . ' vf-app__logo--night' ) . '" src="' . esc_url( $night ) . '" alt="' . esc_attr( $alt ) . '">';
			}
			if ( '' !== $link ) {
				echo '</a>';
			}
		}

		/**
		 * Dirección de la carpeta de esta copia del kit, si está dentro de plugins o mu-plugins (2.0.0).
		 * Con varias copias, los estilos y el script deben ser los de la copia cuya clase se ha cargado.
		 */
		private static function own_url(): string {
			if ( ! function_exists( 'plugins_url' ) || ! function_exists( 'wp_normalize_path' ) ) {
				return '';
			}
			$dir = wp_normalize_path( __DIR__ ) . '/';
			foreach ( array( 'WP_PLUGIN_DIR', 'WPMU_PLUGIN_DIR' ) as $root ) {
				if ( defined( $root ) && 0 === strpos( $dir, trailingslashit( wp_normalize_path( (string) constant( $root ) ) ) ) ) {
					return trailingslashit( plugins_url( '', __FILE__ ) );
				}
			}
			return '';
		}

		/**
		 * Etiqueta de un campo, con su asterisco y su ayuda.
		 *
		 * @param string $for   id del campo.
		 * @param string $label Texto.
		 * @param array  $args  help, required, badge (insignia junto al nombre: «Pro»…).
		 */
		private static function label( string $for, string $label, array $args ): void {
			echo '<label' . self::attr( 'for', $for ) . '>' . esc_html( $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attr() escapa.
			if ( ! empty( $args['required'] ) ) {
				echo ' <span class="vf-required" aria-hidden="true">*</span>';
			}
			if ( ! empty( $args['badge'] ) ) {
				echo ' ';
				self::badge( (string) $args['badge'], 'soft' );
			}
			echo '</label>';
			if ( ! empty( $args['help'] ) ) {
				self::help( (string) $args['help'] );
			}
		}

		/**
		 * Texto de ayuda y de error bajo un campo.
		 *
		 * @param array $args hint, error.
		 */
		private static function hints( array $args ): void {
			if ( ! empty( $args['error'] ) ) {
				echo '<span class="vf-hint vf-hint--error" role="alert">' . esc_html( (string) $args['error'] ) . '</span>';
			}
			if ( ! empty( $args['hint'] ) ) {
				echo '<span class="vf-hint">' . esc_html( (string) $args['hint'] ) . '</span>';
			}
		}

		/**
		 * Atributos comunes de un campo: id, name, disabled y los extra.
		 *
		 * @param array $args id, name, disabled, attrs.
		 */
		private static function common( array $args ): string {
			return self::attr( 'id', $args['id'] ?? '' ) . self::attr( 'name', $args['name'] ?? '' ) . ( ! empty( $args['disabled'] ) ? ' disabled' : '' ) . self::attrs( (array) ( $args['attrs'] ?? array() ) );
		}

		/**
		 * Atributos de una pieza que depende de otro campo. El script la enseña o la esconde al cargar y al cambiar el campo.
		 *
		 * @param array $args show_if / hide_if: 'id' (un interruptor marcado o un campo con valor) o 'id=valor|otro' (un desplegable);
		 *                    hidden: escondida al cargar (para que no parpadee).
		 */
		private static function conditions( array $args ): string {
			return self::attr( 'data-vf-show-if', $args['show_if'] ?? '' ) . self::attr( 'data-vf-hide-if', $args['hide_if'] ?? '' ) . ( ! empty( $args['hidden'] ) ? ' hidden' : '' );
		}

		/**
		 * Un atributo, escapado. Si el valor está vacío, no se escribe.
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
