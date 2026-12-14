<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Transición desde la integración anterior (hash con AUTH_KEY, prompt de 2026-12-08): una
 * instalación con el hash antiguo válido y `activa` cuenta como prueba hasta la primera
 * respuesta firmada, como mucho 30 días desde la migración (mismo plazo que D-LIC-18) y,
 * si se fija, hasta una fecha límite absoluta. Falsificarla exige leer `wp-config.php`.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Heredada {

	/**
	 * Registro heredado si el estado antiguo es auténtico y `activa`; si no, null.
	 *
	 * @param string $estado  Estado antiguo guardado.
	 * @param string $fecha   fecha_expiracion antigua ('' = sin caducidad).
	 * @param string $clave   Clave guardada.
	 * @param string $hash    Hash antiguo: sha256(estado . fecha . clave . AUTH_KEY).
	 * @param string $secreto AUTH_KEY.
	 * @return array<string, mixed>|null
	 */
	public static function desdeHashAntiguo( string $estado, string $fecha, string $clave, string $hash, string $secreto, Contexto $ctx, int $ahora ): ?array {
		if ( 'activa' !== $estado || '' === $clave || '' === $secreto || '' === $hash ) {
			return null;
		}

		if ( ! hash_equals( hash( 'sha256', $estado . $fecha . $clave . $secreto ), $hash ) ) {
			return null;
		}

		if ( self::caducada( $fecha, $ahora ) ) {
			return null;
		}

		$registro = array(
			'fecha'   => $fecha,
			'dominio' => $ctx->dominio,
			'huella'  => Normalizar::huella( $clave ),
			'desde'   => $ahora,
		);

		$registro['mac'] = self::mac( $registro, $secreto );

		return $registro;
	}

	/**
	 * Si el registro heredado abre el admin ahora.
	 *
	 * @param mixed $registro
	 */
	public static function valida( $registro, string $clave, Contexto $ctx, int $ahora ): bool {
		if ( ! is_array( $registro ) || '' === $ctx->secretoLocal || '' === $clave ) {
			return false;
		}

		if ( ! is_string( $registro['fecha'] ?? null ) || ! is_string( $registro['dominio'] ?? null )
			|| ! is_string( $registro['huella'] ?? null ) || ! is_int( $registro['desde'] ?? null ) || ! is_string( $registro['mac'] ?? null ) ) {
			return false;
		}

		if ( ! hash_equals( self::mac( $registro, $ctx->secretoLocal ), $registro['mac'] ) ) {
			return false;
		}

		if ( $registro['dominio'] !== $ctx->dominio || ! hash_equals( Normalizar::huella( $clave ), $registro['huella'] ) ) {
			return false;
		}

		if ( $registro['desde'] > $ahora + $ctx->toleranciaReloj || $ahora - $registro['desde'] > $ctx->maxSinContacto ) {
			return false;
		}

		if ( null !== $ctx->heredadaHasta && $ahora > $ctx->heredadaHasta ) {
			return false;
		}

		return ! self::caducada( $registro['fecha'], $ahora );
	}

	/**
	 * @param array<string, mixed> $r
	 */
	private static function mac( array $r, string $secreto ): string {
		return hash_hmac( 'sha256', 'mw22-heredada|' . $r['fecha'] . '|' . $r['dominio'] . '|' . $r['huella'] . '|' . $r['desde'], $secreto );
	}

	/**
	 * Fecha antigua (texto UTC del Licenser, «2027-01-01 00:00:00») ya pasada.
	 */
	private static function caducada( string $fecha, int $ahora ): bool {
		if ( '' === trim( $fecha ) ) {
			return false;
		}

		$t = strtotime( $fecha . ' UTC' );

		return false !== $t && $t < $ahora;
	}
}
