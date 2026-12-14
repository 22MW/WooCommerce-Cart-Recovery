<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Comprueba la prueba firmada del Licenser v1.3.0:
 *
 *   prueba = base64url(json) + "." + base64url(firma Ed25519 del json)
 *
 * La firma se comprueba sobre los mismos bytes del json (no se vuelve a serializar) con la
 * clave pública de su `kid`. El plugin solo lleva claves públicas; nunca la privada.
 *
 * Contenido (v1): v, kid, accion, producto, dominio, huella, estado, error, expira, emitido, reto.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Prueba {

	public const VERSION = 1;

	/** Bytes de una firma y de una clave pública Ed25519. */
	private const BYTES_FIRMA   = 64;
	private const BYTES_PUBLICA = 32;

	/** Tamaño máximo razonable de una prueba (evita trabajo con basura). */
	private const MAX_LONGITUD = 4096;

	/** @var array<string, string> kid => clave pública binaria */
	private $publicas = array();

	/** @var callable(string, string, string): bool firma, mensaje, pública */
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
	 * Si hay al menos una clave pública válida y con qué comprobar firmas.
	 */
	public function disponible(): bool {
		return array() !== $this->publicas && ( null !== $this->verificador || function_exists( 'sodium_crypto_sign_verify_detached' ) );
	}

	/**
	 * Contenido de una prueba con firma correcta y formato v1, o null (con el motivo).
	 *
	 * @param mixed       $prueba Lo que llegó en el campo `prueba`.
	 * @param string|null $motivo Salida: firma_no_valida, kid_desconocido, formato o sin_sodium.
	 * @return array<string, mixed>|null
	 */
	public function abrir( $prueba, ?string &$motivo = null ): ?array {
		$motivo = 'formato';

		if ( ! is_string( $prueba ) || '' === $prueba || strlen( $prueba ) > self::MAX_LONGITUD ) {
			return null;
		}

		$partes = explode( '.', $prueba );

		if ( 2 !== count( $partes ) ) {
			return null;
		}

		$json  = Normalizar::desdeBase64Url( $partes[0] );
		$firma = Normalizar::desdeBase64Url( $partes[1] );

		if ( null === $json || null === $firma || self::BYTES_FIRMA !== strlen( $firma ) ) {
			return null;
		}

		$datos = json_decode( $json, true );

		if ( ! is_array( $datos ) || self::VERSION !== ( $datos['v'] ?? null ) || ! is_string( $datos['kid'] ?? null ) ) {
			return null;
		}

		if ( ! isset( $this->publicas[ $datos['kid'] ] ) ) {
			$motivo = 'kid_desconocido';

			return null;
		}

		if ( ! $this->firmaCorrecta( $firma, $json, $this->publicas[ $datos['kid'] ] ) ) {
			$motivo = null === $this->verificador && ! function_exists( 'sodium_crypto_sign_verify_detached' ) ? 'sin_sodium' : 'firma_no_valida';

			return null;
		}

		if ( ! self::formatoV1( $datos ) ) {
			return null;
		}

		$motivo = null;

		return $datos;
	}

	/**
	 * Tipos de cada campo del contenido v1.
	 *
	 * @param array<string, mixed> $d Contenido.
	 */
	private static function formatoV1( array $d ): bool {
		$texto        = static function ( $v ): bool {
			return is_string( $v ) && '' !== $v;
		};
		$textoONulo   = static function ( $v ): bool {
			return null === $v || is_string( $v );
		};
		$enteroONulo  = static function ( $v ): bool {
			return null === $v || is_int( $v );
		};

		return in_array( $d['accion'] ?? null, array( 'activate', 'validate', 'deactivate' ), true )
			&& $textoONulo( $d['producto'] ?? null )
			&& $texto( $d['dominio'] ?? null )
			&& is_string( $d['huella'] ?? null ) && 1 === preg_match( '/^[0-9a-f]{64}$/', $d['huella'] )
			&& $textoONulo( $d['estado'] ?? null )
			&& $textoONulo( $d['error'] ?? null )
			&& $enteroONulo( $d['expira'] ?? null )
			&& is_int( $d['emitido'] ?? null ) && $d['emitido'] > 0
			&& $textoONulo( $d['reto'] ?? null );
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
