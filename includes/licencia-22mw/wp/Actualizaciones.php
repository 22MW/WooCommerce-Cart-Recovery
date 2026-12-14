<?php
/**
 * Núcleo de licencias 22MW · capa WordPress: actualizaciones nativas.
 *
 * Lo mismo que pedía el prompt de 2026-12-08 (puntos 4 a 6), en un solo sitio:
 * - `check-update` no necesita clave, solo la tienda. Caché 24 h (fallos, 1 h).
 * - El botón de instalar (`package`) solo con el admin abierto y si esta web no es la tienda.
 * - `package` es una URL señuelo sin la clave; la URL real se monta en
 *   `upgrader_pre_download` y nunca se muestra ni se registra.
 * - Quien decide de verdad si se descarga es el Bridge (licencia activa y del producto).
 * - Antes de entregar el ZIP a WordPress se comprueba la firma del paquete (S23): firma del
 *   autor, producto, versión, sha256 y tamaño. Si falta o no cuadra, no se instala.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Actualizaciones {

	public const SENUELO = 'https://licenser-update.local/';

	/** @var Licencia */
	private $licencia;

	/** @var array<string, mixed> */
	private $config;

	/** @var string */
	private $base;

	/**
	 * @param array<string, mixed> $config
	 */
	public function __construct( Licencia $licencia, array $config, string $base ) {
		$this->licencia = $licencia;
		$this->config   = $config;
		$this->base     = $base;
	}

	public function registrar(): void {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'filtrarTransient' ) );
		add_filter( 'plugins_api', array( $this, 'informacion' ), 10, 3 );
		add_filter( 'upgrader_pre_download', array( $this, 'preDescarga' ), 10, 2 );
		add_action( 'load-update-core.php', array( $this, 'alForzarComprobacion' ) );
	}

	public function basename(): string {
		return plugin_basename( (string) $this->config['archivo'] );
	}

	public function senuelo(): string {
		return self::SENUELO . rawurlencode( (string) $this->config['producto_slug'] );
	}

	/**
	 * La tienda resuelta tiene el mismo host que esta web: actualizar desde sí misma daría 503.
	 */
	public function esLaTienda(): bool {
		$tienda = strtolower( (string) wp_parse_url( $this->licencia->urlTienda(), PHP_URL_HOST ) );

		return '' !== $tienda && Normalizar::dominio( $tienda ) === $this->licencia->dominioSitio();
	}

	public function ofrecePaquete(): bool {
		return $this->licencia->abierto() && ! $this->esLaTienda();
	}

	/**
	 * Información de la versión nueva; null si aún no hay tienda (no se pregunta ni se avisa).
	 *
	 * `firma` es el `firma_paquete` de `check-update` (texto del `<ZIP>.sig`), o '' si no viene.
	 *
	 * @return array{ok: bool, hay: bool, version: string, fecha: string, changelog: string, firma: string, comprobado: int}|null
	 */
	public function info( bool $forzar = false ): ?array {
		$tienda = $this->licencia->leer()->tienda;

		if ( '' === Normalizar::urlTienda( $tienda ) ) {
			return null;
		}

		if ( ! $forzar ) {
			$cache = get_transient( $this->base . 'act' );

			if ( is_array( $cache ) && isset( $cache['ok'] ) ) {
				return $cache;
			}
		}

		$version = (string) $this->config['version'];
		$http    = $this->licencia->llamar(
			$tienda,
			'check-update',
			array(
				'producto_slug'  => (string) $this->config['producto_slug'],
				'version_actual' => $version,
			)
		);
		$info    = array(
			'ok'         => false,
			'hay'        => false,
			'version'    => '',
			'fecha'      => '',
			'changelog'  => '',
			'firma'      => '',
			'comprobado' => $this->licencia->ahora(),
		);
		$datos   = 200 === $http['http'] ? json_decode( (string) $http['cuerpo'], true ) : null;

		if ( is_array( $datos ) && true === ( $datos['ok'] ?? null ) ) {
			$nueva = is_string( $datos['version_nueva'] ?? null ) && preg_match( '/^[0-9A-Za-z.+_-]{1,40}$/', $datos['version_nueva'] ) ? $datos['version_nueva'] : '';

			$info['ok']        = true;
			$info['version']   = $nueva;
			$info['hay']       = ! empty( $datos['hay_actualizacion'] ) && '' !== $nueva && version_compare( $nueva, $version, '>' );
			$info['fecha']     = Normalizar::mensaje( $datos['fecha'] ?? '' );
			$info['changelog'] = is_string( $datos['changelog'] ?? null ) ? wp_kses_post( $datos['changelog'] ) : '';
			$info['firma']     = is_string( $datos['firma_paquete'] ?? null ) && strlen( $datos['firma_paquete'] ) <= Paquete::MAX_BYTES ? $datos['firma_paquete'] : '';
		}

		set_transient( $this->base . 'act', $info, $info['ok'] ? Contexto::DIA : 3600 );

		return $info;
	}

	/**
	 * Botón «Buscar actualizaciones»: salta la caché y refresca la de WordPress.
	 *
	 * @return array{ok: bool, mensaje: string, codigo: string|null}
	 */
	public function buscarAhora(): array {
		$info = $this->info( true );
		delete_site_transient( 'update_plugins' );

		if ( null === $info ) {
			return array( 'ok' => false, 'mensaje' => Textos::sinTienda(), 'codigo' => 'sin_tienda' );
		}

		if ( ! $info['ok'] ) {
			return array( 'ok' => false, 'mensaje' => Textos::actualizacionesSinRespuesta(), 'codigo' => 'sin_respuesta' );
		}

		return array( 'ok' => true, 'mensaje' => Textos::actualizacion( $info, $this->ofrecePaquete(), $this->esLaTienda() ), 'codigo' => null );
	}

	/**
	 * @param mixed $transient
	 * @return mixed
	 */
	public function filtrarTransient( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}

		$info = $this->info( false );

		if ( null === $info || ! $info['ok'] ) {
			return $transient;
		}

		$item = (object) array(
			'id'          => $this->senuelo(),
			'slug'        => dirname( $this->basename() ),
			'plugin'      => $this->basename(),
			'new_version' => $info['hay'] ? $info['version'] : (string) $this->config['version'],
			'url'         => '',
			'package'     => ( $info['hay'] && $this->ofrecePaquete() ) ? $this->senuelo() : '',
			'requires_php' => Licencia::PHP_MINIMO,
		);

		if ( $info['hay'] ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}
			$transient->response[ $this->basename() ] = $item;
			unset( $transient->no_update[ $this->basename() ] );
		} else {
			if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
				$transient->no_update = array();
			}
			$transient->no_update[ $this->basename() ] = $item;
			unset( $transient->response[ $this->basename() ] );
		}

		return $transient;
	}

	/**
	 * @param mixed  $resultado
	 * @param string $accion
	 * @param mixed  $args
	 * @return mixed
	 */
	public function informacion( $resultado, $accion, $args ) {
		if ( 'plugin_information' !== $accion || ! is_object( $args ) || ( $args->slug ?? '' ) !== dirname( $this->basename() ) ) {
			return $resultado;
		}

		$info = $this->info( false );

		if ( null === $info || ! $info['ok'] ) {
			return $resultado;
		}

		return (object) array(
			'name'          => (string) ( $this->config['nombre'] ?? dirname( $this->basename() ) ),
			'slug'          => dirname( $this->basename() ),
			'version'       => $info['hay'] ? $info['version'] : (string) $this->config['version'],
			'last_updated'  => $info['fecha'],
			'requires_php'  => Licencia::PHP_MINIMO,
			'download_link' => '',
			'sections'      => array( 'changelog' => '' !== $info['changelog'] ? $info['changelog'] : Textos::sinNotas() ),
		);
	}

	/**
	 * Cambia la URL señuelo por la real (con la clave) solo dentro de la descarga y comprueba
	 * la firma del paquete antes de entregarlo a WordPress (S23).
	 *
	 * Pregunta de nuevo a la tienda (sin caché) para tener la versión y la firma de lo que se
	 * va a descargar. Sin firma no se descarga; con una firma que no cuadra con el archivo
	 * descargado, se borra el archivo y no se instala.
	 *
	 * @param mixed  $respuesta
	 * @param string $paquete
	 * @return mixed
	 */
	public function preDescarga( $respuesta, $paquete ) {
		if ( $paquete !== $this->senuelo() ) {
			return $respuesta;
		}

		$estado = $this->licencia->leer();

		if ( ! $this->ofrecePaquete() || '' === $estado->clave || '' === $this->licencia->urlTienda() ) {
			return new \WP_Error( 'mw22_sin_licencia', Textos::descargaSinLicencia() );
		}

		$info = $this->info( true );

		if ( null === $info || ! $info['ok'] || ! $info['hay'] ) {
			return new \WP_Error( 'mw22_descarga', Textos::descargaFallida() );
		}

		if ( '' === $info['firma'] ) {
			return new \WP_Error( 'mw22_paquete_sin_firma', Textos::paqueteSinFirma(), array( 'motivo' => 'sin_firma' ) );
		}

		$real = $this->licencia->urlTienda() . Licencia::RUTA_API . 'download-update?producto_slug='
			. rawurlencode( (string) $this->config['producto_slug'] ) . '&clave=' . rawurlencode( $estado->clave );

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$archivo = download_url( $real, 300 );

		// El error de download_url puede llevar la URL (con la clave): nunca se reenvía.
		if ( is_wp_error( $archivo ) || ! is_string( $archivo ) || ! is_file( $archivo ) ) {
			return new \WP_Error( 'mw22_descarga', Textos::descargaFallida() );
		}

		$motivo = null;
		$tamano = filesize( $archivo );
		$sha256 = hash_file( 'sha256', $archivo );
		$valida = false !== $tamano && is_string( $sha256 )
			&& $this->licencia->paquete()->comprobar( $info['firma'], (string) $this->config['producto_slug'], $info['version'], $sha256, (int) $tamano, $motivo );

		if ( ! $valida ) {
			wp_delete_file( $archivo );

			return new \WP_Error( 'mw22_paquete_no_valido', Textos::paqueteNoValido(), array( 'motivo' => (string) $motivo ) );
		}

		return $archivo;
	}

	public function alForzarComprobacion(): void {
		if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- solo vacía una caché.
			delete_transient( $this->base . 'act' );
		}
	}
}
