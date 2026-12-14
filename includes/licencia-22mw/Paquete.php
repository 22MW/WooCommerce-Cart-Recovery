<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Firma del paquete de una versión (S23 · D-REV-S23). El autor firma cada ZIP en su Mac
 * (`_dev/cliente-sdk/firmar-paquete.php`), lo sube a la release con `<ZIP>.sig` y el Licenser
 * lo reenvía tal cual en `check-update` (`firma_paquete`). Antes de instalar, el núcleo comprueba:
 *
 *   firma = base64url(json) + "." + base64url(firma Ed25519 del json)
 *   json  = {v: 1, tipo: "paquete", kid, producto, version, sha256, tamano, fecha}
 *
 * firma con una clave de paquetes conocida (por `kid`), el producto de este plugin, la versión
 * que se va a instalar y el sha256 y el tamaño del ZIP descargado. Si falta o algo no cuadra,
 * no se instala. Las claves de paquetes son distintas de las de las respuestas del Licenser.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Paquete {

	public const VERSION = 1;

	public const TIPO = 'paquete';

	/** Tamaño máximo del archivo de firma (contrato del Licenser v1.4.0). */
	public const MAX_BYTES = 8192;

	/**
	 * Claves públicas de paquetes de 22MW (kid => base64). La privada vive solo en el Mac del
	 * autor (~/.22mw-claves/paquetes/). Los paquetes los firma el autor, venda quien venda.
	 */
	public const CLAVES_22MW = array(
		'p6cd3311' => 'LtVS+0q0ZHktbXO+i8dil4+Tv1gSrmYal3a8P6kLQ7c=',
	);

	private const BYTES_FIRMA   = 64;
	private const BYTES_PUBLICA = 32;

	/** @var array<string, string> kid => clave pública binaria */
	private $publicas = array();

	/** @var callable|null firma, mensaje, pública => bool (solo pruebas) */
	private $verificador;

	/**
	 * @param array<string, string> $publicasBase64 kid => clave pública en base64.
	 * @param callable|null         $verificador    Solo para pruebas (sodium_compat forzado).
	 */
	public function __construct( array $publicasBase64, ?callable $verificador = null ) {
		foreach ( $publicasBase64 as $kid => $base64 ) {
			$binaria = is_string( $base64 ) ? base64_decode( $base64, true ) : false;

			if ( is_string( $kid ) && '' !== $kid && false !== $binaria && self::BYTES_PUBLICA === strlen( $binaria ) ) {
				$this->publicas[ $kid ] = $binaria;
			}
		}

		$this->verificador = $verificador;
	}

	/**
	 * Si la firma vale para este paquete. `$motivo` sale con: sin_firma, formato,
	 * kid_desconocido, firma_no_valida, sin_sodium, otro_producto, otra_version, tamano o sha256.
	 *
	 * @param mixed $firma Contenido de `firma_paquete` (texto del `<ZIP>.sig`).
	 */
	public function comprobar( $firma, string $producto, string $version, string $sha256, int $tamano, ?string &$motivo = null ): bool {
		$datos = $this->abrir( $firma, $motivo );

		if ( null === $datos ) {
			return false;
		}

		if ( $datos['producto'] !== $producto ) {
			$motivo = 'otro_producto';
		} elseif ( $datos['version'] !== $version ) {
			$motivo = 'otra_version';
		} elseif ( $datos['tamano'] !== $tamano ) {
			$motivo = 'tamano';
		} elseif ( ! hash_equals( $datos['sha256'], strtolower( $sha256 ) ) ) {
			$motivo = 'sha256';
		} else {
			$motivo = null;

			return true;
		}

		return false;
	}

	/**
	 * Contenido de una firma bien formada y correcta, o null (con el motivo).
	 *
	 * @param mixed $firma
	 * @return array{v: int, tipo: string, kid: string, producto: string, version: string, sha256: string, tamano: int, fecha: int}|null
	 */
	public function abrir( $firma, ?string &$motivo = null ): ?array {
		if ( ! is_string( $firma ) || '' === trim( $firma ) ) {
			$motivo = 'sin_firma';

			return null;
		}

		$motivo = 'formato';
		$firma  = trim( $firma );

		if ( strlen( $firma ) > self::MAX_BYTES ) {
			return null;
		}

		$partes = explode( '.', $firma );

		if ( 2 !== count( $partes ) ) {
			return null;
		}

		$json    = Normalizar::desdeBase64Url( $partes[0] );
		$binaria = Normalizar::desdeBase64Url( $partes[1] );

		if ( null === $json || null === $binaria || self::BYTES_FIRMA !== strlen( $binaria ) ) {
			return null;
		}

		$datos = json_decode( $json, true );

		if ( ! is_array( $datos ) || self::VERSION !== ( $datos['v'] ?? null ) || self::TIPO !== ( $datos['tipo'] ?? null ) || ! is_string( $datos['kid'] ?? null ) ) {
			return null;
		}

		if ( ! isset( $this->publicas[ $datos['kid'] ] ) ) {
			$motivo = 'kid_desconocido';

			return null;
		}

		if ( ! $this->firmaCorrecta( $binaria, $json, $this->publicas[ $datos['kid'] ] ) ) {
			$motivo = null === $this->verificador && ! function_exists( 'sodium_crypto_sign_verify_detached' ) ? 'sin_sodium' : 'firma_no_valida';

			return null;
		}

		$texto = static function ( $v ): bool {
			return is_string( $v ) && '' !== $v;
		};

		if ( ! $texto( $datos['producto'] ?? null ) || ! $texto( $datos['version'] ?? null )
			|| ! is_string( $datos['sha256'] ?? null ) || 1 !== preg_match( '/^[0-9a-f]{64}$/', $datos['sha256'] )
			|| ! is_int( $datos['tamano'] ?? null ) || $datos['tamano'] <= 0
			|| ! is_int( $datos['fecha'] ?? null ) || $datos['fecha'] <= 0 ) {
			return null;
		}

		$motivo = null;

		return $datos;
	}

	private function firmaCorrecta( string $firma, string $mensaje, string $publica ): bool {
		try {
			if ( null !== $this->verificador ) {
				return true === call_user_func( $this->verificador, $firma, $mensaje, $publica );
			}

			if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
				return false;
			}

			return true === sodium_crypto_sign_verify_detached( $firma, $mensaje, $publica );
		} catch ( \Throwable $e ) {
			return false;
		}
	}
}
