<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Normalización idéntica a la del Licenser v1.3.0 (Activacion::normalizarDominio y
 * Licencia::normalizarClave): si no coincide, la prueba firmada no cuadra y el plugin
 * nunca se abre. No cambiar sin cambiar el Licenser.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Normalizar {

	/**
	 * Solo el host: sin protocolo, ruta, puerto, «www.» ni barra final, en minúsculas.
	 */
	public static function dominio( string $dominio ): string {
		$dominio = trim( $dominio );

		if ( preg_match( '#^https?://#i', $dominio ) ) {
			$host    = parse_url( $dominio, PHP_URL_HOST );
			$dominio = ( null !== $host && false !== $host ) ? $host : $dominio;
		} else {
			$partes  = preg_split( '#[/?]#', $dominio );
			$dominio = (string) $partes[0];
		}

		$dominio = strtolower( $dominio );
		$dominio = (string) preg_replace( '#^www\.#', '', $dominio );
		$dominio = (string) preg_replace( '#:\d+$#', '', $dominio );

		return rtrim( $dominio, '/' );
	}

	/**
	 * Clave sin espacios ni guiones y en mayúsculas.
	 */
	public static function clave( string $clave ): string {
		return strtoupper( (string) preg_replace( '/[\s-]+/', '', trim( $clave ) ) );
	}

	/**
	 * Huella de la clave (sha256 en hex de la clave normalizada). Es lo único de la clave
	 * que va en la prueba firmada.
	 */
	public static function huella( string $clave ): string {
		return hash( 'sha256', self::clave( $clave ) );
	}

	/**
	 * Separa la clave de activación «<código-tienda>.<clave>» por el primer punto.
	 * El campo nuevo solo admite código de tienda, nunca una URL.
	 *
	 * @return array{tienda: string, clave: string}|null
	 */
	public static function separarClaveActivacion( string $valor ): ?array {
		$valor = trim( $valor );
		$pos   = strpos( $valor, '.' );

		if ( false === $pos ) {
			return null;
		}

		$tienda = substr( $valor, 0, $pos );
		$clave  = trim( substr( $valor, $pos + 1 ) );

		if ( '' === $tienda || '' === $clave || preg_match( '#^https?:#i', $tienda ) || '' === self::urlTienda( $tienda ) ) {
			return null;
		}

		if ( ! preg_match( '/^[A-Za-z0-9\s-]{4,100}$/', $clave ) ) {
			return null;
		}

		return array(
			'tienda' => $tienda,
			'clave'  => $clave,
		);
	}

	/**
	 * Código de tienda (base64 del dominio, sin «=») → «https://dominio». Una URL completa
	 * (instalaciones antiguas) se usa tal cual. '' si no se puede resolver.
	 */
	public static function urlTienda( string $valor ): string {
		$valor = trim( $valor );

		if ( '' === $valor ) {
			return '';
		}

		if ( preg_match( '#^https?://#i', $valor ) ) {
			return rtrim( $valor, '/' );
		}

		if ( ! preg_match( '/^[A-Za-z0-9+\/_-]+$/', $valor ) ) {
			return '';
		}

		$relleno = str_pad( strtr( $valor, '-_', '+/' ), strlen( $valor ) + ( 4 - strlen( $valor ) % 4 ) % 4, '=' );
		$dominio = base64_decode( $relleno, true );

		// Un host con al menos un punto (tienda.example), opcionalmente con puerto.
		if ( false === $dominio || '' === $dominio || ! preg_match( '/^[a-z0-9-]+(\.[a-z0-9-]+)+(:\d+)?$/i', $dominio ) ) {
			return '';
		}

		$url = 'https://' . strtolower( $dominio );

		return false === filter_var( $url, FILTER_VALIDATE_URL ) ? '' : $url;
	}

	/**
	 * Clave enmascarada: solo el último bloque a la vista («••••••-••••••-FF9QC9»).
	 */
	public static function mascara( string $clave ): string {
		$clave = trim( $clave );

		if ( '' === $clave ) {
			return '';
		}

		$bloques = explode( '-', $clave );

		if ( count( $bloques ) < 2 ) {
			$visible = strlen( $clave ) > 8 ? substr( $clave, -4 ) : '';

			return str_repeat( '•', 6 ) . $visible;
		}

		$ultimo = array_pop( $bloques );
		$tapado = array();

		foreach ( $bloques as $bloque ) {
			$tapado[] = str_repeat( '•', max( 1, strlen( $bloque ) ) );
		}

		$tapado[] = $ultimo;

		return implode( '-', $tapado );
	}

	/**
	 * Texto de la tienda apto para mostrar: sin etiquetas ni controles, sin la clave y
	 * como máximo 300 caracteres.
	 */
	public static function mensaje( $mensaje, string $clave = '' ): string {
		if ( ! is_string( $mensaje ) ) {
			return '';
		}

		$mensaje = trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', strip_tags( $mensaje ) ) );

		if ( '' !== $clave ) {
			$mensaje = str_replace( array( $clave, self::clave( $clave ) ), self::mascara( $clave ), $mensaje );
		}

		return function_exists( 'mb_substr' ) ? mb_substr( $mensaje, 0, 300 ) : substr( $mensaje, 0, 300 );
	}

	/**
	 * Reto aleatorio (base64url, 32 caracteres) para una llamada.
	 */
	public static function reto(): string {
		return self::base64Url( random_bytes( 24 ) );
	}

	public static function base64Url( string $datos ): string {
		return rtrim( strtr( base64_encode( $datos ), '+/', '-_' ), '=' );
	}

	public static function desdeBase64Url( string $texto ): ?string {
		if ( '' === $texto || ! preg_match( '/^[A-Za-z0-9_-]+$/', $texto ) ) {
			return null;
		}

		$resultado = base64_decode( strtr( $texto, '-_', '+/' ), true );

		return false === $resultado ? null : $resultado;
	}
}
