<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Lo que este plugin espera encontrar en una prueba firmada (su producto, su dominio, la
 * huella de su clave) y los plazos de las decisiones:
 *
 * - D-LIC-04 · Cierre por clave inexistente: 24 h entre dos `no_encontrada` seguidos.
 * - D-LIC-07 · Cierre por caducidad sin contacto y D-LIC-18 · Antigüedad máxima de la
 *   prueba sin conexión: 30 días.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Contexto {

	public const DIA = 86400;

	/** @var string */
	public $producto;

	/** @var string Dominio de esta web, ya normalizado. */
	public $dominio;

	/** @var Prueba */
	public $prueba;

	/** @var int Segundos que vale una prueba «activa» sin contacto con la tienda. */
	public $maxSinContacto = 30 * self::DIA;

	/** @var int Segundos mínimos entre dos `no_encontrada` seguidos para cerrar. */
	public $esperaNoEncontrada = self::DIA;

	/** @var int Diferencia máxima admitida entre el reloj de la web y el del Licenser. */
	public $toleranciaReloj = self::DIA;

	/** @var string Secreto local para el estado heredado (AUTH_KEY en WordPress). */
	public $secretoLocal = '';

	/** @var int|null Fecha límite absoluta (Unix) para aceptar el estado heredado; null = sin límite. */
	public $heredadaHasta = null;

	public function __construct( string $producto, string $dominio, Prueba $prueba ) {
		$this->producto = strtolower( trim( $producto ) );
		$this->dominio  = Normalizar::dominio( $dominio );
		$this->prueba   = $prueba;
	}

	/**
	 * Comprueba que un contenido firmado es de este plugin, esta web y esta clave.
	 *
	 * @param array<string, mixed> $c        Contenido ya abierto por Prueba::abrir().
	 * @param string               $clave    Clave con la que se pidió.
	 * @param string[]             $acciones Acciones admitidas.
	 * @param string|null          $reto     Reto enviado; null para pruebas guardadas (no se mira).
	 * @param int                  $ahora    Unix.
	 * @return string|null null si coincide; si no, el motivo.
	 */
	public function discrepancia( array $c, string $clave, array $acciones, ?string $reto, int $ahora ): ?string {
		if ( ! in_array( $c['accion'], $acciones, true ) ) {
			return 'otra_accion';
		}

		if ( strtolower( (string) $c['producto'] ) !== $this->producto ) {
			return 'otro_producto_firmado';
		}

		if ( ! hash_equals( $this->dominio, (string) $c['dominio'] ) ) {
			return 'otro_dominio';
		}

		if ( '' === $clave || ! hash_equals( Normalizar::huella( $clave ), (string) $c['huella'] ) ) {
			return 'otra_clave';
		}

		if ( null !== $reto && ( ! is_string( $c['reto'] ) || ! hash_equals( $reto, $c['reto'] ) ) ) {
			return 'otro_reto';
		}

		$emitido = (int) $c['emitido'];

		// Una prueba «del futuro» no vale nunca (reloj atrasado o manipulado). Una respuesta
		// recién pedida (con reto) tampoco puede ser vieja.
		if ( $emitido > $ahora + $this->toleranciaReloj ) {
			return 'reloj';
		}

		if ( null !== $reto && $emitido < $ahora - $this->toleranciaReloj ) {
			return 'reloj';
		}

		return null;
	}

	/**
	 * Abre y comprueba una prueba en una sola llamada.
	 *
	 * @param mixed       $prueba
	 * @param string[]    $acciones
	 * @param string|null $motivo Salida.
	 * @return array<string, mixed>|null
	 */
	public function comprobar( $prueba, string $clave, array $acciones, ?string $reto, int $ahora, ?string &$motivo = null ): ?array {
		$c = $this->prueba->abrir( $prueba, $motivo );

		if ( null === $c ) {
			return null;
		}

		$motivo = $this->discrepancia( $c, $clave, $acciones, $reto, $ahora );

		return null === $motivo ? $c : null;
	}
}
