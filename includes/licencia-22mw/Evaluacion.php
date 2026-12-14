<?php
/**
 * Núcleo de licencias 22MW · lógica pura (sin WordPress).
 *
 * Qué ve el plugin ahora: si el admin está abierto, la etiqueta (D-LIC-10 · Etiquetas del
 * estado) y el motivo, para que la pantalla de licencia explique qué pasa.
 *
 * @package WCCR\Licencia22mw
 */

namespace WCCR\Licencia22mw;

defined( 'ABSPATH' ) || defined( 'MW22_LICENCIA_PRUEBAS' ) || exit;

final class Evaluacion {

	/** Etiquetas (D-LIC-10). */
	public const ACTIVA        = 'activa';
	public const INACTIVA      = 'inactiva';
	public const CADUCADA      = 'caducada';
	public const REVOCADA      = 'revocada';
	public const NO_VALIDA     = 'no_valida';
	public const SIN_COMPROBAR = 'sin_comprobar';

	/** @var bool Admin del plugin abierto. */
	public $abierto = false;

	/** @var string Una de las etiquetas. */
	public $etiqueta = self::INACTIVA;

	/**
	 * Por qué: sin_clave, desactivada, no_activada, activa, fallo, heredada,
	 * no_encontrada_pendiente, sin_contacto, sin_prueba, prueba_no_valida, estado,
	 * no_encontrada, otro_producto, limite_dominios, dominio_no_permitido, licencia_no_activa.
	 *
	 * @var string
	 */
	public $motivo = 'sin_clave';

	/** @var bool Hay clave guardada. */
	public $tieneClave = false;

	/** @var string|null Estado firmado (activa, expirada, revocada, suspendida…). */
	public $estado = null;

	/** @var int|null Caducidad firmada (Unix). */
	public $expira = null;

	/** @var int|null `emitido` de la prueba en uso. */
	public $emitido = null;

	/** @var int Última respuesta firmada (hora local). */
	public $contacto = 0;

	/** @var array<string, mixed>|null Último fallo transitorio. */
	public $fallo = null;

	/**
	 * @return array<string, mixed>
	 */
	public function aArray(): array {
		return array(
			'abierto'    => $this->abierto,
			'etiqueta'   => $this->etiqueta,
			'motivo'     => $this->motivo,
			'tieneClave' => $this->tieneClave,
			'estado'     => $this->estado,
			'expira'     => $this->expira,
			'emitido'    => $this->emitido,
			'contacto'   => $this->contacto,
			'fallo'      => null === $this->fallo ? null : $this->fallo['motivo'],
		);
	}
}
