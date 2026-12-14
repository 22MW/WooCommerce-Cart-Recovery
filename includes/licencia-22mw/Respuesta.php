<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Traduce la respuesta del Bridge 0.1.1.0 (D-LIC-05 · Clases HTTP del Bridge) a un Resultado.
 * Regla: solo lo firmado decide. El cuerpo sin firmar (`ok`, `error`, estado HTTP) sirve para
 * elegir el motivo de un transitorio y el mensaje, nunca para abrir ni cerrar.
 *
 *   200 / 400 con prueba válida → correcto o rechazo (según el contenido firmado)
 *   429 o `error: limite`       → transitorio, reintentar
 *   502 / 503 / otro / sin red  → transitorio
 *   sin prueba o prueba mala    → transitorio
 *
 * Excepción: un `deactivate` correcto (200 y `ok: true`) vale aunque no venga firmado.
 * Desactivar solo quita permisos en esta web; una tienda falsa no gana nada con ello.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Respuesta {

	/**
	 * Códigos firmados que son un rechazo definitivo (D-LIC-03 · Lista de códigos que cierran
	 * el admin). `licencia_no_activa` entra por su `estado` firmado distinto de `activa`.
	 * `falta_producto` NO cierra (es fallo de la integración).
	 */
	public const CODIGOS_RECHAZO = array(
		'no_encontrada',
		'otro_producto',
		'no_activada',
		'limite_dominios',
		'dominio_no_permitido',
		'licencia_no_activa',
	);

	/** Máximo que se hace caso a `reintentar_en`. */
	private const MAX_ESPERA = 86400;

	/**
	 * @param string      $accion activate, validate o deactivate.
	 * @param int|null    $http   Estado HTTP; null si no hubo respuesta.
	 * @param string|null $cuerpo Cuerpo; null si no hubo respuesta.
	 * @param string      $clave  Clave enviada.
	 * @param string      $reto   Reto enviado.
	 */
	public static function clasificar( string $accion, ?int $http, ?string $cuerpo, string $clave, string $reto, Contexto $ctx, int $ahora ): Resultado {
		if ( null === $http || null === $cuerpo ) {
			return self::transitorio( $accion, 'sin_conexion', $http );
		}

		$datos = json_decode( $cuerpo, true );

		if ( ! is_array( $datos ) ) {
			return self::transitorio( $accion, self::motivoPorHttp( $http ), $http );
		}

		$mensaje = Normalizar::mensaje( $datos['mensaje'] ?? '', $clave );
		$error   = is_string( $datos['error'] ?? null ) ? $datos['error'] : null;

		if ( 429 === $http || 'limite' === $error ) {
			$r               = self::transitorio( $accion, 'limite', $http, $mensaje );
			$espera          = is_int( $datos['reintentar_en'] ?? null ) ? $datos['reintentar_en'] : 60;
			$r->reintentarEn = max( 1, min( self::MAX_ESPERA, $espera ) );

			return $r;
		}

		if ( 200 !== $http && 400 !== $http ) {
			return self::transitorio( $accion, self::motivoPorHttp( $http ), $http, $mensaje );
		}

		$okSinFirma = 'deactivate' === $accion && 200 === $http && true === ( $datos['ok'] ?? null );
		$prueba     = $datos['prueba'] ?? null;

		if ( null === $prueba || '' === $prueba ) {
			if ( $okSinFirma ) {
				return self::desactivadaSinFirma( $http, $mensaje );
			}

			$motivo = in_array( $error, array( 'datos_no_validos', 'falta_producto' ), true ) ? $error : 'sin_firma';

			return self::transitorio( $accion, $motivo, $http, $mensaje );
		}

		$motivo = null;
		$c      = $ctx->comprobar( $prueba, $clave, array( $accion ), $reto, $ahora, $motivo );

		if ( null === $c ) {
			if ( $okSinFirma ) {
				return self::desactivadaSinFirma( $http, $mensaje );
			}

			return self::transitorio( $accion, (string) $motivo, $http, $mensaje );
		}

		$firmadoError  = $c['error'];
		$firmadoEstado = $c['estado'];

		if ( null === $firmadoError ) {
			if ( 'deactivate' !== $accion && ( ! is_string( $firmadoEstado ) || '' === $firmadoEstado ) ) {
				return self::transitorio( $accion, 'respuesta_no_valida', $http, $mensaje );
			}

			return self::definitivo( Resultado::CORRECTO, $accion, null, $c, (string) $prueba, $http, $mensaje );
		}

		if ( ! in_array( $firmadoError, self::CODIGOS_RECHAZO, true ) ) {
			return self::transitorio( $accion, 'falta_producto' === $firmadoError ? 'falta_producto' : 'codigo_desconocido', $http, $mensaje );
		}

		if ( 'licencia_no_activa' === $firmadoError && ( ! is_string( $firmadoEstado ) || '' === $firmadoEstado || 'activa' === $firmadoEstado ) ) {
			return self::transitorio( $accion, 'respuesta_no_valida', $http, $mensaje );
		}

		return self::definitivo( Resultado::RECHAZO, $accion, $firmadoError, $c, (string) $prueba, $http, $mensaje );
	}

	private static function motivoPorHttp( int $http ): string {
		if ( 429 === $http ) {
			return 'limite';
		}

		if ( 503 === $http ) {
			return 'tienda_sin_configurar';
		}

		if ( $http >= 500 ) {
			return 'tienda_sin_conexion';
		}

		return 'respuesta_no_valida';
	}

	private static function transitorio( string $accion, string $motivo, ?int $http, string $mensaje = '' ): Resultado {
		$r          = new Resultado( Resultado::TRANSITORIO, $accion, $motivo );
		$r->http    = $http;
		$r->mensaje = $mensaje;

		return $r;
	}

	/**
	 * @param array<string, mixed> $c
	 */
	private static function definitivo( string $tipo, string $accion, ?string $codigo, array $c, string $prueba, int $http, string $mensaje ): Resultado {
		$r            = new Resultado( $tipo, $accion, $codigo );
		$r->estado    = is_string( $c['estado'] ) ? $c['estado'] : null;
		$r->contenido = $c;
		$r->prueba    = $prueba;
		$r->http      = $http;
		$r->mensaje   = $mensaje;

		return $r;
	}

	private static function desactivadaSinFirma( int $http, string $mensaje ): Resultado {
		$r          = new Resultado( Resultado::CORRECTO, 'deactivate' );
		$r->http    = $http;
		$r->mensaje = $mensaje;

		return $r;
	}
}
