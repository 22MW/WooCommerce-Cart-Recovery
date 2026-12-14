<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Lo que se guarda en la web (una sola opción). Todo es editable desde la base de datos, así
 * que nada de aquí abre el admin por sí solo: solo una prueba firmada válida (o el estado
 * heredado con su código de AUTH_KEY, durante la transición). Lo demás es para mostrar.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Estado {

	public const FORMATO = 1;

	/** @var string Clave real (sin código de tienda). */
	public $clave = '';

	/** @var string Código de tienda (o URL completa de una instalación antigua). */
	public $tienda = '';

	/** @var string Última prueba firmada definitiva de esta clave (activa o de cierre). */
	public $prueba = '';

	/** @var string Primer `no_encontrada` firmado de la racha actual (D-LIC-04). */
	public $pendiente = '';

	/** @var array<string, mixed>|null Estado heredado de la integración anterior. */
	public $heredada = null;

	/** @var string Por qué no hay clave: desactivada o no_activada (solo para mostrar). */
	public $aviso = '';

	/** @var array{cuando: int, motivo: string, mensaje: string, reintentar: int}|null Último fallo transitorio. */
	public $fallo = null;

	/** @var int Última respuesta firmada (hora local; solo para mostrar). */
	public $contacto = 0;

	/**
	 * Desde lo guardado (no confiable: se comprueba cada tipo).
	 *
	 * @param mixed $datos
	 */
	public static function desdeArray( $datos ): self {
		$e = new self();

		if ( ! is_array( $datos ) ) {
			return $e;
		}

		foreach ( array( 'clave', 'tienda', 'prueba', 'pendiente', 'aviso' ) as $campo ) {
			$e->$campo = is_string( $datos[ $campo ] ?? null ) ? $datos[ $campo ] : '';
		}

		$e->heredada = is_array( $datos['heredada'] ?? null ) ? $datos['heredada'] : null;
		$e->contacto = is_int( $datos['contacto'] ?? null ) ? $datos['contacto'] : 0;

		$fallo = $datos['fallo'] ?? null;

		if ( is_array( $fallo ) && is_int( $fallo['cuando'] ?? null ) && is_string( $fallo['motivo'] ?? null ) ) {
			$e->fallo = array(
				'cuando'     => $fallo['cuando'],
				'motivo'     => $fallo['motivo'],
				'mensaje'    => is_string( $fallo['mensaje'] ?? null ) ? $fallo['mensaje'] : '',
				'reintentar' => is_int( $fallo['reintentar'] ?? null ) ? $fallo['reintentar'] : 0,
			);
		}

		return $e;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function aArray(): array {
		return array(
			'formato'   => self::FORMATO,
			'clave'     => $this->clave,
			'tienda'    => $this->tienda,
			'prueba'    => $this->prueba,
			'pendiente' => $this->pendiente,
			'heredada'  => $this->heredada,
			'aviso'     => $this->aviso,
			'fallo'     => $this->fallo,
			'contacto'  => $this->contacto,
		);
	}

	/**
	 * Olvida la clave y todo lo firmado; conserva la tienda (las actualizaciones siguen
	 * pudiendo consultarse).
	 */
	public function olvidarClave( string $aviso ): void {
		$this->clave     = '';
		$this->prueba    = '';
		$this->pendiente = '';
		$this->heredada  = null;
		$this->fallo     = null;
		$this->aviso     = $aviso;
	}
}
