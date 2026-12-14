<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Lo que se sabe tras una llamada a la tienda. Solo `correcto` y `rechazo` llevan una prueba
 * firmada ya comprobada y pueden cambiar lo que el plugin sabe de su licencia. `transitorio`
 * (sin conexión, 429, 502, 503, sin firma, código desconocido…) no cambia nada.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Resultado {

	public const CORRECTO    = 'correcto';
	public const RECHAZO     = 'rechazo';
	public const TRANSITORIO = 'transitorio';

	/** @var string correcto, rechazo o transitorio. */
	public $tipo;

	/** @var string activate, validate o deactivate. */
	public $accion;

	/**
	 * Rechazo: el `error` firmado. Transitorio: el motivo (sin_conexion, limite,
	 * tienda_sin_conexion, tienda_sin_configurar, respuesta_no_valida, sin_firma,
	 * firma_no_valida, kid_desconocido, sin_sodium, otro_reto, otra_accion, otro_dominio,
	 * otra_clave, otro_producto_firmado, reloj, falta_producto, datos_no_validos,
	 * codigo_desconocido). Correcto: null.
	 *
	 * @var string|null
	 */
	public $codigo;

	/** @var string|null Estado firmado (activa, expirada, revocada, suspendida…). */
	public $estado;

	/** @var array<string, mixed>|null Contenido firmado ya comprobado. */
	public $contenido;

	/** @var string Prueba tal cual llegó (solo si se comprobó). */
	public $prueba = '';

	/** @var string Mensaje de la tienda, ya limpio. */
	public $mensaje = '';

	/** @var int Segundos para reintentar (429). */
	public $reintentarEn = 0;

	/** @var int|null Estado HTTP; null sin respuesta. */
	public $http;

	public function __construct( string $tipo, string $accion, ?string $codigo = null ) {
		$this->tipo   = $tipo;
		$this->accion = $accion;
		$this->codigo = $codigo;
	}

	public function definitivo(): bool {
		return self::TRANSITORIO !== $this->tipo;
	}

	/**
	 * `emitido` firmado, o 0.
	 */
	public function emitido(): int {
		return is_array( $this->contenido ) ? (int) $this->contenido['emitido'] : 0;
	}
}
