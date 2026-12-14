<?php
/**
 * Núcleo de licencias 22MW · capa WordPress (fina).
 *
 * Guarda el estado en una opción, llama al Bridge, programa el cron y atiende las acciones
 * de la pantalla de licencia. Toda la lógica está en las clases puras (Motor, Respuesta…).
 *
 * Reglas:
 * - Nunca llama a la tienda desde la web pública ni al cargar el admin: solo en el cron
 *   (diario y reintentos) y en las acciones del usuario (activar, comprobar, desactivar,
 *   buscar actualizaciones).
 * - Dominio sin filtros (WP_HOME o el valor de `home` en la base), para que WPML o Polylang
 *   no lo cambien.
 * - La clave nunca se muestra entera ni se escribe en logs.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Licencia {

	public const VERSION_NUCLEO = '1.1.0';

	/** PHP mínimo de los plugins con este núcleo (D-REV-M07). */
	public const PHP_MINIMO = '8.1';

	public const RUTA_API = '/wp-json/mwlwb/v1/';

	/** Acciones de la pantalla de licencia (AJAX y admin-post). */
	public const ACCIONES = array( 'activar', 'comprobar', 'desactivar', 'olvidar', 'actualizaciones' );

	/** @var array<string, mixed> */
	private $config;

	/** @var string Prefijo de opciones, cron y acciones: «<prefijo>_lic22_». */
	private $base;

	/** @var Evaluacion|null Caché de esta petición. */
	private $cacheEvaluacion = null;

	/** @var string|null Caché de esta petición. */
	private $cacheDominio = null;

	/** @var Actualizaciones|null */
	private $actualizaciones = null;

	/** @var string Host de la tienda mientras dura una llamada (para la excepción local). */
	private $hostEnCurso = '';

	/**
	 * @param array<string, mixed> $config Obligatorios: prefijo, producto_slug, version, archivo,
	 *                                     claves_publicas (kid => base64). Opcionales: capacidad,
	 *                                     dias_sin_contacto, horas_no_encontrada, heredada_hasta,
	 *                                     timeout, actualizaciones (bool), claves_paquete
	 *                                     (kid => base64; por defecto, Paquete::CLAVES_22MW),
	 *                                     reloj (solo pruebas).
	 */
	public function __construct( array $config ) {
		foreach ( array( 'prefijo', 'producto_slug', 'version', 'archivo' ) as $campo ) {
			if ( ! is_string( $config[ $campo ] ?? null ) || '' === $config[ $campo ] ) {
				throw new \InvalidArgumentException( 'Licencia 22MW: falta ' . $campo );
			}
		}

		if ( ! preg_match( '/^[a-z][a-z0-9_]{1,19}$/', $config['prefijo'] ) ) {
			throw new \InvalidArgumentException( 'Licencia 22MW: prefijo no valido' );
		}

		if ( ! is_array( $config['claves_publicas'] ?? null ) || array() === $config['claves_publicas'] ) {
			throw new \InvalidArgumentException( 'Licencia 22MW: faltan claves publicas' );
		}

		$this->config = $config + array(
			'capacidad'           => 'manage_options',
			'dias_sin_contacto'   => 30,
			'horas_no_encontrada' => 24,
			'heredada_hasta'      => null,
			'timeout'             => 15,
			'actualizaciones'     => true,
			'claves_paquete'      => Paquete::CLAVES_22MW,
			'reloj'               => null,
		);
		$this->base   = $config['prefijo'] . '_lic22_';
	}

	/**
	 * Engancha cron, acciones y actualizaciones. Llamar en `plugins_loaded` o al cargar el plugin.
	 */
	public function registrar(): void {
		add_action( $this->base . 'diaria', array( $this, 'tareaProgramada' ) );
		add_action( $this->base . 'reintento', array( $this, 'tareaProgramada' ) );
		add_action( 'admin_init', array( $this, 'asegurarCron' ) );
		add_filter( 'http_request_host_is_external', array( $this, 'permitirTiendaLocal' ), 10, 3 );

		foreach ( self::ACCIONES as $accion ) {
			add_action( 'wp_ajax_' . $this->base . $accion, array( $this, 'atenderAccion' ) );
			add_action( 'admin_post_' . $this->base . $accion, array( $this, 'atenderAccion' ) );
		}

		if ( $this->config['actualizaciones'] ) {
			$this->actualizaciones()->registrar();
		}
	}

	/* ─────────────── Consulta (sin llamadas a la tienda) ─────────────── */

	public function evaluacion(): Evaluacion {
		if ( null === $this->cacheEvaluacion ) {
			$this->cacheEvaluacion = Motor::evaluar( $this->leer(), $this->contexto(), $this->ahora() );
		}

		return $this->cacheEvaluacion;
	}

	/**
	 * Admin del plugin abierto. Es la puerta: menú, pantallas, guardado, AJAX y REST del admin.
	 */
	public function abierto(): bool {
		return $this->evaluacion()->abierto;
	}

	public function puedeGestionar(): bool {
		return current_user_can( (string) $this->config['capacidad'] );
	}

	public function claveEnmascarada(): string {
		return Normalizar::mascara( $this->leer()->clave );
	}

	public function urlTienda(): string {
		return Normalizar::urlTienda( $this->leer()->tienda );
	}

	/**
	 * Lo que necesita la pantalla de licencia (sin la clave).
	 *
	 * @return array<string, mixed>
	 */
	public function datosPantalla(): array {
		$ev = $this->evaluacion();

		return $ev->aArray() + array(
			'etiquetaTexto'    => Textos::etiqueta( $ev->etiqueta ),
			'explicacion'      => Textos::explicacion( $ev ),
			'claveEnmascarada' => $this->claveEnmascarada(),
			'esLaTienda'       => $this->actualizaciones()->esLaTienda(),
		);
	}

	/**
	 * Datos para el JS de la pantalla de licencia.
	 *
	 * @return array<string, mixed>
	 */
	public function datosScript(): array {
		$acciones = array();

		foreach ( self::ACCIONES as $accion ) {
			$acciones[ $accion ] = $this->base . $accion;
		}

		return array(
			'ajaxurl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( $this->base . 'nonce' ),
			'acciones' => $acciones,
		);
	}

	/**
	 * Campos ocultos de un formulario admin-post (envío sin JavaScript).
	 */
	public function camposFormulario( string $accion ): string {
		return '<input type="hidden" name="action" value="' . esc_attr( $this->base . $accion ) . '">'
			. wp_nonce_field( $this->base . 'nonce', '_wpnonce', true, false );
	}

	/**
	 * Resultado de la última acción admin-post de este usuario (se lee una vez).
	 *
	 * @return array<string, mixed>|null
	 */
	public function mensajePendiente(): ?array {
		$clave = $this->base . 'msg_' . get_current_user_id();
		$valor = get_transient( $clave );

		if ( false === $valor ) {
			return null;
		}

		delete_transient( $clave );

		return is_array( $valor ) ? $valor : null;
	}

	/* ─────────────── Puertas del bloqueo ─────────────── */

	/**
	 * Al principio de cada handler AJAX de ajustes del plugin. Corta con 403 si no hay permiso
	 * o la licencia no abre el admin.
	 */
	public function exigirAbiertoAjax(): void {
		if ( ! $this->puedeGestionar() || ! $this->abierto() ) {
			wp_send_json_error(
				array(
					'mensaje'  => Textos::bloqueado(),
					'licencia' => $this->datosPantalla(),
				),
				403
			);
		}
	}

	/**
	 * `permission_callback` de las rutas REST del admin del plugin (nunca de las públicas).
	 *
	 * @return true|\WP_Error
	 */
	public function permisoRest() {
		if ( $this->puedeGestionar() && $this->abierto() ) {
			return true;
		}

		return new \WP_Error( 'mw22_licencia_cerrada', Textos::bloqueado(), array( 'status' => 403 ) );
	}

	/**
	 * Bloquea el guardado de un grupo de la Settings API (options.php) sin licencia. Solo ese
	 * formulario: no toca escrituras del propio plugin, cron ni la web pública.
	 */
	public function protegerGrupoAjustes( string $grupo ): void {
		add_filter(
			'option_page_capability_' . $grupo,
			function ( $capacidad ) {
				return $this->abierto() ? $capacidad : 'do_not_allow';
			}
		);
	}

	/**
	 * Enlace «Licencia» / «Activar licencia» en la fila del plugin (camino de vuelta universal).
	 */
	public function enlaceFilaPlugins( string $urlPantalla ): void {
		add_filter(
			'plugin_action_links_' . plugin_basename( (string) $this->config['archivo'] ),
			function ( $enlaces ) use ( $urlPantalla ) {
				$texto = $this->abierto() ? Textos::enlaceLicencia() : Textos::enlaceActivar();
				array_unshift( $enlaces, '<a href="' . esc_url( $urlPantalla ) . '">' . esc_html( $texto ) . '</a>' );

				return $enlaces;
			}
		);
	}

	/* ─────────────── Acciones (las únicas que llaman a la tienda) ─────────────── */

	/**
	 * @return array{ok: bool, mensaje: string, codigo: string|null}
	 */
	public function activar( string $claveActivacion ): array {
		if ( $this->abierto() ) {
			return $this->respuesta( false, Textos::yaActiva(), 'ya_activa' );
		}

		$partes = Normalizar::separarClaveActivacion( $claveActivacion );

		if ( null === $partes ) {
			return $this->respuesta( false, Textos::claveNoValida(), 'clave_no_valida' );
		}

		return $this->operar( 'activate', $partes['clave'], $partes['tienda'] );
	}

	/**
	 * @return array{ok: bool, mensaje: string, codigo: string|null}
	 */
	public function comprobar(): array {
		$e = $this->leer();

		if ( '' === $e->clave ) {
			return $this->respuesta( false, Textos::sinClave(), 'sin_clave' );
		}

		return $this->operar( 'validate', $e->clave, $e->tienda );
	}

	/**
	 * @return array{ok: bool, mensaje: string, codigo: string|null}
	 */
	public function desactivar(): array {
		$e = $this->leer();

		if ( '' === $e->clave ) {
			return $this->respuesta( false, Textos::sinClave(), 'sin_clave' );
		}

		return $this->operar( 'deactivate', $e->clave, $e->tienda );
	}

	/**
	 * Olvida la clave solo en esta web («Cambiar clave»). Solo con el admin cerrado: con la
	 * licencia abierta se usa «Desactivar», que libera la web en la tienda.
	 *
	 * @return array{ok: bool, mensaje: string, codigo: string|null}
	 */
	public function olvidar(): array {
		if ( $this->abierto() ) {
			return $this->respuesta( false, Textos::usarDesactivar(), 'abierta' );
		}

		if ( ! $this->bloquear() ) {
			return $this->respuesta( false, Textos::ocupado(), 'ocupado' );
		}

		try {
			$e = $this->leer();
			$e->olvidarClave( 'desactivada' );
			$this->guardar( $e );
			$this->limpiarCron();
		} finally {
			$this->desbloquear();
		}

		return $this->respuesta( true, Textos::olvidada(), null );
	}

	/**
	 * Cron diario y reintentos: comprueba en silencio.
	 */
	public function tareaProgramada(): void {
		if ( '' !== $this->leer()->clave ) {
			$this->comprobar();
		}
	}

	/**
	 * En `admin_init`: deja programado el cron diario y, si falta una comprobación (recién
	 * migrado, sin prueba), un reintento en un minuto. No llama a la tienda.
	 */
	public function asegurarCron(): void {
		$e = $this->leer();

		if ( '' === $e->clave ) {
			return;
		}

		if ( ! wp_next_scheduled( $this->base . 'diaria' ) ) {
			wp_schedule_event( $this->ahora() + Contexto::DIA, 'daily', $this->base . 'diaria' );
		}

		$motivo = $this->evaluacion()->motivo;

		if ( in_array( $motivo, array( 'heredada', 'sin_prueba', 'prueba_no_valida' ), true ) && null === $e->fallo && ! wp_next_scheduled( $this->base . 'reintento' ) ) {
			wp_schedule_single_event( $this->ahora() + 60, $this->base . 'reintento' );
		}
	}

	/**
	 * Migración desde la integración anterior. La llama el plugin una vez (en `admin_init`)
	 * con los valores antiguos; después el plugin borra sus opciones antiguas.
	 *
	 * @param array<string, string> $antiguo clave, tienda, estado, fecha_expiracion, hash.
	 * @return bool true si migró (no había estado nuevo).
	 */
	public function migrarDesde( array $antiguo ): bool {
		if ( false !== get_option( $this->opcion(), false ) ) {
			return false;
		}

		$e         = new Estado();
		$e->clave  = trim( (string) ( $antiguo['clave'] ?? '' ) );
		$e->tienda = trim( (string) ( $antiguo['tienda'] ?? '' ) );

		if ( '' !== $e->clave ) {
			$e->heredada = Heredada::desdeHashAntiguo(
				(string) ( $antiguo['estado'] ?? '' ),
				(string) ( $antiguo['fecha_expiracion'] ?? '' ),
				$e->clave,
				(string) ( $antiguo['hash'] ?? '' ),
				defined( 'AUTH_KEY' ) ? (string) AUTH_KEY : '',
				$this->contexto(),
				$this->ahora()
			);
		}

		$this->guardar( $e );

		if ( '' !== $e->clave ) {
			wp_schedule_single_event( $this->ahora() + 60, $this->base . 'reintento' );
		}

		return true;
	}

	/**
	 * Para la desactivación del plugin (register_deactivation_hook) y uninstall.php.
	 */
	public function limpiarCron(): void {
		wp_clear_scheduled_hook( $this->base . 'diaria' );
		wp_clear_scheduled_hook( $this->base . 'reintento' );
	}

	/**
	 * Para uninstall.php: borra todo lo del núcleo (no avisa a la tienda).
	 */
	public function borrarTodo(): void {
		$this->limpiarCron();
		delete_option( $this->opcion() );
		delete_option( $this->base . 'bloqueo' );
		delete_transient( $this->base . 'act' );
	}

	/**
	 * Handler único de AJAX y admin-post de la pantalla de licencia.
	 */
	public function atenderAccion(): void {
		$ajax   = wp_doing_ajax();
		$accion = (string) preg_replace( '/^(wp_ajax_|admin_post_)' . preg_quote( $this->base, '/' ) . '/', '', (string) current_action() );

		if ( $ajax ) {
			check_ajax_referer( $this->base . 'nonce' );
		} else {
			check_admin_referer( $this->base . 'nonce' );
		}

		if ( ! $this->puedeGestionar() ) {
			$resultado = $this->respuesta( false, Textos::sinPermiso(), 'sin_permiso' );
		} else {
			switch ( $accion ) {
				case 'activar':
					$entrada   = isset( $_POST['clave_activacion'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['clave_activacion'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- nonce comprobado arriba.
					$resultado = $this->activar( $entrada );
					break;
				case 'comprobar':
					$resultado = $this->comprobar();
					break;
				case 'desactivar':
					$resultado = $this->desactivar();
					break;
				case 'olvidar':
					$resultado = $this->olvidar();
					break;
				case 'actualizaciones':
					$resultado = $this->actualizaciones()->buscarAhora();
					break;
				default:
					$resultado = $this->respuesta( false, Textos::accionDesconocida(), 'accion_desconocida' );
			}
		}

		$resultado['licencia'] = $this->datosPantalla();

		if ( $ajax ) {
			wp_send_json( $resultado );
		}

		set_transient( $this->base . 'msg_' . get_current_user_id(), $resultado, 60 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Excepción solo en local: deja llamar al host EXACTO de la tienda aunque sea privado
	 * (.local): el de la tienda guardada o, mientras dura una llamada, el de esa llamada (en la
	 * primera activación aún no hay tienda guardada). Nunca en staging ni producción.
	 *
	 * @param bool   $externo
	 * @param string $host
	 */
	public function permitirTiendaLocal( $externo, $host, $url = '' ) {
		if ( $externo || 'local' !== wp_get_environment_type() ) {
			return $externo;
		}

		$host = strtolower( (string) $host );

		if ( '' === $host ) {
			return $externo;
		}

		$tienda = strtolower( (string) wp_parse_url( $this->urlTienda(), PHP_URL_HOST ) );

		return ( $host === $tienda || $host === $this->hostEnCurso ) ? true : $externo;
	}

	/* ─────────────── Interno ─────────────── */

	/**
	 * Llamada firmable a activate, validate o deactivate.
	 *
	 * @return array{ok: bool, mensaje: string, codigo: string|null}
	 */
	private function operar( string $accion, string $clave, string $tienda ): array {
		if ( ! $this->bloquear() ) {
			return $this->respuesta( false, Textos::ocupado(), 'ocupado' );
		}

		try {
			$antes = $this->leer();
			$ctx   = $this->contexto();
			$reto  = Normalizar::reto();

			$http = $this->llamar(
				$tienda,
				$accion,
				array(
					'clave'          => $clave,
					'dominio'        => $ctx->dominio,
					'producto_slug'  => (string) $this->config['producto_slug'],
					'version_actual' => (string) $this->config['version'],
					'reto'           => $reto,
				)
			);

			$r       = Respuesta::clasificar( $accion, $http['http'], $http['cuerpo'], $clave, $reto, $ctx, $this->ahora() );
			$despues = Motor::aplicar( $antes, $r, $clave, $tienda, $ctx, $this->ahora() );

			if ( $despues->aArray() !== $antes->aArray() ) {
				$this->guardar( $despues );
			}

			$this->programarTras( $r, $antes, $despues );

			$ev = $this->evaluacion();

			return $this->respuesta( $this->exito( $r, $ev ), Textos::resultado( $r, $ev, '' !== $http['aviso'] ? $http['aviso'] : null ), $r->codigo );
		} finally {
			$this->desbloquear();
		}
	}

	/**
	 * Solo una respuesta correcta firmada con el admin abierto es un éxito. Un rechazo firmado
	 * nunca lo es, aunque el admin siga abierto (primer `no_encontrada`: «Sin comprobar»).
	 */
	private function exito( Resultado $r, Evaluacion $ev ): bool {
		if ( 'deactivate' === $r->accion ) {
			return ! $ev->tieneClave;
		}

		return Resultado::CORRECTO === $r->tipo && $ev->abierto;
	}

	/**
	 * Cron y cachés después de una llamada.
	 */
	private function programarTras( Resultado $r, Estado $antes, Estado $despues ): void {
		if ( '' === $despues->clave ) {
			$this->limpiarCron();
			$this->vaciarCacheActualizaciones();

			return;
		}

		if ( ! wp_next_scheduled( $this->base . 'diaria' ) ) {
			wp_schedule_event( $this->ahora() + Contexto::DIA, 'daily', $this->base . 'diaria' );
		}

		if ( ! $r->definitivo() ) {
			if ( ! wp_next_scheduled( $this->base . 'reintento' ) ) {
				wp_schedule_single_event( $this->ahora() + max( 3600, $r->reintentarEn ), $this->base . 'reintento' );
			}

			return;
		}

		wp_clear_scheduled_hook( $this->base . 'reintento' );

		// D-LIC-04: el segundo `no_encontrada` debe llegar al menos 24 h después del primero.
		// Mientras siga pendiente, el reintento va siempre a las 24 h y 10 min del primero (por
		// su `emitido`): «Comprobar» en medio no lo borra ni reinicia la espera.
		if ( '' !== $despues->pendiente ) {
			wp_schedule_single_event( $this->cuandoSegundoNoEncontrada( $despues ), $this->base . 'reintento' );
		}

		if ( $antes->prueba !== $despues->prueba || $antes->clave !== $despues->clave ) {
			$this->vaciarCacheActualizaciones();
		}
	}

	/**
	 * Cuándo pedir el segundo `no_encontrada`: 24 h (configurable) y 10 min después del
	 * `emitido` del primero. Si ese momento ya pasó (el reloj de esta web va por delante del
	 * de la tienda), dentro de una hora, como cualquier reintento.
	 */
	private function cuandoSegundoNoEncontrada( Estado $e ): int {
		$ahora   = $this->ahora();
		$ctx     = $this->contexto();
		$primera = Motor::pendienteValida( $e, $ctx, $ahora );
		$desde   = null === $primera ? $ahora : (int) $primera['emitido'];
		$cuando  = $desde + (int) $ctx->esperaNoEncontrada + 600;

		return $cuando > $ahora ? $cuando : $ahora + 3600;
	}

	/**
	 * POST JSON al Bridge.
	 *
	 * @param array<string, mixed> $cuerpo
	 * @return array{http: int|null, cuerpo: string|null, aviso: string}
	 */
	public function llamar( string $tienda, string $ruta, array $cuerpo ): array {
		$url = Normalizar::urlTienda( $tienda );

		if ( '' === $url ) {
			return array( 'http' => null, 'cuerpo' => null, 'aviso' => Textos::tiendaDesconocida() );
		}

		if ( 0 !== stripos( $url, 'https://' ) && 'local' !== wp_get_environment_type() ) {
			return array( 'http' => null, 'cuerpo' => null, 'aviso' => Textos::sinHttps() );
		}

		$this->hostEnCurso = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

		try {
			$respuesta = wp_safe_remote_post(
				$url . self::RUTA_API . $ruta,
				array(
					'timeout'     => (int) $this->config['timeout'],
					'redirection' => 0,
					'headers'     => array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					'body'        => wp_json_encode( $cuerpo ),
				)
			);
		} finally {
			$this->hostEnCurso = '';
		}

		if ( is_wp_error( $respuesta ) ) {
			return array( 'http' => null, 'cuerpo' => null, 'aviso' => '' );
		}

		return array(
			'http'   => (int) wp_remote_retrieve_response_code( $respuesta ),
			'cuerpo' => (string) wp_remote_retrieve_body( $respuesta ),
			'aviso'  => '',
		);
	}

	public function contexto(): Contexto {
		$ctx                     = new Contexto( (string) $this->config['producto_slug'], $this->dominioSitio(), new Prueba( (array) $this->config['claves_publicas'] ) );
		$ctx->maxSinContacto     = (int) $this->config['dias_sin_contacto'] * Contexto::DIA;
		$ctx->esperaNoEncontrada = (int) $this->config['horas_no_encontrada'] * 3600;
		$ctx->secretoLocal       = defined( 'AUTH_KEY' ) ? (string) AUTH_KEY : '';
		$ctx->heredadaHasta      = is_int( $this->config['heredada_hasta'] ) ? $this->config['heredada_hasta'] : null;

		return $ctx;
	}

	/**
	 * Dominio de esta web sin filtros: WP_HOME si está definido; si no, `home` leído de la
	 * base (get_option pasaría por los filtros de WPML/Polylang). Normalizado como el Licenser.
	 */
	public function dominioSitio(): string {
		if ( null !== $this->cacheDominio ) {
			return $this->cacheDominio;
		}

		$home = '';

		if ( defined( 'WP_HOME' ) && is_string( WP_HOME ) && '' !== WP_HOME ) {
			$home = WP_HOME;
		} else {
			global $wpdb;

			if ( isset( $wpdb ) && is_object( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
				$home = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", 'home' ) );
			}

			if ( '' === $home ) {
				$home = (string) get_option( 'home' );
			}
		}

		$this->cacheDominio = Normalizar::dominio( $home );

		return $this->cacheDominio;
	}

	public function actualizaciones(): Actualizaciones {
		if ( null === $this->actualizaciones ) {
			$this->actualizaciones = new Actualizaciones( $this, $this->config, $this->base );
		}

		return $this->actualizaciones;
	}

	/**
	 * Comprobador de la firma del paquete (S23).
	 */
	public function paquete(): Paquete {
		return new Paquete( is_array( $this->config['claves_paquete'] ) ? $this->config['claves_paquete'] : array() );
	}

	public function leer(): Estado {
		return Estado::desdeArray( get_option( $this->opcion(), array() ) );
	}

	public function ahora(): int {
		return is_callable( $this->config['reloj'] ) ? (int) call_user_func( $this->config['reloj'] ) : time();
	}

	private function guardar( Estado $e ): void {
		update_option( $this->opcion(), $e->aArray(), true );
		$this->cacheEvaluacion = null;
	}

	private function opcion(): string {
		return $this->base . 'estado';
	}

	private function vaciarCacheActualizaciones(): void {
		delete_transient( $this->base . 'act' );
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * Una acción de licencia a la vez (también entre peticiones). Caduca a los 60 s.
	 */
	private function bloquear(): bool {
		$nombre = $this->base . 'bloqueo';

		if ( add_option( $nombre, $this->ahora(), '', 'no' ) ) {
			return true;
		}

		if ( (int) get_option( $nombre, 0 ) > $this->ahora() - 60 ) {
			return false;
		}

		delete_option( $nombre );

		return (bool) add_option( $nombre, $this->ahora(), '', 'no' );
	}

	private function desbloquear(): void {
		delete_option( $this->base . 'bloqueo' );
	}

	/**
	 * @return array{ok: bool, mensaje: string, codigo: string|null}
	 */
	private function respuesta( bool $ok, string $mensaje, ?string $codigo ): array {
		return array(
			'ok'      => $ok,
			'mensaje' => $mensaje,
			'codigo'  => $codigo,
		);
	}
}
